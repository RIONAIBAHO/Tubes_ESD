# Bels Fashion Distro Kids — Prototype Sistem Informasi Manajemen & Penjualan

Laravel + SQLite/MySQL. Tampilan mengikuti desain Figma (ESD), alur mengikuti PRD Kelompok 4.

## Menjalankan
```bash
composer install
npm install
php artisan key:generate        # jika .env belum punya APP_KEY
php artisan migrate:fresh --seed
php artisan storage:link        # untuk unggah bukti transfer
npm run build                   # atau: composer run dev
php artisan serve
```
Akun demo (kata sandi `password`): `owner`, `kasir.medankota`, `kasir.setiabudi`, `kasir.marelan`.

## Foto produk
Letakkan gambar di `public/images/produk/` lalu isi kolom `produk.foto` dengan nama berkas. Tanpa foto, tampil inisial produk.

## Tes
`php artisan test`
