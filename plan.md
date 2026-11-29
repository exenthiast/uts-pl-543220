# Rencana Implementasi: Fitur Peminjaman & Pengembalian Buku (`book-loans`)

Rencana ini terdiri dari **4 langkah independen**. Setiap langkah memiliki definisi selesai/gagal yang dapat diverifikasi secara mandiri dan tepat menghasilkan **1 commit** sesuai urutan kronologis di bawah ini.

---

## Langkah 1 — Migrasi Database & Model Eloquent `BookLoan`
- **Target File:**
  - `backend/database/migrations/*_create_book_loans_table.php`
  - `backend/app/Models/BookLoan.php`
  - `backend/app/Models/Book.php` & `backend/app/Models/User.php` (relasi `hasMany`)
- **Kriteria Selesai / Gagal:**
  - **Selesai:** Perintah `cd backend && php artisan migrate:fresh --env=testing` berhasil tanpa error; tabel `book_loans` menegakkan `foreign key` (`user_id`, `book_id` `ON DELETE CASCADE`), `borrowed_at` (`NOT NULL`), `returned_at` (`NULLABLE`), dan partial unique index `book_loans_active_user_book_unique` pada `(user_id, book_id) WHERE returned_at IS NULL`.
  - **Gagal:** Migrasi gagal dieksekusi di SQLite/PostgreSQL atau constraint database dari `erd.md` tidak terbentuk.
- **Commit (1 commit):** `feat(db): [plan step 1] add book_loans migration with db constraints and eloquent model`

---

## Langkah 2 — Penulisan Feature Test Acceptance Criteria (Red Phase)
- **Target File:**
  - `backend/tests/Feature/BookLoanApiTest.php`
- **Kriteria Selesai / Gagal:**
  - **Selesai:** Seluruh acceptance criteria di `PRD.md` dan kontrak error di `openapi.yaml` (peminjaman sukses `201` + `stock` berkurang, batas maksimal 3 pinjaman aktif ditolak `422`, stok `0` ditolak `422`, pinjaman aktif ganda ditolak `422`, pengembalian sukses `200` + `stock` bertambah, pengembalian ulang ditolak `422`, pinjaman milik user lain ditolak `403`, tanpa token `401`) telah ditulis dalam test PHPUnit dan **terbukti GAGAL (MERAH)** saat menjalankan `cd backend && composer test` karena endpoint belum diimplementasikan.
  - **Gagal:** Test sudah lulus sebelum endpoint dibuat, atau test tidak memverifikasi status HTTP serta perubahan stok di database.
- **Commit (1 commit):** `test(feature): [plan step 2] add book loan acceptance criteria tests before implementation (red phase)`

---

## Langkah 3 — Implementasi Endpoint API & Aturan Bisnis Backend (Green Phase)
- **Target File:**
  - `backend/app/Http/Controllers/Api/BookLoanController.php`
  - `backend/routes/api.php`
  - *(Dilarang memodifikasi `backend/tests/` pada langkah ini)*
- **Kriteria Selesai / Gagal:**
  - **Selesai:** Route `GET /api/loans`, `POST /api/books/{book}/borrow`, dan `POST /api/loans/{loan}/return` terdaftar di grup `auth:sanctum`, validasi kuota/stok/kepemilikan berjalan dalam `DB::transaction`, dan seluruh test suite via `cd backend && composer test` lulus **100% HIJAU** **tanpa mengubah file test Langkah 2** (terbukti di `git show --stat HEAD`).
  - **Gagal:** Ada test yang gagal/dilewati, atau file test pada Langkah 2 ikut diubah agar lulus.
- **Commit (1 commit):** `feat(api): [plan step 3] implement book loan endpoints and business rules (green phase)`

---

## Langkah 4 — Integrasi UI Frontend Vue 3 & Verifikasi Docker Compose
- **Target File:**
  - `frontend/src/App.vue`
  - `frontend/src/components/BookTable.vue`
  - `frontend/src/components/LoanList.vue`
- **Kriteria Selesai / Gagal:**
  - **Selesai:** `cd frontend && npm run build` lulus tanpa error; melalui `docker compose up -d --build` (plus migrasi di container `backend`), pengguna dapat login di `http://localhost`, meminjam buku (stok tabel otomatis berkurang), melihat daftar pinjaman aktif, mengembalikan buku (stok kembali bertambah), dan melihat pesan error `422` di UI saat aturan bisnis dilanggar.
  - **Gagal:** Build frontend gagal, container tidak sehat, atau fitur peminjaman/pengembalian serta pesan error tidak berfungsi dari browser.
- **Commit (1 commit):** `feat(frontend): [plan step 4] integrate book borrowing and returning UI in Vue SPA`
