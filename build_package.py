#!/usr/bin/env python3
"""Build the Joomla install zips."""

from pathlib import Path
import zipfile

ROOT = Path(__file__).resolve().parent
OUT = Path("/workspace/public/downloads")
OUT.mkdir(parents=True, exist_ok=True)


def zip_tree(src: Path, dest: Path) -> None:
    with zipfile.ZipFile(dest, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        for path in sorted(src.rglob("*")):
            if path.is_file() and path.name != ".DS_Store":
                archive.write(path, path.relative_to(src).as_posix())


def main() -> None:
    com = OUT / "com_applicenses.zip"
    plg = OUT / "plg_webservices_applicenses.zip"
    mod = OUT / "mod_applicenses.zip"
    pkg = OUT / "pkg_applicenses-1.2.5.zip"
    zip_tree(ROOT / "com_applicenses", com)
    zip_tree(ROOT / "plg_webservices_applicenses", plg)
    zip_tree(ROOT / "mod_applicenses", mod)

    stage = ROOT / "_pkg_stage" / "packages"
    stage.mkdir(parents=True, exist_ok=True)
    (stage / "com_applicenses.zip").write_bytes(com.read_bytes())
    (stage / "plg_webservices_applicenses.zip").write_bytes(plg.read_bytes())
    (stage / "mod_applicenses.zip").write_bytes(mod.read_bytes())

    with zipfile.ZipFile(pkg, "w", compression=zipfile.ZIP_DEFLATED) as archive:
        archive.write(ROOT / "pkg_applicenses.xml", "pkg_applicenses.xml")
        archive.write(ROOT / "script.php", "script.php")
        archive.write(ROOT / "README.md", "README.md")
        archive.write(stage / "com_applicenses.zip", "packages/com_applicenses.zip")
        archive.write(stage / "plg_webservices_applicenses.zip", "packages/plg_webservices_applicenses.zip")
        archive.write(stage / "mod_applicenses.zip", "packages/mod_applicenses.zip")

    print(pkg, pkg.stat().st_size)


if __name__ == "__main__":
    main()
