#!/usr/bin/env python3
"""Re-index published Rank Math noindex posts on max-art-ae.com.

Sets rank_math_robots to ["index","follow"] and clears external
rank_math_canonical_url values. Skips draft MPG template page 3625.
Reads WP_URL / WP_USER / WP_APP_PASSWORD from .env.
"""

from __future__ import annotations

import base64
import json
import os
import sys
import time
import urllib.error
import urllib.request
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
SKIP_IDS = {3625}
USER_AGENT = "max-art-ae-cursor-connect/1.0"


def load_dotenv(path: Path) -> None:
    if not path.is_file():
        return
    for raw in path.read_text(encoding="utf-8").splitlines():
        line = raw.strip()
        if not line or line.startswith("#") or "=" not in line:
            continue
        key, value = line.split("=", 1)
        os.environ.setdefault(key.strip(), value.strip().strip("'").strip('"'))


def config() -> tuple[str, str, str]:
    load_dotenv(ROOT / ".env")
    url = os.environ.get("WP_URL", "https://max-art-ae.com").rstrip("/")
    user = os.environ.get("WP_USER", "").strip()
    password = os.environ.get("WP_APP_PASSWORD", "").strip()
    if not user or not password:
        sys.exit("Missing WP_USER or WP_APP_PASSWORD in .env")
    return url, user, password


def cli(url: str, user: str, password: str, command: str) -> dict:
    auth = "Basic " + base64.b64encode(f"{user}:{password}".encode()).decode()
    req = urllib.request.Request(
        f"{url}/wp-json/wpvibe/v1/cli/run",
        data=json.dumps({"command": command}).encode(),
        headers={
            "Authorization": auth,
            "Accept": "application/json",
            "Content-Type": "application/json",
            "User-Agent": USER_AGENT,
        },
        method="POST",
    )
    try:
        with urllib.request.urlopen(req, timeout=180) as response:
            return json.loads(response.read().decode())
    except urllib.error.HTTPError as exc:
        detail = exc.read().decode("utf-8", errors="replace")
        raise SystemExit(f"HTTP {exc.code} for {command}\n{detail}") from exc


def db_results(payload: dict) -> list[dict]:
    out = payload.get("stdout")
    if isinstance(out, str):
        try:
            out = json.loads(out)
        except json.JSONDecodeError:
            return []
    if isinstance(out, dict):
        return out.get("results") or []
    return []


def main() -> int:
    url, user, password = config()
    listed = cli(
        url,
        user,
        password,
        "db query \"SELECT p.ID, p.post_title, p.post_status, p.post_type "
        "FROM wpt0_postmeta pm JOIN wpt0_posts p ON p.ID = pm.post_id "
        "WHERE pm.meta_key = 'rank_math_robots' "
        "AND pm.meta_value LIKE '%noindex%'\"",
    )
    rows = db_results(listed)
    targets = [
        r
        for r in rows
        if int(r["ID"]) not in SKIP_IDS and r.get("post_status") == "publish"
    ]
    print(f"found={len(rows)} targets={len(targets)} skipped={sorted(SKIP_IDS)}")
    for row in targets:
        pid = int(row["ID"])
        robots = cli(
            url,
            user,
            password,
            f"post meta update {pid} rank_math_robots '[\"index\",\"follow\"]' "
            "--format=json --force",
        )
        canon = cli(
            url,
            user,
            password,
            f'post meta update {pid} rank_math_canonical_url "" --force',
        )
        print(
            f"{pid}\trobots_exit={robots.get('exit_code')}\t"
            f"canon_exit={canon.get('exit_code')}\t{row.get('post_title')}"
        )
        time.sleep(0.1)
    purge = cli(url, user, password, "cache purge")
    print("cache_purge", purge.get("exit_code"), (purge.get("stdout") or "")[:200])
    return 0


if __name__ == "__main__":
    raise SystemExit(main())
