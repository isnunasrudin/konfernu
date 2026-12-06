# Rencana Sistem Presensi Konferensi Cabang PCNU Trenggalek

## Hasil yang dituju

Panitia dapat mendaftarkan peserta dan tamu undangan, mengatur siapa yang berhak hadir pada setiap kegiatan, serta mencatat presensi dari perangkat pemindai. Saat presensi berhasil di Monitor 1, TV yang terhubung menampilkan animasi sambutan. Panitia dapat memverifikasi pengganti peserta melalui surat mandat dan Surat Keputusan, serta melihat rekap hadir langsung, hadir melalui mandat, dan belum hadir. Admin juga dapat memperbarui aplikasi, menjalankan migrasi, mengelola pengaturan, dan menulis tautan halaman publik ke kartu NFC.

## Dasar teknis dan asumsi

- Lanjutkan dari CodeIgniter 3.1.13 di repositori ini. Saat ini rute bawaan hanya membuka halaman sambutan. Tempatkan fitur di `application/`, gunakan MySQL atau MariaDB dengan InnoDB melalui driver `mysqli`, dan buat perubahan skema melalui migrasi.
- Gunakan view PHP, **Tailwind CSS Play CDN**, **Font Awesome Free melalui CDN** dengan versi aset tetap, serta JavaScript biasa untuk pemindaian dan TV. Layar dirancang dalam bahasa Indonesia. Tailwind mendokumentasikan Play CDN untuk pengembangan. Untuk tetap mengikuti permintaan CDN, sediakan CSS lokal minimal agar pemindaian serta tampilan TV tetap terbaca saat CDN gagal. [Dokumentasi Tailwind Play CDN](https://tailwindcss.com/docs/installation/play-cdn)
- Asumsikan satu konferensi dengan satu server presensi yang bisa diakses Monitor 1. TV berfungsi sebagai layar kedua dari komputer Monitor 1. Simpan waktu di basis data dalam UTC, lalu tampilkan dalam WIB (`Asia/Jakarta`).
- NFC reader mengirim UID numerik sebagai input keyboard. Untuk QR, rencana ini memakai scanner yang juga mengirim teks sebagai input keyboard. Kedua perangkat diasumsikan mengirim Enter dan form menyediakan tombol kirim jika perangkat tidak mengirim sufiks itu.
- Pembuatan gambar QR dilakukan di browser dengan pustaka QRCode.js dari CDN. Server menerbitkan token acak dan hanya menyimpan hash token. Pemindai QR mengirim prefiks `KNU-GUEST-` dan token sebagai teks.
- Check In, Komisi A, Komisi B, dan Komisi C merupakan kegiatan awal. Setiap kegiatan memiliki daftar kepesertaan dan status buka/tutup sendiri. Check In diperlakukan seperti kegiatan lain. Setiap orang mendapat satu catatan hadir per kegiatan.
- Hak akses awal terdiri dari admin untuk kelola data dan rekap, operator untuk memindai di pos yang ditetapkan, serta halaman display baca saja dalam sesi browser operator.

## Data dan aturan

| Entitas | Isi dan aturan |
| --- | --- |
| Partisipan | Nama wajib untuk semua. Peserta memiliki Jabatan dan Delegasi. Tamu undangan memiliki Alamat. Nama boleh sama. Identitas internal menggunakan ID sistem. |
| Kelompok | Kelompok bawaan Peserta dan Tamu Undangan. Admin dapat membuat kelompok tambahan seperti Delegasi Wilayah atau Panitia. Setiap partisipan memilih satu kelompok sebagai klasifikasi. Konfigurasi kelompok menentukan kolom profil serta metode NFC atau QR. |
| Kredensial | NFC untuk peserta dan QR untuk tamu. Satu kredensial aktif per orang. UID NFC unik, disimpan sebagai string, dan angka nol di awal dipertahankan. QR berisi token acak tanpa data pribadi. Simpan hash token, terbitkan ulang dengan token baru, dan langsung cabut token lama. |
| Halaman publik kartu | Token URL acak per kredensial NFC, status publikasi, serta catatan penulisan NDEF terakhir. |
| Kegiatan | Nama, status buka/tutup, dan opsi jadwal sebagai informasi. Admin dapat menambah kegiatan kustom dan menentukan kapan pemindaian dibuka. |
| Kepesertaan kegiatan | Daftar individu per kegiatan dengan pasangan kegiatan dan partisipan yang unik. Admin bisa memasukkan orang satu per satu atau menyalin anggota kelompok secara massal setelah melihat pratinjau. Perubahan anggota kelompok diterapkan lewat penambahan massal ulang. Entri yang sudah memiliki presensi tetap tersedia untuk rekap. |
| Pos pemindaian | Nama pos, kegiatan yang sedang dilayani, dan kanal display lokal khusus pos. Pos awal bernama Monitor 1. |
| Presensi | Kegiatan, partisipan, waktu hadir, metode NFC/QR, pos, dan operator. Untuk presensi mandat, simpan juga ID mandat, nama orang yang hadir dan referensi versi SK yang diverifikasi. Gunakan batas unik di basis data untuk pasangan kegiatan dan partisipan. |
| Delegasi | Data master dengan nama dan relasi ke peserta. Admin dapat membuka peserta dan riwayat SK dari halaman delegasi. |
| Surat Keputusan | Berkas dasar keabsahan MWC NU atau Ranting NU yang dikelola melalui halaman Delegasi. Versi sebelumnya tersimpan untuk riwayat verifikasi. |
| Surat mandat | Peserta yang diwakili, nama dan jabatan penerima mandat, nomor dan tanggal surat, berkas, kegiatan yang dicakup, versi SK yang diperiksa, status dan catatan verifikasi, serta admin dan waktu verifikasi. |

Data yang sudah digunakan dalam riwayat dapat dinonaktifkan. Rekap tetap dapat dibuka berdasarkan kegiatan, status hadir, dan kelompok.

## Alur panitia dan operator

1. Admin mengisi data peserta atau tamu. Untuk peserta, admin membuka formulir pendaftaran kartu, memilih peserta, lalu menempelkan kartu untuk mengikat UID. Sistem menolak UID yang sudah aktif pada orang lain. Admin dapat mengganti kartu dengan mencabut kartu sebelumnya dalam transaksi yang sama.
2. Untuk tamu, admin menerbitkan QR dan langsung dapat mencetak atau mengunduhnya. Jika penerbitan terganggu atau QR hilang, admin dapat menerbitkan QR baru. QR sebelumnya otomatis tidak berlaku.
3. Admin membuat kegiatan, mengisi daftar kepesertaan, lalu membuka kegiatan. Operator memilih kegiatan untuk posnya dan layar pemindaian menampilkan nama kegiatan dengan jelas sebelum input diaktifkan.
4. Operator memindai NFC atau QR melalui satu kolom. NFC dibaca sebagai digit dan QR memakai awalan tetap untuk membedakan format. Akhiri pembacaan saat Enter diterima, hapus input setelah diproses, dan kembalikan fokus ke kolom. Tampilkan status pengiriman saat server masih memproses.
5. Server memeriksa hak operator, kecocokan pos dan kegiatan, status kegiatan, kredensial aktif, dan kepesertaan. Simpan presensi dalam transaksi. Setelah commit berhasil, kembalikan ID presensi dan informasi sambutan ke Monitor 1 untuk diteruskan ke display. Bila dua pemindaian sah masuk bersamaan untuk orang dan kegiatan yang sama, batas unik memastikan satu catatan. Pemindaian ulang menampilkan waktu hadir sebelumnya.
6. Operator melihat status yang jelas untuk presensi berhasil, sudah hadir, kode tidak dikenal atau dicabut, partisipan belum terdaftar di kegiatan, kegiatan ditutup, dan koneksi terputus. Status berhasil muncul setelah server mengonfirmasi transaksi. Setelah gangguan koneksi, operator dapat memindai ulang dengan aman.

## Verifikasi mandat dan Surat Keputusan

1. Admin menambahkan delegasi dan mengunggah SK pada halaman delegasi, lalu menetapkan versi aktif. Form peserta merujuk pada data master delegasi sehingga SK dapat dibuka dari data peserta.
2. Saat peserta berhalangan, admin memilih peserta yang diwakili, mencatat penerima mandat dan kegiatan yang dicakup, lalu mengunggah surat mandat. Kepesertaan kegiatan tetap atas nama peserta yang diwakili.
3. Admin membuka detail peserta, surat mandat, dan Surat Keputusan dalam satu halaman pemeriksaan. Admin mencocokkan nama, jabatan, dan delegasi peserta dengan SK serta identitas penerima dan cakupan kegiatan dengan surat mandat. Pemeriksaan dilakukan oleh admin dari dokumen. Setelah cocok, admin menyetujui mandat dan sistem mencatat versi SK yang diperiksa. Satu mandat yang disetujui berlaku per pasangan peserta dan kegiatan.
4. **Kartu NFC peserta yang diwakili tetap dipakai dengan UID yang sama.** Saat kartu ditap pada kegiatan dalam cakupan mandat yang disetujui, Monitor 1 menampilkan tanda **Dimandatkan**, nama peserta yang diwakili, dan nama penerima mandat. Operator mencocokkan orang yang hadir dengan nama penerima, lalu menekan **Konfirmasi hadir melalui mandat**. Server memeriksa ulang persetujuan dan cakupan mandat sebelum mencatat kehadiran. Jika mandat untuk kegiatan tersebut masih menunggu verifikasi atau sudah dicabut, Monitor 1 menampilkan statusnya dan menghentikan pencatatan dari kartu tersebut sampai admin menyelesaikannya.
5. Rekap menghitung satu kehadiran pada daftar peserta yang diwakili, dengan status **Hadir melalui mandat** dan nama orang yang hadir. Kegiatan di luar cakupan mandat tetap mengikuti aturan presensi langsung. Pencabutan mandat atau pengarsipan SK mempertahankan jejak verifikasi pada presensi yang telah tercatat.
6. Terima dokumen PDF, JPEG, dan PNG. Simpan berkas di luar direktori publik, validasi jenis dan ukuran, serta layani pratinjau dan unduh lewat halaman admin. Operator cukup melihat hasil verifikasi dan nama yang perlu dicocokkan.

## Display TV

- Dari Monitor 1, buka halaman display dalam jendela kedua pada browser, profil, dan origin yang sama. Pindahkan jendela tersebut ke TV yang terhubung sebagai layar kedua, lalu aktifkan layar penuh. [Dokumentasi BroadcastChannel di MDN](https://developer.mozilla.org/en-US/docs/Web/API/Broadcast_Channel_API)
- Gunakan `BroadcastChannel` dengan nama kanal berdasarkan ID pos. Saat display siap, minta status pos aktif dari jendela operator. Setelah server mengonfirmasi presensi baru, jendela operator mengirim peristiwa berisi ID presensi, nama kegiatan, dan bidang sambutan. Display menjalankan antrean animasi dan memakai ID presensi untuk mencegah animasi ganda.
- Tampilkan keadaan siaga berisi nama konferensi dan kegiatan aktif. Saat presensi baru masuk, animasikan kartu sambutan berisi nama dan kegiatan. Untuk peserta, tampilkan Jabatan dan Delegasi. Untuk tamu, tampilkan nama dan label Tamu Undangan. Untuk mandat, tampilkan tanda **Dimandatkan** dan nama penerima dengan nama peserta yang diwakili sebagai keterangan.
- Saat display dibuka ulang, mulai dari keadaan siaga dengan kegiatan aktif. BroadcastChannel menyampaikan peristiwa ketika jendela display sedang terbuka. Kehadiran tetap tersimpan di server jika jendela TV ditutup. Gunakan pesan status lokal untuk memberi tahu operator jika display belum tersambung.

## NDEF dan halaman publik kartu

1. Setelah UID didaftarkan, admin dapat membuka detail kartu, meninjau halaman publik, lalu mengaktifkan tautan HTTPS seperti `/kartu/<token-acak>`. Gunakan domain publik yang stabil agar tautan di kartu tetap dapat dibuka dari ponsel di luar jaringan venue. Setiap kartu memiliki tautan tersendiri.
2. Secara bawaan halaman menampilkan nama konferensi dan status kartu. Admin dapat memilih untuk memublikasikan Nama, Jabatan, dan Delegasi. UID, data presensi, data mandat, dan dokumen internal tetap di halaman admin. Pencabutan kartu menonaktifkan tautan lama. Kartu pengganti memperoleh tautan baru.
3. Dari halaman admin HTTPS di Chrome Android dengan NFC aktif, pilih **Tulis ke kartu**, lalu tempel kartu yang kompatibel dan dapat ditulis. Gunakan Web NFC `NDEFReader.write()` dengan satu record URL. Setelah penulisan, baca kembali record dan cocokkan URL sebelum menandai kartu berhasil ditulis. Tampilkan status untuk izin ditolak, kartu terkunci, perangkat tidak mendukung, atau proses dibatalkan. [Dokumentasi Web NFC untuk Chrome Android](https://developer.chrome.com/docs/capabilities/nfc)
4. Di desktop, reader yang mengirim angka seperti keyboard digunakan untuk registrasi dan presensi berdasarkan UID. Halaman admin tetap menyediakan **Salin tautan** agar penulisan dapat dilakukan dengan perangkat atau aplikasi penulis NDEF yang kompatibel. Perubahan NDEF mempertahankan UID, presensi, dan status mandat.

## Pembaruan, migrasi, dan pengaturan

- **Pembaruan aplikasi** mengikuti alur admin PTSP New. Tampilkan versi lokal dari `version.json`, versi tersedia dari GitHub, hasil pemeriksaan kesiapan, progres, dan riwayat. Gunakan repositori Konfernu dari konfigurasi server. Setelah admin mengonfirmasi, ambil paket dari commit yang diperiksa, validasi arsip sebelum pemasangan, gunakan penguncian untuk mencegah proses ganda, dan aktifkan maintenance selama penggantian kode serta migrasi. Cadangkan kode dan database MySQL/MariaDB. Pertahankan konfigurasi lokal, dokumen, dan unggahan. Jalankan pemeriksaan kesehatan setelah pemasangan, pulihkan kode dan database bila pemasangan gagal, serta sediakan pemulihan maintenance jika rollback gagal. [Alur pembaruan PTSP New](../ptsp-new/application/libraries/Updater.php)
- **Migrasi database** menyediakan halaman admin berisi versi skema, daftar migrasi terpasang dan tertunda, tombol menjalankan migrasi tertunda, serta status hasil. Gunakan migrasi timestamp CodeIgniter untuk MySQL/MariaDB dan satu layanan migrasi untuk tombol admin, CLI, dan proses update. Cadangkan database sebelum migrasi dari admin atau CLI dan gunakan cadangan update saat migrasi menjadi bagian dari pembaruan. Catat status setelah migrasi berhasil. Jika migrasi gagal sebagian, pulihkan dari cadangan sebelum menjalankan ulang karena perubahan skema MySQL/MariaDB dapat melakukan commit otomatis. [Referensi model migrasi PTSP New](../ptsp-new/application/models/Migration_model.php)
- **Pengaturan** menyediakan identitas konferensi, logo, alamat dasar HTTPS untuk tautan kartu, pilihan atribut publik yang diizinkan, dan durasi animasi TV. Sumber update ditetapkan di server. Jika repositori privat, admin dapat mengatur token baca GitHub sebagai rahasia terenkripsi dengan kunci dari konfigurasi server. Tampilkan status token terpasang dan catat perubahan tanpa memasukkan nilainya ke log. Menu update, migrasi, dan setting dibatasi untuk admin. [Referensi model pengaturan PTSP New](../ptsp-new/application/models/Settings_model.php)

## Fase 1 — Fondasi aplikasi

- [x] Siapkan migrasi, konfigurasi basis data per lingkungan, autentikasi, dan otorisasi admin serta operator.
- [x] Buat layout admin, operator, dan display dengan Tailwind CSS CDN, Font Awesome CDN, serta CSS lokal minimal.

## Fase 2 — Partisipan, kelompok, dan delegasi

- [x] Buat daftar, pencarian, dan formulir yang sesuai dengan jenis profil peserta dan tamu.
- [x] Tambahkan master delegasi, kelompok bawaan dan kustom, serta keanggotaan beberapa kelompok per partisipan.
- [x] Terapkan validasi masukan di server dan escape data pengguna pada view.

## Fase 3 — Pendaftaran kartu NFC dan QR

- [x] Buat layar pendaftaran NFC dengan input dari reader, validasi UID, dan penggantian kartu.
- [x] Buat penerbitan dan pencabutan token QR di server, beserta tampilan cetak.

## Fase 4 — Kegiatan dan kepesertaan

- [x] Siapkan Check In, Komisi A, Komisi B, dan Komisi C, serta formulir kegiatan kustom dan kontrol buka/tutup.
- [x] Buat pendaftaran individu dan penambahan anggota kelompok secara massal dengan pratinjau.

## Fase 5 — Surat Keputusan dan surat mandat

- [x] Buat pengelolaan Surat Keputusan melalui halaman Delegasi dengan unggah berkas, versi aktif, dan arsip.
- [x] Buat pengelolaan surat mandat dan cakupan kegiatan, halaman pencocokan dengan data peserta serta Surat Keputusan, dan riwayat persetujuan atau pencabutan.

## Fase 6 — Presensi di Monitor 1

- [x] Buat pemilihan kegiatan, kolom pemindai NFC/QR, dan tampilan status hasil.
- [x] Tambahkan tanda **Dimandatkan** serta konfirmasi operator saat UID peserta yang diwakili dipindai untuk kegiatan terkait.
- [x] Simpan presensi secara transaksional dengan batas unik per peserta dan kegiatan. Terapkan proteksi CSRF pada operasi tulis.

## Fase 7 — Display TV dan rekap

- [x] Buat kanal BroadcastChannel per pos, status kesiapan display, layar siaga, dan antrean animasi sambutan.
- [x] Buat rekap dengan filter kegiatan, kelompok, dan status, serta tampilkan total terdaftar, hadir langsung, hadir melalui mandat, dan belum hadir.

## Fase 8 — Pengaturan, migrasi, dan pembaruan aplikasi

- [x] Tambahkan halaman pengaturan dan penyimpanan nilai biasa serta rahasia.
- [x] Buat layanan migrasi dan halaman status migrasi untuk admin. Hubungkan layanan yang sama ke CLI dan updater.
- [x] Buat halaman pembaruan dengan cek versi GitHub, pemeriksaan kesiapan, progres, maintenance, backup MySQL/MariaDB, pemasangan paket, dan pemulihan bila gagal.

## Fase 9 — Halaman publik kartu dan penulisan NDEF

- [x] Buat penerbitan dan penonaktifan URL kartu, pratinjau admin, dan halaman publik sesuai pengaturan.
- [x] Buat layar penulisan NDEF lewat Web NFC, pembacaan kembali untuk konfirmasi, dan opsi menyalin tautan.

## Fase 10 — Pengujian dan QA akhir

Jalankan simulasi acara secara terintegrasi setelah seluruh fase implementasi selesai. Gunakan basis data, browser, NFC reader, pemindai QR, dan TV yang akan digunakan saat acara. Fase ini mencakup pengujian alur pengguna dan perangkat tanpa unit test.

### Catatan pemeriksaan lingkungan pengembangan (6 Desember 2026)

- PHP 7.4.33 tersedia; seluruh file PHP aplikasi lolos pemeriksaan sintaks dan `migrate latest` berakhir pada versi skema 10.
- Smoke check HTTP pada mode production: `/login` dan `/p/<token-tidak-valid>` merespons; `/admin`, `/operator`, dan `/display` mengalihkan sesi anonim ke login.
- Tailwind CSS Play CDN, Font Awesome CDN, dan QRCode.js CDN merespons HTTP 200 dari lingkungan pemeriksaan. Ini belum membuktikan akses dari jaringan venue.
- BrowserSkill belum terpasang/terhubung, sehingga screenshot, inspeksi visual desktop/ponsel, serta alur interaktif belum diperiksa.
- Pemeriksaan QR/NFC, TV, skenario mandat, dan pembaruan end-to-end masih memerlukan kredensial admin, perangkat acara, serta konfigurasi server. `KONFERNU_UPDATE_REPO` dan `KONFERNU_ENCRYPTION_KEY` belum tersedia pada lingkungan ini.

- [ ] Jalankan aplikasi dengan versi PHP yang dipakai saat acara dan pastikan halaman admin, operator, serta TV dapat dibuka. Periksa apakah peringatan properti dinamis CodeIgniter muncul pada konfigurasi tersebut.
- [ ] Periksa pemuatan Tailwind CSS dan Font Awesome dari jaringan lokasi.
- [ ] Admin membuat satu peserta dan satu tamu dengan kolom sesuai profil. Peserta dengan UID `001234` terdaftar dan dapat hadir. UID tersebut ditolak saat hendak didaftarkan pada peserta lain.
- [ ] QR yang tercetak dapat dipindai. Setelah penerbitan ulang, QR lama ditolak dan QR baru berfungsi. Penggantian kartu NFC mengikuti aturan yang sama.
- [ ] Admin membuat kelompok dan kegiatan baru, memasukkan anggota kelompok serta individu, lalu membuka kegiatan. Orang yang belum terdaftar di kegiatan tidak dapat hadir.
- [ ] Pemindaian peserta dan tamu yang sah mencatat presensi pada kegiatan yang dipilih. Orang yang sama bisa hadir pada dua kegiatan jika diikutsertakan pada keduanya.
- [ ] Pemindaian ulang atau dua permintaan bersamaan menghasilkan satu catatan hadir dan satu animasi display. Kegiatan yang ditutup menolak pemindaian.
- [ ] TV terhubung ke Monitor 1 dan menampilkan sambutan setelah pemindaian berhasil melalui BroadcastChannel. Beberapa tap berurutan tampil satu per satu. Pos lain, pemindaian gagal, dan duplikasi tidak memicu layar TV Monitor 1.
- [ ] Jika jendela TV ditutup, presensi tetap tercatat. Saat dibuka kembali, TV memuat kegiatan aktif dan menampilkan animasi untuk presensi berikutnya. Setelah CDN gagal dimuat, fitur pindai tetap dapat digunakan dan informasi TV tetap terbaca.
- [ ] Rekap menampilkan status hadir dan belum hadir sesuai daftar kepesertaan. Operator tidak dapat mengubah data master. Akses TV tidak dapat mencatat presensi atau membuka data pribadi tamu.
- [ ] Admin dapat mencocokkan peserta dengan SK dari delegasi yang tepat, lalu menyetujui surat mandat untuk kegiatan tertentu. Admin dapat membuka dokumen dan riwayat verifikasinya kembali.
- [ ] UID yang sama menunjukkan tanda **Dimandatkan** di Monitor 1 dan meminta konfirmasi operator untuk kegiatan yang dicakup. Setelah konfirmasi, Monitor 1, TV, dan rekap menampilkan status dan nama sesuai perannya. Kartu dipakai untuk presensi langsung pada kegiatan lain.
- [ ] Mandat yang menunggu verifikasi atau dicabut tidak menghasilkan presensi pada kegiatan yang dicakup. Pengarsipan SK mempertahankan referensi dokumen pada presensi yang sudah tercatat.
- [ ] Simulasikan cek versi, update dari versi lama, migrasi otomatis saat update, dan migrasi tertunda dari menu admin. Verifikasi penguncian, pemulihan kode dan database saat pemasangan atau migrasi gagal, serta keutuhan pengaturan dan dokumen.
- [ ] Admin dapat mengubah pengaturan identitas konferensi dan display. Operator tidak dapat membuka pengaturan sistem, menjalankan migrasi, atau memasang update. Token GitHub tidak muncul pada halaman atau log.
- [ ] Dari Chrome Android melalui HTTPS, tulis URL ke kartu NFC yang terdaftar dan buka halaman publik dengan ponsel tanpa login. Pastikan pengaturan publikasi diterapkan, kartu yang dicabut menampilkan status nonaktif, dan URL dari pendaftaran sebelumnya tidak menunjuk ke kartu pengganti.
- [ ] Pastikan kartu tetap terbaca dengan UID yang sama pada Monitor 1 setelah penulisan NDEF. Periksa alur izin NFC ditolak, perangkat tidak kompatibel, dan kartu tidak dapat ditulis.
