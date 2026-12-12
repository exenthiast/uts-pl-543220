# Hasil Trivy lokal dan remediasi — P12 Tahap 7

Sumber aplikasi: commit `e63eff1fb48978d6b35f468c720ca82c521b19e8`. Dockerfile/lockfile aplikasi tidak berubah
selama aktivasi B. Scan final dilakukan pada worktree konfigurasi B yang kemudian
dicommit bersama dokumen ini; imageID/digest di bawah cocok dengan container aktif
serta matrix workflow. Penambahan dokumentasi setelah scan tidak mengubah lockfile,
Dockerfile atau konten image yang dipindai. Hash commit aktivasi tersedia pada
riwayat Git dan bukti privat; tidak menebak hash sebelum commit dibuat.

Waktu scan utama: **12 December 2026 16:23:45–16:23:47 WIB**.
Scanner **Trivy 0.77.0**, image **linux/arm64**. Vulnerability DB v2,
UpdatedAt `2026-12-12T07:06:32.40115293Z`, DownloadedAt `2026-12-12T08:03:33.42879Z`.
DB snapshot yang sama digunakan untuk baseline, kandidat, hasil akhir dan pembanding;
SHA256 `d6256f916257791d0ab43660d7709fbb7247105f1088acde36639515af2f4cca`.

## Kebijakan, command dan interpretasi

Flag utama: `--scanners vuln --severity HIGH,CRITICAL --ignore-unfixed
--exit-code 0 --format json --no-progress`. Image menambah
`--image-src docker --platform linux/arm64`. Filesystem menambah
`--include-dev-deps` dan skip-dirs yang persis sama dengan workflow.

Prasyarat: binary Trivy privat tersedia, Docker Desktop aktif, image yang disebut
matrix/ID di bawah tersedia, environment Docker mengarah desktop-linux. Command
lengkap yang dapat direproduksi berada di [kebijakan scan](scanning.md).
Cache/output lokal privat berbeda dari runner; kebijakan deteksi sama. Tidak
menyamakan dua hasil CI/lokal bila konten rebuild atau waktu DB berbeda.

Severity dan fixed version berasal dari database vendor yang digunakan Trivy.
Hitungan adalah entri temuan per package/binary/target, sehingga satu CVE dapat
berulang. Fixed version komponen bukan otomatis tag image siap pakai; Go yang
tertanam di binary harus diperbarui lewat rebuild binary/image. Exit0 adalah
kebijakan pelaporan temuan, bukan tanda bebas kerentanan. Error scan/report gagal
tidak ditafsirkan sebagai nol; seluruh delapan report final valid dan exit0.

## Hasil utama sebelum dan sesudah

| Target | Baseline HIGH | Baseline CRITICAL | Akhir HIGH | Akhir CRITICAL |
| --- | ---: | ---: | ---: | ---: |
| dependencies | 3 | 0 | 0 | 0 |
| backend | 15 | 0 | 0 | 0 |
| frontend | 3 | 0 | 0 | 0 |
| db | 61 | 1 | 28 | 1 |
| prometheus | 112 | 6 | 0 | 0 |
| grafana | 138 | 9 | 9 | 0 |
| cadvisor | 68 | 5 | 18 | 0 |
| node-exporter | 50 | 1 | 0 | 0 |
| **Total** | **450** | **22** | **55** | **1** |

Scan pembanding tanpa ignore-unfixed, tetap HIGH/CRITICAL dan snapshot DB sama,
memberikan **56 HIGH/1 CRITICAL**. Tambahan1HIGH berada pada go-jose/v3 dalam
FrankenPHP tanpa fixed version. Filter utama tidak memuat LOW/MEDIUM dan temuan
unfixed; hasil0 pada sebuah target tidak berarti seluruh risiko hilang.

Coverage repository dikenali: Composer112 paket (79 production +33 dev), npm87
paket selain root project. Image backend/frontend serta kelima image lain memiliki
inventaris OS/library yang dikenali; tidak menghitung0 dari target/report kosong.

## Target dan identitas image aktual

| Service | ImageID yang diverifikasi | Ref/versi |
| --- | --- | --- |
| backend | `sha256:a6d8afa38fd88c7339468b37bcd9ee08094dbd52bdcfd2c90f4d404a65838ebc` | `uts-pl-543220-backend` |
| frontend | `sha256:bc3ae1014be82249e71d2fffe74e3911de5462888d9b8a0a0862235b053a1d7a` | `uts-pl-543220-frontend` |
| db | `sha256:ac201f17237b0d5ef84ca3c8e6a3cc4923d97d11b22a91806f202b2b567291d1` | `postgres:16.16-alpine3.24@sha256:ac201f17237b0d5ef84ca3c8e6a3cc4923d97d11b22a91806f202b2b567291d1` |
| prometheus | `sha256:a6f2ddb4d32d78318cb4b13444db5bc15121785be19b74599ae1067a9a20761c` | `prom/prometheus:v3.17.0@sha256:a6f2ddb4d32d78318cb4b13444db5bc15121785be19b74599ae1067a9a20761c` |
| grafana | `sha256:0dcf4655bb133fe9f477dadc16c89b28d3da234b4598221ea693c391ac0d68b2` | `grafana/grafana:13.4.0@sha256:0dcf4655bb133fe9f477dadc16c89b28d3da234b4598221ea693c391ac0d68b2` |
| cadvisor | `sha256:4929b70e82079d001d0028b85d6a4dd25ad4666b719455c9542b983489963916` | `ghcr.io/google/cadvisor:0.61.1@sha256:4929b70e82079d001d0028b85d6a4dd25ad4666b719455c9542b983489963916` |
| node-exporter | `sha256:7296504d4ada44b7d7ab4431e27e9f9900d8488f8d55842f4b12ae2704e16dfe` | `prom/node-exporter:v1.13.1@sha256:7296504d4ada44b7d7ab4431e27e9f9900d8488f8d55842f4b12ae2704e16dfe` |

Repo target `.` pada branch security/p12-hardening. Image aplikasi berasal dari
build ulang patchA; database16.16-alpine3.24, Prometheus 3.17.0, Grafana 13.4.0,
cAdvisor0.61.1(GHCR), dan node-exporter1.13.1 memakai digest yang diverifikasi.

## Perbaikan dan verifikasi yang benar-benar dijalankan

- Laravel 13.37→13.46.0 beserta13 entri dependency backend; follow-redirects
  1.16.1→1.16.3. Draft13.44.1 awal ditolak oleh policy Composer karena advisory
  MEDIUM tambahan; policy tidak dinonaktifkan. Resolusi versi13.46 lulus.
- Paket OS aplikasi cabangAlpine 3.24 dipatch saat build: BusyBox 1.37.0-r32,
  libxml2 2.13.9-r5, sqlite-libs3.54.1-r0 sesuai komponen image. Base image tetap
  terkunci; USER root frontend hanya untuk build, runtime kembali nginx.
- Test A pada hostPHP 8.5.10 **25 test/127 assertion lulus**, frontend/backend build
  lulus; runtimeimage memakaiPHP 8.4.28. Setelah
  upgrade DB/monitoring, **57 pemeriksaan runtime aplikasi lulus** pada image
  yang sama dan PostgreSQL baru: login, otorisasi/token, CRUD, pinjam/kembali,
  penolakan duplikat, logout, proxy, log/cache, izin tulis dan non-root.
- Shadow **31** dan verifikasi live **30** pemeriksaan lulus.
  Jumlah/fingerprint seluruh row tabel PostgreSQL public selain cache/cache_locks
  sama dengan baseline setelah fixture dibersihkan. Sequence/log/cache dapat
  berubah oleh pengujian; tidak mengklaim identitas byte seluruh database.
- UID/title/panel/query/datasource dan permission dashboard, user/admin, serta
  datasource Grafana sama secara semantik dengan baseline. Login credential lama
  berfungsi; sesi uji dicabut. Schema/metadata SQL berubah sesuai migrasi13;
  tidak mengklaim fileSQLite atau seluruh JSON schema bit-identik.
- Query historis `up` pada satu titik sebelum maintenance menghasilkan label/nilai
  yang sama setelah migrasi Prometheus. Ini bukti marker histori, bukan audit
  setiap sample atau jaminan retensi tanpa batas. Ada jeda maintenance dan periode
  sampel shadow yang benar-benar berjalan; tidak membuat metrik/bukti fiktif.
- Empat target mendapat scrape baru berstatusUP, cAdvisor menghasilkan metrik
  container berlabelimage, node-exporter menghasilkanCPU, datasource sehat dan
  empat panel memiliki data. Ini verifikasiAPI/query; UI visual belum diaudit.
- App PID1 backendUID82/frontend101, capabilities0 dan NoNewPrivs1. ProsesDBUID70,
  Prometheus/node65534, Grafana472; cAdvisor tetaproot/privileged. Tidak menyatakan
  seluruh stack non-root.
- Hanya127.0.0.1:80 dan127.0.0.1:3000 dipublikasikan. Semua binding lain tetap
  internal; EXPOSE image bukan port host. Credential, aturanignore dan fitur
  aplikasi tidak diubah saat aktivasi B.

## Penyimpanan, rollback dan kejadian eksekusi

| Alias | Volume aktif | Volume asal untuk rollback |
| --- | --- | --- |
| db_data | uts_db_data_p12_v2 | uts_db_data |
| prometheus_data | uts_prometheus_data_p12_v2 | uts_prometheus_data |
| grafana_data | uts_grafana_data_p12_v2 | uts_grafana_data |

Pengguna menyetujui image/digest, salinan volume sebagai penyimpanan akhir,
maintenance, dan rencana rollback sebelum penerapan. Backup logisPostgreSQL dan
backup offline ketiga volume tersimpan privat. Salinan sebelum startup cocok
isi/ownership/mode dengan sumber. Uji pada network internal tanpa port publik
lulus sebelum cutover; volume asal dipertahankan, bukan dihapus/ditimpa/reseed.

Percobaan transfer pertama GAGAL karena stdin Docker belum diteruskan ke tar.
Fallback memulihkan stackasal dan ketujuh service diverifikasi berjalan; volume
salinan pertama terbukti kosong. Perbaikan --interactive diterapkan, baseline
baru diambil dan percobaan kedua lulus. Ini bukan klaim uji rollback setelah
migrasi data gagal; rollback awal dipicu sebelum ada migrasi pada volume asal.
Shadow dihentikan tanpa -v sebelum volume salinan dipakai stack utama.

## Temuan yang tetap OPEN dan alasan

- **PostgreSQL28 HIGH/1 CRITICAL**: Go1.24.6 dalam helpergosu menyumbang25 HIGH dan
  CRITICAL `CVE-2025-68121`;3 HIGH lain terkait paketOS. Fixed version Go untuk
  critical:1.24.13/1.25.7/1.26.0-rc.3. Advisory mensyaratkan situasi TLS session
  resumption dan perubahan konfigurasiCA. ProsesDB utama adalahpostgres, bukan
  daemonGo; pemanggilan fungsiTLS rentan olehhelper belum dibuktikan. Temuan tetap
  dilaporkan, tidak diberi allowlist/false-positive tanpa bukti reachability.
  [Advisory Go](https://pkg.go.dev/vuln/GO-2026-4337).
- **Grafana9 HIGH**:7 entri paketOS dan2 dependency binary bundledTempo masih ada
  pada image resmi13.4.0 yang dipilih. **cAdvisor18 HIGH**:7 paketOS dan11 dependency
  binary. Latest kandidat yang diverifikasi tidak otomatis bebas CVE.
- Sisa image resmi tersebut telah diperlihatkan saat persetujuan aktivasi. Tidak
  mengarang penolakan user terhadap rebuild custom. Rebuild helper/image pihak
  ketiga belum dikerjakan karena memerlukan penilaian provenance/init/kompatibilitas
  tambahan. Tindak lanjut: pantau rebuild upstream dengan komponen patched,
  evaluasi derived image terpisah bila diperlukan, uji salinan data dan scan ulang.
  Temuan55/1 tetap OPEN; tidak disebut remediasi seluruh CVE selesai.
- Pembanding backend masih1 HIGH unfixed go-jose/v3. JalurJWK berbahaya pada aplikasi
  belum dibuktikan; tetap dicatat dan menunggu patch/rebuild upstream yang sesuai.
- Node-exporter49 collector:34 sukses,15 mengembalikanNO_DATA pada probe read-only
  terisolasi, tanpa errorcollector lain. Tidak menonaktifkan collector. Sumber
  hardware/OS/kernel tidak lengkap di LinuxVM/image; bukan seluruh metrik macOS.
- cAdvisor tetaproot/privileged dengan socketcontainerd dan/sys sesuai keputusan
  monitoring. Mountro bukan pembatas operasiAPI socket. Bridge bersama masih
  mempercayai peer; loopback tidak menghilangkan seluruh jalur serangan internal.
- Scan image tidak mencakup data/plugin yang hanya berada di volume runtime.
  Scanner vuln tidak menggantikan secret/misconfig audit.12 PR refs/cacheGitHub
  historis tetapOPEN sesuai penundaan Tahap 2. Actions belum dijalankan, schedule
  defaultbranch belum diverifikasi sebelum integrasi Tahap 9.

## Bukti dan checkpoint Tahap 7

ReportJSON/log/backup mentah privat di luarGit; dokumen ini ringkasan tersanitasi
untuk Bukti3 PDF. Screenshot ringkasan harus menampilkan waktu, versi, flag,
8target/count dan risiko55HIGH/1 CRITICAL serta1 HIGH unfixed terpisah. Bukti
pendukung: before/after, ID/digest, uji regresi dan commitA/B. Stop pada checkpoint;
Tahap 8 belum dimulai dan audit satuhalaman/PDF belum dibuat pada tahapini.
