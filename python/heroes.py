# Data bawaan (dipakai kalau DATABASE_URL tidak diisi atau database kosong).
# Skala 0-3. Nilai ini ESTIMASI karakter hero, silakan koreksi sesuai patch.
# nama|role|lane|damage|anti_tank|cc|burst|sustain|mobility
#   lane: R=Roam J=Jungle M=Mid G=Gold E=EXP | damage: P=physical M=magic
#   anti_tank = damage yang efektif menembus hero tebal (true/% HP/sustained)
RAW = """Tigreal|Tank|RE|P|0|3|0|1|1
Khufra|Tank|RE|P|0|3|0|1|2
Atlas|Tank|R|M|0|3|1|1|1
Franco|Tank|R|P|0|3|1|0|0
Johnson|Tank|R|P|0|2|1|1|2
Hylos|Tank|RE|M|0|2|0|2|1
Gatotkaca|Tank|RE|P|0|3|0|1|1
Minotaur|Tank|R|P|0|3|0|1|1
Estes|Support|R|M|0|1|0|3|0
Angela|Support|R|M|0|1|0|3|1
Rafaela|Support|R|M|0|2|0|3|1
Diggie|Support|R|M|0|3|0|1|1
Floryn|Support|R|M|0|0|0|3|0
Chou|Fighter|EJ|P|0|3|2|1|3
Paquito|Fighter|EJ|P|0|1|3|1|2
Yu Zhong|Fighter|E|P|1|2|1|2|1
Arlott|Fighter|E|P|1|1|3|1|2
Thamuz|Fighter|E|P|2|1|1|3|1
Alucard|Fighter|EJ|P|1|1|2|3|3
Zilong|Fighter|EJ|P|1|1|3|1|3
Ruby|Fighter|E|P|1|2|1|3|1
Terizla|Fighter|E|P|1|2|1|1|1
Lapu-Lapu|Fighter|E|P|1|1|1|3|2
Masha|Fighter|EJ|P|2|1|1|3|1
Fanny|Assassin|J|P|0|0|3|0|3
Ling|Assassin|J|P|0|0|3|0|3
Lancelot|Assassin|J|P|0|1|3|1|3
Hayabusa|Assassin|J|P|0|0|3|0|3
Gusion|Assassin|JM|M|0|0|3|0|3
Selena|Assassin|JM|M|0|3|2|0|2
Benedetta|Assassin|JE|P|1|0|3|0|3
Eudora|Mage|M|M|0|2|3|0|0
Lunox|Mage|M|M|3|1|2|3|1
Kagura|Mage|M|M|0|1|3|0|2
Pharsa|Mage|M|M|0|1|2|0|1
Lylia|Mage|M|M|0|0|3|0|1
Vale|Mage|M|M|0|3|1|0|0
Yve|Mage|M|M|0|3|1|0|0
Cecilion|Mage|M|M|1|1|2|1|0
Valir|Mage|M|M|0|2|1|0|0
Harith|Mage|M|M|0|1|2|0|3
Granger|Marksman|G|P|0|0|3|0|1
Claude|Marksman|G|P|1|0|1|1|2
Beatrix|Marksman|G|P|0|0|2|0|1
Brody|Marksman|G|P|0|1|2|0|1
Bruno|Marksman|G|P|0|0|2|0|0
Karrie|Marksman|G|M|3|0|1|0|1
Moskov|Marksman|G|P|2|0|1|0|1
Wanwan|Marksman|G|P|2|0|1|1|2
Miya|Marksman|G|P|1|0|1|0|1
Layla|Marksman|G|P|0|0|2|0|0"""

ROLE_DUR = {"Tank": 3, "Fighter": 2, "Support": 1.5, "Assassin": 1, "Mage": .7, "Marksman": .5}

BUILTIN = []
for line in RAW.splitlines():
    n, r, l, d, an, cc, bu, su, mo = line.split("|")
    BUILTIN.append({"n": n, "r": r, "l": l, "d": d, "anti": int(an), "cc": int(cc),
                    "burst": int(bu), "sus": int(su), "mob": int(mo), "dur": ROLE_DUR[r]})
