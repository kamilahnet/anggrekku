# Tema Anggrek (Anggrekku)

Tema OPAC (katalog publik) untuk **SLiMS (Senayan Library Management System)**.
Tampilan **Dark-Light Hybrid Elegan**, dirancang untuk Perpustakaan Anggrek Bulan — SMP Negeri 2 Pajangan.

## Persyaratan

- SLiMS 9.x (diuji pada 9.4.x – 9.6.x)
- PHP 7.4 – 8.3 (lapisan kompatibilitas `compat.inc.php` menangani versi lama)
- MySQL/MariaDB (basis data SLiMS)

## Instalasi

1. Salin folder `anggrekku` ke `template/` pada root SLiMS.
2. (Opsional) Salin folder plugin ke `plugin/`:
   - `plugin/anggrek_slides` — pemilih folder slide (menu Admin → System → Slide Anggrek)
   - `plugin/anggrek_marc` — unduhan MARC per judul (`index.php?p=marc-download&id=N`)
3. Aktifkan tema di Admin → System → Theme, pilih **anggrekku**.
4. (Opsional) Salin gambar slide ke `images/anggrek_slides/`.

## Fitur Utama

### Tampilan & Tata Letak

- Desain hybrid gelap-terang (header/footer gelap, konten terang)
- Responsif untuk perangkat mobile (toggle on/off dari panel tema)
- Berbasis Bootstrap + Tailwind CSS + Font Awesome
- Carousel slide gambar di beranda dengan efek transisi/animasi (fade, slide, kenburns, dll.) dan folder slide yang dapat dipilih
- Kartu koleksi dengan tampilan **List** dan **Grid** (toggle on/off per tampilan)
- Modal berbagi media sosial dan topik (DDC)

### Beranda (Home)

- Hero section dengan badge, judul, dan subjudul yang dapat diubah
- Statistik perpustakaan (judul, eksemplar, anggota, pengunjung) — dapat ditampilkan/sembunyikan
- Bagian Topik/Kategori (DDC) — dapat ditampilkan/sembunyikan
- Koleksi Populer dan Koleksi Terbaru (jumlah item dapat diatur)
- Pembaca Teratas (Top Reader)
- Berita & Pengumuman terbaru — dapat ditampilkan/sembunyikan
- Peta lokasi (Google Maps embed) + deskripsi
- Jam layanan perpustakaan
- Tautan media sosial (Facebook, Twitter/X, YouTube, Instagram)
- Footer "Tentang Kami"

### Halaman Detail Buku

- Cover, judul, pengarang, ketersediaan
- Bookmark, Bagikan (share), Sitasi, Unduh MARC
- Deskripsi, ketersediaan eksemplar, informasi detail (nomor panggil, penerbit, ISBN, klasifikasi, dll.)
- Informasi tambahan (custom field), versi terkait, lampiran file
- Komentar (untuk anggota yang login)

### Pencarian Koleksi

- Tampilan List & Grid
- Ketersediaan per judul
- Tombol tambah ke keranjang (basket) untuk anggota
- Sitasi dan unduh MARC per judul

### Sitasi (Citation)

- Template: APA, Chicago, MLA, Turabian
- Perbaikan bug core SLiMS 9.4.x/9.5.x (`die($name)` debug di `cite.inc.php`) agar halaman sitasi tampil lengkap

### Visitor Counter & Laporan Pengunjung

- Buku tamu / visitor counter (`?p=visitor`) dengan voice (opsional)
- Halaman laporan pengunjung berdasarkan hari (`?p=pengunjung`):
  - Filter bulan/tahun
  - Kartu ringkasan (total, hari aktif, puncak, kategori pengunjung)
  - Grafik batang harian (HTML/CSS, tanpa JS chart)
  - Kalender kunjungan
  - Rincian harian (anggota vs tamu)
  - Breakdown tipe anggota
  - Cetak (print)

### Halaman Lain

- Informasi perpustakaan (`?p=libinfo`) dengan format otomatis
- Berita (`?p=news`)
- Bantuan (`?p=help`)
- Pustakawan (`?p=librarian`)
- Area Anggota (`?p=member`)
- Login pustakawan (`?p=login`)

## Pengaturan Tema (Admin → System → Theme)

Semua opsi dapat diubah dari panel tema:

- **Status template** (aktif/nonaktif, fallback ke default)
- **Responsif mobile** (ya/tidak)
- **Rute OPAC** (enable/disable) per halaman: Beranda, Pencarian List/Grid, Detail, Sitasi, Informasi, Berita, Bantuan, Pustakawan, Pengunjung, Anggota, Login, Visitor
- **Warna** dasar gelap (header/footer) dan warna aksen
- **Hero** (badge, judul, subjudul, statistik show/hide)
- **Slide** (disable, transisi, animasi, delay, folder slide)
- **Topik/Kategori**, **Koleksi Populer/Terbaru**, **Pembaca Teratas**, **Berita** (show/hide + jumlah item)
- **Peta** (show/hide, URL, deskripsi)
- **Jam layanan**, **tautan sosial media**, **footer tentang kami**
- **Voice visitor log** (enable/disable)

## Keamanan

- `.htaccess` menonaktifkan directory listing
- Memblokir unduhan file arsip/cadangan (`.zip`, `.bak`, `.old`, `.log`, `.sql`)
- Memblokir file tersembunyi (`.htaccess`, `.env`)
- Mengarahkan akses langsung folder tema ke domain utama (kecuali `assets/` dan `preview.png`)

## Kompatibilitas

- `compat.inc.php` menyediakan polyfill PHP 8 (`str_starts_with`, `str_ends_with`, `str_contains`) untuk PHP 7.4
- Shim `anggrekImages()` (Storage API SLiMS 9.6+) dengan fallback ke berkas nyata
- Shim `anggrekFilterPath()` untuk `Opac::filterPath()`
- Polyfill fungsi `__()` (gettext) sebagai jaring pengaman

## Struktur Folder

```
anggrekku/
├── tinfo.inc.php          # Info tema & konfigurasi
├── index_template.inc.php  # Router layout utama
├── detail_template.php     # Template detail buku
├── biblio_list_template.php# Template list/grid koleksi
├── helpers.php            # Fungsi helper
├── compat.inc.php         # Lapisan kompatibilitas
├── style.css              # Entry CSS
├── .htaccess              # Keamanan
├── preview.png            # Preview tema
├── lib/                   # Berkas pendukung SLiMS (lihat bagian Folder Pendukung)
├── plugin/                # Plugin pendukung (lihat bagian Folder Pendukung)
├── assets/                # CSS, JS, gambar, bendera, plugin (font-awesome, vegas)
├── citation/              # Template sitasi (APA, Chicago, MLA, Turabian)
├── pages/                 # Halaman pengunjung (laporan)
└── parts/                 # Komponen layout (header, footer, home, search, dll.)
```

## Folder Pendukung (lib & plugin)

Selain folder tema, repositori ini menyertakan dua folder pendukung yang perlu
ditempatkan di lokasi yang sesuai pada instalasi SLiMS.

### `lib/`

Berisi berkas pendukung yang dibaca langsung oleh core SLiMS (bukan oleh tema):

- `lib/contents/pengunjung.inc.php` — rute cadangan halaman Pengunjung
  (`index.php?p=pengunjung`). File ini dibaca oleh SLiMS (`Opac::loadFileContent`)
  sebelum API plugin aktif, sehingga halaman laporan pengunjung tetap terbuka
  walau pendaftaran menu plugin tidak aktif. Salin ke `lib/contents/` pada root
  SLiMS.

### `plugin/`

Berisi plugin SLiMS yang dipakai oleh tema. Salin folder yang dibutuhkan ke
`plugin/` pada root SLiMS, lalu aktifkan dari panel Admin.

Plugin yang **dibutuhkan** oleh tema Anggrek:

- `plugin/anggrek_slides/` — **Anggrek Slides**. Memilih folder gambar di dalam
  `images/` sebagai sumber slide beranda. Menambah menu Admin → System → Slide
  Anggrek (pilih folder, unggah/hapus gambar). Wajib agar fitur slide beranda
  berfungsi penuh.
- `plugin/anggrek_marc/` — **Anggrek MARC Download**. Menyediakan unduhan file
  MARC (`.mrc`) per judul lewat `index.php?p=marc-download&id=NOMOR`. Dipakai
  oleh tombol "MARC Download" di halaman detail dan daftar koleksi.

Plugin lain yang ikut terlampir (opsional, tidak wajib untuk tema):

- `biblio_adv_log.plugin.php` — pencatatan log lanjutan bibliografi.
- `item_code_search.plugin.php` — pencarian berdasarkan kode eksemplar.
- `slims-buku-induk-main/` — modul buku induk (beserta arsip `.zip`).
- `xiaozhi_mcp_api/` — integrasi API MCP (beserta arsip `.zip`).

> Catatan: arsip `.zip` di folder `plugin/` adalah cadangan/back-up plugin;
> gunakan folder plugin yang sudah diekstrak untuk instalasi.

## Lisensi

Tema ini dibuat untuk keperluan internal Perpustakaan Anggrek Bulan — SMP Negeri 2 Pajangan.
Silakan gunakan dan modifikasi sesuai kebutuhan.