# P12 Trivy — kebijakan dan verifikasi Tahap 6

Cakupan, kebijakan pelaporan dan pemasangan tool privat disetujui pengguna sebelum
penerapan. Tahap ini membuat konfigurasi otomatis dan memvalidasinya. Scan lokal
Tahap 7 dan run GitHub Actions **belum dijalankan**; tidak ada jumlah CVE yang
klaimnya didasarkan pada uji dummy atau keberhasilan lint.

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
db|postgres@sha256:721873c34ceb9f8d8fc265984940dc982404c105f19ad51be9fdc5970a6080ea
prometheus|prom/prometheus@sha256:f6639335d34a77d9d9db382b92eeb7fc00934be8eae81dbc03b31cfe90411a94
grafana|grafana/grafana@sha256:408afb9726de5122b00a2576763a8a57a3c86d5b0eff5305bc994ceb3eb96c3f
cadvisor|gcr.io/cadvisor/cadvisor@sha256:3cde6faf0791ebf7b41d6f8ae7145466fed712ea6f252c935294d2608b1af388
node-exporter|prom/node-exporter@sha256:4032c6d5bfd752342c3e631c2f1de93ba6b86c41db6b167b9a35372c139e7706
P12_IMAGES
```

Lima image pihak ketiga pada loop di atas menggunakan ref digest persis dari
matrix `.github/workflows/trivy.yml`, dengan file output terpisah per service. Tahap 7 memeriksa ulang ID/digest, waktu DB, exit code, isi report dan
keterbatasan sebelum membuat ringkasan untuk PDF. Jika image runtime berubah,
sinkronkan target matrix dan bukti; jangan menyatakan scan image lama berlaku.
Tidak mengklaim bit-identik antara dua build, atau hasil identik antarwaktu DB.

## Status verifikasi Tahap 6 dan checkpoint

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
Berhenti pada checkpoint Tahap 6; tunggu konfirmasi sebelum scan lokal.

## Sumber resmi

- [Trivy v0.77.0](https://github.com/aquasecurity/trivy/releases/tag/v0.77.0)
- [Setup Trivy v0.3.1](https://github.com/aquasecurity/setup-trivy/releases/tag/v0.3.1)
- [Checkout v7.0.1](https://github.com/actions/checkout/releases/tag/v7.0.1)
- [actionlint v1.7.12](https://github.com/rhysd/actionlint/releases/tag/v1.7.12)
- [Trivy filesystem CLI](https://trivy.dev/docs/latest/references/configuration/cli/trivy_filesystem/)
- [Trivy image CLI](https://trivy.dev/docs/latest/references/configuration/cli/trivy_image/)
- [GitHub runner ARM64](https://docs.github.com/en/actions/reference/runners/github-hosted-runners)
