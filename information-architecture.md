# Information Architecture — Al Mazaya Islamic School

**Scope:** the 14-page static site (7 ID + 7 EN), gold redesign branch.
**Date:** 1 December 2026
**Sources:** current markup on `redesign/gold-ut`, `REDESIGN_PLAN.md`, `FACT_CHECK.md`, nav/footer as shipped in Phase 3.
**Constraint:** same 14 pages, no new URLs, no invented copy or facts.

---

## 1. Executive summary

The site's problem is no longer visual. It is that the home page tells the same story three times and
delays the one decision a prospective parent came to make.

1. **The four pillars are shown twice, two screens apart.** Sekilas lists *Nilai Islam · Karakter ·
   Akademik · Bahasa Inggris*; the very next section is *Empat Pilar* with the same four ideas
   (Islamic Studies · Character Building · Academic Excellence · English Development).
2. **Two program blocks sit back to back with different models and labels.** “Program Jenjang” is
   three level cards; “Program Unggulan / Our Programs” is a tabbed showcase. A parent reads them as
   competing answers to “what do you offer?”.
3. **The level chooser is the fifth block** (~2,100 px down). Institutional narrative comes first,
   the actual comparison second.
4. **Home news is a cul-de-sac.** Six links point to `#`; the posts have no date or detail surface,
   and “Baca selengkapnya” promises a page that does not exist.
5. **News and gallery share one section** with two headings. The gallery has no anchor, and the page
   it belongs to is labelled “Aktivitas Siswa” in navigation.
6. **Labels drift for the same concept**: “Sekolah Kami” (nav) → “Program” (H1) → “Jenjang
   Pendidikan” (title) → “Jenjang” (breadcrumb). Same for Berita / Berita & Prestasi / Berita &
   Kegiatan, and Galeri / Aktivitas Siswa.

Recommended fix, in order: reorder the home into **decide → believe → act**, split news/gallery,
deduplicate the four values against the four pillars, and give news real destinations.

---

## 2. Constraints and what they rule out

| Constraint | Consequence |
| --- | --- |
| 14 pages fixed | No `/programs/mmi` detail pages, no news detail pages, no 404 page. Depth must live in anchors on existing pages. |
| No copy/fact/link changes | Reordering, merging and re-labelling inside existing prose is allowed; deleting duplicate prose needs stakeholder sign-off. |
| ID ⇄ EN parity | Every structural decision must be mirrored in `en/`; anchors keep the same names. |
| Vanilla HTML/CSS/JS | Filters, steppers and accordions are progressive enhancement only. |
| No new facts | No dates, deadlines, counts or testimonials can fill the gaps below. |

---

## 3. Audiences and jobs

Synthesised from page copy and common Indonesian school-site behaviour; no analytics or interviews
were available (see §10).

| Segment | Job to be done | Where they should land |
| --- | --- | --- |
| Prospective parents (SMP/SMA) | Compare levels, check accreditation and cost, start PPDB | Home → Jenjang → PPDB |
| Prospective parents (MMI/preschool) | Verify Montessori partnership and age range | Home → MMI anchor → contact |
| Current parents | Open SHS/JHS virtual class, read news, contact homas | Utility bar / mobile menu → Virtual Class |
| Prospective partners | See overseas programme and partner schools | Home → Overseas/Mitra → Tentang |
| Alumni / public | Read achievements and event coverage | Home → Berita / Galeri |

The home currently serves the first two well, the third only through the utility bar, and the fourth
through a 9,000 px scroll.

---

## 4. Current structure (as shipped)

```
/                          Home (marketing hub, 9 content blocks)
├── tentang.html            About (Sekilas, Sejarah, Visi-Misi, Pilar, Nilai) — anchor hub
├── jenjang.html            Programs / levels (MMI, SMP, SMA, Fasilitas) — anchor hub
├── akademik.html           Academics
├── berita.html             News & achievements (list only)
├── galeri.html             Student activities / photo gallery
├── ppdb.html               Admission
├── style-guide.html        Internal, unlinked
└── en/…                    Mirror of all seven, same filenames
```

Page types: 6 marketing pages + 1 list page + 1 gallery + 1 conversion page. There is **no detail
page type** for news, announcements or events.

Primary nav (7 items, at the skill's limit): Beranda · Tentang · Sekolah Kami · Akademik · Berita ·
Aktivitas Siswa · PPDB.
Utility: WhatsApp · Email · Instagram · YouTube · SHS Class · JHS Class · PPDB Online · ID/EN.
Footer: brand + tagline, Tautan Cepat (all primary links + PPDB), Virtual Class (2), Kontak, Jam
Layanan, socials, Daftar Online, copyright.

---

## 5. Findings

### F1 — Duplicate taxonomy on the home page (highest impact)
Sekilas values and Empat Pilar describe the same four concepts in the same order, two screens apart.
The reader learns nothing new the second time; the page feels padded. Either the four value rows or
the four pillar descriptions should go (content decision), or Sekilas should be reduced to
foundation/history and the collage.

### F2 — Two competing program sections
“Program Jenjang” (cards, 3 levels) and “Program Unggulan / Our Programs” (tabs + carousel of five
offerings) are adjacent and use different visual grammar. Nothing tells the reader that the second
is a *deeper* view of the first. On the ID page the second heading is English, which further reads
as a separate product.

### F3 — Decision order is inverted
The home order is: hero → stats → Sekilas + Pilar → Programs → Facilities → Overseas → Mitra →
News/Gallery → CTA → Contact. The parent's decision (which level) is fifth; the proof that supports
it (pillars, overseas) comes after two long narrative blocks.

### F4 — News is a dead end
All six news links on the home are `href="#"`; the three posts have no dates, authors or detail
pages. “Baca selengkapnya →” is a promise the site cannot keep. This is also true on `berita.html`
(12 `#` links).

### F5 — News and gallery are conflated
Both live inside one `<section id="kabar">` with two `.section-head`s. The gallery has no anchor and
no nav item of its own; the page it summarises is “Aktivitas Siswa”.

### F6 — Label drift across nav, H1, title, breadcrumb
| Concept | Nav | H1 | `<title>` | Breadcrumb / home |
| --- | --- | --- | --- | --- |
| Levels | Sekolah Kami | Program Jenjang | Jenjang Pendidikan SMP & SMA | Jenjang |
| News | Berita | Berita & Prestasi | Berita & Prestasi | Berita & Kegiatan |
| Gallery | Aktivitas Siswa | Aktivitas Siswa | Aktivitas Siswa | Galeri / Momen Berkesan |
| Showcase | — | Our Programs | — | Program Unggulan |
| Admission | PPDB | Penerimaan Peserta Didik Baru | PPDB — Penerimaan Peserta Didik Baru | PPDB |

EN mirrors add “Our School”, “News”, “Student Activities”, “Admission”. None of these are wrong
individually; together they make the site feel assembled from different vocabularies.

### F7 — `jenjang.html` title omits MMI
The title says “SMP & SMA” while the page and the dropdown both include MMI Preschool. Search and
tab labels undersell one third of the offer.

### F8 — Hero rotation buries the conversion message
Slide 3 is the PPDB message; it appears only after 12 seconds. Slides 1–2 are brand/global. The
persistent action should be PPDB, not a timed slide. Copy can stay; hierarchy should change.

### F9 — Current parents are structurally hidden
SHS/JHS Virtual Class is real and used, but lives in the utility bar (hidden on mobile), the mobile
menu and the footer. The four home quick tiles are all prospective-family tasks (PPDB, programs,
academics, contact). There is no current-parent path on the home.

### F10 — Affordances without behaviour
`berita.html` has filter chips (Semua/Prestasi/Kegiatan/Pengumuman) with no data attributes or JS;
`galeri.html` has the same pattern. They look interactive and do nothing. (Phase 5 work, but it
affects trust as soon as the page is reviewed.)

### F11 — Anchors are inconsistent
Home exposes `#sekilas`, `#jenjang`, `#programs`, `#pilar`, `#overseas`, `#mitra`, `#kabar`,
`#ppdb-cta`, `#kontak-info`. The gallery has none; news has `#kabar` but no `#berita`; the showcase
`#programs` is not linked from nav.

### F12 — Breadcrumbs disagree with nav
Inner pages show “Beranda / Jenjang”, “/ Tentang”, etc. Nav says “Sekolah Kami” and “Aktivitas
Siswa”. Breadcrumb labels should match the nav label for the same destination.

---

## 6. Proposed structure (within 14 pages)

Keep the URLs. Promote three pages to true hubs and make the home a router into them.

```
/                         Home — decide, believe, act
├── tentang.html          About hub
│   ├── #yayasan          Sekilas / foundation
│   ├── #sejarah          History (sticky timeline)
│   ├── #visi-misi        Vision & mission
│   ├── #pilar            Four pillars
│   └── #nilai            Values & culture
├── jenjang.html          Programs hub (the “Sekolah Kami” destination)
│   ├── #mmi              MMI Preschool
│   ├── #smp              Junior High
│   ├── #sma              Senior High
│   └── #fasilitas        Facilities
├── akademik.html         Academics
├── berita.html           News index
│   ├── #post-1 … #post-3 Existing posts (stable deep links)
│   └── filters           Semua / Prestasi / Kegiatan (Pengumuman only if content exists)
├── galeri.html           Gallery index
├── ppdb.html             Admission
└── en/…                  Mirror, same anchors
```

Deep links replace new pages: home news cards → `berita.html#post-n`; home gallery → `galeri.html`
and/or `#galeri`. This is the only way to give news a destination without adding pages.

---

## 7. URL structure

Current: flat, lowercase, hyphen-free, stable, EN mirrored under `/en/`.

| URL | Type | Notes |
| --- | --- | --- |
| `/` | home | canonical ID home |
| `/tentang.html` | hub | Indonesian slug |
| `/jenjang.html` | hub | Indonesian slug |
| `/akademik.html` | page | |
| `/berita.html` | list | no detail URLs |
| `/galeri.html` | gallery | |
| `/ppdb.html` | conversion | |
| `/en/tentang.html` | mirror | EN slug is Indonesian |

Rules to keep: one pattern per type, lowercase, stable, no dates. Within the fixed-page constraint,
only two changes are worth making:

1. **Canonical + hreflang** already exist in `<head>`; verify every EN page points back to its ID
   twin and that the ID page lists `x-default`.
2. **If the site ever gains detail pages**, use `/berita/[slug]` and `/jenjang/[level]`; do not put
   dates in news URLs. Out of scope now.

Do **not** rename `jenjang.html` or `tentang.html` for English clarity; the churn and redirect risk
outweigh the benefit at this size.

---

## 8. Navigation specification

**Primary (7):** Beranda · Tentang · Sekolah Kami · Akademik · Berita · Aktivitas Siswa · PPDB.

Recommendations, cheapest first:

1. **Keep the count.** Seven is at the limit but each item maps to a real page.
2. **Align labels, not structure.** Pick one canonical label per concept and use it in nav, H1,
   title and breadcrumb:
   - Levels → **Sekolah Kami** (nav) / **Program Jenjang** (H1) is acceptable only if breadcrumb and
     title also say “Sekolah Kami” or “Program”; today they say “Jenjang”.
   - News → **Berita** everywhere; drop “& Prestasi” from the title or add it to nav (do not do both).
   - Gallery → **Galeri** in nav, or keep **Aktivitas Siswa** everywhere including home; today home
     says “Galeri / Momen Berkesan”.
3. **Breadcrumbs** should use the nav label: “Beranda / Sekolah Kami”, not “Beranda / Jenjang”.
4. **Dropdowns** are good: Tentang (5 anchors) and Sekolah Kami (4 anchors). Consider adding
   “Berita” anchors? No — the news index has no subsections.
5. **Mobile menu** carries PPDB, WhatsApp, Virtual Class and language. Keep. Add the Email link only
   if it fits; socials belong in the footer.
6. **Utility bar**: group Virtual Class under a “Kelas Virtual” label instead of two bare acronyms
   if space allows; the current SHS/JHS pair is opaque to new parents.
7. **Footer**: keep as is; it is the most complete navigation on the site.

**Open label test:** “Sekolah Kami” vs “Program” for the levels hub. The plan chose “Sekolah Kami”,
but the page is 90% program content and the parent's mental model is “program/jenjang”. Test with a
5-second first-click task before changing.

---

## 9. Taxonomy

**Levels (controlled, 3):** MMI Preschool · SMP · SMA. Used in nav dropdown, jenjang anchors, home
cards, program fact boxes. Never mix with “Playgroup/Kinderworld” at the top level; those are
sub-programmes inside MMI.

**News categories (controlled, 2–3):** Prestasi · Kegiatan · (Pengumuman only when a real
announcement exists). The filter chip for Pengumuman must be hidden until there is content; today it
is an empty promise.

**Gallery events (open list):** English Talent Show, Market Day, Overseas Program, Ramadhan Charity
Day, Wisuda & Haflah, HUT Kemerdekaan RI, Olimpiade Sains, English Camp. These are labels, not
filters, until data attributes exist.

**Audience paths (implicit):** prospective family, current family, partner/public. The home currently
encodes only the first; the utility bar encodes the second.

**Metadata that does not exist and must not be invented:** post dates, authors, reading time,
admission deadlines, fees (example data only), student counts.

---

## 10. Home page IA

### Current sequence and role

| # | Block | Job | Issue |
| --- | --- | --- | --- |
| 1 | Hero (3 slides) | proposition | PPDB message is slide 3 |
| 2 | Quick tiles | task shortcuts | all prospective; no current-parent task |
| 3 | Stats | proof | fine |
| 4 | Sekilas | who we are | duplicates pillars; comes before the decision |
| 5 | Jenjang cards | choose level | too late |
| 6 | Our Programs | depth | reads as a second level chooser; English heading on ID |
| 7 | Empat Pilar | why us | repeats Sekilas values |
| 8 | Overseas | global proof | fine |
| 9 | Mitra | partner proof | fine |
| 10 | News + Gallery | freshness/evidence | two headings, dead news links, no anchors |
| 11 | CTA | convert | 9,000 px down |
| 12 | Contact | support | fine |

Total: ~11,000 px at 1440, ~15,000 px at 390.

### Proposed sequence (three acts, all content preserved)

**Act 1 — Decide**
1. Hero. Keep three slides, but make **Daftar Sekarang** a persistent primary action on every slide;
   the PPDB slide becomes reinforcement, not the only place to act.
2. Quick tiles. Keep four. Candidate test: swap “Akademik” for “Kelas Virtual” if current parents are
   a priority; do not guess without data.
3. Stats strip. Keep.
4. **Jenjang cards** — move here, directly after proof. This is the parent's main comparison.

**Act 2 — Believe**
5. **Empat Pilar** — move up; it answers “why this school” immediately after the level choice.
6. **Sekilas** — move after the pillars. Reduce to foundation/history + collage + CTA. The four value
   rows duplicate the pillars; remove them or fold them into the pillar cards (content sign-off
   required).
7. **Programs showcase** — keep, but explicitly subordinate: it is the depth inside the levels, not a
   second chooser. The existing kicker “Program Unggulan” can carry that role if the heading is
   visually smaller than the level cards.
8. **Overseas** and **Mitra** — keep adjacent; they are one “international proof” beat.

**Act 3 — Act**
9. **Berita** — own section, `id="berita"`; three cards; each links to `berita.html#post-n`; remove
   `href="#"`. No dates unless real dates exist.
10. **Galeri** — own section, `id="galeri"`; keep the eight photos and the link to `galeri.html`.
11. **CTA band** and **Kontak** — keep at the end.

This removes no content and changes no facts. It changes the reading order from *about → levels →
programs → why → proof* to *levels → why → about → depth → proof → act*.

### What would make the biggest difference

1. Move Jenjang above Sekilas (pure reorder, low risk).
2. Split News and Gallery into two anchored sections (low risk, fixes F5/F11).
3. Give news cards real destinations (fixes F4; needs `id`s on the three `berita.html` posts).
4. Deduplicate the four Sekilas values against the four pillars (content decision).
5. Make PPDB persistent in the hero (copy preserved, hierarchy changed).

---

## 11. Implementation notes

- Keep all existing anchor IDs; reordering sections does not break inbound links.
- Add `id="berita"` to the news section and `id="galeri"` to the gallery section; update any nav
  that should target them.
- Split the current `#kabar` section at the “Galeri / Momen Berkesan” head; re-close the section and
  alternate `--paper`/`--mist` backgrounds so the rhythm survives.
- Add `id="post-1|2|3"` to the three articles on `berita.html` (and EN), then point home cards at
  them. This is the minimum viable detail surface.
- If filters ship in Phase 5, add `data-cat` and `hidden` handling with a no-JS fallback that shows
  all posts. Do not ship chips that do nothing.
- Breadcrumb text should mirror nav labels; the visual component stays.
- Mobile order follows DOM; confirm the new order after reordering, not just desktop.
- Re-run the §12 checks and cache bump after any CSS/JS/DOM change.

---

## 12. Validation gaps

No analytics, heatmaps, card sort or tree test were available. The mental models above are inferred
from page copy and Indonesian school-site conventions, not measured. Before locking labels:

- **First-click test (5–8 parents):** “You want to compare English programmes in SMP and SMA — where
  do you click?” Wrong first clicks mean “Sekolah Kami” is failing.
- **Tree test:** “Find the SHS virtual class”, “Find the 2026 admission steps”, “Find the Montessori
  preschool age range”.
- **Card sort:** the 8 gallery event labels and the 2 news categories; confirm Prestasi/Kegiatan are
  the right top-level split and that Pengumuman is unnecessary.

Until then, treat “Sekolah Kami” → “Program” and the news/gallery labels as **test candidates**, not
settled decisions.

---

## 13. What shipped (safe pass)

Implemented on `redesign/gold-ut` without deleting any copy:

| Change | Detail |
| --- | --- |
| Reorder | hero → stats → **sekilas + pilar** → programs → overseas + mitra → **fasilitas → berita (+ galeri)** → CTA → contact |
| News / gallery split | `#berita` (plain) and `#galeri` (cream) are separate sections; the old `#kabar` wrapper is gone |
| News destinations | home cards point at `berita.html#<slug>`; six stable post ids added to both news pages (`prestasi-onsa`, `prestasi-olimpiade`, `prestasi-olimpiade-juara`, `prestasi-debat`, `kegiatan-english-talent`, `kegiatan-market-day`) |
| Home news metadata | real dates and category chips copied from `berita.html`; still **no** invented dates |
| Hero CTA | slide 2 now also carries **Daftar Sekarang** (slide 1 already linked to PPDB, slide 3 is the PPDB slide), so the primary action is present on every slide |
| Section rhythm | hero cream → bright-gold stats island → sekilas plain with its ink island → programs plain → facilities mist → overseas ink |

Still open, needs your call:

1. ~~**Sekilas values duplicate Empat Pilar.**~~ Resolved in v117: the two sections are one, and the four
   values are the labels on the four pillar blocks inside the UT-style island.
2. **Label drift** (Sekolah Kami / Program / Jenjang, Berita / Berita & Prestasi / Berita & Kegiatan,
   Galeri / Aktivitas Siswa) — Phase 5, per-page.
3. **“Our Programs” heading on the Indonesian page** is original copy; changing it is a copy edit.
4. **`berita.html` filters** still do nothing (chips with no data attributes). Phase 5.
5. **No current-parent path on the home** except the utility bar. Untested candidate: swap the Akademik quick
   tile for Kelas Virtual.

---

## 14. Compact home + UT chrome (v112)

The home order is unchanged in meaning, but the bottom two bands and the top chrome were re-cut:

| Block | Now |
| --- | --- |
| Top | utility bar → sticky header with two UT-style mega panels (Tentang, Sekolah Kami) |
| Hero | one photo with no offset gold frame, headline, two CTAs, four benefit chips with solid gold check squares; carousel dots removed (slides still auto-advance) |
| Stats | one bright-gold rounded island tucked 28px under the hero: 4 stacks of number → label → note, larger numerals |
| Sekilas + Pilar | one section: copy + CTA + classroom photo, then one rounded ink island holding the four pillars as big-number blocks (01–04, each labelled with one of the former Sekilas values). `#pilar` is the island’s id. |
| Programs | stage + panel, then a scrollable chip rail of 15 programs |
| Facilities | six-slide photo carousel (library, computer lab, science lab, classroom, musala, garden) with prev/next, counter and progress; clicking any card opens a fullscreen preview with keyboard arrows, Esc and a link to `fasilitas.html` |
| Overseas + mitra | map/chips left, partner rows right, same section |
| Kabar + galeri | one 2-column band: news cards left, gallery grid right |
| Close + contact | one gold band: CTA left, contact card right |

Verified at 1440/1024/390: no overflow, no broken anchors, ID/EN keep the same block structure.

---

## 15. Implemented revision — v125 (3 December 2026)

This revision supersedes §4, §6 and §8 where they list pages or primary nav. It was implemented on
`redesign/gold-ut`; the older audit text is kept as history.

### 15.1 Page set

| Page | Role |
| --- | --- |
| `index.html` | Home (decision → proof → action) |
| `tentang.html` | About hub: Sekilas, Sejarah, Visi-Misi, Pilar, Nilai |
| `jenjang.html` | School hub: MMI, SD (planned 2027), SMP, SMA (+ facilities summary) |
| `fasilitas.html` | **Facilities** explorer, new role for the former Academics page |
| `berita.html` | **News & Activities** merged index: posts + `#aktivitas` photo gallery |
| `ppdb.html` | Admission |
| `style-guide.html` | Internal, unlinked |
| `en/…` | Mirrors of the six marketing pages, same filenames and anchors |

`akademik.html` and `galeri.html` (ID + EN) remain only as `noindex` meta-refresh stubs to
`fasilitas.html` and `berita.html#aktivitas`, so old links keep working. The old academic content
(Empat Pilar, Kelas Modern, Program Akademik, Kurikulum) is retired with that page; the pillars remain
on `tentang.html#pilar` and the home, while program levels remain on `jenjang.html`.

### 15.2 Navigation

**Primary (6):** Beranda · Tentang · Sekolah Kami · Fasilitas · Berita & Aktivitas · PPDB.
EN: Home · About · Our School · Facilities · News & Activities · Admission.

- `Tentang` mega: Sekilas, Sejarah, Visi & Misi, Empat Pilar, Nilai & Budaya.
- `Sekolah Kami` mega: MMI Preschool, SD (planned 2027), SMP, SMA. Facilities is no longer duplicated
  inside this panel because it is now a top-level item. The SD entry is labelled as planned, not open.
- Mobile menu and footer quick links mirror the same six items on every page.
- Each page marks exactly one current item; `tentang` and `jenjang` mark their mega parent.

### 15.3 Facilities

- `fasilitas.html#fasilitas` is an eight-room explorer: Ruang Kelas, Lab Komputer & IT, Lab IPA,
  Lab Biologi, Perpustakaan, English Zone, Taman Sekolah, Musala. Each room has a photo, a short
  description and three practical notes. `#dukungan` lists the supporting facilities (English Zone,
  integrated science labs, futsal/basketball courts, internet/WiFi, air-conditioned classrooms,
  virtual class).
- The home `#fasilitas` band now sits immediately before `#berita`, and is a six-slide carousel: Perpustakaan, Lab Komputer & IT, Lab Sains,
  Ruang Kelas, Musala, Taman Sekolah. Clicking a slide opens the fullscreen preview; its fallback and
  “Lihat semua fasilitas” links point to `fasilitas.html`.
- Two mismatched legacy photos were corrected: the pond is labelled **Taman Sekolah**, and the indoor
  court was replaced by the verified **Musala** photo instead of reusing an unrelated event shot.

### 15.5 News & Activities layout

- The two old `posts-group-head` dividers (“Kehidupan Siswa · Prestasi / Student Achievements” and
  “Kehidupan Siswa · Kegiatan / Activities & Daya Kreasi”) are removed; the filter chips carry the
  taxonomy instead, so the merged list reads as one stream.
- The filter chips remain visual placeholders (no filtering JS yet); WordPress will replace the post loop.

### 15.6 News index layout (v127)

The six posts use one consistent, compact hierarchy instead of the old 2×2 feature plus full-width rows:

- **Lead story** (`news-lead`): image and text side by side, ~330px tall at desktop.
- **Two briefs** (`news-brief`): 148px thumbnail beside the text, stacked in the right rail.
- **Three-card grid** (`news-grid`): equal 16:10 cards for the remaining posts.
- Titles clamp at two lines and excerpts at two/three lines, so the six-item list stays ~1,276px tall
  at 1440 (was over 2,600px). At ≤1080 the layout becomes one column, briefs go two-up, and the last
  grid card widens; at ≤680 everything stacks and briefs keep their small thumbnails.
- The `#aktivitas` bento is normalised to a clean 4×3 mosaic (2×2 feature + eight square photos), so
  there are no leftover holes; phones use a two-column mosaic with one wide feature.

### 15.7 Planned SD level (v126)

`ABOUT_US.md` records SD Al Mazaya as planned for **2027**, so it is added to the “Sekolah Kami”
mega menu and as `jenjang.html#sd` without implying that it is already open:

- Nav label: **SD** / **Elementary**, with the sublabel **Direncanakan 2027** / **Planned 2027**.
- The levels page keeps its three running-level cards, then adds a compact SD teaser and a dedicated
  `#sd` panel with the 2027 target, a short plan statement, three non-numeric points, and a link to
  `tentang.html#sejarah` (where the same 2027 plan appears in the timeline).
- No new dates, enrolment claims or curriculum specifics were invented.

### 15.8 Links and cache

All internal links point at `fasilitas.html` or `berita.html#aktivitas`. No page links to
`jenjang.html#fasilitas` any more. CSS/JS cache stamp is **`?v=127`** on every content page.
