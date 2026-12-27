# Load Balancing Lab

Dashboard interaktif untuk membandingkan load balancing di level server (node dalam satu cluster) dan level site (failover antar data center). Dibuat dengan Laravel 12, Blade, Vite, Tailwind CSS 4, dan MySQL.

## Fitur

- **Server level**: memilih node sehat berbobot pada satu *local cluster* yang bisa dipilih dari dropdown.
- **Site level**: memilih site sehat berbobot, lalu node sehat di dalam site tersebut.
- **Toggle kesehatan** site/node untuk mensimulasikan kegagalan dan pemulihan.
- **Bobot (`weight`) > 0** digunakan untuk *weighted random selection*; site/node dengan bobot 0 atau tidak sehat tidak pernah dipilih.
- **Request trace** dicatat di database, dengan ringkasan total request berhasil/gagal dan tombol bersihkan trace.
- **Auto-refresh** setiap 15 detik saat tab aktif.
- Status sistem (ready / degraded / unavailable) mengikuti kondisi target secara langsung.

> Status sehat di sini dikendalikan manual untuk demo. Aplikasi tidak mengirim health probe ke server sungguhan.

## Jalankan dengan Docker

Persyaratan: Docker Desktop dengan Compose.

```bash
docker compose up --build
```

Buka http://localhost:8000. MySQL dipetakan ke host port `3307` (bisa diubah lewat `MYSQL_HOST_PORT`). Data disimpan di volume `mysql_data`; dependency PHP dan asset frontend berada di volume `vendor` dan `public_build` sehingga bind mount host tidak menimpa hasil build image.

Saat container pertama kali jalan, entrypoint membuat `.env` dari `.env.example` jika belum ada, menghasilkan `APP_KEY` hanya jika belum ada, lalu menjalankan `migrate --seed --force` (idempoten). Seed awal: tiga site (Jakarta, Surabaya, Singapore), masing-masing dua node.

Variabel lingkungan yang bisa dioverride di `.env` host sebelum `docker compose up`:

| Variabel | Default | Keterangan |
| --- | --- | --- |
| `APP_PORT` | `8000` | Port host untuk aplikasi |
| `MYSQL_HOST_PORT` | `3307` | Port host untuk MySQL |
| `DB_DATABASE` | `load_balancing_lab` | Nama database aplikasi |
| `DB_TEST_DATABASE` | `load_balancing_lab_test` | Nama database khusus tes (dibuat otomatis saat init MySQL) |
| `DB_USERNAME` / `DB_PASSWORD` | `laravel` / `laravel` | Kredensial aplikasi & MySQL |
| `MYSQL_ROOT_PASSWORD` | `root` | Password root MySQL |

## Jalankan tanpa Docker (lokal / XAMPP)

Perlu PHP 8.2+ (ekstensi `pdo_mysql`, `intl`, `zip`), Composer, Node.js 20+, dan MySQL.

```bash
# Buat database aplikasi & database tes sekali saja
mysql -u root -e "CREATE DATABASE IF NOT EXISTS load_balancing_lab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE DATABASE IF NOT EXISTS load_balancing_lab_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

cp .env.example .env   # sesuaikan DB_HOST/DB_USERNAME/DB_PASSWORD
composer install
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

Buka http://localhost:8000. Untuk mengekspos dashboard lewat internet (mis. ngrok/Cloudflare Tunnel), arahkan tunnel ke `http://localhost:8000`.

## API

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| `GET` | `/api/dashboard?limit=12` | Sites + nodes, `limit` event terakhir (1–100), dan `summary` (`routed`, `unavailable`, `total`) |
| `POST` | `/api/simulate` | Body: `mode` (`server`/`site`), `count` (1–100, default 1), `site_id` opsional untuk mode `server` |
| `PATCH` | `/api/targets/{site\|node}/{id}/health` | Body: `is_healthy` (boolean) |
| `DELETE` | `/api/events` | Menghapus seluruh request trace (topologi tetap ada) |
| `GET` | `/up` | Health check aplikasi |

## Tes & formatting

```bash
php artisan test
./vendor/bin/pint --test
npm run build
```

Tes memakai **MySQL** pada database terpisah (`DB_TEST_DATABASE`, default `load_balancing_lab_test`) dengan host/kredensial yang diwarisi dari `.env`. `RefreshDatabase` menjalankan `migrate:fresh` hanya pada database tes, sehingga data dashboard di `DB_DATABASE` tidak tersentuh. Pastikan database tes sudah dibuat (lokal: perintah `CREATE DATABASE` di atas; Docker: dibuat otomatis oleh `docker/mysql-init/01-test-database.sh` saat volume MySQL pertama kali diinisialisasi).

## Struktur utama

- `app/Services/LoadBalancer.php` — pemilihan berbobot dan query target sehat
- `app/Http/Controllers/Api/` — endpoint dashboard, simulasi, health toggle, hapus trace
- `resources/js/app.js`, `resources/css/app.css`, `resources/views/dashboard.blade.php` — UI dashboard
- `docker/entrypoint.sh`, `Dockerfile`, `docker-compose.yml` — setup container
- `tests/` — unit & feature test
