#!/usr/bin/env python3
"""Granice województw do wtyczki: PRG (GUGiK) → uproszczone wielokąty → plugin/zhr-okreg-ustawienia/dane/wojewodztwa.json.

Źródło: Państwowy Rejestr Granic, usługa OGC API Features GUGiK (kolekcja GranicaWojewodztwa, WGS84 lon/lat).
Dane PRG są dostępne bezpłatnie i do dowolnego wykorzystania (geoportal.gov.pl). Uproszczenie: Douglas–Peucker
z tolerancją 0,003° (ok. 250 m), współrzędne zaokrąglone do 4 miejsc. Tylko biblioteka standardowa.

Użycie: python3 -I bin/granice-wojewodztw.py [plik_geojson]   (bez argumentu pobiera z GUGiK)
"""
import datetime
import json
import math
import os
import sys
import urllib.request

ZRODLO = 'https://ogcapi.geoportal.gov.pl/res/ims/maps/PRG/apiFeatures/collections/GranicaWojewodztwa/items?f=json&limit=20'
TOLERANCJA = 0.003
CEL = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'plugin', 'zhr-okreg-ustawienia', 'dane', 'wojewodztwa.json')


def dp(pts, eps):
    """Douglas–Peucker (iteracyjnie, bez rekurencji); pierścień zamknięty zostaje zamknięty."""
    if len(pts) < 3:
        return pts
    keep = [False] * len(pts)
    keep[0] = keep[-1] = True
    stos = [(0, len(pts) - 1)]
    while stos:
        a, b = stos.pop()
        ax, ay = pts[a]
        bx, by = pts[b]
        dx, dy = bx - ax, by - ay
        dl = math.hypot(dx, dy)
        m, i = -1.0, -1
        for k in range(a + 1, b):
            x, y = pts[k]
            d = abs(dy * (x - ax) - dx * (y - ay)) / dl if dl else math.hypot(x - ax, y - ay)
            if d > m:
                m, i = d, k
        if m > eps:
            keep[i] = True
            stos += [(a, i), (i, b)]
    return [p for p, k in zip(pts, keep) if k]


def main():
    if len(sys.argv) > 1:
        dane = json.load(open(sys.argv[1], encoding='utf-8'))
    else:
        with urllib.request.urlopen(ZRODLO, timeout=300) as odp:
            dane = json.load(odp)
    woj = {}
    for f in dane['features']:
        kod = f['properties']['kod']
        pierscienie = []
        for wielokat in f['geometry']['coordinates']:
            for r in wielokat:
                u = [[round(x, 4), round(y, 4)] for x, y in dp(r, TOLERANCJA)]
                if len(u) >= 4:
                    pierscienie.append(u)
        xs = [p[0] for r in pierscienie for p in r]
        ys = [p[1] for r in pierscienie for p in r]
        woj[kod] = {'bbox': [min(xs), min(ys), max(xs), max(ys)], 'pierscienie': pierscienie}
    assert len(woj) == 16, f'oczekiwano 16 województw, jest {len(woj)}'
    wynik = {
        'zrodlo': 'Państwowy Rejestr Granic (PRG), GUGiK — ' + ZRODLO,
        'stan': datetime.date.today().isoformat(),
        'tolerancja': TOLERANCJA,
        'woj': dict(sorted(woj.items())),
    }
    with open(CEL, 'w', encoding='utf-8') as out:
        json.dump(wynik, out, ensure_ascii=False, separators=(',', ':'))
    print(CEL, os.path.getsize(CEL), 'B,', sum(len(r) for w in woj.values() for r in w['pierscienie']), 'wierzchołków')


if __name__ == '__main__':
    main()
