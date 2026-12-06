# Pasang Konfernu

1. Siapkan PHP 7.4 atau lebih baru dengan ekstensi `mysqli`, `openssl`, dan `mbstring`. Siapkan satu database MySQL atau MariaDB kosong. Akun database perlu izin membaca, menulis, dan mengubah skema.
2. Beri proses PHP izin menulis ke `application/config/` selama instalasi. Jalankan aplikasi lewat HTTPS saat mengisi kredensial pada server.
3. Buka `/installer.php` saat server hanya dapat diakses oleh pihak yang memasang aplikasi. Isi koneksi database dan akun admin pertama, lalu klik **Pasang Konfernu**.
4. Setelah berhasil, masuk melalui `/login`.

Installer menjalankan migrasi bawaan dan menyimpan koneksi serta kunci aplikasi di `application/config/installation.php`. Simpan salinan konfigurasi ini bersama cadangan privat. Pastikan server web melarang akses langsung ke direktori `application/` dan menjalankan berkas PHP melalui interpreter. Installer menutup akses setelah konfigurasi terbentuk. Instalasi yang gagal setelah migrasi mulai dapat meninggalkan tabel karena MySQL dan MariaDB melakukan commit otomatis untuk perubahan skema. Gunakan database kosong baru untuk mencoba lagi.

## Build Tailwind saat mengembangkan aplikasi

Deploy file `assets/css/app.min.css` bersama aplikasi. Build ini menggabungkan utilitas Tailwind dengan aturan kustom dari `assets/css/app.css`. Setelah mengubah kelas Tailwind di view atau JavaScript, atau mengubah aturan kustom di `app.css`, jalankan `npm ci` dan `npm run build:css` di mesin pengembangan. Sertakan hasil build dalam commit yang sama dengan perubahan sumber agar ikut terbawa oleh updater. Gunakan `npm run watch:css` saat mengerjakan tampilan.

Apache melindungi `node_modules/`, `package.json`, `package-lock.json`, dan `assets/css/tailwind.input.css` melalui `.htaccess`. Pada Nginx, terapkan pemblokiran yang sama melalui konfigurasi situs.

## Login dengan passkey

Gunakan HTTPS pada deployment dan set `KONFERNU_BASE_URL` ke URL publik aplikasi, termasuk subdirektori bila digunakan. Untuk pengembangan lokal, buka aplikasi melalui `localhost`. Admin dan operator dapat menambahkan passkey dari menu **Passkey** setelah masuk dengan kata sandi. Passkey terikat ke domain pendaftarannya. Setelah kata sandi akun diganti, daftar ulang passkey sebelum menggunakannya untuk masuk.

## Penyimpanan unggahan

Unggahan baru disimpan di `files/` secara bawaan. Beri proses PHP izin menulis ke folder ini dan sertakan folder tersebut bersama database ketika membuat cadangan. Apache memblokir akses langsung melalui `.htaccess`. Untuk Nginx, tambahkan `location ^~ /files/ { deny all; }` di blok situs dan sesuaikan awalan URL jika aplikasi dipasang di subdirektori. Untuk pengembangan lokal, gunakan `php7.4 -S localhost:8000 router.php`.

Jika `KONFERNU_PRIVATE_STORAGE` diatur, aplikasi memakai folder yang dikonfigurasi. Pada instalasi tanpa pengaturan tersebut, dokumen lama masih bisa dibaca dari folder `konfernu-private-storage` di sebelah proyek.

## Penghapusan berkas saat pembaruan

Updater mencatat daftar dan hash berkas setelah pemasangan berhasil. Pada pemasangan berikutnya, file yang tercatat dapat dihapus bila hilang dari paket baru, isinya masih sama dengan yang dipasang updater, dan Git memastikan file tidak diabaikan oleh aturan `.gitignore` instalasi maupun paket baru. Jika pemeriksaan Git tidak dapat dijalankan, pemasangan tetap berlanjut tanpa penghapusan berkas lama.
