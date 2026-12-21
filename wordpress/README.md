# Al Mazaya — WordPress theme

Block-theme port of the approved static site. The design and copy are the ones
already signed off on `redesign/gold-ut`; the theme wraps them in WordPress
templates, real news posts, and a one-click content importer.

```
wordpress/
├─ almazaya/              the theme (this is what gets uploaded)
├─ tools/                 local-preview helpers (not shipped in the zip)
├─ build-theme.py         regenerate theme content from the static pages
├─ fields.py              extract editable fields from each approved page
├─ package.py             build wordpress/almazaya.zip
└─ README.md
```

## Requirements

- **PHP 7.4 or newer** on the server — the theme uses no PHP 8 syntax
  (`Requires PHP: 7.4`). It was linted with PHP 7.4.33 and previewed on PHP 7.4.
  On a workstation without PHP, `run.sh` downloads a portable PHP 8.3 CLI.
- WordPress 6.1+ (6.4+ recommended).
- MySQL/MariaDB (what WordPress normally uses). The theme adds no schema of
  its own — just pages, menus, options and post meta — so it runs on the
  existing site database as-is.
- No plugins required. Polylang is optional.

## Local preview (MySQL, like production)

```bash
./run.sh                 # MySQL when reachable, otherwise SQLite
./run.sh --mysql         # require MySQL (no SQLite fallback)
./run.sh --sqlite        # SQLite, no MySQL server needed
./run.sh --port 8081
./run.sh --reset         # drop/rebuild the preview database
./run.sh --fresh         # delete wordpress/.preview and start over
./run.sh --static        # preview the original static HTML instead
PHP_BIN=/usr/bin/php7.4 ./run.sh
```

The preview prefers **MySQL** because the production server uses it. When
nothing is listening on the MySQL port it automatically uses **SQLite**, so a
fresh WSL install works without a database server. `--mysql` makes MySQL
mandatory.

The first run downloads WordPress (and a portable PHP 8.3 CLI when PHP is not
installed), installs the theme, and imports all ID/EN pages plus the sample
news posts. Later runs reuse the database and only sync the theme files.

MySQL defaults: `root@127.0.0.1:3306`, empty password. Override them:

```bash
DB_USER=wordpress DB_PASSWORD=secret DB_NAME=almazaya_preview ./run.sh
DB_HOST=127.0.0.1 DB_PORT=3306 ./run.sh   # e.g. a local MariaDB on another port
```

The preview was verified end to end against MariaDB 11.8 (the same engine
family as the production MySQL). WordPress core also runs on MySQL 5.7+/8.x
and MariaDB 10.4+.

If MySQL runs on Windows while the project is opened from WSL, point the
preview at the Windows host:

```bash
DB_HOST="$(ip route show default | awk '{print $3}')" ./run.sh
```

The MySQL user needs `CREATE DATABASE` privileges for the preview database.
PHP needs the `mysqli` extension:

```bash
sudo apt install php7.4-mysql php7.4-mbstring php7.4-curl php7.4-xml php7.4-zip
```

Admin: <http://127.0.0.1:8080/wp-admin/> — `admin` / `adminpass123`.

If MySQL is not available, the preview falls back to SQLite automatically. To
force it (or if PHP has no MySQL extension):

```bash
./run.sh --sqlite
sudo apt install php7.4-sqlite3   # if pdo_sqlite is missing from system PHP
```

## Build the upload package

```bash
python3 wordpress/build-theme.py   # only after static pages change
python3 wordpress/package.py       # writes wordpress/almazaya.zip
```

`almazaya.zip` contains the `almazaya/` folder at the archive root, which is
what **Appearance → Themes → Add New → Upload Theme** expects. The zip is a
build artifact and is git-ignored; run `package.py` after every change.

## Deploy

Migrating an existing site with modified pages and its own menus? Follow the
Indonesian checklist in [`MIGRATION.md`](MIGRATION.md) — including why old pages
are not deleted automatically, how to clean them safely, and how to rebuild
the `Primary (ID/EN)` menus so they match the new pages.

1. Back up the database and keep the current theme installed.
2. **Appearance → Themes → Add New → Upload Theme** → `almazaya.zip` → Install.
3. Activate **Al Mazaya**. The old theme stays installed for instant rollback.
4. **Appearance → Al Mazaya Setup** → **Impor sekarang**.
   This creates the six Indonesian pages, six English pages, categories and menus,
   and sets the Indonesian home page as the front page.
   - On an existing site, pages that already use the same slug are reused, not
     duplicated as `-2`.
   - Tick **Timpa konten halaman** the first time so the approved design replaces
     the old page bodies.
   - If the old site already has menus named `Primary (ID)` / `Primary (EN)`
     pointing at old pages, also tick **Bangun ulang menu** so those menus are
     rebuilt for the imported pages.
   - Leave **Buat 12 berita contoh** unticked on production. Existing news posts
     are never modified and stay in the Berita listing.
   - If demo posts were imported by mistake, use **Hapus berita contoh** on the
     same screen. It deletes only posts created by the importer.
5. Check **Settings → Permalinks** is `Post name` (the importer sets it).
6. Open the site, test the language switcher, the Berita filters, one article,
   and the PPDB links. To change copy later, see **Editing page content** below.

### URL map

| Indonesian | English |
| --- | --- |
| `/` | `/en/` |
| `/tentang/` | `/en/tentang/` |
| `/jenjang/` | `/en/jenjang/` |
| `/fasilitas/` | `/en/fasilitas/` |
| `/berita/` | `/en/berita/` |
| `/ppdb/` | `/en/ppdb/` |

`/berita/{slug}/` renders a single article. The seeded posts keep their old
anchors (`prestasi-onsa`, `prestasi-debat`, …) so existing deep links to
`berita.html#…` still land on the right card.

## How content works

- Every page is stored as one **Al Mazaya page content** block. The block renders
  the approved markup and does not need to be edited directly; copy, photos and
  links are changed from the **Konten halaman** panel (see below). This is
  deliberate: no block-by-block rebuild that would drift from the approved
  design.
- **Berita** is a real post loop (lead + two briefs + three-card grid) and
  honours the `?kategori=prestasi|kegiatan|pengumuman` filters and `?hal=2`
  pagination. It lists the site's existing posts. The twelve seed posts are
  demo-only: they are imported only when the checkbox is ticked and can be
  deleted again from the setup screen. The activities bento under `#aktivitas`
  remains curated markup.
- On a site using Polylang, the news loop follows the current Polylang language
  instead of the theme's own `_almazaya_lang` meta filter.
- Images are served from `almazaya/assets/img/` so the site works immediately
  after upload. Moving them into the Media Library is a later content-pass task.
- The header/footer are the original markup, rendered from
  `inc/chrome/{id,en}-*.html`. Links and active states are rewritten in PHP, so
  there is one source of truth for the design. They are shared chrome rather
  than page sections, so they are not in the **Konten halaman** panel.
- The English pages live under `/en/` as real pages (no plugin needed). The
  language switcher points at the equivalent page, not just the home page.
- If Polylang is installed later, `almazaya_lang()` follows
  `pll_current_language()` automatically for the chrome.

## Editing page content

The approved markup lives in `almazaya/inc/content/{id,en}/{key}.html` and every
editable value has a stable ID (`t12`, `i3`, `u1`, …). You do not edit those
files on production: use the panel or the dedicated menus.

### Menu per konten (Al Mazaya)

The **Al Mazaya** admin menu (sidebar) has a separate screen for every repeatable
collection: **Slide Beranda, Keunggulan Beranda, Pilar Beranda, Program Beranda,
Destinasi Overseas, Mitra Beranda, Fasilitas Beranda, Statistik Beranda, Sejarah
Tentang, Explorer Fasilitas, Chip Fasilitas, Langkah PPDB, Checklist PPDB,
Jadwal PPDB** and **FAQ PPDB**. Each screen has **Indonesia / English** tabs and
the same add, duplicate, reorder, remove and **Asli** (reset) controls. Both
routes edit the same saved data, so use whichever is easier. One-off headings,
paragraphs, photos and links for a whole page stay in **Konten halaman**.
Foreign destinations use a country picker, so you never edit map coordinates by hand.

### Link formulir PPDB (Google Form)

Use **Al Mazaya → Link Formulir PPDB** to paste the Google Form URL once. That
single setting drives every registration button: header utility link, footer
CTA, mobile menu CTA, home hero/CTA buttons and the two buttons on the PPDB
page, in both Indonesian and English. It defaults to the previous PSB portal
until changed; **Kembalikan ke alamat Portal PSB asli** restores that default.
The per-page PPDB link fields are hidden from **Konten halaman** because this
screen replaces them.

1. **Pages → All Pages** → edit a page, for example **Tentang Kami**.
2. Scroll to **Konten halaman** below the editor. Fields are grouped by the
   original section; **Buka semua** expands every group.
3. Change a heading, paragraph, photo or link. Use the search box to find a
   field by its label or current text.
4. **Pilih gambar** selects an image from the Media Library. **Asli** puts one
   field back to the approved copy.
5. Click **Update** / **Publish**.

Notes for editors:

- Clearing a text field hides that copy. Image, link and map-country fields keep
  the approved value when left empty, so a section cannot break by accident.
  **Asli** removes the saved override entirely.
- In **Destinasi Overseas**, choose a country from the dropdown instead of
  typing map coordinates. The marker and label positions fill in automatically,
  along with the flag, map label and country name (all still editable). Manual
  X/Y coordinate fields are hidden.
- Text fields accept the inline HTML already used by the design (`<span
  class="tone">`, `<strong>`, `<em>`, `<br>`, `<a>` and the small inline SVG
  icons). Scripts and other tags are stripped on save.
- Indonesian and English are separate pages. Edit both to keep the two
  languages in sync.
- The preview inside the block shows the last **saved** version. The values in
  **Konten halaman** are saved with **Update** / **Publish**.
- Overrides are stored in the `_almazaya_fields` page meta, so re-uploading the
  theme keeps them. Deleting that meta (or using **Asli** per field) restores
  the approved design.
- **Berita** pages still use the real post loop; edit articles under **Posts**,
  not in the page panel.

## PHP 7.4 notes

- `Requires PHP: 7.4` in `style.css`.
- No `match`, `?->`, named arguments, `str_contains`, enums, readonly
  properties, or other PHP 8-only syntax.
- The preview can be run with PHP 7.4 (see above). WordPress itself supports
  7.4; Moodle sharing the same PHP version is not a problem for this theme.
- If the host runs PHP 7.4 with old limits, the theme adds no heavy runtime
  work: one stylesheet, one script, and normal WordPress queries.

## Known follow-ups

- Import `assets/img/` into the Media Library and regenerate `srcset` sizes.
- Final fact-check pass per `FACT_CHECK.md` before publishing new copy.
- Optional: convert the page blocks to native patterns if the design is ever
  frozen; the current panel is intentional so the approved layout cannot drift.
- Optional: add redirects for any old article URLs that were not under the
  static `/berita.html#…` pattern.
