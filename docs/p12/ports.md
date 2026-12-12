# Keputusan port dan akses service — P12 Tahap 5

Audit dilakukan 12 Desember 2026 pada branch `security/p12-hardening`, berdasarkan
commit Tahap 4 `2591e721ef5193b9e252816b6019c7ec7167d059`.
Usulan berikut disetujui pengguna sebelum penerapan: dua publikasi host dengan
binding loopback, penyelarasan URL klien, dan pemeliharaan fungsi monitoring.
Lingkungan verifikasi: Docker Desktop Linux ARM64, Docker Compose v5.5.1.

## Inventaris dan keputusan

Kolom sebelum merujuk konfigurasi Compose asli Tahap 1, bukan klaim bahwa seluruh
service berjalan saat itu. Publikasi tanpa alamat host semula mencakup semua
interface. Frontend berubah dari listener internal 80 menjadi 8080 pada Tahap 4.

| Service | Port internal akhir | Publikasi host sebelum | Publikasi host akhir | Alasan dan risiko tersisa |
| --- | --- | --- | --- | --- |
| `db` | 5432/TCP | Tidak ada | Tidak ada | Backend mengakses `db:5432`; akses langsung dari host tidak diperlukan. Credential tetap wajib. Peer pada jaringan bersama masih dapat mencoba koneksi. |
| `backend` | 8000/TCP | `8000:8000` | Dihapus | API melalui Nginx frontend ke `backend:8000`. Klien host/Postman memakai `http://localhost/api`. Backend tetap dapat diakses peer pada jaringan Compose. |
| `frontend` | 8080/TCP | `80:80` | `127.0.0.1:80:8080` | Antarmuka web dan gateway API diperlukan dari laptop. Port host mengikuti `FRONTEND_PORT` (aktual 80); akses LAN tidak dipertahankan. HTTP lokal belum memakai TLS. |
| `prometheus` | 9090/TCP | `9090:9090` | Dihapus | Grafana mengakses `http://prometheus:9090`; scrape memakai alamat service internal. UI/API langsung di host tidak diperlukan untuk pengujian ini. Lifecycle reload tetap aktif pada jaringan bersama. |
| `grafana` | 3000/TCP | `3000:3000` | `127.0.0.1:3000:3000` | Dashboard praktikum tetap diperlukan dari laptop. Login tetap wajib; password hasil rotasi dan larangan sign-up dipertahankan. Loopback bukan pengganti autentikasi. |
| `cadvisor` | 8080/TCP | `8080:8080` | Dihapus | Hanya Prometheus perlu membaca `cadvisor:8080/metrics`. Privilege dan socket runtime yang dipertahankan dijelaskan di bawah. |
| `node-exporter` | 9100/TCP | `9100:9100` | Dihapus | Hanya Prometheus perlu membaca `node-exporter:9100/metrics`. Mount `/proc` dan `/sys` read-only dipertahankan; cakupan metrik adalah Linux VM Docker Desktop. |

Publikasi host berkurang dari enam menjadi dua, keduanya `127.0.0.1`.
Jalur aplikasi: browser → frontend:8080 → backend:8000 → db:5432.
Jalur monitoring: browser → Grafana:3000 → Prometheus:9090 → exporter internal.

Service pada bridge yang sama dapat berkomunikasi tanpa `ports:` maupun `expose:`.
`EXPOSE` image hanya metadata; misalnya `8080/tcp` tanpa panah host pada
`docker compose ps` bukan publikasi host. `expose:` bukan firewall. Jaringan
`uts-network` tetap bridge bersama, tidak menggunakan `internal: true` atau
segmentasi baru; penghapusan port tidak membatasi seluruh komunikasi antarkontainer.

## File yang berubah dan dampak kompatibilitas

- `docker-compose.yml`: menghapus empat publikasi, membatasi dua binding ke
  loopback, dan menyelaraskan fallback `APP_URL` ke `http://localhost`.
- `.env.example`: `APP_URL=http://localhost`, menghapus `BACKEND_PORT` yang tidak
  lagi dipakai Compose. `FRONTEND_PORT` tetap tersedia.
- `backend/.env.example`: menyelaraskan `APP_URL` ke alamat gateway web.
- `frontend/.env.example`: `VITE_API_BASE_URL=http://localhost/api` untuk klien
  development yang mengakses backend melalui Nginx. Build Compose tetap memakai
  `/api`; image Tahap 4 digunakan kembali tanpa rebuild.
- `docs/p12/ports.md`: keputusan, verifikasi, alternatif dan risiko seluruh service.

Pada `.env` lokal root/backend hanya `APP_URL` yang diubah, dan pada `.env` lokal
frontend hanya `VITE_API_BASE_URL`. Nilai credential tidak berubah dan file lokal
tersebut tidak masuk commit. `BACKEND_PORT=8000` lokal dibiarkan sebagai nilai tidak
terpakai; tidak lagi menghasilkan publikasi host.

Akses langsung ke `localhost:8000/api` diganti `http://localhost/api`.
Development frontend memerlukan gateway Compose berjalan; preflight dari origin
`http://localhost:5173` berhasil. Vite dev server/interaksi browser development
belum dijalankan; preflight saja tidak membuktikan seluruh alur browser development.
Jika port frontend diubah, sesuaikan `APP_URL` dan URL klien.

Alternatif yang dibahas: mempertahankan frontend untuk LAN, atau mempertahankan
backend/Prometheus pada loopback bagi debugger/UI langsung. Pilihan yang disetujui
adalah dua port loopback untuk praktikum dari laptop. Tidak ada bukti penolakan
alternatif yang dikarang; kebutuhan akses baru memerlukan peninjauan keputusan ini.

## Eksekusi dan verifikasi nyata

Prasyarat: Docker Desktop aktif; tujuh image tersedia lokal; environment lokal
valid dengan credential hasil rotasi. Backup offline Grafana/Prometheus dan backup
logis PostgreSQL dibuat privat sebelum penerapan. Semua named volume tetap sama:
`uts_db_data`, `uts_prometheus_data`, `uts_grafana_data`. Tidak ada penghapusan volume,
reset, migrasi, seed, perubahan ownership host, atau penambahan izin collector.

Command penerapan dan pemeriksaan aman dari root repo:

```bash
cd /Users/pizzparker/Documents/uts-pl-543220
docker compose config --quiet
docker compose up -d --no-build --pull never
docker compose ps
docker compose port frontend 8080
docker compose port grafana 3000
docker compose exec -T backend whoami
docker compose exec -T frontend whoami
```

| Pemeriksaan | Status dan hasil aktual |
| --- | --- |
| Konfigurasi dan startup | LULUS; ketujuh service berjalan, restart count 0 saat diperiksa. Healthcheck yang tersedia pada DB/backend/cAdvisor healthy; service lain diuji lewat endpoint. |
| Binding aktual | LULUS; hanya frontend `127.0.0.1:80` dan Grafana `127.0.0.1:3000`. Inspect ketujuh container memastikan lima service lain tidak memiliki binding host. |
| Koneksi port host | LULUS; 80/3000 dapat dihubungi, 8000/9090/8080/9100 tidak dapat dihubungi pada 127.0.0.1. |
| Regresi aplikasi | LULUS; 57 pemeriksaan runtime mencakup SPA, proxy, health DB/cache, login benar/salah, Sanctum, CRUD buku, pinjam/kembali, penolakan duplikat, logout/revokasi, izin tulis log/cache dan runtime non-root. |
| Data aplikasi | LULUS; fixture user/buku/pinjaman/token dibersihkan. Jumlah dan fingerprint row seluruh tabel selain cache/cache_locks sama sebelum/sesudah fixture. Sequence bertambah dan log verifikasi tersimpan; tidak mengklaim identitas byte volume. |
| Grafana | LULUS; login password hasil rotasi, autentikasi wajib, datasource internal healthy. UID/isi dashboard serta identitas pengguna lama sama dengan baseline backup; empat panel menghasilkan data. Hanya sesi uji Grafana dicabut setelah verifikasi, sesi lama dipertahankan. |
| Prometheus/exporter | LULUS untuk empat target scrape UP serta metrik container berlabel image dan CPU node tersedia. Node-exporter yang sebelumnya berhenti dengan exit code 2 kini berjalan tanpa perubahan collector. Penyebab exit lama tidak dinyatakan telah ditemukan. |
| Seluruh collector bernilai 1 | GAGAL pada pemeriksaan menyeluruh awal: 12 dari 46 bernilai 0. Probe diagnostik non-root terpisah dengan mount read-only, network none dan resource terbatas membuktikan seluruh 12 mengembalikan `collector returned no data`, tanpa error collector lain. Batas cakupan tetap dicatat; tidak menonaktifkan collector atau mengubah assertion awal agar tampak lulus. |
| CORS development | LULUS untuk preflight POST dari localhost:5173 melalui gateway; cakupan terbatas seperti dijelaskan di atas. |
| Unit test/build ulang | TIDAK BERLAKU untuk delta port/URL ini: tidak mengubah kode aplikasi/dependency atau image; regresi dijalankan pada image Tahap 4 yang sama. Bukti 25 test/127 assertion dan build yang lulus tersedia dari Tahap 4. |

## Risiko dan batas pemeriksaan yang dipertahankan

- cAdvisor tetap `privileged: true` dan dapat mengakses socket containerd serta
  `/sys`. Pilihan mempertahankan monitoring ini disetujui user. Mount socket `ro`
  tidak membuat panggilan API runtime read-only; kompromi collector dapat berdampak
  luas pada Docker/Linux VM. Menghapus port hanya mengurangi akses dari host/LAN.
- Node-exporter memiliki 34 collector sukses dan 12 tanpa data pada probe:
  `dmi`, `fibrechannel`, `hwmon`, `infiniband`, `mdadm`, `nvme`, `os`, `rapl`,
  `schedstat`, `tapestats`, `watchdog`, `zfs`. Bukan klaim seluruh metrik host lengkap.
  Keterbatasan sumber data VM/image dibiarkan tanpa menambah mount atau privilege.
  [Sumber v1.8.2](https://raw.githubusercontent.com/prometheus/node_exporter/v1.8.2/collector/collector.go)
  menunjukkan kondisi no-data juga menghasilkan nilai success 0.
- Metadata udev diskstats dan system UUID cAdvisor tidak tersedia pada pemeriksaan
  ini. Tidak menambahkan akses host hanya untuk menghilangkan peringatan tersebut.
- Panel RPS lama memakai `promhttp_metric_handler_requests_total`, yaitu request
  handler metrik, bukan instrumentasi request API Laravel. Konfigurasi panel
  dipertahankan; data panel tidak diklaim membuktikan throughput API aplikasi.
- Prometheus lifecycle endpoint masih aktif tanpa auth di jaringan bersama.
  Backend/DB/exporter tetap mempercayai peer pada bridge; belum ada segmentasi baru.
- Binding loopback membatasi publikasi Docker host; bukan bukti pengujian terhadap
  setiap konfigurasi firewall/routing LAN. HTTP lokal dan image monitoring lama
  masih perlu penilaian sesuai tahap berikutnya. Scan Trivy belum dijalankan pada
  Tahap 5; tidak mengklaim bebas CVE atau seluruh stack non-root.
- Penghapusan rahasia pada 12 PR refs/cache GitHub tetap OPEN, sesuai penundaan yang
  disetujui pada Tahap 2; penyelesaian Tahap 5 tidak menutup gap historis tersebut.

## Bukti laporan dan checkpoint

Screenshot 2A memakai snapshot Compose asli Tahap 1 yang telah disanitasi.
Screenshot 2B memakai cuplikan Compose akhir ketujuh service dengan hanya dua
`ports:` di loopback. Cuplikan adalah bukti, bukan file deployment mandiri.
Screenshot pendukung: tabel ini, `docker compose ps`, mapping port dan Grafana.
Jangan screenshot `.env`, konfigurasi terinterpolasi, credential, backup atau log mentah.
Tahap 6 belum dimulai; tunggu konfirmasi checkpoint pengguna.


## Pembaruan penyimpanan Tahap 7

Setelah persetujuan pengguna, image database/monitoring diperbarui ke digest
terverifikasi. Port dan alasan akses pada tabel di atas tetap sama. Alias volume
sekarang memakai salinan `uts_db_data_p12_v2`, `uts_prometheus_data_p12_v2`, dan
`uts_grafana_data_p12_v2`; tiga volume asal tetap tersedia untuk rollback. Shadow
internal tanpa port publik diuji sebelum cutover. Data PostgreSQL, dashboard/
permission Grafana dan marker histori Prometheus terpelihara; seluruh targetUP.
Snapshot/hasil uji Tahap5 di atas adalah catatan historis, bukan klaim volume akhir
masih bernama sama. Node-exporter1.13.1 kini49collector,34sukses/15NO_DATA yang
dibuktikan probe terisolasi; tidak mengubah collector untuk menghilangkan warning.
Rincian versi, migrasi, bukti dan risiko tersisa ada di [hasil Trivy](trivy-results.md).
