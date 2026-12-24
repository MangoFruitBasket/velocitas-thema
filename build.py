#!/usr/bin/env python3
"""Builds dist/velocitas-<version>.zip, dist/update.json and dist/notes.md from the velocitas folder.

Stops when the versions do not agree or the release notes are missing.
"""
import json
import pathlib
import re
import sys
import zipfile

ROOT = pathlib.Path(__file__).resolve().parent
THEME = ROOT / "velocitas"
DIST = ROOT / "dist"


def main():
    css = (THEME / "style.css").read_text(encoding="utf-8")

    def header(name):
        m = re.search(rf"^{re.escape(name)}:\s*(.+?)\s*$", css, re.M)
        return m.group(1) if m else sys.exit(f"Missing theme header: {name}")

    version, repo = header("Version"), header("Update URI").rstrip("/")
    if f"'VELO_VERSION', '{version}'" not in (THEME / "functions.php").read_text(encoding="utf-8"):
        sys.exit("VELO_VERSION and the Version header differ")
    m = re.search(rf"^## {re.escape(version)}\s*\n(.*?)(?=^## |\Z)", (ROOT / "CHANGELOG.md").read_text(encoding="utf-8"), re.M | re.S)
    if not m or not m.group(1).strip():
        sys.exit(f"CHANGELOG.md has no section for {version}")
    DIST.mkdir(exist_ok=True)
    name = f"velocitas-{version}.zip"
    with zipfile.ZipFile(DIST / name, "w", zipfile.ZIP_DEFLATED) as z:
        for f in sorted(THEME.rglob("*")):
            if f.is_file() and not f.name.startswith("."):
                z.write(f, f.relative_to(ROOT))
    (DIST / "notes.md").write_text(m.group(1).strip() + "\n", encoding="utf-8")
    (DIST / "update.json").write_text(json.dumps({
        "version": version,
        "package": f"{repo}/releases/download/v{version}/{name}",
        "requires": header("Requires at least"),
        "requires_php": header("Requires PHP"),
    }, indent=2) + "\n", encoding="utf-8")
    print(version)


main()
