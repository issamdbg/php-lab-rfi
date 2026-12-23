#!/usr/bin/env python3
"""
End-to-end verification for Aegis Lab 01 (RFI).

Checks that:
  1. the flag is generated at runtime (not hardcoded) and changes on reset;
  2. the portal renders normally and rejects non-http(s) widget sources;
  3. the automated exploit recovers the current flag via a remote PHP include;
  4. the flag submit endpoint accepts the real flag and rejects stale ones.

Runs entirely on 127.0.0.1 with the PHP built-in server — no Docker required.
"""
from __future__ import annotations

import json
import os
import re
import shutil
import socket
import subprocess
import sys
import time
import urllib.error
import urllib.parse
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
FLAG_RE = re.compile(r"FLAG\{rfi_[0-9a-f]{32}\}")
SERVER_ARGS = [
    "-d", "allow_url_include=1",
    "-d", "allow_url_fopen=1",
    "-d", "display_errors=0",
    "-d", "log_errors=1",
    "-d", "opcache.enable=0",
]


def php_binary() -> str:
    """Locate a real php executable (handles Windows .bat shims like Herd)."""
    override = os.environ.get("PHP_BINARY")
    if override:
        return override
    found = shutil.which("php")
    if not found:
        raise RuntimeError("PHP CLI not found in PATH. Install PHP 8.1+ or set PHP_BINARY.")
    path = Path(found)
    if path.suffix.lower() in {".bat", ".cmd"}:
        for line in path.read_text(encoding="utf-8", errors="ignore").splitlines():
            match = re.search(r'"([^"]*php\.exe)"', line, re.IGNORECASE)
            if match and Path(match.group(1)).is_file():
                return match.group(1)
        raise RuntimeError(f"Could not resolve php.exe from shim {path}. Set PHP_BINARY.")
    return str(path)


def free_port() -> int:
    with socket.socket(socket.AF_INET, socket.SOCK_STREAM) as sock:
        sock.bind(("127.0.0.1", 0))
        return int(sock.getsockname()[1])


def rotate_flag() -> str:
    proc = subprocess.run(
        [php_binary(), str(ROOT / "scripts" / "reset.php")],
        cwd=ROOT,
        check=True,
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
    )
    match = FLAG_RE.search(proc.stdout)
    assert match, f"reset.php did not print a flag: {proc.stdout!r}"
    return match.group(0)


def wait_ready(url: str, timeout: float = 15.0) -> None:
    deadline = time.time() + timeout
    while time.time() < deadline:
        try:
            with urllib.request.urlopen(url, timeout=1.5) as response:
                if response.status < 500:
                    return
        except Exception:
            time.sleep(0.2)
    raise RuntimeError(f"server did not become ready at {url}")


def http_get(url: str) -> tuple[int, str]:
    try:
        with urllib.request.urlopen(url, timeout=10) as response:
            return response.status, response.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", "replace")


def http_post(url: str, fields: dict[str, str]) -> tuple[int, str]:
    data = urllib.parse.urlencode(fields).encode("utf-8")
    request = urllib.request.Request(url, data=data, method="POST")
    try:
        with urllib.request.urlopen(request, timeout=10) as response:
            return response.status, response.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as exc:
        return exc.code, exc.read().decode("utf-8", "replace")


def run_exploit(base_url: str, *extra: str) -> dict[str, object]:
    proc = subprocess.run(
        [sys.executable, str(ROOT / "solution" / "exploit.py"), "--url", base_url, "--json", *extra],
        cwd=ROOT,
        check=True,
        capture_output=True,
        text=True,
        encoding="utf-8",
        errors="replace",
    )
    return json.loads(proc.stdout.strip().splitlines()[-1])


def main() -> int:
    flag1 = rotate_flag()
    port = free_port()
    base_url = f"http://127.0.0.1:{port}"
    server = subprocess.Popen(
        [php_binary(), *SERVER_ARGS, "-S", f"127.0.0.1:{port}", "-t", "public"],
        cwd=ROOT,
        stdout=subprocess.DEVNULL,
        stderr=subprocess.DEVNULL,
    )

    try:
        wait_ready(f"{base_url}/")

        # 1. The portal renders normally with the local welcome widget.
        status, home = http_get(f"{base_url}/")
        assert status == 200, f"expected 200 for the portal, got {status}"
        assert "Aurora Portal" in home and "Welcome to Aurora Portal" in home, "normal portal page did not render"

        # 2. Non-http(s) widget sources are rejected before reaching include().
        status, rejected = http_get(f"{base_url}/?widget=file:///etc/passwd")
        assert status == 400, f"expected 400 for a file:// widget, got {status}"
        assert "must be an http(s) URL" in rejected, "invalid widget source did not show the friendly error"
        assert "root:" not in rejected, "local file content leaked through a non-http(s) widget"

        # 3. Exploit recovers the current dynamic flag and can submit it.
        result = run_exploit(base_url, "--submit")
        assert result["flag"] == flag1, f"expected {flag1}, got {result['flag']}"
        assert result["submitted"] is True, "valid flag was rejected by /submit.php"
        assert str(result["attacker_url"]).startswith("http://127.0.0.1:"), "unexpected attacker URL"
        assert "/?widget=" in str(result["target_url"]), "unexpected target URL"

        # 4. Rotating the flag changes it; the old flag is no longer accepted.
        flag2 = rotate_flag()
        assert flag2 != flag1, "flag did not change after rotation"

        status, body = http_post(f"{base_url}/submit.php", {"flag": flag1})
        assert "Incorrect flag" in body, "stale flag was accepted"

        result2 = run_exploit(base_url)
        assert result2["flag"] == flag2, f"expected rotated flag {flag2}, got {result2['flag']}"
        assert result2["submitted"] is None, "submitted should be null without --submit"

        status, body = http_post(f"{base_url}/submit.php", {"flag": flag2})
        assert status == 200 and "Correct flag" in body, "rotated flag was rejected"

        print(f"PASS  php-lab-rfi end-to-end  (flag1={flag1[:18]}...  flag2={flag2[:18]}...)")
        return 0
    finally:
        server.terminate()
        try:
            server.wait(timeout=5)
        except subprocess.TimeoutExpired:
            server.kill()


if __name__ == "__main__":
    sys.exit(main())
