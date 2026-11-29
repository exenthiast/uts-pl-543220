# PRD: Peminjaman dan Pengembalian Buku (`book-loans`)

## Masalah
Aplikasi katalog buku UTS saat ini hanya menyediakan pengelolaan data master buku (`books`) termasuk kolom `stock`, namun belum memiliki mekanisme pencatatan peminjaman dan pengembalian buku oleh pengguna. Akibatnya, `stock` buku harus diubah secara manual melalui edit katalog dan tidak ada jejak siapa yang sedang meminjam buku maupun pembatasan jumlah buku yang dapat dipinjam secara bersamaan.

## Penggunanya siapa
Pengguna terautentikasi (anggota/operator perpustakaan yang login menggunakan akun pada tabel `users` via Sanctum Bearer Token) yang mengakses dashboard katalog buku melalui aplikasi web Vue.js maupun REST API.

## Out of scope
- Perhitungan denda keterlambatan (*overdue fines*) dan penjadwalan pengingat/notifikasi email.
- Perpanjangan masa pinjam (*renewal*) dan sistem reservasi/antrean saat stok buku habis.
- Peminjaman lebih dari 1 eksemplar buku yang sama dalam satu transaksi.
- Pemisahan peran admin vs anggota (semua pengguna terautentikasi dapat meminjam dan hanya dapat mengembalikan pinjamannya sendiri).

## Acceptance criteria
1. **Peminjaman buku berhasil & stok berkurang otomatis:** Pengguna terautentikasi mengirim `POST /api/books/{book}/borrow` untuk buku dengan `stock >= 1` dan belum sedang dipinjam oleh pengguna tersebut -> server mengembalikan HTTP `201` dengan objek peminjaman (`returned_at: null`), mencatat baris baru di tabel peminjaman, dan mengurangi `books.stock` sebesar `1`.
2. **Batas maksimal 3 peminjaman aktif per pengguna (aturan bisnis non-trivial):** Satu pengguna hanya boleh memiliki maksimal **3 peminjaman aktif** (`returned_at IS NULL`) secara bersamaan. Jika pengguna yang sudah memiliki 3 peminjaman aktif mengirim `POST /api/books/{book}/borrow` untuk buku ke-4 -> server menolak dengan HTTP `422` beserta pesan kuota maksimal tercapai, tanpa menambah record pinjaman maupun mengurangi `stock`.
3. **Penolakan stok habis & duplikasi pinjaman aktif:**
   - Jika `books.stock == 0`, permintaan `POST /api/books/{book}/borrow` ditolak dengan HTTP `422` dan `stock` tetap `0`.
   - Jika pengguna meminjam buku yang sama saat masih memiliki peminjaman aktif untuk buku tersebut, permintaan ditolak dengan HTTP `422`.
4. **Pengembalian buku & pemulihan stok:** Pengguna terautentikasi mengirim `POST /api/loans/{loan}/return` untuk peminjaman aktif miliknya sendiri -> server mengembalikan HTTP `200`, mengisi `returned_at` dengan waktu saat ini, dan menambah `books.stock` sebesar `1`. Permintaan ulang pada pinjaman yang sudah dikembalikan ditolak `422`, pinjaman milik pengguna lain ditolak `403`, dan request tanpa token ditolak `401`.
