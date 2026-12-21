#!/usr/bin/env python3
"""Turn the approved page markup into editable fields plus a token template.

Each block-level element keeps its exact tag and classes; its copy becomes one
field (inline ``<span>``/``<strong>`` markup included, so the gold accents stay
intact). Images, link targets, alt text and the map country labels are fields
too. The static markup is only rewritten where an editable value sits, so the
rendered page is identical to the approved design until someone edits a field.

Usage (called by build-theme.py):

    from fields import transform_widgets, build
    main = transform_widgets(main)
    template, manifest = build(main, key, lang)

The module has no third-party dependencies.
"""

from __future__ import annotations

import html as html_lib
import json
import re
from collections import OrderedDict
from typing import Any

# Registration links that should follow the single PPDB form setting in
# Appearance/WP admin instead of being edited one page at a time.
PPDB_FORM_URL = "https://psb.almazayaislamicschool.sch.id"


def is_ppdb_form_link(kind: str, value: str) -> bool:
    return kind == "url" and value.rstrip("/") == PPDB_FORM_URL

# --------------------------------------------------------------------------- #
# HTML vocabulary
# --------------------------------------------------------------------------- #

VOID = {
    "area", "base", "br", "col", "embed", "hr", "img", "input", "link",
    "meta", "param", "source", "track", "wbr",
}

BLOCK_TAGS = {
    "div", "section", "article", "header", "footer", "aside", "nav", "main",
    "figure", "figcaption", "ul", "ol", "li", "dl", "dt", "dd", "table",
    "thead", "tbody", "tfoot", "tr", "td", "th", "caption", "details",
    "summary", "form", "fieldset", "legend", "blockquote", "p", "h1", "h2",
    "h3", "h4", "h5", "h6", "address", "button",
}

MEDIA_TAGS = {"img", "svg", "picture", "video", "audio", "iframe", "object", "embed", "hr"}

# Anchors that behave like a block in the design (buttons, cards, slides).
ANCHOR_HINTS = ("btn", "link", "card", "slide", "slot", "tile")

ROLE = {
    "h1": "Judul utama",
    "h2": "Judul bagian",
    "h3": "Subjudul",
    "h4": "Subjudul kecil",
    "h5": "Subjudul kecil",
    "h6": "Subjudul kecil",
    "p": "Paragraf",
    "li": "Butir daftar",
    "td": "Sel tabel",
    "th": "Judul kolom",
    "summary": "Pertanyaan",
    "button": "Teks tombol",
    "figcaption": "Keterangan gambar",
    "blockquote": "Kutipan",
    "dt": "Istilah",
    "dd": "Penjelasan",
    "span": "Teks",
    "strong": "Teks tebal",
    "b": "Teks tebal",
    "em": "Teks miring",
    "i": "Teks miring",
    "small": "Teks kecil",
    "a": "Teks tautan",
}

CLASS_ROLE = {
    "tone": "Teks emas",
    "kicker": "Label kecil",
    "chip": "Chip",
    "stat-num": "Angka",
    "stat-label": "Label angka",
    "stat-note": "Catatan angka",
    "gal-label": "Label galeri",
    "facility-num": "Nomor fasilitas",
    "island-num": "Nomor",
    "island-label": "Label",
    "map-label": "Label peta",
    "map-modal-tag": "Label kartu",
    "map-modal-country": "Nama negara",
    "hero-badge": "Badge",
    "modclass-badge": "Badge fasilitas",
    "badge": "Badge",
    "eyebrow": "Label kecil",
    "date": "Tanggal",
    "role": "Jabatan",
    "name": "Nama",
    "quote": "Kutipan",
    "connect": "Teks penghubung",
    "facility-count": "Penghitung",
}

PREFIX = {"text": "t", "image": "i", "alt": "a", "url": "u", "attr": "d"}

# --------------------------------------------------------------------------- #
# Repeatable sections
# --------------------------------------------------------------------------- #

# Every group is a list of items that share one markup template. A group may
# write its items into several zones (a program owns a scene, a text panel, a
# thumbnail and a fullscreen scene), and zones are tied together by item order
# and by a stable key such as ``data-scene``.
#
# ``within`` selects the container (``#id``, ``.class`` or a tag name), the
# item selector is a tag plus required classes, ``skip`` leaves approved items
# outside the group (the first, special hero slide stays as it is), ``state``
# describes the class/attribute that marks the active or hidden item, and
# ``keys`` lists the attributes that identify one item across zones.

REPEATS = {
    "home": [
        {
            "id": "g1",
            "title": "Slide sorotan (slide 2 dan seterusnya)",
            "item_label": "Slide",
            "zones": [
                {"name": "slide", "label": "Slide", "within": ".hero-slides",
                 "tag": "div", "classes": ["hero-slide"], "skip": 1},
            ],
        },
        {
            "id": "g2",
            "title": "Poin keunggulan slide utama",
            "item_label": "Poin",
            "zones": [
                {"name": "item", "label": "Poin", "within": ".hero-benefits",
                 "tag": "li", "classes": []},
            ],
        },
        {
            "id": "g3",
            "title": "Pilar pendidikan",
            "item_label": "Pilar",
            "zones": [
                {"name": "item", "label": "Pilar", "within": ".island-grid",
                 "tag": "article", "classes": ["island-item"]},
            ],
        },
        {
            "id": "g4",
            "title": "Program",
            "item_label": "Program",
            "zones": [
                {"name": "scene", "label": "Gambar panggung",
                 "within": ".modclass-media", "tag": "div",
                 "classes": ["mc-scene"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-scene"}]},
                {"name": "panel", "label": "Teks panel",
                 "within": ".modclass", "tag": "div",
                 "classes": ["modclass-panel"],
                 "state": {"type": "attr", "attr": "hidden", "first": False},
                 "keys": [{"attr": "data-panel"}]},
                {"name": "peek", "label": "Thumbnail pemilih",
                 "within": "#prog-track", "tag": "button",
                 "classes": ["mc-peek"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-target"},
                          {"attr": "onclick", "quote": "'"}]},
                {"name": "lightbox", "label": "Gambar layar penuh",
                 "within": ".mc-lightbox-inner", "tag": "div",
                 "classes": ["mc-scene"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-scene"}]},
            ],
        },
        {
            "id": "g5",
            "title": "Destinasi luar negeri",
            "item_label": "Destinasi",
            "order_zone": "chip",
            "zones": [
                {"name": "marker", "label": "Penanda peta",
                 "within": ".world-map", "tag": "g",
                 "classes": ["map-dest"], "exclude": ["turkey"],
                 "keys": [{"attr": "data-country"}]},
                {"name": "chip", "label": "Chip pemilih",
                 "within": ".overseas-chips", "tag": "button",
                 "classes": ["ov-chip"], "exclude": ["turkey"],
                 "keys": [{"attr": "data-country"}]},
                {"name": "card", "label": "Kartu destinasi",
                 "within": ".map-modal-inner", "tag": "article",
                 "classes": ["map-modal-card"], "exclude": ["turkey"],
                 "keys": [{"attr": "id", "prefix": "mc-"}]},
            ],
        },
        {
            "id": "g6",
            "title": "Mitra global",
            "item_label": "Mitra",
            "zones": [
                {"name": "card", "label": "Kartu mitra",
                 "within": ".partner-grid", "tag": "a",
                 "classes": ["partner-card"]},
            ],
        },
        {
            "id": "g7",
            "title": "Fasilitas di beranda",
            "item_label": "Fasilitas",
            "zones": [
                {"name": "slide", "label": "Kartu fasilitas",
                 "within": ".facility-track", "tag": "a",
                 "classes": ["facility-slide"],
                 "index_attrs": ["data-fac-open"]},
            ],
        },
        {
            "id": "g8",
            "title": "Angka ringkas",
            "item_label": "Angka",
            "zones": [
                {"name": "item", "label": "Angka", "within": ".stats-grid",
                 "tag": "div", "classes": ["stat"]},
            ],
        },
    ],
    "tentang": [
        {
            "id": "g1",
            "title": "Perjalanan sejarah",
            "item_label": "Babak",
            "zones": [
                {"name": "row", "label": "Babak", "within": ".hist-scroll",
                 "tag": "div", "classes": ["hist-row"]},
            ],
        },
    ],
    "ppdb": [
        {
            "id": "g1",
            "title": "Alur pendaftaran",
            "item_label": "Langkah",
            "zones": [
                {"name": "step", "label": "Langkah", "within": ".timeline",
                 "tag": "div", "classes": ["step"]},
            ],
        },
        {
            "id": "g2",
            "title": "Dokumen persyaratan",
            "item_label": "Persyaratan",
            "zones": [
                {"name": "item", "label": "Persyaratan",
                 "within": ".checklist", "tag": "li", "classes": []},
            ],
        },
        {
            "id": "g3",
            "title": "Jadwal PPDB",
            "item_label": "Baris",
            "zones": [
                {"name": "row", "label": "Baris", "within": "tbody",
                 "tag": "tr", "classes": []},
            ],
        },
        {
            "id": "g4",
            "title": "Pertanyaan umum",
            "item_label": "FAQ",
            "zones": [
                {"name": "item", "label": "FAQ", "within": ".faq",
                 "tag": "details", "classes": [],
                 "state": {"type": "attr", "attr": "open", "first": True}},
            ],
        },
    ],
    "fasilitas": [
        {
            "id": "g1",
            "title": "Jelajah fasilitas",
            "item_label": "Fasilitas",
            "zones": [
                {"name": "scene", "label": "Gambar panggung",
                 "within": ".modclass-media", "tag": "div",
                 "classes": ["mc-scene"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-scene"}]},
                {"name": "panel", "label": "Teks panel",
                 "within": ".modclass", "tag": "div",
                 "classes": ["modclass-panel"],
                 "state": {"type": "attr", "attr": "hidden", "first": False},
                 "keys": [{"attr": "data-panel"}]},
                {"name": "peek", "label": "Thumbnail pemilih",
                 "within": ".modclass-more", "tag": "button",
                 "classes": ["mc-peek"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-target"},
                          {"attr": "onclick", "quote": "'"}]},
                {"name": "lightbox", "label": "Gambar layar penuh",
                 "within": ".mc-lightbox-inner", "tag": "div",
                 "classes": ["mc-scene"],
                 "state": {"type": "class", "class": "active", "first": True},
                 "keys": [{"attr": "data-scene"}]},
            ],
        },
        {
            "id": "g2",
            "title": "Fasilitas pendukung",
            "item_label": "Fasilitas",
            "zones": [
                {"name": "chip", "label": "Chip", "within": ".facility-chips",
                 "tag": "span", "classes": ["chip"]},
            ],
        },
    ],
}

# Attributes turned into editable fields: (tag, attribute, kind).
ATTR_RULES = {
    ("img", "src"): "image",
    ("img", "alt"): "alt",
    ("a", "href"): "url",
    ("*", "data-country-name"): "attr",
    # Overseas map markers: the pin and its label are positioned by hand in
    # the approved SVG, so adding a destination needs editable coordinates.
    ("circle", "cx"): "attr",
    ("circle", "cy"): "attr",
    ("text", "x"): "attr",
    ("text", "y"): "attr",
    ("text", "text-anchor"): "attr",
    ("g", "aria-label"): "attr",
    ("a", "aria-label"): "attr",
}

# Human labels for the attribute fields above. The value itself is still the
# default, so an untouched page renders exactly like the approved design.
ATTR_LABELS = {
    ("circle", "cx"): "Posisi X penanda peta",
    ("circle", "cy"): "Posisi Y penanda peta",
    ("text", "x"): "Posisi X label peta",
    ("text", "y"): "Posisi Y label peta",
    ("text", "text-anchor"): "Perataan label peta (start/middle/end)",
    ("g", "aria-label"): "Label aksesibilitas peta",
    ("a", "aria-label"): "Label aksesibilitas",
    ("*", "data-country-name"): "Nama negara",
}

DECOR_RE = re.compile(r"^[\s\u00a0→←↑↓›‹»«—–·•|/\\×+]*$")

SCAN_RE = re.compile(
    r"(?P<comment><!--.*?-->)"
    r"|(?P<raw><(?P<rawtag>script|style)\b[^>]*>.*?</(?P=rawtag)\s*>)"
    r"|(?P<close></\s*(?P<closetag>[A-Za-z][\w:-]*)\s*>)"
    r"|(?P<open><(?P<opentag>[A-Za-z][\w:-]*)(?P<attrs>(?:\"[^\"]*\"|'[^']*'|[^>\"'])*?)>)"
    r"|(?P<text>[^<]+)",
    re.S | re.I | re.X,
)

ATTR_RE = re.compile(
    r"(\s+)([^\s=/>]+)(\s*=\s*)(\"[^\"]*\"|'[^']*'|[^\s>]+)"
)

TEXT_RE = re.compile(r"(<text\b[^>]*>)(.*?)(</text\s*>)", re.S | re.I)


# --------------------------------------------------------------------------- #
# Small helpers
# --------------------------------------------------------------------------- #

def strip_tags(value: str) -> str:
    value = re.sub(r"<br\s*/?>", " ", value, flags=re.I)
    value = re.sub(r"<[^>]+>", " ", value)
    return html_lib.unescape(value)


def plain(value: str) -> str:
    return re.sub(r"\s+", " ", strip_tags(value)).strip()


def normalise(value: str) -> str:
    return re.sub(r"\s+", " ", html_lib.unescape(value)).strip()


def unquote(value: str) -> str:
    if len(value) >= 2 and value[0] == value[-1] and value[0] in "\"'":
        return value[1:-1]
    return value


def parse_attrs(raw: str) -> dict[str, str]:
    attrs: dict[str, str] = {}
    for match in ATTR_RE.finditer(" " + raw.strip()):
        name = match.group(2).strip().lower()
        attrs[name] = unquote(match.group(4)).strip()
    return attrs


def parse_open_tag(tag_text: str) -> tuple[str, str]:
    match = re.match(r"<\s*([A-Za-z][\w:-]*)(.*?)>$", tag_text, re.S)
    if not match:
        return "", ""
    return match.group(1).lower(), match.group(2)


def word_label(tag: str, classes: list[str]) -> str:
    for cls in classes:
        if cls in CLASS_ROLE:
            return CLASS_ROLE[cls]
    return ROLE.get(tag, "Teks")


def truncate(value: str, size: int = 120) -> str:
    value = re.sub(r"\s+", " ", value).strip()
    return value if len(value) <= size else value[: size - 1].rstrip() + "…"


# --------------------------------------------------------------------------- #
# Widget transforms (copy that lived in inline JavaScript)
# --------------------------------------------------------------------------- #

def _find_matching_div(source: str, start: int) -> int:
    depth = 0
    for match in re.finditer(r"<(/?)div\b[^>]*>", source[start:], re.I):
        if match.group(1):
            depth -= 1
            if depth == 0:
                return start + match.end()
        else:
            depth += 1
    return len(source)


def _js_string(raw: str) -> str:
    """Decode the body of a JavaScript string literal."""
    out: list[str] = []
    index = 0
    while index < len(raw):
        char = raw[index]
        if char != "\\":
            out.append(char)
            index += 1
            continue
        index += 1
        if index >= len(raw):
            break
        escape = raw[index]
        if escape in "nrtbf":
            out.append({"n": "\n", "r": "\r", "t": "\t", "b": "\b", "f": "\f"}[escape])
            index += 1
        elif escape == "u" and index + 4 < len(raw):
            out.append(chr(int(raw[index + 1:index + 5], 16)))
            index += 5
        elif escape == "x" and index + 2 < len(raw):
            out.append(chr(int(raw[index + 1:index + 3], 16)))
            index += 3
        else:
            out.append(escape)
            index += 1
    # Combine UTF-16 surrogate pairs produced by \u escapes.
    text = "".join(out)
    return text.encode("utf-16", "surrogatepass").decode("utf-16")


DESCS_ENTRY_RE = re.compile(
    r'([A-Za-z_$][\w$]*)\s*:\s*\{\s*label\s*:\s*"((?:[^"\\]|\\.)*)"\s*,'
    r'\s*head\s*:\s*"((?:[^"\\]|\\.)*)"\s*,\s*desc\s*:\s*"((?:[^"\\]|\\.)*)"\s*,'
    r'\s*items\s*:\s*"((?:[^"\\]|\\.)*)"\s*\}',
    re.S,
)


def _parse_descs(text: str) -> dict[str, dict[str, str]]:
    """Parse the scene copy object; it may be JSON or a JS object literal."""
    try:
        data = json.loads(text)
        if isinstance(data, dict):
            return data
    except json.JSONDecodeError:
        pass

    scenes: dict[str, dict[str, str]] = {}
    for match in DESCS_ENTRY_RE.finditer(text):
        scenes[match.group(1)] = {
            "label": _js_string(match.group(2)),
            "head": _js_string(match.group(3)),
            "desc": _js_string(match.group(4)),
            "items": _js_string(match.group(5)),
        }
    return scenes


def _modclass_panels(html: str) -> str:
    """Replace the JS-driven single panel with one markup panel per scene."""
    if "modclass-panel" not in html or not re.search(r"var\s+descs\s*=", html):
        return html

    descs_match = re.search(r"var\s+descs\s*=\s*(\{.*?\});", html, re.S)
    if not descs_match:
        return html
    descs = _parse_descs(descs_match.group(1))
    if not descs:
        return html

    start = html.find('<div class="modclass-panel')
    if start < 0:
        return html
    end = _find_matching_div(html, start)
    panel = html[start:end]

    scenes = re.findall(
        r'<div class="mc-scene[^"]*"\s+data-scene="([^"]+)"', html[:start]
    )
    if not scenes:
        return html

    def replace_inner(source: str, pattern: str, value: str) -> str:
        return re.sub(
            pattern,
            lambda m: m.group(1) + value + m.group(3),
            source,
            count=1,
            flags=re.S,
        )

    panels = []
    for index, scene in enumerate(scenes):
        data = descs.get(scene)
        if not data:
            continue
        piece = panel
        piece = piece.replace('id="mc-label"', 'data-mc="label"')
        piece = piece.replace('id="mc-heading"', 'data-mc="heading"')
        piece = piece.replace('id="mc-desc"', 'data-mc="desc"')
        piece = piece.replace('id="mc-list"', 'data-mc="list"')
        piece = piece.replace('id="mc-cta"', 'data-mc="cta"')
        piece = replace_inner(
            piece, r'(<span[^>]*data-mc="label"[^>]*>)(.*?)(</span>)', data.get("label", "")
        )
        piece = replace_inner(
            piece, r'(<h3[^>]*data-mc="heading"[^>]*>)(.*?)(</h3>)', data.get("head", "")
        )
        piece = replace_inner(
            piece, r'(<p[^>]*data-mc="desc"[^>]*>)(.*?)(</p>)', data.get("desc", "")
        )
        piece = replace_inner(
            piece, r'(<ul[^>]*data-mc="list"[^>]*>)(.*?)(</ul>)', data.get("items", "")
        )
        piece = piece.replace(
            '<div class="modclass-panel',
            '<div data-panel="' + scene + '" class="modclass-panel',
            1,
        )
        if index > 0:
            piece = piece.replace(' class="modclass-panel', ' hidden class="modclass-panel', 1)
        panels.append(piece)

    if not panels:
        return html

    html = html[:start] + "\n".join(panels) + html[end:]

    html = re.sub(r"var\s+descs\s*=\s*\{.*?\};\s*", "", html, count=1, flags=re.S)
    html = re.sub(r"var\s+d\s*=\s*descs\[scene\]\s*\|\|\s*descs\.desk;\s*", "", html, count=1)
    toggle = (
        "document.querySelectorAll('.modclass-panel').forEach(function(p){"
        "var on=p.getAttribute('data-panel')===scene;"
        "p.hidden=!on;"
        "if(on){p.classList.add('in-view');}"
        "});"
    )
    html = re.sub(
        r"document\.getElementById\('mc-label'\)\.innerHTML\s*=\s*d\.label;\s*"
        r"document\.getElementById\('mc-heading'\)\.innerHTML\s*=\s*d\.head;\s*"
        r"document\.getElementById\('mc-desc'\)\.innerHTML\s*=\s*d\.desc;\s*"
        r"document\.getElementById\('mc-list'\)\.innerHTML\s*=\s*d\.items;",
        toggle,
        html,
        count=1,
    )
    return html


def _map_countries(html: str) -> str:
    """Read the country label from the card markup instead of a JS object."""
    if "overseas-modal" not in html or "var DATA" not in html:
        return html

    start = html.find("var DATA")
    end = html.find("};", start)
    data_text = html[start:end + 2] if end > start else html[start:]

    names: dict[str, str] = {}
    for match in re.finditer(
        r'"([A-Za-z0-9_-]+)"\s*:\s*\{\s*"c"\s*:\s*"([^"]*)"', data_text
    ):
        names[match.group(1)] = html_lib.unescape(match.group(2))

    # The approved static page is missing one closing brace in DATA; the
    # per-entry regex above still recovers every country name. Remove the
    # broken declaration and read the label from the card itself.
    if end > start:
        html = html[:start] + html[end + 2:]

    for key, name in names.items():
        pattern = re.compile(
            r'(<article\b[^>]*\bid="mc-' + re.escape(key) + r'"[^>]*)(>)', re.I
        )
        html = pattern.sub(
            lambda m: m.group(1) + ' data-country-name="' + html_lib.escape(name, quote=True) + '"' + m.group(2),
            html,
            count=1,
        )

    html = html.replace(
        "var d = DATA[k];",
        "var card = document.getElementById('mc-' + k);"
        "var d = {e: card ? card.querySelector('.map-modal-flag').textContent : '',"
        " c: card ? (card.getAttribute('data-country-name') || '') : ''};",
    )
    return html


def transform_widgets(html: str) -> str:
    """Move copy out of inline JavaScript so it can be edited in WordPress."""
    return _map_countries(_modclass_panels(html))


# --------------------------------------------------------------------------- #
# Tree
# --------------------------------------------------------------------------- #

class Node:
    __slots__ = (
        "tag", "attrs", "start", "open_end", "close_start", "end", "parent",
        "children", "text", "section", "raw", "group",
    )

    def __init__(self, tag: str, attrs: dict[str, str], start: int, open_end: int,
                 close_start: int, end: int, parent: "Node | None"):
        self.tag = tag
        self.attrs = attrs
        self.start = start
        self.open_end = open_end
        self.close_start = close_start
        self.end = end
        self.parent = parent
        self.children: list[Node] = []
        self.text = ""
        self.section = -1
        self.raw = False
        self.group = None

    def classes(self) -> list[str]:
        return (self.attrs.get("class") or "").split()


def parse_tree(source: str) -> Node:
    root = Node("#root", {}, 0, 0, len(source), len(source), None)
    stack = [root]

    for match in SCAN_RE.finditer(source):
        kind = match.lastgroup

        if kind in ("comment", "raw"):
            tag = match.group("rawtag").lower() if kind == "raw" else "#comment"
            node = Node(tag, {}, match.start(), match.end(), match.end(), match.end(), stack[-1])
            node.raw = True
            stack[-1].children.append(node)
            continue

        if kind == "close":
            tag = match.group("closetag").lower()
            for index in range(len(stack) - 1, 0, -1):
                if stack[index].tag == tag:
                    node = stack[index]
                    node.close_start = match.start()
                    node.end = match.end()
                    del stack[index:]
                    break
            continue

        if kind == "open":
            tag, raw_attrs = parse_open_tag(match.group(0))
            node = Node(tag, parse_attrs(raw_attrs), match.start(), match.end(),
                        match.end(), match.end(), stack[-1])
            stack[-1].children.append(node)
            if tag not in VOID and not match.group(0).rstrip().endswith("/>"):
                stack.append(node)
            continue

        text = Node("#text", {}, match.start(), match.end(), match.end(), match.end(), stack[-1])
        text.text = source[match.start():match.end()]
        stack[-1].children.append(text)

    return root


def has_blockish(node: Node) -> bool:
    return any(is_blockish(child) for child in node.children)


def is_blockish(node: Node) -> bool:
    if node.tag in ("#text", "#comment", "script", "style"):
        return False
    if node.tag in BLOCK_TAGS or node.tag in MEDIA_TAGS:
        return True
    if node.tag == "a":
        classes = " ".join(node.classes())
        if any(hint in classes for hint in ANCHOR_HINTS):
            return True
        if any(is_blockish(child) for child in node.children):
            return True
    if node.tag == "span":
        classes = node.classes()
        # ``tone`` and ``connect`` are inline emphasis inside a sentence; every
        # other classed span is a badge, number or label with its own field.
        if classes and not any(cls in ("tone", "connect") for cls in classes):
            return True
    if not node.children and not node.text and (node.attrs.get("class") or node.attrs.get("style")):
        return True
    return False


def is_empty(node: Node) -> bool:
    if node.tag == "#text":
        return not node.text.strip()
    if not node.children:
        return True
    return all(is_empty(child) for child in node.children)


# --------------------------------------------------------------------------- #
# Repeat helpers
# --------------------------------------------------------------------------- #

def _selector_matches(node: Node, selector: str) -> bool:
    if selector.startswith("#"):
        return node.attrs.get("id") == selector[1:]
    if selector.startswith("."):
        return selector[1:] in node.classes()
    return node.tag == selector


def _find_container(root: Node, selector: str, tag: str,
                    classes: list[str]) -> tuple[Node | None, list[Node]]:
    """Find the first container whose direct children match the item selector."""
    wanted = set(classes)
    found: list[tuple[Node, list[Node]]] = []

    def walk(node: Node) -> None:
        if _selector_matches(node, selector):
            items = [
                child for child in node.children
                if child.tag == tag and wanted.issubset(set(child.classes()))
            ]
            if items:
                found.append((node, items))
        for child in node.children:
            walk(child)

    walk(root)
    return found[0] if found else (None, [])


def _node_key(node: Node, zone: dict[str, Any]) -> str:
    """Read the stable key (data-scene, id=…, onclick argument) of one item."""
    for spec in zone.get("keys", []):
        attr = spec["attr"]
        if attr == "onclick":
            quote = spec.get("quote", "'")
            match = re.search(
                re.escape(quote) + r"([A-Za-z0-9_-]+)" + re.escape(quote),
                node.attrs.get("onclick", ""),
            )
            if match:
                return match.group(1)
            continue

        value = node.attrs.get(attr, "")
        prefix = spec.get("prefix", "")
        if prefix and value.startswith(prefix):
            value = value[len(prefix):]
        if value:
            return value
    return ""


def _prepare_zone_fragment(fragment: str, zone: dict[str, Any], key: str) -> str:
    """Turn the first item into a reusable template.

    The approved key (``fnd``) and the active/hidden state become per-item
    placeholders, so every copy gets its own key and only the first copy is
    active (or only later copies are hidden).
    """
    for spec in zone.get("keys", []):
        attr = spec["attr"]

        if attr == "onclick":
            quote = spec.get("quote", "'")

            def repl(match: re.Match[str]) -> str:
                value = match.group(1)
                value = re.sub(
                    re.escape(quote) + re.escape(key) + re.escape(quote),
                    quote + "{{@key}}" + quote,
                    value,
                )
                return 'onclick="' + value + '"'

            fragment, count = re.subn(r'onclick="([^"]*)"', repl, fragment, count=1)
            if not count:
                raise SystemExit(f"repeat zone {zone['name']}: onclick not found")
            continue

        prefix = spec.get("prefix", "")
        value = prefix + key
        pattern = r'(\b' + re.escape(attr) + r'\s*=\s*")' + re.escape(value) + r'(")'
        fragment, count = re.subn(
            pattern,
            lambda m: m.group(1) + prefix + "{{@key}}" + m.group(2),
            fragment,
            count=1,
        )
        if not count:
            raise SystemExit(f"repeat zone {zone['name']}: {attr} key not found")

    for attr in zone.get("index_attrs", []):
        fragment, count = re.subn(
            r'(\b' + re.escape(attr) + r'\s*=\s*")[^"]*(")',
            lambda m: m.group(1) + "{{@index}}" + m.group(2),
            fragment,
            count=1,
        )
        if not count:
            raise SystemExit(f"repeat zone {zone['name']}: {attr} index attr not found")

    state = zone.get("state")
    if state:
        match = re.match(r"^(<[A-Za-z][\w:-]*)([^>]*)>", fragment)
        if not match:
            raise SystemExit(f"repeat zone {zone['name']}: item has no opening tag")
        head, attrs = match.group(1), match.group(2)

        if state["type"] == "class":
            cls = re.search(r'class="([^"]*)"', attrs)
            if cls:
                classes = [name for name in cls.group(1).split() if name != state["class"]]
                attrs = attrs[: cls.start()] + 'class="' + " ".join(classes) + '{{@state}}"' + attrs[cls.end():]
            else:
                attrs += ' class="{{@state}}"'
        else:
            attr = state["attr"]
            attrs = re.sub(r'\s+' + re.escape(attr) + r'(?:="[^"]*")?', '', attrs)
            attrs += "{{@state}}"

        fragment = head + attrs + ">" + fragment[match.end():]

    return fragment


# --------------------------------------------------------------------------- #
# Field builder
# --------------------------------------------------------------------------- #

class Builder:
    def __init__(self, source: str, key: str, lang: str):
        self.source = source
        self.key = key
        self.lang = lang
        self.fields: list[dict[str, Any]] = []
        self.counters: dict[str, int] = {}
        self.sections: dict[int, dict[str, Any]] = {}
        self.section_counter = 0

        # Repeat groups: spec by id, one template per zone, and one value map
        # per item. Group fields are kept out of self.fields because a group
        # owns many copies of each field.
        self.repeats = {spec["id"]: spec for spec in REPEATS.get(key, [])}
        self.group_fields: dict[str, list[dict[str, Any]]] = {}
        self.group_items: dict[str, list[dict[str, Any]]] = {}
        self.group_keys: dict[str, list[str]] = {}
        self.group_sections: dict[str, int] = {}
        self.group_orders: dict[str, int] = {}
        self.zone_fields: dict[tuple[str, str], list[dict[str, Any]]] = {}
        self.item_ctx: tuple[str, str, int] | None = None
        self.item_share: dict[tuple[str, str], str] = {}
        self.replay_defs: list[dict[str, Any]] | None = None
        self.replay_pos = 0
        self.started: set[tuple[str, str]] = set()

    # -- fields ----------------------------------------------------------- #

    def add(self, kind: str, value: str, label: str, hint: str,
            section: int, tag: str, raw: bool, group: int = -1,
            share: tuple[str, str] | None = None) -> tuple[str, str]:
        ctx = self.item_ctx

        if ctx is not None:
            gid, zone, index = ctx

            if share is not None and share in self.item_share:
                field_id = self.item_share[share]
                return field_id, "{{" + field_id + "}}"

            if self.replay_defs is not None:
                if self.replay_pos >= len(self.replay_defs):
                    raise SystemExit(f"{self.key}: {gid}/{zone} item markup differs from the first item")
                field = self.replay_defs[self.replay_pos]
                self.replay_pos += 1
                if field["type"] != kind:
                    raise SystemExit(f"{self.key}: {gid}/{zone} item field order differs from the first item")
                field_id = field["id"]
                self.group_items[gid][index][field_id] = value
                if share is not None:
                    self.item_share[share] = field_id
                return field_id, "{{" + field_id + "}}"

            self.counters[kind] = self.counters.get(kind, 0) + 1
            field_id = f"{PREFIX[kind]}{self.counters[kind]}"
            field = {
                "id": field_id,
                "type": kind,
                "value": value,
                "raw": raw,
                "label": label,
                "hint": truncate(hint),
                "section": section,
                "tag": tag,
                "group": gid,
                "zone": zone,
                "zone_label": self._zone_label(gid, zone),
                "order": self._zone_order(gid, zone),
            }
            if is_ppdb_form_link(kind, value):
                field["ppdb_link"] = True
            self.zone_fields.setdefault((gid, zone), []).append(field)
            self.group_fields.setdefault(gid, []).append(field)
            self.group_items[gid][index][field_id] = value
            if share is not None:
                self.item_share[share] = field_id
            if section in self.sections:
                self.sections[section]["fields"] += 1
            return field_id, "{{" + field_id + "}}"

        self.counters[kind] = self.counters.get(kind, 0) + 1
        field_id = f"{PREFIX[kind]}{self.counters[kind]}"
        if section < 0:
            if -1 not in self.sections:
                self.sections[-1] = {"id": -1, "title": "Lainnya", "subtitle": "", "fields": 0}
            section = -1
        field = {
            "id": field_id,
            "type": kind,
            "value": value,
            "raw": raw,
            "label": label,
            "hint": truncate(hint),
            "section": section,
            "tag": tag,
            "group": group,
            "order": group,
        }
        if is_ppdb_form_link(kind, value):
            field["ppdb_link"] = True
        self.fields.append(field)
        if section in self.sections:
            self.sections[section]["fields"] += 1
        return field_id, "{{" + field_id + "}}"

    def _zone(self, gid: str, zone: str) -> dict[str, Any]:
        for spec in self.repeats.get(gid, {}).get("zones", []):
            if spec["name"] == zone:
                return spec
        raise SystemExit(f"{self.key}: unknown zone {gid}/{zone}")

    def _zone_label(self, gid: str, zone: str) -> str:
        return self._zone(gid, zone).get("label", "")

    def _zone_order(self, gid: str, zone: str) -> int:
        return self.group_orders.get(gid, 0)

    # -- tags ------------------------------------------------------------- #

    def rewrite_tag(self, node: Node) -> str:
        tag_text = self.source[node.start:node.open_end]
        created: dict[str, str] = {}

        def repl(match: re.Match[str]) -> str:
            lead, name, eq, quoted = match.group(1), match.group(2), match.group(3), match.group(4)
            attr = name.strip().lower()
            value = unquote(quoted)
            kind = ATTR_RULES.get((node.tag, attr)) or ATTR_RULES.get(("*", attr))

            if not kind or value.startswith("data:") or "{{" in value:
                return match.group(0)

            decoded = html_lib.unescape(value)
            share = None
            if self.item_ctx is not None and kind != "text":
                share = (kind, attr, decoded)

            if kind == "url":
                anchor = plain(self.source[node.open_end:node.close_start]) if node.close_start > node.open_end else ""
                label = "Tautan" + (f" — {truncate(anchor, 52)}" if anchor else "")
                field_id, token = self.add("url", decoded, label, value, node.section, node.tag, False, node.start, share)
            elif kind == "image":
                field_id, token = self.add("image", decoded, "Gambar", value, node.section, node.tag, False, node.start, share)
            elif kind == "alt":
                if "" == decoded:
                    return match.group(0)
                field_id, token = self.add("alt", decoded, "Teks alternatif gambar", value, node.section, node.tag, False, node.start, share)
            else:
                label = ATTR_LABELS.get((node.tag, attr)) or ATTR_LABELS.get(("*", attr)) or "Nilai atribut"
                field_id, token = self.add("attr", decoded, label, value, node.section, node.tag, False, node.start, share)

            created[kind] = field_id
            return lead + name + eq + '"' + token + '"'

        tag_text = ATTR_RE.sub(repl, tag_text)

        if "image" in created and "alt" in created:
            for field in self.fields:
                if field["id"] == created["image"]:
                    field["alt"] = created["alt"]
                elif field["id"] == created["alt"]:
                    field["image"] = created["image"]
        return tag_text

    def close_tag(self, node: Node) -> str:
        if node.close_start >= 0 and node.end > node.close_start:
            return self.source[node.close_start:node.end]
        return f"</{node.tag}>"

    # -- rendering -------------------------------------------------------- #

    def render(self, node: Node) -> str:
        if node.tag in ("#comment", "script", "style", "svg"):
            return self.render_svg(node) if node.tag == "svg" else self.source[node.start:node.end]
        if node.tag == "img":
            return self.rewrite_tag(node)
        if node.tag == "#text":
            return node.text
        if node.tag in ("hr", "picture", "video", "audio", "iframe", "object", "embed"):
            return self.source[node.start:node.end]

        blockish_children = any(is_blockish(child) for child in node.children)
        raw_children = any(child.tag in ("script", "style") for child in node.children)

        if not blockish_children and not raw_children:
            inner = self.leaf_field(node)
            return self.rewrite_tag(node) + inner + self.close_tag(node)

        return self.rewrite_tag(node) + self.render_children(node) + self.close_tag(node)

    def render_svg(self, node: Node) -> str:
        """Render an SVG, keeping paths verbatim but making labels and map
        markers editable. Map markers are repeat-group items, so they are
        replaced by a loop marker rather than copied once per item."""
        source = self.source

        def walk(parent: Node) -> str:
            parts: list[str] = []
            for child in parent.children:
                if child.tag == "#text":
                    parts.append(child.text)
                    continue
                if child.group:
                    gid, zone, index = child.group
                    first = (gid, zone) not in self.started
                    if first:
                        fragment = self.render_group_item(child, gid, zone, index, True)
                        parts.append("{{#" + gid + ":" + zone + "}}" + fragment +
                                     "{{/" + gid + ":" + zone + "}}")
                    else:
                        self.render_group_item(child, gid, zone, index, False)
                    continue
                if child.tag == "text":
                    raw = source[child.start:child.end]

                    def repl(match: re.Match[str]) -> str:
                        text = plain(match.group(2))
                        if not text or DECOR_RE.match(text):
                            return match.group(0)
                        _, token = self.add("text", text, "Label peta", text, child.section, "text", False, child.start)
                        return match.group(1) + token + match.group(3)

                    parts.append(TEXT_RE.sub(repl, raw))
                    continue
                parts.append(source[child.start:child.end])
            return "".join(parts)

        return self.rewrite_tag(node) + walk(node) + self.close_tag(node)

    def render_svg_item(self, node: Node) -> str:
        """Render one ``<g>`` map marker with editable attributes and label."""
        parts: list[str] = [self.rewrite_tag(node)]
        for child in node.children:
            if child.tag == "#text":
                parts.append(child.text)
            elif child.tag == "circle":
                parts.append(self.rewrite_tag(child))
            elif child.tag == "text":
                core = self.source[child.open_end:child.close_start]
                text = plain(core)
                token = core
                if text and not DECOR_RE.match(text):
                    _, token = self.add("text", core, "Label peta", text, child.section, "text", True, child.start)
                parts.append(self.rewrite_tag(child) + token + self.close_tag(child))
            else:
                parts.append(self.source[child.start:child.end])
        parts.append(self.close_tag(node))
        return "".join(parts)

    def leaf_field(self, node: Node) -> str:
        inner = self.source[node.open_end:node.close_start] if node.close_start >= 0 else ""
        core = inner.strip()
        if not core:
            return inner
        text = plain(core)
        if not text or DECOR_RE.match(text):
            return inner
        lead = inner[: len(inner) - len(inner.lstrip())]
        trail = inner[len(inner.rstrip()):]
        _, token = self.add(
            "text", core, word_label(node.tag, node.classes()), text, node.section, node.tag, True, node.start
        )
        return lead + token + trail

    def render_children(self, node: Node) -> str:
        segments: list[tuple[str, Any]] = []
        run: list[Node] = []

        def flush() -> None:
            nonlocal run
            if run:
                segments.append(("run", run))
                run = []

        for child in node.children:
            if child.group:
                flush()
                segments.append(("group", child))
            elif is_blockish(child) or child.tag in ("script", "style"):
                flush()
                segments.append(("node", child))
            elif child.tag == "#comment":
                flush()
                segments.append(("raw", child))
            else:
                run.append(child)
        flush()

        text_runs = sum(
            1 for kind, value in segments
            if kind == "run" and plain(self.source[value[0].start:value[-1].end])
        )

        parts: list[str] = []
        run_count = 0
        for kind, value in segments:
            if kind == "raw":
                parts.append(self.source[value.start:value.end])
                continue
            if kind == "group":
                gid, zone, index = value.group
                first = (gid, zone) not in self.started
                if first:
                    fragment = self.render_group_item(value, gid, zone, index, True)
                    parts.append("{{#" + gid + ":" + zone + "}}" + fragment +
                                 "{{/" + gid + ":" + zone + "}}")
                else:
                    self.render_group_item(value, gid, zone, index, False)
                continue
            if kind == "node":
                parts.append(self.render(value))
                continue

            segment = self.source[value[0].start:value[-1].end]
            core = segment.strip()
            text = plain(core)
            if not core or not text or DECOR_RE.match(text):
                parts.append(segment)
                continue

            run_count += 1
            label = word_label(node.tag, node.classes())
            if text_runs > 1:
                label = f"{label} ({run_count}/{text_runs})"
            lead = segment[: len(segment) - len(segment.lstrip())]
            trail = segment[len(segment.rstrip()):]
            _, token = self.add("text", core, label, text, node.section, node.tag, True, node.start)
            parts.append(lead + token + trail)
        return "".join(parts)

    # -- repeat groups ---------------------------------------------------- #

    def render_group_item(self, node: Node, gid: str, zone: str, index: int, first: bool) -> str:
        """Render one group item, or replay later items to collect values."""
        self.item_ctx = (gid, zone, index)
        self.item_share = {}
        defs = self.zone_fields.get((gid, zone), [])
        self.started.add((gid, zone))
        self.replay_defs = None if first else defs
        self.replay_pos = 0

        fragment = self.render_svg_item(node) if node.tag == "g" else self.render(node)

        if first:
            fragment = _prepare_zone_fragment(fragment, self._zone(gid, zone), self.group_keys[gid][index])
        elif self.replay_defs is not None and self.replay_pos != len(defs):
            raise SystemExit(
                f"{self.key}: {gid}/{zone} item {index} markup differs from the first item "
                f"(used {self.replay_pos} of {len(defs)} fields)"
            )

        self.item_ctx = None
        self.replay_defs = None
        return fragment

    def mark_groups(self, root: Node) -> None:
        for spec in self.repeats.values():
            gid = spec["id"]
            zone_items: list[tuple[dict[str, Any], list[Node], list[str]]] = []
            reference: list[str] | None = None

            for zone in spec["zones"]:
                container, items = _find_container(
                    root, zone["within"], zone["tag"], zone.get("classes", [])
                )
                if container is None:
                    raise SystemExit(f"{self.key}: group {gid}/{zone['name']} container not found")
                skip = int(zone.get("skip", 0))
                items = items[skip:]
                if not items:
                    raise SystemExit(f"{self.key}: group {gid}/{zone['name']} has no items")
                keys = [_node_key(node, zone) for node in items]
                exclude = set(zone.get("exclude", []))
                if exclude:
                    pairs = [(node, key) for node, key in zip(items, keys) if key not in exclude]
                    items = [pair[0] for pair in pairs]
                    keys = [pair[1] for pair in pairs]
                zone_items.append((zone, items, keys))

            keyed = [entry for entry in zone_items if entry[0].get("keys")]
            reference: list[str] | None = None
            if keyed:
                order_zone = spec.get("order_zone")
                chosen = next((entry for entry in keyed if entry[0]["name"] == order_zone), keyed[0])
                reference = chosen[2]
                for zone, _, keys in keyed:
                    if set(keys) != set(reference):
                        raise SystemExit(f"{self.key}: group {gid} zones contain different keys")

            first_count = len(zone_items[0][1])
            for zone, items, keys in zone_items:
                if len(items) != first_count:
                    raise SystemExit(f"{self.key}: group {gid} zones have different item counts")

            # A zone may list the same items in another order (the map is
            # drawn north-to-south while the chips run west-to-east). Align
            # every zone to the reference order so item N means the same
            # destination everywhere.
            if reference is not None:
                aligned: list[tuple[dict[str, Any], list[Node], list[str]]] = []
                for zone, items, keys in zone_items:
                    if zone.get("keys"):
                        by_key = dict(zip(keys, items))
                        items = [by_key[key] for key in reference]
                    aligned.append((zone, items, keys))
                zone_items = aligned

            keys = []
            seen: set[str] = set()
            for index in range(first_count):
                key = (reference[index] if reference and index < len(reference) else "") or f"{gid}-{index + 1}"
                if key in seen:
                    key = f"{key}-{index + 1}"
                seen.add(key)
                keys.append(key)

            self.group_keys[gid] = keys
            self.group_items[gid] = [{"_key": key} for key in keys]
            self.group_sections[gid] = zone_items[0][1][0].section
            self.group_orders[gid] = zone_items[0][1][0].start

            for zone, items, _ in zone_items:
                for index, node in enumerate(items):
                    node.group = (gid, zone["name"], index)

    # -- run -------------------------------------------------------------- #

    def build(self) -> tuple[str, dict[str, Any]]:
        root = parse_tree(self.source)

        # Identify sections in document order.
        def walk_sections(node: Node, current: int) -> None:
            if node.tag == "section":
                self.section_counter += 1
                current = self.section_counter
                body = self.source[node.start:node.end]
                kicker = re.search(r'<span[^>]*class="[^"]*kicker[^"]*"[^>]*>(.*?)</span>', body, re.S)
                heading = re.search(r"<h[12][^>]*>(.*?)</h[12]>", body, re.S)
                ident = node.attrs.get("id", "")
                title = (
                    plain(kicker.group(1)) if kicker else (plain(heading.group(1)) if heading else ident)
                ) or f"Bagian {self.section_counter}"
                self.sections[current] = {
                    "id": current,
                    "title": title,
                    "subtitle": plain(heading.group(1)) if heading and kicker else "",
                    "fields": 0,
                }
            node.section = current
            for child in node.children:
                walk_sections(child, current)

        walk_sections(root, -1)

        # Mark repeated items before rendering; they are rendered once and
        # later copies only replay the field order to collect their values.
        self.mark_groups(root)

        template = self.render_children(root)

        groups: list[dict[str, Any]] = []
        for spec in self.repeats.values():
            gid = spec["id"]
            defs = self.group_fields.get(gid, [])
            if not defs:
                continue
            groups.append({
                "id": gid,
                "title": spec["title"],
                "item_label": spec.get("item_label", "Item"),
                "section": self.group_sections.get(gid, -1),
                "order": self.group_orders.get(gid, 0),
                "zones": [
                    {
                        "name": zone["name"],
                        "label": zone.get("label", ""),
                        "state": zone.get("state"),
                    }
                    for zone in spec["zones"]
                ],
                "fields": defs,
                "items": self.group_items.get(gid, []),
            })

        # Order sections by their position in the page and drop empty ones.
        ordered = [
            self.sections[index]
            for index in sorted(self.sections)
            if self.sections[index]["fields"]
        ]

        manifest = {
            "key": self.key,
            "lang": self.lang,
            "sections": ordered,
            "fields": self.fields,
            "groups": groups,
        }
        return template, manifest


def build(source: str, key: str, lang: str) -> tuple[str, dict[str, Any]]:
    return Builder(source, key, lang).build()


def verify(template: str, manifest: dict[str, Any]) -> list[str]:
    """Return consistency problems (empty when template and fields agree)."""
    problems: list[str] = []
    tokens = set(re.findall(r"\{\{([a-z]\d+)\}\}", template))
    ids = {field["id"] for field in manifest["fields"]}
    groups = manifest.get("groups", [])

    for group in groups:
        gid = group["id"]
        for field in group["fields"]:
            ids.add(field["id"])
            if "{{" in field["value"] or "}}" in field["value"]:
                problems.append(f"{field['id']} contains a token")
        for zone in group["zones"]:
            opening = "{{#" + gid + ":" + zone["name"] + "}}"
            closing = "{{/" + gid + ":" + zone["name"] + "}}"
            if template.count(opening) != 1 or template.count(closing) != 1:
                problems.append(f"zone {gid}/{zone['name']} marker missing")
        if not group["items"]:
            problems.append(f"group {gid} has no items")
        for index, item in enumerate(group["items"]):
            if not item.get("_key"):
                problems.append(f"group {gid} item {index + 1} has no key")
            for field in group["fields"]:
                if field["id"] not in item:
                    problems.append(f"group {gid} item {index + 1} misses {field['id']}")

    for token in sorted(tokens - ids):
        problems.append(f"token {token} has no field")
    for field_id in sorted(ids - tokens):
        problems.append(f"field {field_id} is not used in the template")
    for field in manifest["fields"]:
        if "{{" in field["value"] or "}}" in field["value"]:
            problems.append(f"{field['id']} contains a token")
    return problems
