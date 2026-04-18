#!/usr/bin/env python3
"""Translate lang/tr,ar,hi,sv,no,da,fi values still identical to en.json; preserve :placeholders and {…}."""
from __future__ import annotations

import json
import re
import time
from pathlib import Path

from deep_translator import GoogleTranslator

ROOT = Path(__file__).resolve().parents[1]
LANG = ROOT / "lang"
EN_PATH = LANG / "en.json"

LOCALES: dict[str, str] = {
    "tr": "tr",
    "ar": "ar",
    "hi": "hi",
    "sv": "sv",
    "no": "no",
    "da": "da",
    "fi": "fi",
}

BATCH = 12
SLEEP = 0.15


def placeholders(s: str) -> set[str]:
    return set(re.findall(r":\w+", s))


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


def translate_batch_safe(t: GoogleTranslator, strings: list[str]) -> list[str]:
    ms = [mask(s) for s in strings]
    masked = [m[0] for m in ms]
    maps = [m[1] for m in ms]
    for attempt in range(5):
        try:
            outs = t.translate_batch(masked)
            break
        except Exception:
            time.sleep(1.2 * (attempt + 1))
            outs = []
    else:
        outs = []
        for m in masked:
            time.sleep(SLEEP)
            outs.append(t.translate(m))
    if len(outs) != len(strings):
        raise RuntimeError("translate_batch length mismatch")
    fixed: list[str] = []
    for src, out, mp in zip(strings, outs, maps):
        out2 = unmask(out or "", mp)
        if placeholders(src) != placeholders(out2):
            out2 = src
        fixed.append(out2)
    return fixed


def main() -> None:
    en: dict[str, str] = json.loads(EN_PATH.read_text(encoding="utf-8"))
    keys_sorted = sorted(en.keys())

    for loc, gcode in LOCALES.items():
        path = LANG / f"{loc}.json"
        cur: dict[str, str] = json.loads(path.read_text(encoding="utf-8"))
        todo_vals: list[str] = []
        todo_keys: list[str] = []
        for k in keys_sorted:
            ev = en[k]
            if cur.get(k) == ev:
                todo_keys.append(k)
                todo_vals.append(ev)

        print(f"{loc}: {len(todo_vals)} strings…", flush=True)
        t = GoogleTranslator(source="en", target=gcode)
        for i in range(0, len(todo_vals), BATCH):
            chunk_k = todo_keys[i : i + BATCH]
            chunk_v = todo_vals[i : i + BATCH]
            outs = translate_batch_safe(t, chunk_v)
            for k, v in zip(chunk_k, outs):
                cur[k] = v
            time.sleep(SLEEP)

        out_obj = {k: cur.get(k, en[k]) for k in keys_sorted}
        path.write_text(json.dumps(out_obj, ensure_ascii=False, indent=4) + "\n", encoding="utf-8")
        same = sum(1 for k in keys_sorted if out_obj[k] == en[k])
        print(f"{loc}: wrote {len(out_obj)} keys, still_en={same}", flush=True)


if __name__ == "__main__":
    main()
