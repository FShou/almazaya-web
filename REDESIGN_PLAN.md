# Al Mazaya — Visual Redesign Plan (Gold Brand, UT-style Layout)

> **For the implementing agent (DeepSeek).** Read this whole file before touching code.
> This is a *re-skin + re-layout* of the existing static prototype, not a content rewrite.
> Work in the phases listed in §11, commit after each phase, and run the checks in §12 every time.

---

## 0. Why this redesign

The stakeholder no longer wants navy blue. **Gold is the brand color.** They want the site to feel like
**https://www.ut.ac.id** (Universitas Terbuka): a clean, light, institutional site with a utility bar,
a big confident hero, quick-access tiles, a stats strip, news/announcement blocks, and a dark footer.

What we take from UT is **structure and rhythm**, not assets. Do **not** copy UT's images, logos, text,
or code. Everything below is our own implementation.

### Hard constraints (do not break)

1. **Same 14 pages** (7 ID + 7 EN under `en/`): `index, tentang, jenjang, akademik, berita, galeri, ppdb`.
2. **Do not change copy/facts.** Text content, links, WhatsApp/email/IG/YouTube/PSB URLs stay exactly as they are.
   You may add short UI microcopy (button labels, section kickers) in both ID and EN.
3. **ID ⇄ EN parity.** Every HTML change made to an ID page is made to its EN mirror.
4. **Vanilla HTML/CSS/JS only.** No frameworks, no build step, no Tailwind, no jQuery. Google Fonts is the only external dependency.
5. **Phase 2 must stay easy** (port to WP block theme): keep one `assets/css/style.css`, tokens as CSS variables in `:root`,
   semantic class names, no inline styles except where already present.
6. **No navy anywhere.** Search the CSS for `#10294A`, `#0A1D36`, `navy`, `#0f2`, `rgb(16, 41, 74)` and eliminate every instance.
   Logos are image files and keep their own colors — that is fine (they sit on white).
7. **Do not invent facts or numbers.** Stats, testimonials, partner logos, and awards must come from existing content or be
   clearly marked placeholders (see §9). `FACT_CHECK.md` lists unverified claims — do not add new ones.
8. **Cache-bust:** current stamp is `?v=64`. Bump to `?v=65` on every CSS/JS `<link>`/`<script>` in all 14 files at the end of each phase that changes CSS/JS.

---

## 1. What we observed on the UT reference (structure only)

Observed from the live ut.ac.id homepage content/markup. Exact UT font names and hex values were **not** verified —
we are not copying them anyway; use our tokens in §2–§3.

| UT pattern | What it is | Our adaptation |
|---|---|---|
| **Utility bar** on top | Small bar: "Pendaftaran Mahasiswa Baru" link, language switch, search, social icons | Thin bar: WhatsApp · email · social icons · ID⇄EN toggle · PPDB link |
| **Main header** | Logo left, long nav with **mega-menu dropdowns** (Profil / Akademik / Layanan…) | Logo strip left, 7 nav items, **simple dropdowns** only where sub-pages exist (see §6.2) |
| **Hero** | Big headline ("Kuliah Fleksibel Sesuai Gayamu!"), 2 CTAs ("Pilih Prodimu", "Daftar Sekarang"), 4 short benefit bullets, large photo on the right | Same composition with our headline, 2 CTAs, 4 benefit chips, real school photo |
| **Stats counters** | Large animated numbers (active students, countries, alumni…) | Counter strip with **only verifiable numbers** |
| **Promo/quick cards** | Image-led cards with a short blurb + button (Kurikulum Baru, UT Daerah, SALUT) | 4 quick-access tiles (PPDB, Jenjang, Akademik, Hubungi) |
| **News** | 2-up image cards with title, date, category chip, "Selengkapnya" | Featured + secondary news cards, date + category chip |
| **Announcement / Article lists** | Compact text rows with title, date, tag | `Pengumuman` + `Kegiatan` list columns |
| **Testimonials ("Apa Kata Mereka")** | Portrait + quote carousel | Optional section, placeholder-labelled (§9) |
| **Partners / Recognition** | Logo/badge band | `Rekognisi & Mitra` strip, placeholder-labelled |
| **Footer** | Dark footer, white logo, address, hotline, social, link rows, copyright | Dark **warm-ink** footer, gold link accents |

Overall feel: **light, airy, high-contrast, generous whitespace, strong typographic hierarchy, one accent color.**
Gold must feel premium, not yellow-cartoonish — see §2 for how.

---

## 2. Color system (replace the whole palette)

Gold is the brand. Gold on white has **poor text contrast**, so we split gold into a *fill gold* and a *text gold*.

### 2.1 Tokens — paste into `:root` in `style.css` (replace the old palette)

```css
:root {
  /* GOLD SCALE — brand */
  --gold-50:  #FBF7E8;   /* tinted backgrounds */
  --gold-100: #F5EBC4;   /* chips, soft fills */
  --gold-200: #EEDC9C;
  --gold-300: #E8CE7A;   /* hover accents (old --gold-soft) */
  --gold-400: #D9B84A;
  --gold-500: #C9A227;   /* PRIMARY BRAND — fills, buttons, big accents */
  --gold-600: #A8861A;   /* button hover, icons on white */
  --gold-700: #876A12;   /* TEXT gold on white (contrast ≈ 5:1) — links, kickers, numerals */
  --gold-800: #5E4A0C;
  --gold-900: #3A2D06;

  /* WARM NEUTRALS — replace navy + cool grays */
  --ink:       #1C1710;  /* headings, dark sections, footer (warm near-black) */
  --ink-soft:  #2A2318;  /* dark section hover/alt */
  --text:      #3D3526;  /* body text */
  --muted:     #6B6350;  /* captions, meta */
  --line:      #E7DFC8;  /* borders, rules */
  --cream:     #FAF7EF;  /* light section bg (replaces --mist) */
  --sand:      #F2ECDC;  /* alternate light section bg */
  --paper:     #FFFFFF;

  /* STATE */
  --focus: #876A12;      /* focus ring color */
  --success: #2E7D32;    /* form/status only, rare */

  /* SHAPE & ELEVATION */
  --radius-sm: 6px;
  --radius:    12px;
  --radius-lg: 20px;
  --shadow-sm: 0 1px 2px rgba(28,23,16,.06), 0 1px 3px rgba(28,23,16,.08);
  --shadow:    0 8px 24px rgba(28,23,16,.08);
  --shadow-lg: 0 20px 48px rgba(28,23,16,.14);
  --gold-glow: 0 10px 30px rgba(201,162,39,.35);

  /* LAYOUT */
  --container: 1200px;
  --gutter: clamp(16px, 4vw, 32px);
  --header-h: 76px;      /* keep this var name: timeline sticky logic depends on it */
  --utility-h: 38px;
}
```

### 2.2 Backward-compat aliases (so old class rules don't break mid-migration)

Keep these **temporarily** at the bottom of `:root`, then delete them in Phase 7 once nothing references them:

```css
  --navy: var(--ink);  --navy-deep: var(--ink-soft);
  --gold: var(--gold-500); --gold-soft: var(--gold-300);
  --mist: var(--cream); --slate: var(--text);
```

### 2.3 Usage rules (follow strictly)

- **Page background:** `--paper` and `--cream` alternate. Max one `--sand` band per page.
- **Dark sections** (CTA band alt, footer, 1 feature panel per page): `--ink` background, text `#F5F0E1`, accents `--gold-400`/`--gold-300`.
- **Buttons:** primary = fill `--gold-500`, text `--ink` (contrast ≈ 7:1), hover `--gold-600` + `--gold-glow`.
  Secondary = transparent, 2px `--ink` border, text `--ink`, hover fill `--ink` text `--gold-300`.
  On dark: secondary border `--gold-300`, text `--gold-300`.
- **Never** put `--gold-500` as *text* on white. Use `--gold-700` for gold text on light backgrounds.
- **Never** put white text on `--gold-500`. Use `--ink`.
- **Headings** are `--ink`. **Dual-tone headings**: second half in `--gold-700` (light bg) or `--gold-400` (dark bg).
- **Links in body copy:** `--gold-700`, underline on hover, visited same color.
- **Teal/green accents** previously used for MMI/halls: remove. Differentiate MMI / SMP / SMA by **label chip + icon + subtle tint**
  (`--gold-50` / `--cream` / `--sand`), not by hue.
- **Photo overlays/scrims:** use `linear-gradient(to top, rgba(28,23,16,.75), rgba(28,23,16,0))` — warm black, never blue-black.
- **Gradients:** only gold→gold-soft (`linear-gradient(135deg, var(--gold-500), var(--gold-300))`) on one hero accent and the CTA band. No rainbow, no navy→gold.

---

## 3. Typography

Current: Ubuntu 300–800. Replace.

### 3.1 Font choices

| Role | Font | Weights | Why |
|---|---|---|---|
| Headings / UI / buttons / nav | **Plus Jakarta Sans** | 500, 600, 700, 800 | Modern, institutional, very good Latin legibility, friendly with Indonesian text |
| Body / paragraphs | **Inter** | 400, 500, 600 | Neutral, excellent at small sizes, tabular numerals for stats |
| Arabic accents (watermarks, bismillah, `رؤية`) | **Amiri** | 400, 700 | Classical Naskh; pairs well with gold |

Single `<link>` in every page `<head>` (replace the old Ubuntu link; keep `preconnect`):

```html
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Amiri:wght@400;700&family=Inter:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
```

```css
:root {
  --font-head: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
  --font-body: "Inter", system-ui, -apple-system, "Segoe UI", sans-serif;
  --font-ar:   "Amiri", "Noto Naskh Arabic", serif;
}
body { font-family: var(--font-body); color: var(--text); font-size: 1rem; line-height: 1.7; }
h1,h2,h3,h4,h5,h6,.btn,.main-nav a,.kicker { font-family: var(--font-head); color: var(--ink); }
```

### 3.2 Type scale (fluid)

| Token | Size | Line-height | Weight | Use |
|---|---|---|---|---|
| `--fs-display` | `clamp(2.5rem, 5vw + 1rem, 4.25rem)` | 1.08 | 800 | Home hero h1 only |
| `--fs-h1` | `clamp(2rem, 3.2vw + 1rem, 3rem)` | 1.12 | 800 | Page hero h1 |
| `--fs-h2` | `clamp(1.6rem, 2vw + 1rem, 2.25rem)` | 1.2 | 700 | Section titles |
| `--fs-h3` | `clamp(1.2rem, .8vw + 1rem, 1.5rem)` | 1.3 | 700 | Card titles |
| `--fs-h4` | `1.125rem` | 1.4 | 600 | Sub-heads, list titles |
| `--fs-lead` | `clamp(1.05rem, .5vw + 1rem, 1.25rem)` | 1.65 | 400 | Lead paragraph under h1/h2 |
| `--fs-body` | `1rem` | 1.7 | 400 | Body |
| `--fs-small` | `.875rem` | 1.55 | 500 | Meta, captions, chips |
| `--fs-kicker` | `.78rem` | 1.2 | 700 | Section kicker, UPPERCASE, `letter-spacing: .14em`, color `--gold-700` |

Rules:
- Max line length for paragraphs: `max-width: 68ch`.
- Headings: `letter-spacing: -0.015em` (h1/display `-0.025em`), `text-wrap: balance`.
- Paragraphs: `text-wrap: pretty`.
- Stats numerals: `font-family: var(--font-head); font-variant-numeric: tabular-nums; font-weight: 800`.
- Arabic text: `font-family: var(--font-ar); direction: rtl; line-height: 1.6`.
- Do **not** use more than 2 font weights within one card.

---

## 4. Spacing, grid, and shape

- **Container:** `width: min(100% - 2*var(--gutter), var(--container)); margin-inline: auto;`
- **Section padding:** `padding-block: clamp(64px, 8vw, 112px)`. Tighter variant (lists, strips): `clamp(40px, 5vw, 72px)`.
- **Spacing scale (use only these):** 4, 8, 12, 16, 24, 32, 48, 64, 96, 128 px (define `--sp-1`…`--sp-10`).
- **Grid:** 12-col CSS grid on desktop for asymmetric sections; `grid-template-columns: repeat(auto-fit, minmax(260px, 1fr))` for card grids.
- **Breakpoints:** `1200 / 960 / 640` (keep existing 960 and 640 — mobile nav and timeline already depend on them).
- **Cards:** white bg, `1px solid var(--line)`, `--radius`, `--shadow-sm`; hover → `translateY(-4px)` + `--shadow` + border `--gold-300`.
- **Section headings** pattern (use everywhere):
  ```html
  <div class="section-head">
    <span class="kicker">Tentang Kami</span>
    <h2>Pendidikan <span class="gold">berkarakter</span> sejak dini</h2>
    <p class="lead">…</p>
  </div>
  ```
  Left-aligned by default; centered only for CTA band and stats strip.
- **Decorative gold rule:** `3px × 56px` `--gold-500` bar under kickers/h2 where useful. Don't overuse.
- **Motion:** keep scroll-reveal; durations 400–600ms, `cubic-bezier(.2,.7,.2,1)`. Everything animated must be disabled under `@media (prefers-reduced-motion: reduce)`.

---

## 5. Component library (build these first, reuse everywhere)

Create a clearly commented section in `style.css` for each. Reuse existing class names where they exist; add new ones as listed.

| Component | Class(es) | Spec |
|---|---|---|
| Button | `.btn`, `.btn-primary`, `.btn-outline`, `.btn-ghost`, `.btn-lg` | 48px tall (`.btn-lg` 56px), `--radius-sm` to pill (`border-radius: 999px` for hero CTAs only), 600 weight, icon-gap 8px |
| Chip | `.chip`, `.chip-gold`, `.chip-ink` | pill, `--fs-small`, `--gold-100` bg + `--gold-800` text |
| Kicker | `.kicker` | §3.2 |
| Section head | `.section-head` | §4 |
| Card | `.card`, `.card-media`, `.card-body` | §4; media 16:10, `object-fit:cover` |
| Quick tile | `.quick-tile` | icon (inline SVG, 28px, `--gold-600`) + title + 1-line blurb + arrow; `--cream` bg → hover gold-50 + gold border |
| Stat | `.stat`, `.stat-num`, `.stat-label` | see §7 |
| Post card | `.post-card` | thumb + chip (category) + date + title (2-line clamp) + "Selengkapnya →" |
| List row | `.list-row` | date block + title + tag; 1px `--line` dividers |
| Hero | `.hero`, `.hero-inner`, `.hero-media`, `.hero-benefits` | see §7.1 |
| Page hero | `.page-hero` | breadcrumb + h1 + lead; `--cream` bg with a faint gold geometric pattern (SVG/CSS, ≤4% opacity) |
| CTA band | `.cta-band` | gold gradient bg, ink text, one primary-ink button |
| Footer | `.site-footer` | §8 |
| Icon set | inline SVG, stroke 1.75, 24px viewBox | no icon fonts, no emoji |

All interactive elements: visible focus ring `outline: 3px solid var(--focus); outline-offset: 3px;`. Touch targets ≥ 44px.

---

## 6. Header & navigation (global — all 14 files)

### 6.1 Structure (two tiers, like UT)

```
┌ .utility-bar  (38px, bg --ink, text #F5F0E1) ───────────────────────────────┐
│  ☎ WhatsApp · ✉ humas@… · [IG][YT]                         PPDB Online ↗ │ ID|EN │
└─────────────────────────────────────────────────────────────────────────────┘
┌ .site-header  (76px, bg #fff, border-bottom 1px --line, sticky) ────────────┐
│ [Yayasan][AMZ][MMI] logos   Beranda  Tentang  Sekolah Kami  Akademik  Berita  Aktivitas Siswa  PPDB │
└─────────────────────────────────────────────────────────────────────────────┘
```

- The **utility bar scrolls away**; only `.site-header` is sticky (`top:0`). Keep `--header-h` = 76px since the Sejarah timeline uses it for sticky offsets.
- **ID⇄EN toggle moves into the utility bar** (right side). Remove the old absolutely-positioned toggle in the header. Keep the existing toggle *logic/links*.
- **PPDB Online** link in the utility bar → `https://psb.almazayaislamicschool.sch.id` (existing URL).
- ⚠️ **Decision flagged to the human:** on 3 Sep 2026 the stakeholder asked to remove the "Daftar Sekarang" CTA pill from the header. UT-style puts a prominent registration CTA in the utility bar. Implement it **in the utility bar only** (small text link + gold pill) and keep the main header CTA-free. If the human objects, remove the utility-bar pill.
- Active page item: `--gold-700` text + 3px `--gold-500` underline bar (bottom of header). Hover: same underline animated from left.
- Nav typography: Plus Jakarta Sans 600, 15px, letter-spacing `.01em`, padding `0 14px`. Must fit 7 items at 1200px without wrapping; below 1100px reduce padding to 10px.
- Logos: keep the 3-logo strip. The old `-100px` desktop shift is **removed** — logos sit in the normal flow, left aligned in the container. Logo heights: Yayasan/AMZ 44px, MMI 52px; gap 12px; thin 1px vertical `--line` dividers between logos.
- White background always (no transparency). On scroll add `--shadow-sm`.

### 6.2 Dropdowns (desktop ≥ 961px)

Only for items that have real sub-anchors (no empty menus):
- **Tentang:** Sekilas · Sejarah · Visi & Misi · Empat Pilar · Nilai & Budaya (anchors already exist on `tentang.html`)
- **Sekolah Kami:** MMI Preschool · SMP · SMA · Fasilitas (anchors on `jenjang.html`)
- Others: plain links.

Dropdown panel: white, `--radius`, `--shadow-lg`, 1px `--line`, 3px `--gold-500` top border, items 14px/600 with gold left bar on hover. Open on hover **and** keyboard focus-within; `aria-haspopup`, `aria-expanded` toggled by JS for touch/keyboard. Escape closes.

### 6.3 Mobile (≤ 960px)

Keep the existing off-canvas `.mobile-nav` mechanics (slide-in, scroll lock, close button, z-index 9999) but restyle:
- Panel bg `--paper` (light) **or** `--ink` — choose `--ink` with `--gold-300` links for strong contrast with the light page; large 18px/600 links, 1px `rgba(255,255,255,.08)` dividers.
- Show ID⇄EN toggle and WhatsApp + PPDB buttons at the bottom of the panel.
- Utility bar is **hidden** on mobile (its content lives in the panel).
- Brand text centered between burger and toggle is dropped; show the AMZ + MMI logos only (34px).

### 6.4 Floating WhatsApp button

Keep. Restyle: 56px circle, `--gold-500` bg, `--ink` WhatsApp glyph, `--gold-glow`, bottom-right 20px, with a "Hubungi Kami" label that expands on hover (desktop). Must not overlap the footer on mobile (add `padding-bottom` to `body` ≈ 72px ≤640px).

---

## 7. Page-by-page layout specs

### 7.1 Home (`index.html` / `en/index.html`) — section order

1. **Utility bar + header** (§6)
2. **Hero** — two columns (`1.05fr / .95fr`, gap 48px), `--cream` background with a soft radial gold glow top-right.
   - Left: kicker (school name), **display h1 dual-tone** (second line in `--gold-700`), lead paragraph (max 52ch), two CTAs (`btn-primary btn-lg` → PPDB, `btn-outline btn-lg` → `jenjang.html`), then **4 benefit chips** in a 2×2 grid with check icons (use only: *Akreditasi A · Kurikulum Merdeka · Pembinaan Karakter Islami · English Development* — all already stated on the site).
   - Right: large rounded photo (`--radius-lg`, aspect 4:5) from `assets/img/` (pick the best student/school photo already used on the site), with a floating gold badge ("Akreditasi A") and a small offset gold frame (`::before`, 2px `--gold-400`, translated 16px). Replace the current text-only slider; if the existing slider JS is kept, convert it to a **3-slide crossfade** of the same layout (autoplay 6s, pause on hover, dots in gold, respects reduced motion).
   - Mobile: stack; image first at 16:10, then text.
3. **Quick-access tiles** — 4 tiles overlapping the hero bottom edge by `-48px` (negative margin) on desktop: *PPDB Online · Jenjang Pendidikan · Akademik · Hubungi Kami (WhatsApp)*. 4 columns → 2 → 1.
4. **Stats strip** — `--ink` background, 4 columns, gold numerals (see §9 for allowed numbers), count-up on first view (JS, `IntersectionObserver`, ≤1.2s, skipped under reduced motion; final number must be in the HTML for no-JS).
5. **Sekilas Al Mazaya** — asymmetric split: left kicker + h2 + 2 short paragraphs + CTA link; right: photo collage (2 overlapping rounded photos).
6. **Jenjang cards** (MMI / SMP / SMA) — 3 equal cards; image on top, level chip, title, 1-line description, "Lihat program →". Keep the existing fan-out animation **only if** it still works with the new card design; otherwise replace with the standard stagger reveal. Remove teal/navy card fills.
7. **Empat Pilar** — keep the proven `story-chapter` zigzag; recolor: medallions `--gold-500` fill + `--ink` numeral; ghost numerals `--gold-100`; bridge quote on `--ink` panel with `--gold-300` text.
8. **Kelas Modern showcase** (`mc-stage` + lightbox) — keep behavior; restyle tabs as gold-underline pills; lightbox backdrop `rgba(28,23,16,.92)`.
9. **Berita & Pengumuman** — 2-column: left (2/3) = 1 featured post card (large) + 2 compact; right (1/3) = `Pengumuman` list rows. Header row with "Lihat semua →".
10. **Prestasi** — horizontal scroll-snap card carousel (touch + arrows), each card = photo + award chip + short title.
11. **Testimoni** *(optional, placeholder-labelled — §9)*
12. **Rekognisi & Mitra** strip — grayscale→color logo row (placeholder tiles if no real logos).
13. **CTA band** — gold gradient, h2 "Bergabung bersama Al Mazaya", 1 ink button → PPDB, 1 outline button → WhatsApp.
14. **Kontak strip** + **Footer** (§8)

### 7.2 Tentang
- `.page-hero` (breadcrumb, h1, lead). Sticky sub-nav under it: white bar, 1px `--line` bottom, active link gold underline.
- Keep section order: Sekilas → Sejarah → Visi-Misi → Empat Pilar → Nilai & Budaya.
- **Sekilas:** keep `intro-lead` + `intro-stats` split; numerals `.fd` in `--gold-700`, 1px `--line` rules.
- **Sejarah (sticky full-screen slides):** keep the mechanics **exactly** (`.hist-row` sticky at `var(--header-h)`, `min-height: calc(100vh - var(--header-h))`, `.hist-photo { position:relative; overflow:hidden }`, captions in `.gal-label`). Restyle only: backgrounds alternate `--paper` / `--cream` / `--gold-50` (no teal/navy gradients), outlined year in `--gold-400` stroke (`-webkit-text-stroke: 2px`), tag chips gold. ⚠️ Do **not** break the sticky offset: it must stay `top: var(--header-h)`; if the header height changes, update the variable, not the rule.
- **Visi-Misi (`vm-split`):** Vision panel → `--ink` bg, `--gold-300` oversized quote mark, Arabic watermark in `--gold-500` at 10% opacity; Mission panel white, numerals 01–04 in `--gold-700`.
- **Values editorial strip:** keep; numerals `--gold-500`, rules `--line`.
- **Budaya visual:** photos left, `--ink` panel right with gold numbered rows.

### 7.3 Sekolah Kami (`jenjang`)
- `.page-hero`, then three level sections (MMI → SMP → SMA) each as alternating `--paper`/`--cream` bands with: level chip, h2, lead, **programs as a card grid** (image-top cards), key facts as a 2×2 "fact box" (white, gold top border), and a CTA link.
- `#fasilitas` gallery: masonry-ish grid, hover zoom 1.04, caption scrim warm-black, facility chips in `--gold-100`.
- MMI contact info (0811-465-4040, IG) in a boxed contact card.

### 7.4 Akademik
- `.page-hero`; Empat Pilar as 4 `.card`s with large gold numerals; `mc-stage` showcase (same as home); Program Akademik as a 4-card grid (MMI/SMP/SMA/Virtual Class); Kurikulum & Pembinaan Kompetisi as a split block with checklist (gold check icons). Keep `mc-*` JS behavior.

### 7.5 Berita
- `.page-hero`, then filter chips (**Semua · Prestasi · Kegiatan**, JS filter by `data-cat`; graceful no-JS = show all).
- Grid of `.post-card`s with the existing group dividers (`.posts-group-head`) restyled: kicker + 1px rule + count. Feature span for the first card of each group stays (`.post-card:nth-of-type(1)` logic).
- Pagination placeholder row (static "← 1 2 3 →", disabled look) — decorative only.

### 7.6 Aktivitas Siswa (`galeri`)
- `.page-hero`; filter chips by event; responsive photo grid (3 → 2 → 1) with the lightbox from the showcase reused if feasible (else hover caption only). Captions remain `.gal-label` over a bottom scrim.

### 7.7 PPDB
- `.page-hero` with a prominent gold `btn-lg` "Daftar Online" → psb subdomain.
- Steps as a **horizontal stepper** (4–5 steps, numbered gold circles joined by a 2px `--line` line; vertical on mobile).
- Jadwal table: zebra rows `--cream`, header row `--ink` with `--gold-300` text; sticky first column on mobile with horizontal scroll wrapper. Keep the "example data" disclosure visible.
- Biaya in 2–3 pricing-style cards (**example data only — keep the placeholder disclaimer**).
- FAQ accordion (native `<details>`/`<summary>` styled; plus/minus icon in gold). Only reuse existing Q&A; if none exists, skip the section.
- Sticky mobile bottom CTA bar ("Daftar Sekarang" + WhatsApp) — ≤640px only.

---

## 8. Footer (all pages)

- Background `--ink`, text `#D9D2BE`, headings `--gold-300`, links hover `--gold-300` with underline.
- **Layout (desktop):** 4 columns — (1) logo strip on a white rounded island (keep 3-logo strip, `max-width: 260px`, `space-between`) + school name + 2-line address; (2) *Tautan Cepat* (same 7 nav links); (3) *Kontak* (WhatsApp, email, address); (4) *Ikuti Kami* (IG, YouTube icons in 40px gold-outline circles → gold fill on hover).
- Sub-footer: 1px `rgba(255,255,255,.1)` rule, copyright left, "Yayasan Al Mazaya Pelita Asia" right.
- Mobile: single column, accordion not required.
- Remove any navy remnants from the old footer.

---

## 9. Content rules for new UI blocks

| Block | Rule |
|---|---|
| **Stats strip** | Use only facts already on the site: *Tahun berdiri 2015*, *3 Jenjang (MMI · SMP · SMA)*, *Akreditasi A*, *Kurikulum Merdeka*. No student/alumni counts. Mark any number that isn't certain with `<!-- TODO verify -->`. |
| **Testimoni** | No fabricated quotes or names. If no real testimonials exist, either omit the section or render clearly labelled placeholder cards ("Testimoni orangtua — menunggu konten dari sekolah") with `.is-placeholder` (dashed border, muted). Default: **omit**. |
| **Rekognisi & Mitra** | Only real logos available in `assets/img/`. Otherwise omit or use placeholder tiles labelled "Logo mitra". |
| **Pengumuman** | Reuse existing news/PPDB info rows; don't invent dates. |
| **Hero benefits** | Only the 4 verified chips in §7.1. |
| **Photos** | Use the existing 43 files in `assets/img/`. Don't hotlink. Add `loading="lazy"` (not on hero), `width`/`height` attributes, meaningful `alt` text in ID and EN. |

---

## 10. Accessibility, performance, quality bars

- WCAG AA contrast everywhere: body text ≥ 4.5:1; large text ≥ 3:1. Verified pairings: `--ink` on `--gold-500` ≈ 7:1; `--gold-700` on white ≈ 5:1. **Never** `--gold-500` text on white/cream.
- Semantic landmarks: `<header>`, `<nav aria-label>`, `<main>`, `<footer>`; one `<h1>` per page; headings in order.
- Skip link: "Lewati ke konten" at top, visible on focus.
- All icons decorative → `aria-hidden="true"`; icon-only buttons get `aria-label`.
- Images: WebP/JPEG only as already present; `object-fit: cover`; no layout shift (set aspect-ratio).
- Fonts: `display=swap`; no more than 3 families (done). Preload not required.
- JS: no new dependencies; ≤ ~250 lines added to `main.js`; all features degrade without JS (content visible, menus reachable).
- Lighthouse targets on desktop (local, headless): Performance ≥ 90, Accessibility ≥ 95, Best Practices ≥ 95, SEO ≥ 95.
- No horizontal scroll at 320px width. Test at **1440 / 1200 / 1024 / 768 / 390 / 320**.

---

## 11. Execution order (commit after each phase)

> Run the dev server: `python3 -m http.server 8765` in repo root. Work on a branch: `git checkout -b redesign/gold-ut`.

**Phase 0 — Prep (read-only + snapshot)**
- Read: `PLAN.md`, `STATUS.md`, `FACT_CHECK.md`, `assets/css/style.css`, `assets/js/main.js`, `index.html`, `tentang.html`.
- List every selector in `style.css` that uses navy/old palette (`grep -n` for `navy|10294A|0A1D36|mist|slate|teal`). Record in `REDESIGN_NOTES.md`.
- Screenshot all 14 pages at 1440 and 390 into `/tmp/redesign/before/` for comparison (headless Chromium).

**Phase 1 — Tokens & typography**
- Replace palette + add token set (§2, §3, §4) in `:root`; add compat aliases (§2.2).
- Swap Google Fonts `<link>` on all 14 pages (scripted, idempotent).
- Update `body`/heading base styles, type scale utilities, focus styles, reduced-motion block.
- Bump cache `v=65`. Commit: `feat(design): gold tokens + type system`.

**Phase 2 — Component library**
- Implement §5 components in `style.css` (buttons, chips, cards, section-head, stat, quick-tile, page-hero, cta-band).
- Create `style-guide.html` (internal, not linked) showing every component in both light and dark contexts. Use it to review before wiring pages.
- Commit: `feat(design): component library`.

**Phase 3 — Header, utility bar, nav, footer, mobile nav, WA button (all 14 files)**
- Write the new header/utility/footer HTML **once** as a canonical snippet, then inject into all pages with a script (Python) that replaces content between stable anchors (e.g. `<header …>…</header>`). Set correct relative paths for `en/` pages and correct active-nav item per page.
- Implement dropdowns + keyboard handling in `main.js`; restyle mobile nav.
- Verify ID⇄EN toggle still maps each page to its mirror.
- Commit: `feat(design): new header/footer system`.

**Phase 4 — Home page**
- Rebuild §7.1 sections in order (ID first, then mirror to EN). Recolor reused sections (story chapters, mc-stage).
- Add stats counter + scroll-snap carousel JS.
- Commit: `feat(design): home redesign`.

**Phase 5 — Inner pages**
- Order: `tentang` → `jenjang` → `akademik` → `berita` → `galeri` → `ppdb` (ID then EN each).
- After each page: run §12 checks.
- Commit per page: `feat(design): <page> redesign`.

**Phase 6 — Polish**
- Consistent spacing audit, hover/focus states, reveal timing, image aspect ratios, dark-section contrast, print stylesheet (hide header/footer/WA).
- Commit: `chore(design): polish`.

**Phase 7 — Cleanup & handoff**
- Delete compat aliases (§2.2) and every dead selector. `grep` must return **0** matches for `navy|10294A|0A1D36`.
- Final cache bump if CSS changed; update `STATUS.md` (new section "Gold redesign — dd Mon 2026") and `PLAN.md` palette table (§Brand) to the gold tokens.
- Move `style-guide.html` to `docs/` or delete.
- Commit: `chore(design): cleanup + docs`. Open a PR; do **not** merge to `main` until the human reviews.

---

## 12. Verification checklist (run after every phase)

1. `python3 -m http.server 8765` → open each changed page; no console errors.
2. **HTML validity:** tag balance on all edited files (div/section/ul/li/a); no duplicate IDs.
3. **Links:** crawl internal links/anchors of all 14 pages → 0 broken. All external URLs unchanged (WA, email, IG, YT, PSB).
4. **Images:** 0 broken, 0 dangling refs; no new files > 400KB unless the hero.
5. **ID ⇄ EN parity:** diff the structure (tags/classes) of each ID/EN pair; only text and relative paths differ.
6. **Navy purge:** `grep -rniE "navy|10294A|0A1D36" assets/ *.html en/*.html` → 0 (after Phase 7; earlier phases only aliases allowed).
7. **Responsive:** headless screenshots at 1440, 1024, 768, 390, 320 → no horizontal scroll, no overlap, nav fits.
8. **Contrast:** spot-check gold text, buttons, footer, dark sections against AA.
9. **Keyboard:** Tab through header/dropdowns/mobile nav/lightbox/accordions; Escape closes overlays; focus visible.
10. **Reduced motion:** with `prefers-reduced-motion: reduce`, no counters/parallax/slider autoplay.
11. **Sejarah timeline** (tentang): scroll test — each year pins and the next covers it; photo stays inside its column; caption readable.
12. Compare with `/tmp/redesign/before/` screenshots to confirm no content was lost.

---

## 13. Known pitfalls from earlier work (don't repeat)

- `.hist-photo` must have `position: relative; overflow: hidden`, otherwise `.slot-photo` (absolute, inset 0) bleeds over the entire sticky slide and hides the text.
- The sticky timeline relies on `--header-h`. Change the variable, never hard-code `76px` in selectors.
- `.posts-editorial .post-card:nth-of-type(1)` is used for the feature span (not `:first-child`, which breaks with the divider).
- Mobile nav is a **separate** `<div class="mobile-nav">` overlay; desktop `.main-nav` is hidden ≤960px. Don't merge them.
- EN pages load assets via `../assets/...`; ID pages via `assets/...`. Scripts that rewrite HTML must handle both.
- Tag-balance errors have happened after scripted edits — verify every time.
- Do not reintroduce invented quotes or numbers on the home page (see `FACT_CHECK.md`).

---

## 14. Deliverables

- Redesigned 14 pages + `assets/css/style.css` + `assets/js/main.js` (cache `v=65`).
- `REDESIGN_NOTES.md` — what changed per phase, decisions taken, any open questions.
- Updated `STATUS.md` and `PLAN.md` (palette/typography sections).
- Before/after screenshots in `docs/redesign/` (1440 + 390 for each page).
- PR from `redesign/gold-ut` → `main`, description listing the §12 checklist results.

## 15. Open questions for the human (agent: do not block on these — implement the stated default and note it)

1. **Header CTA:** default = PPDB pill in utility bar only (see §6.1).
2. **Testimonials / Mitra sections:** default = omitted until real content exists.
3. **Hero photo:** default = best existing student photo in `assets/img/`; replace when the school supplies a professional shot.
4. **Fonts:** default = Plus Jakarta Sans + Inter + Amiri; swap only if the stakeholder requests.
5. **Logo colors:** logos contain navy; they stay as-is on white backgrounds. A gold/monochrome logo variant would need the school's source files.
