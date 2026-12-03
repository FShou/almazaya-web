# REDESIGN NOTES — Gold / UT-style

Branch: `redesign/gold-ut` · Started 1 Dec 2026 · Implements `REDESIGN_PLAN.md`.

## Tooling note

- Installed the **Taste Skill** (`design-taste-frontend`, tasteskill 2.5.1) into
  `~/.config/opencode/skills/design-taste-frontend` (source: github.com/Leonxlnx/taste-skill).
- The skill's Node scripts (`gate.mjs`, `consistency.mjs`, `check.mjs`) need Node 22+, which is **not
  installed in this environment** (`node: command not found`). Visual checks are therefore run with
  headless Chromium + a Python screenshot/harness instead. Design rules from the skill that are
  compatible with the client plan are applied (equal edges, hover/press micro-interactions, no tilt,
  reduced-motion, real photos, AA contrast, one system).
- Where the skill conflicts with `REDESIGN_PLAN.md`, **the plan wins**: Plus Jakarta Sans + Inter +
  Amiri instead of the skill's dealt pairings, and the plan's dense institutional page rhythm
  instead of the skill's one-section-per-screen rule.

## Phase 0 — inventory (old palette)

`assets/css/style.css` had **135 rules** referencing the old navy / cool-gray / teal palette
(`navy`, `#10294A`, `#0A1D36`, `mist`, `slate`, `teal`, `#0f4c81`, `#1779c9`, `#22a55a`, `#14532d`).
Main groups:

- Tokens: `:root` (old palette block)
- Base: `body`, `h1–h4`, `.kicker`, `.section-head p`
- Header: `.topbar*`, `.site-header`, `.brand*`, `.main-nav*`, `.lang-toggle*`, `.nav-burger`,
  `.mobile-nav*`
- Hero: `.hero*`, `.img-slot*`
- Programs/showcase: `.modclass*`, `.mc-*`, `.prog-*`, `.feature-*`
- Cards: `.jenjang-*`, `.stats-*`, `.post-*`, `.chip`, `.more-link`
- Inner pages: `.page-hero`, `.vm-*`, `.values-*`, `.pillar*`, `.hist-*`, `.story-*`, `.intro-*`,
  `.culture-visual`, `.timeline`, `.step`, `table`, `.faq`, `.filter-*`
- Footer/social/WA: `.contact-*`, `.site-footer`, `.socials`, `.wa-float`
- Map: `.map-*`, `.ov-chip`, `.lg-*` (custom SVG colors)

The repo is at a newer revision than the plan assumed: cache stamp was **CSS `v=97` / JS `v=64`**
(plan said `v=64`). Redesign bumps both to `v=98` in Phase 1 and increments each later phase.

## Decisions taken (defaults from plan §15)

1. Header CTA: PPDB pill in the **utility bar only**. Main header stays CTA-free (stakeholder asked
   to remove the header "Daftar Sekarang" pill).
2. Testimonials and Mitra logo band: **omitted** (no real quotes; partner logos already exist and are
   kept in their own "Jangkauan Internasional" section).
3. Hero photo: best existing student/school photo from `assets/img/` (real photos already in repo).
4. Fonts: Plus Jakarta Sans + Inter + Amiri as specified.
5. Logos keep their own colours on white.
6. Existing Virtual Class links (SHS/JHS) are **kept** in the utility bar and mobile menu — they were
   added after the plan was written and are real stakeholder links.
7. Stats strip uses only the plan's allowed facts (2015 · 3 jenjang · Akreditasi A · Kurikulum
   Merdeka). The old "400+ siswa / 500+ prestasi / 8+ negara" counters were unverified and are not
   carried into the new stats block; that content still exists in the page copy where it did before.

## Before screenshots

`/tmp/redesign/before/<lang>-<page>-<width>.png` — 14 pages × 1440 and 390 (headless Chromium).

## Phase log

- **Phase 1** — gold tokens + type system.
- **Phase 2** — component library + `style-guide.html`.
- **Phase 3** — header / utility bar / nav / footer / mobile nav / WA button on all 14 files.
- **Phase 4** — home redesign (ID + EN).

### Phase 4 detail

New home order: hero (3-slide crossfade) → quick tiles → stats → Sekilas → jenjang cards →
Programs (verbatim) → Empat Pilar zigzag → Overseas map (verbatim) → Mitra logos (verbatim) →
Berita + Galeri (verbatim) → PPDB CTA → Kontak.

Deviations from §7.1, all because the copy does not exist or would be invented:

- **No Pengumuman rail** — no announcements exist on the site; the news block shows the three real posts.
- **No Prestasi carousel** — the featured post already covers the only achievement story; a separate
  carousel would duplicate it.
- **Testimoni** skipped (no verified quotes, per the plan's optional/placeholder rule).
- **Berita uses three equal cards**, not 1 featured + 2 compact: only three posts exist, so a
  featured span left a large empty column and unequal card heights.
- **Stats** show only verified facts: 2015 · 3 jenjang · Akreditasi A · Kurikulum Merdeka. Only the
  "3" animates; the year is static so no-JS and in-view states always show 2015.
- Gallery keeps the existing eight photos; the bento now fills every row at 1440/900/700px.
- Hero autoplay pauses on hover/focus and is disabled under `prefers-reduced-motion`.

Home-specific fixes made during QA: gallery row holes, contact email overflow at 320px, hero H1
wrapping at 1024–1180px, MMI/pillar photo reuse, map land contrast, and one `<h1>` per page (slides
2–3 use `.hero-title`).

Cache stamp for Phases 3–4: **`?v=100`** (CSS + JS) on all 14 pages.

## Open questions for the human

- The utility bar now carries 6 small links + language toggle; on ~1024px it is dense. Mobile hides
  the bar entirely (content moves into the slide-in menu).
- The old home had a text-only hero slider. The plan asked for a photo hero; implemented as a
  3-slide crossfade of the same two-column layout, keeping the original three headlines/CTAs.

### Home IA pass (after Phase 4 review)

The first home build still felt padded, so an IA audit was run (see `information-architecture.md`) and a
safe reorder shipped without deleting copy:

- New order: hero → quick → stats → jenjang → sekilas → pilar → programs → overseas → mitra →
  berita → galeri → CTA → contact. The level chooser now comes right after the proof strip.
- `#kabar` split into `#berita` (plain) and `#galeri` (cream); gallery finally has its own anchor.
- Home news cards get real dates + category chips from `berita.html` and link to
  `berita.html#prestasi-onsa|prestasi-olimpiade|prestasi-olimpiade-juara|prestasi-debat|kegiatan-english-talent|kegiatan-market-day`.
  Those six ids were added to both news pages; `.post-card[id]` gets a scroll margin so the sticky header
  does not cover the target.
- Hero slide 2 gained a **Daftar Sekarang** primary action; PPDB is now reachable from all three slides.
- Background rhythm rebalanced: jenjang cream → sekilas paper → pilar cream → programs paper.

Known duplication kept on purpose: Sekilas repeats the four values that the Empat Pilar section explains.
Deleting them is a content decision, so it is logged as an open item, not done.

Cache stamp for this pass: **`?v=101`**.

### Compact home + UT-style chrome (v102–112)

After the first home review the page still read as a stack of boxed modules. This pass keeps the
copy and re-cuts the layout:

- **Navigation** now follows the UT pattern: logo left, menu right, full-width panels anchored to
  the header for *Tentang* and *Sekolah Kami*. Each panel has a short lead plus numbered links with
  one-line descriptions. The panel is `position: static` on its `<li>` and spans the header
  container; the nav list's flex rule is overridden so the links stay in a 2-column grid. Phones
  and tablets ≤1100px keep the slide-in menu.
- **Quick access** stopped being four floating cards: it is a flat service rail (icon + label +
  one-line detail + arrow) with hairlines, normal page flow, no negative overlap.
- **Stats** rebuilt to the UT reading order: the number leads, then a label, then the fine note
  line (e.g. `2015 / Tahun Berdiri / Yayasan Al Mazaya Pelita Asia`). Larger numerals, generous
  padding, dividers only between columns. On phones it is a 2×2 grid with no rules through text.
  The lone `data-count` was removed — a single digit animating from 0 was noise.
- **Overseas** had a stray `</div>` that pushed the partner list out of `.global-split`; the list is
  back in the right column, so the section is 667px instead of 1095px. Partner rows on the home
  band show names + country only; their mixed-colour mini logos were unreadable at 24px.
- **Pattern grounds**: white lattice on the ink bands (utility bar, stats, overseas, footer) and a
  gold-stroke variant on the cream jenjang band, masked so it never reads as wallpaper.
- **De-slop on the home**: one photograph per section (Sekilas collage removed), jenjang shows real
  students (`2527-z1.jpg`), pillar photos remapped to different activities, gallery captions
  removed in favour of alt text, programs rail is a chip row without arrows, hero badge removed
  (the same facts already sit in the benefit chips and stat band), and all home `.reveal` classes
  are gone.
- **Footer** email no longer breaks after `.sch`; program rail gets end padding.

Desktop section heights at 1440 (total **5734px**, was 6231): hero 507 · service 71 · stats 179 ·
jenjang 623 · sekilas 605 · pilar 643 · programs 699 · overseas 667 · berita 689 · close 366.
Phone height is **~9.1k** (was ~13.9k before compacting).

Cache stamp: **`?v=112`**.


### Merge: Sekilas + Empat Pilar → one UT island (v117)

The reference is the UT home page: a single rounded dark panel under the hero holding the big
numbers (`856,444 / Mahasiswa Aktif / Berdasarkan MR 2026 Ganjil…`) with label and note inside the
same block. The first attempt (v115) missed both points — it kept two sections and made four white
cards. Corrected:

- **One section.** `#sekilas` and `#pilar` are now a single `<section id="sekilas">`. `#pilar` is
  kept as the id of the panel so the old anchor still lands. Nothing else on the page changed order.
- **One island.** The four pillars are the four blocks *inside* one rounded ink panel that overlaps
  the bottom of the classroom photo — big gold numeral, value label, pillar title, note. No photos
  inside the panel; the four activity photos still live on `tentang.html`.
- **Values merged, not duplicated.** The four Sekilas values are the labels on the four blocks:
  `01 Nilai Islam` → Fondasi yang Menuntun, `02 Karakter` → Terbentuk dalam Keseharian,
  `03 Akademik` → Membangun Budaya Belajar, `04 Bahasa Inggris` → Berbicara ke Dunia.
  The old value list and the separate “Empat Pilar” heading are gone; the panel carries a small
  “Empat Pilar Utama” header and the old intro line.
- **Layout.** Desktop: copy left, classroom photo right, panel overlapping the photo bottom by 40px,
  four columns inside. ≤980px: stack, panel 2×2. ≤560px: panel one column with number left of the
  text. Button clears the panel on every width.

Desktop section height at 1440: **856px** (was 533 + 652 = 1,185). Page total **5,341px** (was
5,670). Phone: section **1,305px** (was 707 + 918 = 1,625), page total **8,467px** (was 8,786).
Cache stamp: **`?v=118`**.

### v119–v120 — gold stat island, service rail + jenjang removed

Two follow-ups on the UT direction:

- **Stats are now a bright-gold island.** Same number → label → note language as the Sekilas panel,
  but a light gold ground (`gold-200 → gold-300`, white lattice at .16), ink numerals, gold-900
  labels, 24px radius, soft shadow. It sits inside the container instead of running full-bleed.
- **The Program Jenjang section is gone.** The three level rows, the section head and its photo were
  removed from both homes; `jenjang.html` and the “Sekolah Kami” mega panel still carry the three
  levels. The gold island already states `3 / Jenjang Pendidikan / MMI · SMP · SMA`.
- **The service rail is gone too.** The PPDB / Jenjang / Akademik / WhatsApp tiles were removed, so
  the gold island sits directly under the hero. PPDB stays in the hero and utility bar; contact
  stays in the footer and the closing band.

Desktop height at 1440 is now **4,669px** (was 5,341): stats 201 · sekilas+pilar 856 · programs 699
· overseas 667 · berita 689 · close 366. Phone total **7,476px** (was 8,467), stats island 243.
Cache stamp: **`?v=120`**.

### v121 — UT pass 2 (bolder gold, cleaner hero, more air)

- **Gold island** is deeper and heavier: `gold-300 → gold-400`, numerals up to 3.4rem, padding
  28–40px, and the panel now tucks 28px under the hero instead of floating in its own band.
- **Hero cleaned**: the offset gold frame is gone, and the carousel dots are removed (the slides
  still auto-advance; no manual pager). The four benefit chips stay — UT has the same checklist —
  but the icons are now solid gold squares with white checks instead of thin gold rings.
- **Air**: home section padding 49 → 64px, enough to breathe without undoing the compact pass.

Desktop total **4,726px** (hero 489 · stats 189 · sekilas+pilar 885 · programs 728 · overseas 696 ·
berita 718 · close 366). Phone total **7,506px**. Cache stamp: **`?v=121`**.

### v122–v123 — Fasilitas section

New home section between Programs and Overseas (`#fasilitas`, `bg-mist`):

- Split head: kicker “Fasilitas”, heading “Ruang yang Mendukung Belajar”, one line of copy,
  and a “Lihat semua fasilitas →” link to `jenjang.html#fasilitas`.
- Four photo cards, each linking to the facilities section on the jenjang page: **Perpustakaan**
  (bookshelves), **Lab Komputer & IT** (PC room), **Lab Sains** (microscope), **Ruang Kelas**
  (blue chairs). Photos are the ones that actually show the room — the older jenjang mapping had
  several mismatched images (e.g. a fish pond as “indoor field”), so those were not reused.
- Cards are white islands on the mist ground: 4:3 photo flush to the card edge, title + note,
  hover lift and 1.04 photo zoom. 4 columns desktop, 2×2 ≤1000px, 2×2 with tighter padding ≤560px.
- The class name collided with the existing `.facility-card` (which centres and pads), so the home
  cards reset `padding: 0; text-align: left`.

Desktop section height **580px** (total 5,306). Phone section **722px** (total 8,228).
Cache stamp: **`?v=123`**.

### v124 — Fasilitas carousel + fullscreen preview

The four-card grid is replaced with a carousel so every facility can be seen from the home page:

- Six slides: **Perpustakaan**, **Lab Komputer & IT**, **Lab Sains**, **Ruang Kelas**,
  **Lapangan Indoor** (real hall photo), **Taman Sekolah** (pond and greenery). Each is a dark
  photo card on the mist ground with a gold index chip, title and one-line note.
- 3 cards per view on desktop, 2 at ≤1000px, 1 + peek at ≤640px. Header arrows, a `01 / 06`
  counter and a gold progress bar track the position; the track itself is scroll-snap.
- Clicking a card opens a fullscreen preview on an ink backdrop: photo left, title/note/counter
  and a “Lihat halaman fasilitas” link right. Prev/next arrows, ← → keys, Esc, backdrop click
  and a basic focus loop are wired up. Cards keep their `jenjang.html#fasilitas` href as a
  no-JS fallback.
- The screenshot set also corrected two labels from the old jenjang mapping: the pond photo is
  now **Taman Sekolah** (not “Lapangan Indoor”), and the indoor court uses the hall event photo.

Desktop section **681px** (total 5,407). Phone **632px** (total 8,138). Cache stamp: **`?v=124`**.

### v125 — News & Activities merge + Facilities page (IA revision)

The nav now matches the merged/renamed pages instead of describing seven separate destinations.

- **Nav (ID/EN, desktop + mobile + footer):** Beranda · Tentang · Sekolah Kami · Fasilitas ·
  Berita & Aktivitas · PPDB / Home · About · Our School · Facilities · News & Activities · Admission.
  The duplicated “Fasilitas” entry inside the School mega was removed; About still has five anchors.
- **`galeri.html` merged into `berita.html`:** the news list keeps its posts, then `#aktivitas` adds the
  nine-photo bento and the YouTube link, with the filter chips carrying the taxonomy.
- **`akademik.html` repurposed as `fasilitas.html`:** an eight-room explorer (Ruang Kelas, Lab Komputer
  & IT, Lab IPA, Lab Biologi, Perpustakaan, English Zone, Taman Sekolah, Musala) plus supporting
  facility chips. The first room is selected by default so the stage and panel match.
- **Photo/label corrections:** the pond is Taman Sekolah, and the old “Lapangan Indoor” slide was
  replaced by Musala (`quran-academy-r0002997`); no unrelated event photo is used as a room.
- **Home carousel:** six slides now end with Musala before Taman Sekolah; links repointed from
  `jenjang.html#fasilitas` to `fasilitas.html`.
- **Old URLs:** `akademik.html` and `galeri.html` (ID + EN) are `noindex` meta-refresh stubs to the new
  destinations, so bookmarks do not 404.
- Cache: **`?v=125`**. Checked 13 content pages + 4 redirects: no broken files, anchors, duplicate ids
  or tag imbalance; ID/EN nav link sets match.

### v126 — Planned SD in “Sekolah Kami” + list cleanup

- **SD added to the School mega:** MMI Preschool · **SD (Direncanakan 2027 / Planned 2027)** · SMP · SMA.
  The sublabel makes clear it is planned, matching the 2027 entry in `tentang.html#sejarah`.
- **`jenjang.html#sd`:** a new panel between MMI and SMP. It states the 2027 plan in one sentence,
  lists three non-numeric points (continues MMI, bridges to SMP, planned for 2027), and links to the
  timeline. A compact teaser sits under the three running-level cards.
- The overview copy now says three levels are running and SD follows in 2027; no enrolment or
  curriculum specifics were invented.
- **News list cleanup:** the two `posts-group-head` dividers (“Prestasi / Student Achievements” and
  “Kegiatan / Activities & Daya Kreasi”) are gone, so the merged page reads as one stream.
- On phones the facilities page shows its eight room thumbnails in two columns instead of one tall column.
- Home order: the facilities band moved from between Programs and Overseas to immediately before `#berita`, so it now leads straight into News & Activities. Cache: **`?v=126`**. Rechecked 13 content pages + 4 redirects; 1440/390 renders reviewed.


### v127 — Compact news index + tidy activity mosaic

The news page read as a wall of oversized cards: a 2×2 feature, a half-width card with an empty
neighbour, then two full-width posts with near-full-bleed photos. The list is now one compact
hierarchy:

- **Lead story** with the photo beside the text (~330px tall), two **briefs** with 148px thumbnails
  stacked in the right rail, then a **three-card grid** for the remaining posts.
- Titles clamp at two lines (three on the lead) and excerpts at two/three lines. Height at 1440 drops
  from ~7,001px to **3,642px**; at 390 from ~8,883px to **6,185px**.
- The `#aktivitas` bento now fills a clean 4×3 mosaic (2×2 feature + eight squares) with no gaps, and
  phones get a two-column mosaic with one wide feature.
- Cache: **`?v=127`**. Rechecked 13 content pages + 4 redirects; rendered at 1440, 1024 and 390 in
  both languages.
