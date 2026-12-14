#!/usr/bin/env python3
"""Package the Al Mazaya theme as wordpress/almazaya.zip."""

from __future__ import annotations

import os
import zipfile
from pathlib import Path

ROOT = Path(__file__).resolve().parent
THEME = ROOT / "almazaya"
OUT = ROOT / "almazaya.zip"

SKIP_NAMES = {".DS_Store", "Thumbs.db", ".git", ".gitignore"}
SKIP_DIRS = {"node_modules", ".preview", "__MACOSX"}


def should_skip(path: Path) -> bool:
    if path.name in SKIP_NAMES:
        return True
    return any(part in SKIP_DIRS for part in path.parts)


def main() -> None:
    if not (THEME / "style.css").is_file() or not (THEME / "templates" / "index.html").is_file():
        raise SystemExit("theme is incomplete; run python3 wordpress/build-theme.py first")

    files = sorted(
        p for p in THEME.rglob("*")
        if p.is_file() and not should_skip(p.relative_to(THEME))
    )

    with zipfile.ZipFile(OUT, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as zf:
        for path in files:
            zf.write(path, Path("almazaya") / path.relative_to(THEME))

    size = os.path.getsize(OUT)
    print(f"wrote {OUT.relative_to(ROOT)}  ({size / 1_048_576:.2f} MB, {len(files)} files)")


if __name__ == "__main__":
    main()
