<h1 align="center">
  <img src="docs/katalog-pustaka.svg" alt="Katalog Pustaka" width="100%">
</h1>

<p align="center">
  Kelola koleksi, cek ketersediaan buku, dan lihat riwayat peminjaman.<br>
  Stok berubah otomatis setiap kali buku dipinjam atau dikembalikan.
</p>

<p align="center">
  <a href="#mulai-cepat"><strong>Mulai cepat</strong></a> ·
  <a href="#coba-peminjaman">Coba peminjaman</a> ·
  <a href="#arsitektur">Arsitektur</a> ·
  <a href="#rest-api">REST API</a> ·
  <a href="#dokumentasi">Dokumentasi</a>
</p>

## Mulai cepat

Siapkan **Git**, **Docker dengan Compose**, **OpenSSL**, dan **curl**. Jalankan perintah berikut di terminal macOS atau Linux. Docker akan memasang dependensi PHP dan JavaScript saat membangun image.

### 1. Siapkan konfigurasi lokal

```bash
git clone https://github.com/exenthiast/uts-pl-543220.git
cd uts-pl-543220
cp -n .env.example .env
```

Jika repositori sudah tersedia, cukup jalankan `cp -n .env.example .env` dari direktori utama. Opsi `-n` menjaga file yang sudah ada.

Isi empat variabel berikut di `.env` pada direktori utama proyek.

| Variabel | Nilai untuk instalasi baru |
| --- | --- |
| `APP_KEY` | Salin seluruh hasil perintah di bawah, termasuk awalan `base64:`. |
| `DB_PASSWORD` | Kata sandi PostgreSQL. |
| `GRAFANA_ADMIN_PASSWORD` | Kata sandi admin Grafana. Compose memerlukannya meski hanya aplikasi yang dijalankan. |
| `DEMO_USER_PASSWORD` | Kata sandi untuk masuk dengan akun demo. |

```bash
printf 'base64:%s\n' "$(openssl rand -base64 32)"
```

Gunakan tiga kata sandi yang berbeda. Simpan nilai tersebut di perangkat lokal dan jangan sertakan `.env` dalam commit.

> Jika port `80` sudah terpakai, ubah `FRONTEND_PORT` dan `APP_URL` di `.env` sebelum menjalankan aplikasi. Gunakan port baru untuk URL aplikasi dan API di bawah ini.

### 2. Jalankan aplikasi

Dari direktori utama, jalankan aplikasi dan terapkan migrasi database. Compose akan memulai PostgreSQL dan backend secara otomatis saat menjalankan frontend.

```bash
docker compose config --quiet
docker compose up -d --build frontend
docker compose exec backend php artisan migrate --force
```

**Khusus database demo baru**, buat akun dan tiga buku contoh dengan perintah berikut. Menjalankannya kembali dapat mengatur ulang kata sandi akun demo dan stok buku contoh.

```bash
docker compose exec backend php artisan db:seed --force
```

### 3. Periksa koneksi

```bash
docker compose ps
curl -fsS http://127.0.0.1/api/health
```

API siap digunakan jika respons HTTP `200` memuat status `healthy` dan kedua layanan (`database` dan `cache`) berstatus `up`.

## Coba peminjaman

Buka [Katalog Pustaka](http://127.0.0.1/) dan masuk dengan `admin@example.com` serta kata sandi `DEMO_USER_PASSWORD` yang tadi disiapkan.

| Langkah | Hasil pada data demo baru |
| --- | --- |
| Cari **The DevOps Handbook** di inventaris. | Tersedia 8 eksemplar. |
| Klik **Pinjam**. | Stok menjadi 7 dan **Pinjaman Aktif Saya** menjadi 1 dari 3. |
| Klik **Kembalikan** di bagian **Peminjaman Buku Saya**. | Stok kembali menjadi 8. Riwayat tetap terlihat dengan status **Dikembalikan**. |

Setiap pengguna dapat memiliki **maksimal tiga pinjaman aktif**. Pengguna hanya bisa mengembalikan pinjamannya sendiri. Aplikasi menolak peminjaman jika stok habis atau buku yang sama masih dipinjam oleh pengguna tersebut.

## Arsitektur

```mermaid
flowchart LR
    A["Browser"] -->|HTTP| B["Nginx · Vue 3"]
    B -->|/api/| C["Laravel 13 · FrankenPHP"]
    C --> D[("PostgreSQL 16")]
```

[Nginx](frontend/nginx.conf) menyajikan aplikasi Vue dan meneruskan permintaan `/api/` ke `backend:8000` melalui jaringan internal Docker. [Laravel Sanctum](backend/routes/api.php) memeriksa token pengguna untuk setiap rute privat.

Saat buku dipinjam, [BookLoanController](backend/app/Http/Controllers/Api/BookLoanController.php) mengunci baris pengguna dan buku dalam satu transaksi. Dengan begitu, jika dua orang mencoba meminjam eksemplar terakhir secara bersamaan, hanya satu peminjaman yang berhasil.

<details>
<summary><strong>Pemantauan opsional dengan Grafana dan Prometheus</strong></summary>

Jalankan perintah berikut dari direktori utama untuk menambahkan layanan pemantauan. Periksa [konfigurasi Compose](docker-compose.yml) terlebih dahulu karena cAdvisor berjalan dengan hak akses istimewa.

```bash
docker compose up -d grafana
```

Prometheus mengumpulkan metrik dari cAdvisor dan Node Exporter. Buka [Grafana](http://127.0.0.1:3000/) dengan `GRAFANA_ADMIN_USER` dan `GRAFANA_ADMIN_PASSWORD` dari `.env`.

</details>

## REST API

Gunakan `http://127.0.0.1/api` sebagai URL dasar untuk konfigurasi Docker Compose bawaan. Kirim header `Accept: application/json`. Untuk rute privat, gunakan nilai `access_token` dari respons login sebagai Bearer token.

| Metode | Rute | Akses | Fungsi |
| --- | --- | --- | --- |
| GET | `/health` | Publik | Periksa database dan cache. |
| POST | `/login` | Publik | Kirim `email` dan `password` untuk memperoleh token. |
| GET | `/user` | Privat | Lihat profil pengguna aktif. |
| GET, POST | `/books` | Privat | Tampilkan koleksi atau tambahkan buku. |
| GET, PUT, PATCH, DELETE | `/books/{book}` | Privat | Lihat, ubah, atau hapus satu buku. |
| POST | `/books/{book}/borrow` | Privat | Pinjam satu eksemplar. |
| GET | `/loans` | Privat | Lihat pinjaman aktif dan riwayat milik sendiri. |
| POST | `/loans/{loan}/return` | Privat | Kembalikan buku menggunakan ID peminjaman. |
| POST | `/logout` | Privat | Cabut token yang sedang digunakan. |

**Postman dan OpenAPI** — [Koleksi Postman](postman/uts-collection.json) dan [spesifikasi peminjaman](openapi.yaml) mencantumkan `localhost:8000`. Saat menggunakan Compose, arahkan `base_url` di Postman atau server di klien OpenAPI ke `http://127.0.0.1/api`. Isi `demo_password` di Postman secara lokal.

## Dokumentasi

| Topik | Referensi |
| --- | --- |
| Fitur peminjaman | [Kebutuhan dan kriteria penerimaan](PRD.md) · [Model data](erd.md) · [Pengujian API](backend/tests/Feature/BookLoanApiTest.php) |
| Aplikasi | [Komponen Vue](frontend/src/components/) · [Controller API](backend/app/Http/Controllers/Api/) · [Rute Laravel](backend/routes/api.php) |
| Otomasi | [Pengujian backend dan build frontend](.github/workflows/ci.yml) · [Pemindaian Trivy](.github/workflows/trivy.yml) |
| Infrastruktur | [Pemetaan port](docs/p12/ports.md) · [Konfigurasi Prometheus](prometheus/prometheus.yml) · [Dashboard Grafana](grafana/dashboards/) |

---

<p align="center"><sub>UTS Praktikum Rekayasa Perangkat Lunak · 543220</sub></p>
