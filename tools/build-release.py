#!/usr/bin/env python3
"""Build the release archives of the Knowledge AutoNumber GLPI plugin.

Usage (from anywhere in the repository; needs Git and Python 3):

    python tools/build-release.py v1.3.0          (Windows: py tools\\build-release.py v1.3.0)

Creates dist/v1.3.0/knowledgeautonumber.tar.bz2 and dist/v1.3.0/knowledgeautonumber.zip from the
tagged commit, so that GLPI can install them:

- knowledgeautonumber/ is the archive root (GLPI expects knowledgeautonumber/setup.php);
- files are mode 644 and folders 755, on any system the archives are built on;
- the content is exactly the files of the tag, with LF line endings (nothing from the working copy).

Before building, it checks that the plugin version in setup.php matches the tag (v1.3.0 -> 1.3.0)
and that knowledgeautonumber.xml in the current checkout has a <version> entry for that version
whose <download_url> points at this tag's release.
"""

import argparse
import bz2
import hashlib
import io
import re
import subprocess
import sys
import tarfile
import time
import xml.etree.ElementTree as ET
import zipfile
from pathlib import Path

PLUGIN_DIR = "knowledgeautonumber"
ARCHIVE_NAME = "knowledgeautonumber"
REPOSITORY = "MagSec-fur/GLPI_knowlegde_base_number_plugin"
FILE_MODE = 0o644
EXECUTABLE_MODE = 0o755
DIR_MODE = 0o755


def git(repo: Path, *args: str) -> bytes:
    # Same bytes on every system: no CRLF conversion, whatever the local Git settings are.
    command = ["git", "-c", "core.autocrlf=false", "-c", "core.eol=lf", *args]
    return subprocess.run(command, cwd=repo, check=True, stdout=subprocess.PIPE).stdout


def fail(message: str) -> None:
    print(f"ERROR: {message}", file=sys.stderr)
    sys.exit(1)


def check_versions(repo: Path, tag: str, commit: str) -> str:
    setup = git(repo, "show", f"{commit}:{PLUGIN_DIR}/setup.php").decode("utf-8")
    match = re.search(r"define\('PLUGIN_KNOWLEDGEAUTONUMBER_VERSION',\s*'([^']+)'\)", setup)
    if match is None:
        fail(f"no PLUGIN_KNOWLEDGEAUTONUMBER_VERSION in {PLUGIN_DIR}/setup.php at {tag}")
    version = match.group(1)
    if tag.lstrip("vV") != version:
        fail(f"tag {tag} does not match the plugin version {version} in setup.php")

    descriptor = repo / PLUGIN_DIR / f"{PLUGIN_DIR}.xml"
    expected_url = f"https://github.com/{REPOSITORY}/releases/download/{tag}/{ARCHIVE_NAME}.tar.bz2"
    urls = {
        entry.findtext("num", "").strip(): entry.findtext("download_url", "").strip()
        for entry in ET.parse(descriptor).getroot().iter("version")
    }
    if urls.get(version) != expected_url:
        fail(
            f"{descriptor.relative_to(repo)} must have a <version> entry {version} with\n"
            f"       <download_url>{expected_url}</download_url>\n"
            f"       (found: {urls.get(version, 'no entry')})"
        )
    return version


def normalized_members(repo: Path, commit: str):
    """Yield (TarInfo, data) for the plugin folder at the commit, with normalized permissions."""
    raw = git(repo, "archive", "--format=tar", commit, PLUGIN_DIR)
    with tarfile.open(fileobj=io.BytesIO(raw), mode="r:") as source:
        for member in source.getmembers():
            if not (member.isdir() or member.isfile()):
                fail(f"unsupported entry in the plugin folder: {member.name}")
            info = tarfile.TarInfo(member.name.rstrip("/"))
            info.mtime = member.mtime
            info.uid = info.gid = 0
            info.uname = info.gname = ""
            if member.isdir():
                info.type = tarfile.DIRTYPE
                info.mode = DIR_MODE
                yield info, None
            else:
                data = source.extractfile(member).read()
                info.size = len(data)
                info.mode = EXECUTABLE_MODE if member.mode & 0o111 else FILE_MODE
                yield info, data


def build(repo: Path, tag: str, output: Path) -> None:
    try:
        commit = git(repo, "rev-parse", "--verify", "--quiet", f"refs/tags/{tag}^{{commit}}").decode().strip()
    except subprocess.CalledProcessError:
        fail(f"there is no tag {tag} (create it first, or run: git fetch --tags)")
    version = check_versions(repo, tag, commit)
    members = list(normalized_members(repo, commit))
    if not any(info.name == f"{PLUGIN_DIR}/setup.php" for info, _ in members):
        fail(f"{PLUGIN_DIR}/setup.php is missing at {tag}")

    output.mkdir(parents=True, exist_ok=True)
    tar_path = output / f"{ARCHIVE_NAME}.tar.bz2"
    zip_path = output / f"{ARCHIVE_NAME}.zip"

    tar_buffer = io.BytesIO()
    # The pax "comment" keeps the commit id, as git archive does (readable with git get-tar-commit-id).
    with tarfile.open(fileobj=tar_buffer, mode="w", format=tarfile.PAX_FORMAT,
                      pax_headers={"comment": commit}) as archive:
        for info, data in members:
            archive.addfile(info, io.BytesIO(data) if data is not None else None)
    tar_path.write_bytes(bz2.compress(tar_buffer.getvalue(), 9))

    with zipfile.ZipFile(zip_path, "w", zipfile.ZIP_DEFLATED, compresslevel=9) as archive:
        for info, data in members:
            date_time = time.gmtime(info.mtime)[:6]
            if data is None:
                entry = zipfile.ZipInfo(info.name + "/", date_time)
                entry.external_attr = ((0o040000 | DIR_MODE) << 16) | 0x10
                entry.create_system = 3  # Unix, so the permissions are applied on extraction
                archive.writestr(entry, b"")
            else:
                entry = zipfile.ZipInfo(info.name, date_time)
                entry.external_attr = (0o100000 | info.mode) << 16
                entry.create_system = 3
                entry.compress_type = zipfile.ZIP_DEFLATED
                archive.writestr(entry, data)

    files = sum(1 for _, data in members if data is not None)
    print(f"Knowledge AutoNumber {version} ({tag}, commit {commit[:7]}): {files} files")
    for path in (tar_path, zip_path):
        digest = hashlib.sha256(path.read_bytes()).hexdigest()
        print(f"  {digest}  {path}")


def main() -> None:
    parser = argparse.ArgumentParser(description="Build the GLPI release archives for a tag.")
    parser.add_argument("tag", help="release tag, for example v1.3.0")
    parser.add_argument("--output", type=Path, help="output folder (default: dist/<tag>)")
    args = parser.parse_args()

    repo = Path(git(Path(__file__).resolve().parent, "rev-parse", "--show-toplevel").decode().strip())
    build(repo, args.tag, args.output or repo / "dist" / args.tag)


if __name__ == "__main__":
    main()
