# Pasang Konfernu

1. Siapkan PHP 7.4 atau lebih baru dengan ekstensi `mysqli`, `openssl`, dan `mbstring`. Siapkan satu database MySQL atau MariaDB kosong. Akun database perlu izin membaca, menulis, dan mengubah skema.
2. Beri proses PHP izin menulis ke `application/config/` selama instalasi. Jalankan aplikasi lewat HTTPS saat mengisi kredensial pada server.
3. Buka `/installer.php` saat server hanya dapat diakses oleh pihak yang memasang aplikasi. Isi koneksi database dan akun admin pertama, lalu klik **Pasang Konfernu**.
4. Setelah berhasil, masuk melalui `/login`.

Installer menjalankan migrasi bawaan dan menyimpan koneksi serta kunci aplikasi di `application/config/installation.php`. Simpan salinan konfigurasi ini bersama cadangan privat. Pastikan server web melarang akses langsung ke direktori `application/` dan menjalankan berkas PHP melalui interpreter. Installer menutup akses setelah konfigurasi terbentuk. Instalasi yang gagal setelah migrasi mulai dapat meninggalkan tabel karena MySQL dan MariaDB melakukan commit otomatis untuk perubahan skema. Gunakan database kosong baru untuk mencoba lagi.

## Penghapusan berkas saat pembaruan

Updater mencatat daftar dan hash berkas setelah pemasangan berhasil. Pada pemasangan berikutnya, file yang tercatat dapat dihapus bila hilang dari paket baru, isinya masih sama dengan yang dipasang updater, dan Git memastikan file tidak diabaikan oleh aturan `.gitignore` instalasi maupun paket baru. Jika pemeriksaan Git tidak dapat dijalankan, pemasangan tetap berlanjut tanpa penghapusan berkas lama.
