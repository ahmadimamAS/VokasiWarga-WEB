# VokasiWarga

Web app Laravel 12 + Vue 3 + Inertia untuk demonstrasi pelatihan vokasi gratis dan penyaluran kerja UMKM di Desa Telukagung, Indramayu.

## Kebutuhan

- PHP 8.2 atau lebih baru dengan ekstensi `zip`, `pdo_mysql`, dan `mbstring`
- Composer
- Node.js dan npm
- Laragon dengan MySQL

## Menjalankan di Laragon

1. Jalankan Laragon dan pastikan **MySQL** aktif. Apache hanya diperlukan bila memakai VirtualHost; server Laravel juga dapat dijalankan melalui `artisan serve`.
2. Pertahankan folder proyek di lokasi saat ini dan buka terminal Laragon dari root proyek.
3. Untuk instalasi baru, buat database `vokasiwarga`. Untuk proyek dengan data yang sudah ada, pulihkan backup database terlebih dahulu; jangan membuat ulang atau mengosongkan database.
4. Pastikan `.env` memakai koneksi MySQL lokal:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=vokasiwarga
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. Siapkan akun admin di `.env` hanya sebelum menjalankan seeder pada instalasi baru:

   ```dotenv
   ADMIN_NAME="Administrator VokasiWarga"
   ADMIN_EMAIL=admin@vokasiwarga.test
   ADMIN_PASSWORD=ganti-dengan-password-kuat
   ```

   Gunakan password lokal yang kuat dan jangan mengirim file `.env` ke repository.

6. Perintah instalasi berikut hanya untuk instalasi baru:

   ```powershell
   composer install
   npm install
   php artisan key:generate
   php artisan migrate --seed
   npm run dev
   ```

   Untuk pemindahan lingkungan dengan database yang sudah ada, jangan menjalankan ulang `composer install`, `npm install`, `php artisan key:generate`, `php artisan migrate`, atau seeder. Di terminal kedua, jalankan `php artisan serve`, lalu buka `http://127.0.0.1:8000`. Alternatifnya, arahkan VirtualHost Apache Laragon ke folder `public`.

   Jika ekstensi ZIP PHP Laragon belum aktif, aktifkan `extension=zip` pada `php.ini` yang digunakan Composer, lalu mulai ulang terminal.

## Alur aplikasi

- Pengunjung dapat mendaftar sebagai pencari kerja atau Mitra UMKM menggunakan email dan/atau nomor HP serta password. Admin tidak dapat mendaftar secara publik; akun admin dibuat dari nilai `ADMIN_EMAIL` dan `ADMIN_PASSWORD` di `.env` ketika seeder dijalankan.
- Pencari kerja mempelajari materi artikel atau video pada kelas. Setiap materi perlu ditandai selesai sebelum kuis dibuka.
- Nilai kuis harus sama dengan atau lebih tinggi dari KKM kelas. Sertifikat dibuat setelah lulus; KKM awal 80 dan batas percobaan awal 3 (termasuk percobaan pertama). Admin dapat mengubah keduanya per kelas.
- Sertifikat dapat digunakan untuk mengirim lamaran ke lowongan UMKM yang sesuai. Pengiriman lamaran dicatat sekali untuk setiap lowongan.
- Mitra UMKM dapat membuat, mengubah, dan menutup lowongan milik usahanya sendiri pada `/partner`.
- Admin mengelola materi kelas dan berita desa/wilayah sekitar, mengubah KKM serta batas percobaan per kelas, dan memperbarui status lamaran pada `/admin`. Berita yang sudah diterbitkan tampil di halaman awal dan dashboard; tidak ada berita aktual yang dibuat otomatis.
- Data kelas dan lowongan yang disediakan seeder adalah data demonstrasi untuk area Telukagung, bukan klaim lowongan nyata.

## Pengujian

Jalankan `php artisan test` untuk tes fitur. Test menggunakan SQLite in-memory dari konfigurasi PHPUnit; aplikasi lokal memakai MySQL Laragon dari `.env`.
