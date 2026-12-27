# Load Balancing Lab

Dashboard interaktif untuk membandingkan load balancing di level server dan level site/data center. Aplikasi dibuat dengan Laravel 12, Blade, Vite, dan MySQL.

## Jalankan dengan Docker

Persyaratan: Docker Desktop dengan Compose.

```bash
docker compose up --build
```

Buka http://localhost:8000. MySQL dipetakan ke host port `3307`; data database disimpan di volume Docker `mysql_data`.

Container app akan memasang dependency Composer, membuat app key, menjalankan migration, mengisi data contoh, lalu menjalankan server Laravel. Seed awal berisi tiga site (Jakarta, Surabaya, Singapore), masing-masing dengan dua node.

## Jalankan tanpa Docker

Perlu PHP 8.2+, Composer, Node.js, dan MySQL. Salin `.env.example` menjadi `.env`, sesuaikan koneksi database, lalu jalankan:

```bash
composer install
php artisan key:generate
npm install
npm run build
php artisan migrate --seed
php artisan serve
```

## Demo

- **Server level**: pilih node sehat dari node-node dalam cluster yang sama.
- **Site level**: pilih site sehat lalu node sehat dalam cluster site tersebut.
- Tombol toggle site/node mensimulasikan target gagal atau pulih.
- Request tunggal atau batch dicatat di MySQL dan tampil pada request trace.
- Bobot site/node dipakai untuk weighted random selection.

Status sehat di sini dikendalikan manual untuk demo. Aplikasi tidak mengirim health probe ke server sungguhan.
