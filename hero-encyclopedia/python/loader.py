"""Memuat data hero dari database MySQL (tabel `heroes`) dan menurunkan "karakter" tiap hero
dari kolom yang ADA di database: role, specialty, lane_recommendation, hp_base, movement_speed.

Database tidak punya angka CC / burst / sustain, jadi nilainya (skala 0-3) dihitung dari kata
kunci di kolom `specialty` lewat tabel TAGS di bawah. Ubah angka di TAGS kalau mau menyetel AI.
Tidak perlu tabel tambahan (hero_traits).
"""
import os
from heroes import BUILTIN, ROLE_DUR

try:
    from dotenv import load_dotenv
    load_dotenv()
except ImportError:
    pass

SQL = "SELECT * FROM heroes"   # cocok untuk database galangpedia maupun molepedia

ROLES = {"tank": "Tank", "fighter": "Fighter", "assassin": "Assassin",
         "mage": "Mage", "marksman": "Marksman", "support": "Support"}
LANE_KEYS = [("jung", "J"), ("gold", "G"), ("exp", "E"), ("mid", "M"), ("roam", "R")]
ROLE_LANES = {"Tank": "RE", "Fighter": "EJ", "Assassin": "J", "Mage": "M", "Marksman": "G", "Support": "R"}

# Kata kunci di kolom `specialty` -> nilai 0..3 untuk tiap karakter (diambil yang tertinggi).
TAGS = {
    "cc":    {"crowd control": 3, "control": 2, "area control": 2, "initiator": 1, "initiation": 1},
    "burst": {"burst": 3, "finisher": 2, "poke": 1, "damage": 1, "mix damage": 1, "magic damage": 1},
    "sus":   {"regen": 3, "lifesteal": 3, "heal": 3, "guard": 2, "buff": 1, "support": 1},
    "mob":   {"chase": 3, "charge": 2},
    "anti":  {"rate-of-fire": 3, "reap": 2, "damage": 1, "mix damage": 1, "magic damage": 1, "finisher": 1},
}


def parse_roles(text):
    out = []
    for p in (text or "").split("/"):
        r = ROLES.get(p.strip().lower())
        if r and r not in out:
            out.append(r)
    return out or ["Fighter"]


def parse_lanes(*texts):
    for t in texts:
        s = (t or "").lower()
        lanes = "".join(ch for k, ch in LANE_KEYS if k in s)
        if lanes:
            return lanes
    return None


def parse_tags(text):
    return [t.strip().lower() for t in (text or "").split("/") if t.strip()]


def trait(name, tags):
    return max((TAGS[name].get(t, 0) for t in tags), default=0)


def convert(rows):
    """Ubah baris tabel heroes menjadi format yang dipakai engine."""
    hps = [r["hp_base"] for r in rows if r["hp_base"]]
    lo, hi = (min(hps), max(hps)) if hps else (0, 0)
    out = []
    for r in rows:
        roles = parse_roles(r["role"])
        tags = parse_tags(r["specialty"])
        ms = r["movement_speed"] or 240

        rd = ROLE_DUR[roles[0]] if len(roles) == 1 else .65 * ROLE_DUR[roles[0]] + .35 * ROLE_DUR[roles[1]]
        dur = rd
        if r["hp_base"] and hi > lo:  # durability: setengah dari role, setengah dari HP dasar
            dur = .5 * rd + .5 * 3 * (r["hp_base"] - lo) / (hi - lo)

        if "mix damage" in tags:
            dmg = "X"                       # campuran physical + magic
        elif "Mage" in roles or "magic damage" in tags or roles[0] == "Support":
            dmg = "M"
        else:
            dmg = "P"

        anti = trait("anti", tags) + (1 if roles[0] == "Marksman" else 0)
        out.append({
            "n": r["name"], "r": roles[0], "roles": roles, "rf": " / ".join(roles),
            "l": parse_lanes(r.get("lane_recommendation"), r.get("lane")) or ROLE_LANES[roles[0]],
            "dur": round(dur, 2), "d": dmg,
            "anti": min(3, anti),
            "cc": trait("cc", tags),
            "burst": trait("burst", tags),
            "sus": trait("sus", tags),
            "mob": round(min(3, trait("mob", tags) + max(0, ms - 240) / 20), 2),
        })
    return out


def load():
    url = os.getenv("DATABASE_URL")
    if not url:
        return BUILTIN, "builtin"
    try:
        from sqlalchemy import create_engine, text
        with create_engine(url).connect() as c:
            rows = c.execute(text(SQL)).mappings().all()
    except Exception as e:  # database mati / tabel belum ada
        print("Gagal membaca database, pakai data bawaan:", e)
        return BUILTIN, "builtin (database gagal dibaca)"
    if not rows:
        return BUILTIN, "builtin (tabel heroes kosong)"
    return convert(rows), "database"
