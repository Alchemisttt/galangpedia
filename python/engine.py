import math
import loader

LANE_NAME = {"R": "Roam", "J": "Jungle", "M": "Mid", "G": "Gold", "E": "EXP"}
BACK = ("Marksman", "Mage")
# Bobot tiap "cara hero A mengeksploitasi hero B" + teks alasannya
W = {"anti": .45, "burst": .35, "cc": .30, "dive": .25, "sus": .20}
GOOD = {"anti": "damage menembus hero tebal", "burst": "burst ke hero rapuh",
        "cc": "CC menahan hero lincah", "dive": "mudah menembus backline",
        "sus": "sustain tahan burst rendah"}
BAD = {"anti": "rawan damage penembus tank", "burst": "rawan burst", "cc": "rawan CC",
       "dive": "rawan diserbu", "sus": "kalah sustain"}

HEROES, BY_NAME, SOURCE, GENERAL = [], {}, "", {}


def reload():
    global HEROES, BY_NAME, SOURCE, GENERAL
    HEROES, SOURCE = loader.load()
    BY_NAME = {h["n"]: h for h in HEROES}
    GENERAL = {h["n"]: sum(matchup(h, y) for y in HEROES if y is not h) / max(1, len(HEROES) - 1)
               for h in HEROES}


def feats(x, y):
    """Seberapa besar kit hero x memanfaatkan kelemahan hero y (0..1 per fitur)."""
    return {
        "anti": W["anti"] * x["anti"] * y["dur"] / 9,
        "burst": W["burst"] * x["burst"] * (3 - y["dur"]) / 9,
        "cc": W["cc"] * x["cc"] * y["mob"] / 9,
        "dive": W["dive"] * x["mob"] * (y["r"] in BACK) / 3,
        "sus": W["sus"] * x["sus"] * (3 - y["burst"]) / 9,
    }


def diffs(x, y):
    a, b = feats(x, y), feats(y, x)
    return {k: a[k] - b[k] for k in a}


def matchup(x, y):
    # Antisimetris: matchup(x, y) == -matchup(y, x), jadi tidak ada sisi yang diuntungkan
    return sum(diffs(x, y).values())


def coverage(team):
    best = 0

    def go(i, used, c):
        nonlocal best
        best = max(best, c)
        if i == len(team):
            return
        go(i + 1, used, c)
        for ch in team[i]["l"]:
            if ch not in used:
                go(i + 1, used + ch, c + 1)

    go(0, "", 0)
    return best


def open_lanes(team):
    c = coverage(team)
    return [ch for ch in "RJMGE" if coverage(team + [{"l": ch}]) > c]


def comp(team):
    """Kualitas komposisi tim, kira-kira 0..1."""
    if not team:
        return 0
    s = coverage(team) / len(team)
    if len(team) >= 3 and len({h["d"] for h in team}) == 1:
        s -= .3                                   # damage satu jenis semua
    if any(h["r"] in ("Tank", "Support") for h in team):
        s += .15                                  # ada frontline/pelindung
    s += .1 * min(sum(h["cc"] for h in team), 6) / 6
    pairs = [(a, b) for i, a in enumerate(team) for b in team[i + 1:]]
    if pairs:                                     # sinergi CC + burst
        s += .25 * sum(max(a["cc"] * b["burst"], b["cc"] * a["burst"]) / 9 for a, b in pairs) / len(pairs)
    return s


def win(me, en):
    if not me:
        return 50.0
    if en:
        ms = [matchup(x, y) for x in me for y in en]
    else:  # musuh belum pick: nilai hero dari kekuatan umumnya
        ms = [GENERAL[x["n"]] for x in me]
    d = sum(ms) / len(ms) + .35 * (comp(me) - comp(en))
    return round(50 + 30 * math.tanh(d / .3), 1)  # selalu di antara 20 dan 80


def sequence(first_pick):
    s = ["ME", "EN", "EN", "ME", "ME", "EN", "EN", "ME", "ME", "EN"]  # urutan rank 1-2-2-2-2-1
    return s if first_pick else ["EN" if x == "ME" else "ME" for x in s]


def why(h, e):
    d = diffs(h, e)
    k = max(d, key=d.get)
    if d[k] >= .08:
        return f"{e['n']} ({GOOD[k]})", None
    k = min(d, key=d.get)
    if d[k] <= -.08:
        return None, f"{e['n']} ({BAD[k]})"
    return None, None


def analyze(first_pick, picks):
    seq = sequence(first_pick)
    if len(picks) > 10:
        raise ValueError("Maksimal 10 pick")
    if len(set(picks)) != len(picks):
        raise ValueError("Ada hero yang dipilih dua kali")
    unknown = [p for p in picks if p not in BY_NAME]
    if unknown:
        raise ValueError(f"Hero tidak dikenal: {', '.join(unknown)}")

    me = [BY_NAME[p] for i, p in enumerate(picks) if seq[i] == "ME"]
    en = [BY_NAME[p] for i, p in enumerate(picks) if seq[i] == "EN"]
    done = len(picks) == 10
    side = None if done else seq[len(picks)]
    remaining = 0
    if side:
        for s in seq[len(picks):]:
            if s != side:
                break
            remaining += 1

    ol = open_lanes(me)
    cur = win(me, en)
    suggestions = []
    if side == "ME":
        used, c0, cands = set(picks), coverage(me), []
        for h in HEROES:
            if h["n"] not in used:
                cands.append((h, win(me + [h], en) - cur, coverage(me + [h]) > c0))
        if any(c[2] for c in cands):
            cands = [c for c in cands if c[2]]
        cands.sort(key=lambda c: -c[1])
        for h, delta, _ in cands[:5]:
            strong, weak = [], []
            for e in en:
                g, b = why(h, e)
                if g: strong.append(g)
                if b: weak.append(b)
            suggestions.append({
                "hero": h["n"], "role": h["r"],
                "fills_lanes": [LANE_NAME[c] for c in h["l"] if c in ol],
                "strong_against": strong, "weak_against": weak,
                "score": round(cur + delta, 1),  # proyeksi peluang menang jika hero ini dipilih
            })

    return {
        "done": done, "turn": side, "pick_number": None if done else len(picks) + 1,
        "picks_this_turn": remaining, "me": [h["n"] for h in me], "enemy": [h["n"] for h in en],
        "open_lanes": [LANE_NAME[c] for c in ol], "suggestions": suggestions,
        "win_probability": cur, "source": SOURCE,
    }


reload()
