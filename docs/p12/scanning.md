# P12 Trivy — kebijakan dan verifikasi Tahap 6

Cakupan, kebijakan pelaporan dan pemasangan tool privat disetujui pengguna sebelum
penerapan. Tahap 6 membuat konfigurasi otomatis dan memvalidasinya. Target image di dokumen
ini telah disinkronkan setelah aktivasi Tahap 7; hasil scan nyata ada pada
[hasil Trivy lokal](trivy-results.md). Run GitHub Actions belum dijalankan.

## Cakupan yang disetujui

1. Filesystem repository: dependency dari manifest/lockfile, termasuk npm dev
   dependencies melalui `--include-dev-deps`. Salinan dependency lokal dan hasil
   build (`backend/vendor`, `frontend/node_modules`, `frontend/dist`,
   `backend/storage`, `.git`) dilewati untuk menyamakan cakupan dengan checkout CI
   bersih. Manifest/lockfile source tetap dipindai; tidak menambah pengecualian CVE.
   Help CLI menyatakan flag dev-deps mendukung npm/yarn/gradle; cakupan Composer
   dev dependencies harus dikonfirmasi dari inventaris hasil nyata pada Tahap 7.
2. Image backend/frontend dibangun dari Dockerfile serta context yang sama dengan
   Compose. Frontend menggunakan `VITE_API_BASE_URL=/api`. Build tidak membutuhkan
   `.env`, credential produksi, atau startup aplikasi/database.
3. Image database dan seluruh monitoring: db, prometheus, grafana, cadvisor,
   node-exporter. Digest matrix berasal dari image runtime yang diperiksa dan
   tersedia di registry, termasuk manifest Linux ARM64.

Total: satu scan filesystem dan tujuh image runtime. Node builder/Composer sebagai
image mandiri tidak termasuk scan image terpisah. Dependency source dan konten
image runtime tetap diperiksa, dengan keterbatasan deteksi package/binary Trivy.
Secret scanning dan misconfiguration scanning bukan cakupan workflow `vuln` ini.
Secret/history memiliki bukti terpisah; 12 PR refs/cache GitHub tetap OPEN sesuai
penundaan yang disetujui pada Tahap 2.

## Versi, trigger, permission dan kebijakan hasil

- Trivy `0.77.0`, rilis resmi v0.77.0 tanggal 1 Desember 2026.
- Checkout v7.0.1 dipin ke `3d3c42e5aac5ba805825da76410c181273ba90b1`.
- Setup Trivy v0.3.1 dipin ke `81e514348e19b6112ce2a7e3ecbafe19c1e1f567`,
  input version `v0.77.0`, cache false. Metadata release, SHA tag dan action manifest
  diperiksa sebelum penerapan.
- Trigger push pada seluruh branch, mingguan `0 2 * * 1` (Senin 09.00 WIB), dan
  workflow_dispatch tambahan. Schedule berjalan dari default branch setelah
  integrasi; belum diklaim aktif dari security branch lokal yang belum dipush.
- Permission hanya `contents: read`; checkout source tidak mempertahankan credential
  Git. Workflow tidak login registry, push image, deploy, atau menjalankan Compose.
- Runner `ubuntu-24.04-arm`; platform build/scan `linux/arm64` agar selaras dengan
  Docker lokal. Versi/flag/arsitektur yang sama tidak menjamin hasil identik:
  waktu database CVE dan konten image hasil rebuild dapat berbeda.
- Filter utama: `--scanners vuln --severity HIGH,CRITICAL --ignore-unfixed`.
  LOW/MEDIUM dan temuan tanpa tambalan tidak masuk hasil utama. Nol hasil filter
  bukan bukti bebas kerentanan; risiko yang tidak tampil harus dijelaskan Tahap 7.
- Pilihan yang disetujui: `--exit-code 0`, pelaporan temuan. Error tool/build/jq
  tetap menggagalkan job; shell strict dan tidak memakai continue-on-error.
  Alternatif gate exit-code 1 dibahas tetapi bukan konfigurasi yang dipilih.
- JSON mentah disimpan di runner.temp, tanpa upload artefak. Job Summary menyimpan
  target dan hitungan HIGH/CRITICAL; versi, ID image dan arsitektur ada di log.
  Laporan mentah lokal disimpan privat di luar repo dan diperiksa sebelum dibagikan.

## Tool lokal dan pemeriksaan integritas

Tool terpasang di folder privat luar repo, tanpa perubahan PATH global/dependency
aplikasi. Host Darwin ARM64 telah diperiksa. Arsip dan checksum resmi cocok dengan
SHA256 metadata release; hanya binary regular diekstrak ke direktori baru. Folder
serta binary memakai permission 0700; tool pengguna tidak ditimpa.

| Tool | Versi aktual | Binary |
| --- | --- | --- |
| Trivy | 0.77.0 | `/Users/pizzparker/Documents/p12-private-543220/tools/trivy-0.77.0/trivy` |
| actionlint | 1.7.12 | `/Users/pizzparker/Documents/p12-private-543220/tools/actionlint-1.7.12/actionlint` |

SHA256 arsip resmi yang diverifikasi:

- `trivy_0.77.0_macOS-ARM64.tar.gz`:
  `83a0ed9b360e31c07b9bdfed3dadea01136f83fbe3b7f6f57112b2aa033783c5`
- `actionlint_1.7.12_darwin_arm64.tar.gz`:
  `aba9ced2dee8d27fecca3dc7feb1a7f9a52caefa1eb46f3271ea66b6e0e6953f`

Prasyarat command berikut: tool privat telah terpasang. Command yang dijalankan:

```bash
cd /Users/pizzparker/Documents/uts-pl-543220
/Users/pizzparker/Documents/p12-private-543220/tools/trivy-0.77.0/trivy --version
/Users/pizzparker/Documents/p12-private-543220/tools/trivy-0.77.0/trivy fs --help
/Users/pizzparker/Documents/p12-private-543220/tools/trivy-0.77.0/trivy image --help
/Users/pizzparker/Documents/p12-private-543220/tools/actionlint-1.7.12/actionlint -version
/Users/pizzparker/Documents/p12-private-543220/tools/actionlint-1.7.12/actionlint .github/workflows/trivy.yml
git diff --check
```

Hasil: versi sesuai pin, semua flag workflow ditemukan di help CLI aktual,
actionlint exit code 0 dan diff check lulus. actionlint tidak menghasilkan output
saat lulus. ShellCheck tidak terpasang; tidak mengklaim analisis ShellCheck selesai.
Sintaks setiap blok run diperiksa terpisah dengan `bash -n`.

## Kesetaraan command lokal pada Tahap 7

Berikut kontrak command yang **belum dijalankan sebagai scan pada Tahap 6**.
Prasyarat Tahap 7: konfirmasi checkpoint, Docker Desktop aktif, image target aktual
terverifikasi, akses database CVE tersedia, dan direktori laporan privat baru.
Versi, flag, mode JSON dan platform sama dengan workflow. Ref aplikasi lokal
mengacu pada image yang diuji; CI membangun tag scan sendiri dan mencatat ID-nya.

```bash
cd /Users/pizzparker/Documents/uts-pl-543220
umask 077
trivy_bin=/Users/pizzparker/Documents/p12-private-543220/tools/trivy-0.77.0/trivy
report_dir=$(mktemp -d /private/tmp/p12-trivy.XXXXXXXX)
"$trivy_bin" fs --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed \
  --include-dev-deps --exit-code 0 --format json --no-progress \
  --skip-dirs .git --skip-dirs backend/vendor \
  --skip-dirs frontend/node_modules --skip-dirs frontend/dist \
  --skip-dirs backend/storage --output "$report_dir/dependencies.json" .
"$trivy_bin" image --image-src docker --platform linux/arm64 \
  --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed \
  --exit-code 0 --format json --no-progress \
  --output "$report_dir/backend.json" uts-pl-543220-backend
"$trivy_bin" image --image-src docker --platform linux/arm64 \
  --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed \
  --exit-code 0 --format json --no-progress \
  --output "$report_dir/frontend.json" uts-pl-543220-frontend
while IFS='|' read -r scan_service scan_image; do
  "$trivy_bin" image --image-src docker --platform linux/arm64 \
    --scanners vuln --severity HIGH,CRITICAL --ignore-unfixed \
    --exit-code 0 --format json --no-progress \
    --output "$report_dir/$scan_service.json" "$scan_image"
done <<'P12_IMAGES'
db|postgres:16.16-alpine3.24@sha256:ac201f17237b0d5ef84ca3c8e6a3cc4923d97d11b22a91806f202b2b567291d1
prometheus|prom/prometheus:v3.17.0@sha256:a6f2ddb4d32d78318cb4b13444db5bc15121785be19b74599ae1067a9a20761c
grafana|grafana/grafana:13.4.0@sha256:0dcf4655bb133fe9f477dadc16c89b28d3da234b4598221ea693c391ac0d68b2
cadvisor|ghcr.io/google/cadvisor:0.61.1@sha256:4929b70e82079d001d0028b85d6a4dd25ad4666b719455c9542b983489963916
node-exporter|prom/node-exporter:v1.13.1@sha256:7296504d4ada44b7d7ab4431e27e9f9900d8488f8d55842f4b12ae2704e16dfe
P12_IMAGES
```

Lima image pihak ketiga pada loop di atas menggunakan ref digest persis dari
matrix `.github/workflows/trivy.yml`, dengan file output terpisah per service. Tahap 7 memeriksa ulang ID/digest, waktu DB, exit code, isi report dan
keterbatasan sebelum membuat ringkasan untuk PDF. Jika image runtime berubah,
sinkronkan target matrix dan bukti; jangan menyatakan scan image lama berlaku.
Tidak mengklaim bit-identik antara dua build, atau hasil identik antarwaktu DB.

## Status historis verifikasi saat Tahap 6

| Pemeriksaan | Status |
| --- | --- |
| Metadata release, SHA action, registry digest/manifest ARM64 | LULUS |
| SHA256 arsip/checksum dan versi tool lokal | LULUS |
| YAML/trigger/permission/matrix/context serta arg Compose | LULUS |
| `actionlint .github/workflows/trivy.yml` | LULUS, exit 0 |
| `bash -n` setiap blok shell | LULUS |
| Ringkasan severity dengan fixture JSON dummy | LULUS: 2 HIGH, 1 CRITICAL; bukan temuan scan repo |
| Flag dengan `trivy fs --help` dan `trivy image --help` | LULUS |
| ShellCheck | BELUM DIJALANKAN; tool tidak tersedia |
| Vulnerability scan lokal | BELUM DIJALANKAN; khusus Tahap 7 |
| Run Actions/schedule default branch | BELUM DIVERIFIKASI; workflow lokal belum dipush/integrasi |

`.github/workflows/trivy.yml` menyediakan otomasi; `docs/p12/scanning.md`
mendokumentasikan keputusan, command, bukti dan batasannya. Keduanya satu perubahan
logis untuk atomic commit. Tidak ada perubahan pada workflow deployment P11b.
Menurut soal runner organisasi tidak berjalan; tidak membuat bukti run fiktif.

Screenshot tahap ini PENDUKUNG: trigger, versi/pin, severity, ignore-unfixed,
exit-code, target, commit dan lint. Bukti scan lokal WAJIB PDF baru dari Tahap 7.
Checkpoint Tahap 6 telah dikonfirmasi pengguna. Scan lokal, remediasi, migrasi
dan hasil akhir Tahap 7 dicatat pada [hasil Trivy lokal](trivy-results.md).

## Sumber resmi

- [Trivy v0.77.0](https://github.com/aquasecurity/trivy/releases/tag/v0.77.0)
- [Setup Trivy v0.3.1](https://github.com/aquasecurity/setup-trivy/releases/tag/v0.3.1)
- [Checkout v7.0.1](https://github.com/actions/checkout/releases/tag/v7.0.1)
- [actionlint v1.7.12](https://github.com/rhysd/actionlint/releases/tag/v1.7.12)
- [Trivy filesystem CLI](https://trivy.dev/docs/latest/references/configuration/cli/trivy_filesystem/)
- [Trivy image CLI](https://trivy.dev/docs/latest/references/configuration/cli/trivy_image/)
- [GitHub runner ARM64](https://docs.github.com/en/actions/reference/runners/github-hosted-runners)
