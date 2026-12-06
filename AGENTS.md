# Aturan Konfernu

Aturan ini berlaku untuk seluruh proyek.

## Versi aplikasi

- Setiap kali AI mengubah kode aplikasi, konfigurasi runtime, migrasi, atau aset yang memengaruhi aplikasi, perbarui `version.json` dalam perubahan yang sama.
- Naikkan `version` dari versi yang ada. Gunakan patch untuk perbaikan, minor untuk penambahan fitur, dan major untuk perubahan yang memutus kompatibilitas. Updater hanya menawarkan versi yang lebih tinggi dari versi terpasang.
- Isi `notes` dengan ringkasan perubahan untuk admin dalam bahasa Indonesia. Sesuaikan `min_php` jika persyaratan versi PHP berubah.
- Jika perubahan hanya menyentuh dokumentasi atau instruksi proyek, versi tidak perlu dinaikkan.
