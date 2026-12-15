#!/usr/bin/env python3
"""Build the Al Mazaya WordPress theme content from the approved static site.

Run from the repo root:

    python3 wordpress/build-theme.py

What it does:
  * copies the single stylesheet, main.js and images into the theme
  * extracts <main> content for the six ID + six EN pages
  * extracts the shared header / footer / mobile navigation markup
  * turns the static Berita cards into seed data for real WP posts
  * rewrites nothing: URL rewriting happens in PHP at import/render time

The script is idempotent. Re-run it whenever the static pages change.
"""

from __future__ import annotations

import html
import json
import re
import shutil
from pathlib import Path

import fields

ROOT = Path(__file__).resolve().parent.parent
THEME = ROOT / "wordpress" / "almazaya"
CONTENT = THEME / "inc" / "content"
CHROME = THEME / "inc" / "chrome"

PAGES = [
    # key, file, lang, slug, title, description, parent, is_front, is_news
    ("home", "index.html", "id", "beranda"),
    ("tentang", "tentang.html", "id", "tentang"),
    ("jenjang", "jenjang.html", "id", "jenjang"),
    ("fasilitas", "fasilitas.html", "id", "fasilitas"),
    ("berita", "berita.html", "id", "berita"),
    ("ppdb", "ppdb.html", "id", "ppdb"),
    ("home", "en/index.html", "en", "en"),
    ("tentang", "en/tentang.html", "en", "tentang"),
    ("jenjang", "en/jenjang.html", "en", "jenjang"),
    ("fasilitas", "en/fasilitas.html", "en", "fasilitas"),
    ("berita", "en/berita.html", "en", "berita"),
    ("ppdb", "en/ppdb.html", "en", "ppdb"),
]

PAGE_NAMES = {
    ("id", "home"): ("Beranda", "Beranda"),
    ("id", "tentang"): ("Tentang Kami", "Tentang"),
    ("id", "jenjang"): ("Jenjang Pendidikan", "Sekolah Kami"),
    ("id", "fasilitas"): ("Fasilitas Sekolah", "Fasilitas"),
    ("id", "berita"): ("Berita & Aktivitas", "Berita & Aktivitas"),
    ("id", "ppdb"): ("PPDB", "PPDB"),
    ("en", "home"): ("Home", "Home"),
    ("en", "tentang"): ("About Us", "About"),
    ("en", "jenjang"): ("Our School", "Our School"),
    ("en", "fasilitas"): ("Facilities", "Facilities"),
    ("en", "berita"): ("News & Activities", "News & Activities"),
    ("en", "ppdb"): ("Admission", "Admission"),
}

MONTHS = {
    "jan": 1, "feb": 2, "mar": 3, "apr": 4, "may": 5, "mei": 5, "jun": 6,
    "jul": 7, "aug": 8, "agu": 8, "sep": 9, "oct": 10, "okt": 10,
    "nov": 11, "dec": 12, "des": 12,
}


def read(path: str) -> str:
    return (ROOT / path).read_text(encoding="utf-8")


def strip_tags(value: str) -> str:
    value = re.sub(r"<br\s*/?>", " ", value)
    value = re.sub(r"<[^>]+>", "", value)
    return html.unescape(re.sub(r"\s+", " ", value)).strip()


def page_meta(source: str) -> tuple[str, str]:
    title = re.search(r"<title>(.*?)</title>", source, re.S)
    desc = re.search(r'<meta name="description" content="([^"]*)"', source)
    return (
        html.unescape(title.group(1).strip()) if title else "",
        html.unescape(desc.group(1).strip()) if desc else "",
    )


def main_inner(source: str) -> str:
    m = re.search(r'<main id="main-content">(.*?)</main>', source, re.S)
    if not m:
        raise SystemExit("no <main id=main-content> found")
    return m.group(1).strip("\n")


def page_extras(source: str) -> str:
    """Page-specific scripts / lightbox that live after the shared footer."""
    end = source.rfind("</body>")
    script = re.search(r'<script src="[^"]*main\.js[^"]*"></script>', source)
    if not script or end < 0:
        return ""
    segment = source[script.start():end]
    segment = re.sub(r'<script src="[^"]*main\.js[^"]*"></script>', "", segment, count=1)
    return segment.strip()


def chrome_parts(source: str) -> dict[str, str]:
    top = re.search(r'<div class="utility-bar">.*?</header>', source, re.S)
    footer = re.search(r'<footer class="site-footer">.*?</footer>', source, re.S)
    wa = re.search(r'<a class="wa-float".*?</a>', source, re.S)
    mobile_start = source.find('<div class="mobile-nav" id="mobile-nav"')
    mobile_script = re.search(r'<script src="[^"]*main\.js', source[mobile_start:])
    mobile_end = mobile_start + mobile_script.start() if mobile_script else -1
    if not (top and footer and wa and mobile_start > 0 and mobile_end > 0):
        raise SystemExit("could not extract chrome")
    return {
        "top": top.group(0).strip(),
        "footer": footer.group(0).strip(),
        "wa": wa.group(0).strip(),
        "mobile": source[mobile_start:mobile_end].strip(),
    }


def berita_marker(main: str) -> str:
    """Replace the static filter row + card grid + pagination with a block marker."""
    start = main.find('<div class="filter-row')
    if start < 0:
        return main
    pag = main.find('<nav class="pagination', start)
    if pag < 0:
        raise SystemExit("berita pagination not found")
    end = main.find("</nav>", pag)
    if end < 0:
        raise SystemExit("berita pagination end not found")
    return (main[:start] + "<!-- ALMAZAYA_NEWS_INDEX -->" + main[end + len("</nav>"):]).strip()


def parse_cards(source: str, lang: str) -> list[dict]:
    cards = []
    for m in re.finditer(r'<article class="post-card[^"]*" id="([^"]+)">(.*?)</article>', source, re.S):
        anchor, block = m.group(1), m.group(2)
        thumb = re.search(r'<img[^>]*src="([^"]+)"[^>]*alt="([^"]*)"', block)
        chip = re.search(r'<span class="chip[^"]*">([^<]+)</span>', block)
        date_text = re.search(r'</span>\s*([^<]+?)\s*</div>', block)
        title = re.search(r"<h3><a[^>]*>(.*?)</a></h3>", block, re.S)
        excerpt = re.search(r"</h3>\s*<p>(.*?)</p>", block, re.S)
        if not (thumb and chip and title and excerpt):
            continue
        raw_date = strip_tags(date_text.group(1)) if date_text else ""
        parsed = re.match(r"(\d{1,2})\s+([A-Za-z]+)\s+(\d{4})", raw_date)
        if parsed:
            day, mon, year = parsed.groups()
        else:
            parsed = re.match(r"([A-Za-z]+)\s+(\d{1,2}),\s*(\d{4})", raw_date)
            if not parsed:
                continue
            mon, day, year = parsed.groups()
        month = MONTHS.get(mon[:3].lower())
        if not month:
            continue
        category = strip_tags(chip.group(1))
        slug = "prestasi" if category.lower() in ("prestasi", "achievement") else "kegiatan"
        img = re.sub(r"^(?:\.\./)*assets/img/", "", thumb.group(1))
        cards.append({
            "lang": lang,
            "anchor": anchor,
            "title": strip_tags(title.group(1)),
            "excerpt": strip_tags(excerpt.group(1)),
            "date": f"{int(year):04d}-{month:02d}-{int(day):02d}",
            "category": slug,
            "category_label": category,
            "thumb": "assets/img/" + img,
            "image_alt": html.unescape(thumb.group(2)),
            "order": len(cards) + 1,
        })
    return cards


def wrap_sections(raw: str) -> str:
    """Wrap every top-level <section> (and any leftovers) in a core/html block."""
    chunks = []
    pos = 0
    for m in re.finditer(r"<section\b.*?</section>", raw, re.S):
        before = raw[pos:m.start()].strip()
        if before:
            chunks.append(before)
        chunks.append(m.group(0))
        pos = m.end()
    tail = raw[pos:].strip()
    if tail:
        chunks.append(tail)
    return "\n\n".join(
        "<!-- wp:html -->\n" + c + "\n<!-- /wp:html -->" for c in chunks if c.strip()
    )


def write(path: Path, value: str) -> None:
    path.parent.mkdir(parents=True, exist_ok=True)
    path.write_text(value.rstrip() + "\n", encoding="utf-8")


def main() -> None:
    THEME.mkdir(parents=True, exist_ok=True)
    for sub in ("assets/css", "assets/js", "assets/img", "inc/content/id", "inc/content/en", "inc/content/fields/id", "inc/content/fields/en", "inc/chrome"):
        (THEME / sub).mkdir(parents=True, exist_ok=True)

    shutil.copy2(ROOT / "assets/css/style.css", THEME / "assets/css/style.css")
    shutil.copy2(ROOT / "assets/js/main.js", THEME / "assets/js/main.js")
    for img in (ROOT / "assets/img").iterdir():
        if img.is_file():
            shutil.copy2(img, THEME / "assets/img" / img.name)

    manifest = []
    news = []
    seen_chrome = set()

    for key, rel, lang, slug in PAGES:
        source = read(rel)
        title, desc = page_meta(source)
        main = main_inner(source)

        if lang not in seen_chrome:
            parts = chrome_parts(source)
            write(CHROME / f"{lang}-top.html", parts["top"])
            write(CHROME / f"{lang}-footer.html", parts["footer"] + "\n\n" + parts["wa"])
            write(CHROME / f"{lang}-mobile.html", parts["mobile"])
            seen_chrome.add(lang)

        if key == "berita":
            main = berita_marker(main)
            news.extend(parse_cards(source, lang))

        extras = page_extras(source)
        if extras:
            main = main.rstrip() + "\n\n" + extras

        # Move copy and JS-driven widgets into editable fields. The template
        # keeps the approved markup minus the values that WordPress manages.
        main = fields.transform_widgets(main)
        template, field_manifest = fields.build(main, key, lang)
        problems = fields.verify(template, field_manifest)
        if problems:
            raise SystemExit(f"{lang}/{key}: " + "; ".join(problems[:5]))

        write(CONTENT / lang / f"{key}.html", template)
        write(
            CONTENT / "fields" / lang / f"{key}.json",
            json.dumps(field_manifest, ensure_ascii=False, indent=2),
        )

        name, menu = PAGE_NAMES[(lang, key)]
        manifest.append({
            "key": key,
            "lang": lang,
            "slug": slug,
            "parent": "home" if lang == "en" and key != "home" else "",
            "name": name,
            "menu": menu,
            "title": title,
            "description": desc,
            "content": f"inc/content/{lang}/{key}.html",
            "fields": f"inc/content/fields/{lang}/{key}.json",
            "front": key == "home" and lang == "id",
            "news": key == "berita",
        })

    # keep a stable, date-desc order and drop accidental duplicates
    dedup = {}
    for card in news:
        dedup[(card["lang"], card["anchor"])] = card
    news = sorted(dedup.values(), key=lambda c: (c["lang"], c["date"], -c["order"]), reverse=False)
    news = sorted(dedup.values(), key=lambda c: c["order"])
    order = {"id": 0, "en": 1}
    news.sort(key=lambda c: (order.get(c["lang"], 9), c["order"]))

    write(CONTENT / "manifest.json", json.dumps(manifest, ensure_ascii=False, indent=2))
    write(CONTENT / "news.json", json.dumps(news, ensure_ascii=False, indent=2))

    print(f"theme:   {THEME}")
    print(f"pages:   {len(manifest)}")
    print(f"news:    {len(news)} seed posts")
    print(f"images:  {len(list((THEME / 'assets/img').iterdir()))}")


if __name__ == "__main__":
    main()
