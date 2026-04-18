#!/usr/bin/env python3
"""Sequential translate for sv/no/da/fi where values still match en.json (reliable, slower)."""
from __future__ import annotations

import json
import re
import time
from pathlib import Path

from deep_translator import GoogleTranslator

ROOT = Path(__file__).resolve().parents[1]
LANG = ROOT / "lang"
EN = json.loads((LANG / "en.json").read_text(encoding="utf-8"))
KEYS = sorted(EN.keys())

LOCALES = {"sv": "sv", "no": "no", "da": "da", "fi": "fi"}


def mask(text: str) -> tuple[str, dict[str, str]]:
    mapping: dict[str, str] = {}
    n = 0

    def stash(m: re.Match[str]) -> str:
        nonlocal n
        tok = f"[[[{n}]]]"
        mapping[tok] = m.group(0)
        n += 1
        return tok

    out = re.sub(r"\{[^}]+\}", stash, text)
    out = re.sub(r":\w+", stash, out)
    return out, mapping


def unmask(text: str, mapping: dict[str, str]) -> str:
    for tok, orig in mapping.items():
        text = text.replace(tok, orig)
    return text


def phset(s: str) -> set[str]:
    return set(re.findall(r":\w+", s))


def one(t: GoogleTranslator, src: str) -> str:
    m, mp = mask(src)
    for attempt in range(4):
        try:
            out = t.translate(m) or ""
            break
        except Exception:
            time.sleep(0.8 * (attempt + 1))
            out = ""
    dst = unmask(out, mp)
    if phset(src) != phset(dst):
        return src
    return dst if dst else src


def main() -> None:
    for loc, code in LOCALES.items():
        path = LANG / f"{loc}.json"
        cur = json.loads(path.read_text(encoding="utf-8"))
        todo = [(k, EN[k]) for k in KEYS if cur.get(k) == EN[k]]
        print(f"{loc}: {len(todo)}…", flush=True)
        t = GoogleTranslator(source="en", target=code)
        for i, (k, v) in enumerate(todo):
            cur[k] = one(t, v)
            if (i + 1) % 40 == 0:
                print(f"  {loc} {i+1}/{len(todo)}", flush=True)
            time.sleep(0.05)
        out = {k: cur.get(k, EN[k]) for k in KEYS}
        path.write_text(json.dumps(out, ensure_ascii=False, indent=4) + "\n", encoding="utf-8")
        same = sum(1 for k in KEYS if out[k] == EN[k])
        print(f"{loc}: done, still_en={same}", flush=True)


if __name__ == "__main__":
    main()
