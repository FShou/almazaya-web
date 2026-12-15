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

# Attributes turned into editable fields: (tag, attribute, kind).
ATTR_RULES = {
    ("img", "src"): "image",
    ("img", "alt"): "alt",
    ("a", "href"): "url",
    ("*", "data-country-name"): "attr",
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
        "children", "text", "section", "raw",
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

    # -- fields ----------------------------------------------------------- #

    def add(self, kind: str, value: str, label: str, hint: str,
            section: int, tag: str, raw: bool, group: int = -1) -> tuple[str, str]:
        self.counters[kind] = self.counters.get(kind, 0) + 1
        field_id = f"{PREFIX[kind]}{self.counters[kind]}"
        if section < 0:
            if -1 not in self.sections:
                self.sections[-1] = {"id": -1, "title": "Lainnya", "subtitle": "", "fields": 0}
            section = -1
        self.fields.append({
            "id": field_id,
            "type": kind,
            "value": value,
            "raw": raw,
            "label": label,
            "hint": truncate(hint),
            "section": section,
            "tag": tag,
            "group": group,
        })
        if section in self.sections:
            self.sections[section]["fields"] += 1
        return field_id, "{{" + field_id + "}}"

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

            if kind == "url":
                anchor = plain(self.source[node.open_end:node.close_start]) if node.close_start > node.open_end else ""
                label = "Tautan" + (f" — {truncate(anchor, 52)}" if anchor else "")
                field_id, token = self.add("url", decoded, label, value, node.section, node.tag, False)
            elif kind == "image":
                field_id, token = self.add("image", decoded, "Gambar", value, node.section, node.tag, False)
            elif kind == "alt":
                if "" == decoded:
                    return match.group(0)
                field_id, token = self.add("alt", decoded, "Teks alternatif gambar", value, node.section, node.tag, False)
            else:
                field_id, token = self.add("attr", decoded, "Nama negara", value, node.section, node.tag, False)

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
        raw = self.source[node.start:node.end]

        def repl(match: re.Match[str]) -> str:
            text = plain(match.group(2))
            if not text or DECOR_RE.match(text):
                return match.group(0)
            _, token = self.add("text", text, "Label peta", text, node.section, "text", False)
            return match.group(1) + token + match.group(3)

        return TEXT_RE.sub(repl, raw)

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
            "text", core, word_label(node.tag, node.classes()), text, node.section, node.tag, True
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
            if is_blockish(child) or child.tag in ("script", "style"):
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

        template = self.render_children(root)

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
        }
        return template, manifest


def build(source: str, key: str, lang: str) -> tuple[str, dict[str, Any]]:
    return Builder(source, key, lang).build()


def verify(template: str, manifest: dict[str, Any]) -> list[str]:
    """Return consistency problems (empty when template and fields agree)."""
    problems: list[str] = []
    tokens = set(re.findall(r"\{\{([a-z]\d+)\}\}", template))
    ids = {field["id"] for field in manifest["fields"]}
    for token in sorted(tokens - ids):
        problems.append(f"token {token} has no field")
    for field_id in sorted(ids - tokens):
        problems.append(f"field {field_id} is not used in the template")
    for field in manifest["fields"]:
        if "{{" in field["value"] or "}}" in field["value"]:
            problems.append(f"{field['id']} contains a token")
    return problems
