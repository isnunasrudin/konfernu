# Konfernu UI/UX Design System

## Product context

Konfernu membantu panitia mengelola peserta konferensi, memverifikasi mandat, mencatat presensi, dan menampilkan sambutan di layar acara. Antarmuka harus mudah dipakai saat persiapan maupun saat antrean peserta sedang berjalan.

## Visual direction

Gunakan teal gelap dan emas dari logo Konfernu. Sidebar dan TV memakai gradasi teal gelap. Permukaan kerja terang dengan grid samar, panel putih, dan fokus teal. Login tetap terpusat. Gunakan emas pada ornamen TV dan status mandat.

### Color tokens

| Token | Value | Use |
| --- | --- | --- |
| `brand` | `#006C6C` | Aksi utama, navigasi aktif, identitas Konfernu |
| `brand-strong` | `#005758` | Hover dan fokus aksi utama |
| `brand-soft` | `#D9F3EF` | Latar status berhasil |
| `forest` | `#062626` | Bidang identitas login dan layar TV |
| `forest-raised` | `#103E40` | Lapisan sekunder pada bidang gelap |
| `leaf` | `#80E2D7` | Aksen terang di bidang hutan |
| `page` | `#F8FAF7` | Latar halaman |
| `surface` | `#FFFFFF` | Panel, formulir, tabel |
| `ink` | `#102C30` | Teks utama |
| `muted` | `#496267` | Teks sekunder |
| `line` | `#CBDEDF` | Garis dan pemisah |
| `warning` | `#854D0E` | Peringatan |
| `warning-soft` | `#FEF3C7` | Latar peringatan |
| `danger` | `#B42318` | Kesalahan dan pembatalan |
| `danger-soft` | `#FEE4E2` | Latar kesalahan |
| `info` | `#1D4ED8` | Informasi dan status proses |
| `stage-paper` | `#F3F9F9` | Teks utama pada display TV |
| `stage-mid` | `#145C5D` | Cahaya tengah pada latar panggung TV |
| `stage-deep` | `#041819` | Tepi gelap latar panggung TV |
| `stage-gold` | `#DDA640` | Aksen hangat untuk label dan ornamen TV |
| `stage-gold-light` | `#FFE1A0` | Teks penanda mandat pada TV |

Teks normal harus memiliki kontras minimal 4.5:1. Status selalu memakai label teks dan ikon selain warna.

## Typography

- Gunakan Inter untuk antarmuka dan judul, melalui Google Fonts CDN dengan fallback sans-serif sistem.
- Teks isi 16px dengan line-height 1.5. Label dan metadata tidak lebih kecil dari 12px.
- Judul halaman 28–32px, subjudul 20–24px, judul panel 16–18px.
- Angka rekap dapat memakai `font-variant-numeric: tabular-nums` agar kolom sejajar.

## Layout and spacing

- Pakai ritme jarak kelipatan 4px. Jarak umum 8, 12, 16, 24, dan 32px.
- Admin memakai shell sidebar tetap di desktop, header ringkas dan navigasi yang dapat dibuka di layar kecil. Hanya area konten utama yang bergulir pada desktop. Area konten maksimal sekitar 1440px.
- Tabel dapat bergulir secara horizontal pada layar sempit tanpa membuat seluruh halaman ikut bergulir.
- Formulir panjang dibagi menjadi bagian yang jelas. Label tetap terlihat di atas input dan validasi tampil dekat kolom terkait.
- Target interaksi minimal 44×44px, dengan jarak antarkontrol minimal 8px.
- Hindari horizontal overflow pada lebar 375px.

## Interface patterns

### Admin

Navigasi utama berisi Ringkasan, Partisipan, Kelompok, Delegasi dan SK, Surat Mandat, Kegiatan, Rekap, Pengaturan, Migrasi, dan Pembaruan. Tampilkan hanya navigasi yang dapat diakses berdasarkan peran.

Daftar data memakai judul halaman, aksi utama yang jelas, pencarian/filter, tabel dengan kolom penting, dan keadaan kosong yang menjelaskan tindakan berikutnya. Aksi hapus atau cabut memerlukan konfirmasi yang menyebut dampaknya.

### Monitor 1

Layar operator berfokus pada satu kolom pemindaian besar dengan fokus keyboard yang mudah dipulihkan. Tampilkan nama kegiatan aktif secara menonjol. Beri hasil pindai dalam panel besar dengan ikon, teks, dan warna status.

Status yang dirancang mencakup berhasil, sudah hadir, UID/QR tidak dikenal, kartu dicabut, belum terdaftar pada kegiatan, kegiatan ditutup, dan koneksi gagal. Ketika mandat berlaku, tampilkan label **Dimandatkan**, nama peserta yang diwakili, nama penerima, dan tombol konfirmasi yang tegas. Jangan menyimpan presensi mandat sebelum operator mengonfirmasi.

### Display TV

Gunakan kanvas layar penuh dengan kontras tinggi, tipografi besar, dan sedikit elemen. Keadaan siaga menampilkan nama konferensi dan kegiatan aktif. Sambutan baru menampilkan nama, atribut yang sesuai profil, serta label **Dimandatkan** dan nama penerima bila berlaku.

Animasi menyampaikan kedatangan dan menjaga keterbacaan. Antrean sambutan tidak boleh menumpuk teks kecil atau membuat konten terpotong. Tampilkan status display belum terhubung pada layar operator.

### Data mandat dan SK

Dokumen diperlihatkan melalui pratinjau dan metadata yang berdekatan. Pada halaman verifikasi, tampilkan data peserta, delegasi, Surat Keputusan MWC NU atau Ranting NU, surat mandat, dan cakupan kegiatan dalam satu alur baca. Bedakan status menunggu, disetujui, dicabut, dan diarsipkan dengan label yang eksplisit.

### Halaman publik kartu

Tampilkan identitas konferensi, status kartu, dan hanya atribut peserta yang secara eksplisit dipilih admin untuk publikasi. Halaman harus ringan dan nyaman dibuka dari ponsel. Jangan menampilkan UID NFC, catatan presensi, mandat, atau dokumen internal.

## Components

- **Button**: primary hijau untuk aksi utama, secondary berbingkai untuk aksi pendamping, danger untuk pencabutan. Tampilkan disabled dan loading state.
- **Text input**: label permanen, petunjuk format bila diperlukan, fokus terlihat, serta pesan validasi dekat input.
- **Status badge**: teks singkat dengan ikon pendamping. Warna tidak menjadi satu-satunya petunjuk.
- **Table**: header jelas, baris cukup tinggi untuk dipindai, aksi baris tidak tersembunyi pada hover.
- **Dialog**: judul dan dampak tindakan jelas, tombol batal dan konfirmasi, dapat dipakai dengan keyboard.
- **Toast/status region**: untuk konfirmasi singkat saja. Kesalahan penting tetap berada di dekat konteksnya dan diumumkan melalui `aria-live` yang sesuai.

## Motion

- Interaksi umum 150–220ms dengan transisi opacity atau transform.
- Saat presensi masuk, dua cincin emas mengembang dan cahaya menyapu panggung. Nama tersingkap dari tengah, lalu detail dan label mandat menyusul. Label Sudah tercatat hadir memakai aksen emas. Animasi tetap aktif terlepas dari preferensi gerak sistem.
- Jangan mengandalkan hover untuk tindakan yang harus tersedia di layar sentuh.

## Iconography

Gunakan Font Awesome Free CDN dengan versi tetap sesuai permintaan proyek. Ikon harus konsisten, berukuran sekitar 16–20px pada antarmuka admin, dan selalu disertai label teks kecuali maknanya sudah jelas secara aksesibilitas. Gunakan ikon dekoratif dengan `aria-hidden="true"`.

## CDN and fallback

Tailwind CSS Play CDN digunakan untuk prototipe antarmuka sesuai kebutuhan proyek. Sertakan CSS lokal minimal untuk keterbacaan dasar dan layout penting apabila CDN tidak termuat. Muat Font Awesome dari CDN yang dipatok versinya. Jangan biarkan kegagalan CDN menyembunyikan status presensi atau kontrol utama.

## Accessibility

- Semua fungsi utama dapat dioperasikan dengan keyboard.
- Pertahankan focus ring yang terlihat dan urutan tab yang logis.
- Gunakan elemen HTML semantik, label input, nama aksesibel untuk kontrol, dan struktur heading berurutan.
- Umumkan hasil pemindaian melalui status region tanpa memindahkan fokus operator.
- Jangan gunakan warna saja untuk membedakan status.
- Tabel, dialog, formulir, dan layar display tetap terbaca saat teks diperbesar.
- Sediakan alternatif tombol untuk operasi yang biasanya dipicu reader.

## Responsive behavior

- **375–767px**: navigasi admin ringkas, formulir satu kolom, tabel dalam wadah gulir, tombol utama memenuhi lebar bila sesuai.
- **768–1023px**: sidebar dapat diciutkan, form dapat memakai dua kolom untuk data pendek.
- **1024px ke atas**: sidebar tetap, konten terpusat dengan lebar terbatas.
- **TV**: gunakan layout responsif berbasis viewport, teks sambutan besar, dan ruang aman dari tepi layar.

## Tailwind implementation notes

Definisikan token warna sebagai konfigurasi inline Tailwind Play CDN atau CSS custom properties di layout utama. Hindari nilai warna acak per halaman. Gunakan kelas utility secara konsisten dan simpan CSS lokal hanya untuk fallback serta aturan yang tidak praktis dinyatakan dengan utility.
