# Panduan migrasi situs WordPress lama ke tema Al Mazaya

Panduan ini untuk situs WordPress yang **sudah jalan** dengan tema lain, punya
banyak halaman lama yang sudah dimodifikasi, dan punya berita asli. Tema baru
tidak menghapus halaman, berita, atau menu secara otomatis. Halaman baru memakai
slug yang sama dengan halaman lama bila ada, lalu kontennya ditimpa hanya jika
opsi **Timpa konten halaman** dicentang.

> **Penting:** lakukan di staging/clone dulu kalau memungkinkan. Selalu backup
> database dan folder `wp-content` sebelum mulai.

## Yang akan dilakukan importer

| Yang ada di situs lama | Perilaku importer |
| --- | --- |
| Berita asli (`post`) | **Tidak disentuh.** Tetap tampil di halaman Berita. |
| Halaman dengan slug sama (`home`, `tentang`, `jenjang`, `fasilitas`, `berita`, `ppdb`, `en`, `en/tentang`, …) | **Dipakai ulang.** Kontennya diganti desain baru jika **Timpa konten halaman** dicentang. |
| Halaman dengan slug lain | **Dibiarkan.** Tidak dihapus otomatis; inilah yang biasanya membuat daftar halaman/menu lama masih terlihat. |
| Menu `Primary (ID)` / `Primary (EN)` | Dibuat jika belum ada. Jika sudah ada dan bernama sama, isinya dipertahankan kecuali **Bangun ulang menu** dicentang. |
| Post meta `_almazaya_fields` / halaman bertanda `_almazaya_key` | Tidak pernah dihapus importer. |

Tema ini memakai **header dan footer tetap** dari desain yang disetujui, jadi
menu WordPress tidak mengubah navigasi header. Menu `Primary (ID)` dan
`Primary (EN)` tetap dibuat untuk kompatibilitas dan cadangan.

### Foto dan media lama tidak hilang

- Mengganti tema dan menjalankan importer **tidak menghapus Media Library
  maupun file di `wp-content/uploads`**. Foto-foto lama tetap tersimpan dan
  bisa dipakai lewat tombol **Pilih gambar** di panel konten.
- Berita asli beserta gambar utamanya tidak disentuh. Tombol **Hapus berita
  contoh** hanya menghapus berita demo bertanda `post:` pada `_almazaya_key`.
- Menghapus halaman lama tidak menghapus file fotonya. Foto baru hilang kalau
  file di Media Library dihapus permanen atau folder `uploads` dikosongkan.
- Foto desain baru dibundel di dalam folder tema (`assets/img`), bukan di
  Media Library, jadi jangan hapus folder tema selama dipakai.
- Sebelum migrasi, tetap backup database **dan** folder `wp-content/uploads`.

## 1. Persiapan

1. Backup database (misalnya lewat hosting/phpMyAdmin atau `wp db export`) dan
   folder `wp-content/uploads`.
2. Catat URL halaman lama yang penting untuk redirect nanti (contoh:
   `/home/`, `/about-us/`, `/program/`, `/contact/`, `/profile/`).
3. Pastikan server memenuhi syarat: **PHP 7.4+** dan **WordPress 6.1+**.
4. Jangan hapus tema lama. Biarkan tetap terpasang untuk rollback instan.

## 2. Upload dan aktifkan tema

1. **Appearance → Themes → Add New → Upload Theme** → pilih
   `wordpress/almazaya.zip` → **Install Now**.
2. **Activate** tema **Al Mazaya**. Tema lama tetap tersimpan.
3. Setelah aktif, buka **Appearance → Al Mazaya Setup**.

## 3. Jalankan importer

Di halaman **Al Mazaya Setup**:

1. Centang **Timpa konten halaman yang sudah ada dengan desain baru**.
2. Centang **Bangun ulang menu `Primary (ID)` / `Primary (EN)`** jika menu
   dengan nama tersebut sudah ada dari situs lama dan menunjuk halaman lama.
3. **Jangan centang** **Buat 12 berita contoh** di situs produksi.
4. Klik **Impor sekarang**.

Setelah selesai:

- **Settings → Reading**: pastikan *Your homepage displays* = **A static page**,
  Homepage = **Beranda** (halaman baru), Posts page = **Berita**.
- **Settings → Permalinks**: pilih **Post name** (importer sudah mengaturnya ke
  `/berita/%postname%/`, tapi simpan ulang jika perlu).
- Buka situs di tab incognito. Navigasi header sekarang memakai tautan baru:
  Beranda, Tentang, Sekolah Kami, Fasilitas, Berita, PPDB.
- Buka **Al Mazaya → Link Formulir PPDB**, tempel link Google Form PPDB, lalu
  simpan. Semua tombol pendaftaran (header, footer, mobile, Beranda, halaman
  PPDB ID/EN) otomatis memakai link tersebut.

## 4. Membereskan halaman lama yang tidak bisa dihapus

Halaman lama dengan slug berbeda tetap ada dan tidak dipakai tema baru. Hapus
dengan aman setelah impor selesai. Jika tombol **Move to Trash / Delete**
tidak berfungsi, biasanya karena salah satu hal berikut:

| Penyebab | Solusi |
| --- | --- |
| Halaman masih dijadikan **homepage** atau **posts page** | Ubah dulu **Settings → Reading** ke halaman baru, baru hapus halaman lama. |
| Halaman adalah **parent** dari halaman lain | Pindahkan child ke parent baru (atau hapus child dulu), baru hapus parent. |
| Halaman masih dipakai di **menu** | **Appearance → Menus**, hapus item menu yang menunjuk halaman itu, atau hapus menu lama. |
| Halaman sudah ada di **Trash** | Buka **Pages → Trash → Empty Trash** (hapus permanen). |
| Halaman sedang dibuka/diedit pengguna lain | Tunggu atau minta pengguna lain menutup editornya, lalu muat ulang halaman. |
| Akun tidak punya izin menghapus | Gunakan akun Administrator. |
| Situs memakai **Polylang** | Hapus terjemahan lewat menu **Languages**, bukan langsung dari Pages. |
| Halaman lama masih tampil setelah dihapus | Hapus cache plugin/CDN (LiteSpeed, Cloudflare, dll.) lalu muat ulang. |
| Tetap tidak bisa lewat wp-admin | Setelah backup, gunakan WP-CLI: `wp post delete <ID> --force` (atau hapus via phpMyAdmin dengan hati-hati). |

**Jangan menghapus** halaman baru yang punya meta `_almazaya_key` (Beranda,
Tentang, Jenjang, Fasilitas, Berita, PPDB, dan versi `/en/`-nya). Halaman itu
yang dirender tema baru.

Tips menemukan halaman lama:

1. **Pages → All Pages**, urutkan berdasarkan tanggal atau cari slug lama.
2. Halaman baru Al Mazaya umumnya berjudul **Beranda, Tentang Kami, Jenjang
   Pendidikan, Fasilitas, Berita & Aktivitas, PPDB** (plus versi bahasa
   Inggris di bawah halaman `/en/`).
3. Pindahkan sisanya ke Trash, lalu **Empty Trash**.

## 5. Menu navigasi

- Navigasi header/footer tema Al Mazaya berasal dari desain tetap, **bukan**
  dari **Appearance → Menus**. Jadi menu lama yang masih tersisa di WordPress
  tidak akan mengubah tampilan header baru.
- Jika situs masih menampilkan menu lama setelah tema aktif, periksa:
  1. Pastikan **Appearance → Themes** menunjukkan **Al Mazaya** aktif.
  2. Hapus menu lama di **Appearance → Menus** atau ganti nama menu lama agar
     tidak bentrok dengan `Primary (ID)` / `Primary (EN)`.
  3. Jalankan ulang importer dengan **Bangun ulang menu** dicentang.
  4. Bersihkan cache plugin/CDN dan coba mode incognito.
- Jika nanti ingin memakai menu WordPress di lokasi tema, tema ini mendaftarkan
  lokasi `primary` dan `primary-en`. Assign menu baru di **Appearance → Menus →
  Manage Locations**.

## 6. Redirect URL lama (disarankan)

Halaman lama yang slug-nya berbeda akan 404 setelah dihapus. Buat redirect 301
dari URL lama ke halaman baru yang setara, misalnya:

| URL lama (contoh) | Tujuan baru |
| --- | --- |
| `/home/` | `/` |
| `/about-us/` | `/tentang/` |
| `/program/` | `/jenjang/` |
| `/facilities/` | `/fasilitas/` |
| `/news/` | `/berita/` |
| `/admission/` | `/ppdb/` |
| `/en/about-us/` | `/en/tentang/` |

Gunakan plugin redirect (mis. Redirection) atau aturan server. Sesuaikan dengan
URL asli situs lama.

## 7. Cek sebelum pindah produksi

- [ ] Beranda `/` dan `/en/` tampil sesuai desain.
- [ ] Semua halaman: `/tentang/`, `/jenjang/`, `/fasilitas/`, `/berita/`,
      `/ppdb/` dan pasangan `/en/…` terbuka tanpa error.
- [ ] Berita asli muncul di `/berita/` dan `/en/berita/`; klik satu artikel.
- [ ] Filter kategori dan pagination berita bekerja.
- [ ] Tombol bahasa ID/EN berpindah ke halaman setara.
- [ ] Semua tautan PPDB/WhatsApp/eksternal benar.
- [ ] Halaman lama sudah di-trash dan redirect 301 aktif.
- [ ] Cache/CDN dibersihkan.
- [ ] Login admin, coba edit satu teks lewat **Konten halaman** atau menu
      **Al Mazaya**, lalu simpan dan cek hasilnya.
- [ ] Rollback siap: tema lama masih terpasang dan backup database tersimpan.

## Rollback

1. **Appearance → Themes → Activate** tema lama.
2. Halaman dan meta tema baru tidak terhapus; halaman lama yang belum dihapus
   permanen masih bisa dipulihkan dari Trash.
3. Untuk rollback penuh (termasuk opsi dan menu), restore backup database.

## Jika memakai Polylang

Tema ini mendeteksi bahasa Polylang di header/footer dan loop berita, tetapi
importer membuat halaman `/en/` sebagai halaman biasa di bawah parent `en`.
Jangan hapus halaman `/en/` sembrono saat Polylang aktif; periksa dulu menu
**Languages** dan relasi terjemahannya.
