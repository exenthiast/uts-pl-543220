# ERD: Fitur Peminjaman dan Pengembalian Buku (`book_loans`)

## Diagram Relasi

```mermaid
erDiagram
    USERS ||--o{ BOOK_LOANS : "meminjam (1:N)"
    BOOKS ||--o{ BOOK_LOANS : "dipinjam dalam (1:N)"

    USERS {
        bigint id PK
        string name "NOT NULL"
        string email UK "NOT NULL, UNIQUE"
        string password "NOT NULL"
        timestamp created_at "NULLABLE"
        timestamp updated_at "NULLABLE"
    }

    BOOKS {
        bigint id PK
        string title "NOT NULL"
        string author "NOT NULL"
        string isbn UK "NOT NULL, UNIQUE"
        integer published_year "NOT NULL"
        integer stock "NOT NULL, DEFAULT 0"
        text description "NULLABLE"
        timestamp created_at "NULLABLE"
        timestamp updated_at "NULLABLE"
    }

    BOOK_LOANS {
        bigint id PK
        bigint user_id FK "NOT NULL, FK -> users.id (CASCADE)"
        bigint book_id FK "NOT NULL, FK -> books.id (CASCADE)"
        timestamp borrowed_at "NOT NULL"
        timestamp returned_at "NULLABLE (NULL = aktif)"
        timestamp created_at "NULLABLE"
        timestamp updated_at "NULLABLE"
    }
```

## Spesifikasi Tabel Baru (`book_loans`)

| Kolom | Tipe Data | Nullable | Default | Constraint & Index | Keterangan |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `id` | `BIGINT` (`bigIncrements`) | `NOT NULL` | Auto-increment | `PRIMARY KEY` | Identitas unik transaksi peminjaman. |
| `user_id` | `BIGINT` (`unsignedBigInteger`) | `NOT NULL` | - | `FOREIGN KEY` -> `users(id)` `ON DELETE CASCADE`, `INDEX` | Peminjam buku. |
| `book_id` | `BIGINT` (`unsignedBigInteger`) | `NOT NULL` | - | `FOREIGN KEY` -> `books(id)` `ON DELETE CASCADE`, `INDEX` | Buku yang dipinjam. |
| `borrowed_at` | `TIMESTAMP` | `NOT NULL` | - | - | Waktu peminjaman dicatat. |
| `returned_at` | `TIMESTAMP` | `NULLABLE` | `NULL` | Bagian dari partial unique index | `NULL` menandakan pinjaman masih aktif; terisi saat buku dikembalikan. |
| `created_at` | `TIMESTAMP` | `NULLABLE` | `NULL` | - | Timestamp pembuatan baris. |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | `NULL` | - | Timestamp pembaruan baris. |

## Penegakan Aturan di Database vs Aplikasi

1. **Ditegakkan langsung di Database (Migrasi):**
   - **Integritas Referensial (`FOREIGN KEY`):** `user_id` merujuk `users(id)` dan `book_id` merujuk `books(id)` dengan `ON DELETE CASCADE`, dan keduanya `NOT NULL`.
   - **Anti-Duplikasi Pinjaman Aktif (`PARTIAL UNIQUE INDEX`):**
     ```sql
     CREATE UNIQUE INDEX book_loans_active_user_book_unique
     ON book_loans (user_id, book_id)
     WHERE returned_at IS NULL;
     ```
     Indeks unik parsial ini (didukung oleh PostgreSQL 16 dan SQLite) menjamin di level database bahwa satu pengguna tidak dapat memiliki lebih dari satu peminjaman aktif untuk buku yang sama secara bersamaan, namun tetap dapat meminjam ulang buku yang sama setelah pinjaman sebelumnya dikembalikan (`returned_at IS NOT NULL`).
   - **Nullability:** `borrowed_at` wajib terisi (`NOT NULL`), sedangkan `returned_at` bersifat `NULLABLE` karena belum memiliki nilai saat peminjaman baru dibuat.

2. **Ditegakkan di Aplikasi (Dalam `DB::transaction` + `lockForUpdate`):**
   - **Kuota Maksimal 3 Peminjaman Aktif per Pengguna:** Aturan bisnis non-trivial (`COUNT(*) WHERE user_id = ? AND returned_at IS NULL >= 3` ditolak `422`).
   - **Validasi Stok Tersedia & Mutasi Stok:** Memastikan `books.stock >= 1` sebelum meminjam dan mengurangi/menambah `books.stock` secara atomik bersama pembuatan/pembaruan `book_loans`.
