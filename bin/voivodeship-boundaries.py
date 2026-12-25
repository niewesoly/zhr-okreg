#!/usr/bin/env python3
"""Voivodeship boundaries for the plugin: PRG (GUGiK) → simplified polygons → plugin/zhr-okreg-ustawienia/data/voivodeships.json.

Source: Państwowy Rejestr Granic, GUGiK OGC API Features service (collection GranicaWojewodztwa, WGS84 lon/lat).
PRG data is free of charge and may be used for any purpose (geoportal.gov.pl). Simplification: Douglas–Peucker
with a tolerance of 0,003° (approx. 250 m), coordinates rounded to 4 decimal places. Standard library only.

Usage: python3 -I bin/voivodeship-boundaries.py [plik_geojson]   (without an argument it downloads from GUGiK)
"""
import datetime
import json
import math
import os
import sys
import urllib.request

SOURCE = 'https://ogcapi.geoportal.gov.pl/res/ims/maps/PRG/apiFeatures/collections/GranicaWojewodztwa/items?f=json&limit=20'
TOLERANCE = 0.003
TARGET = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'plugin', 'zhr-okreg-ustawienia', 'data', 'voivodeships.json')


def dp(pts, eps):
    """Douglas–Peucker (iterative, no recursion); a closed ring stays closed."""
    if len(pts) < 3:
        return pts
    keep = [False] * len(pts)
    keep[0] = keep[-1] = True
    stack = [(0, len(pts) - 1)]
    while stack:
        a, b = stack.pop()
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
            stack += [(a, i), (i, b)]
    return [p for p, k in zip(pts, keep) if k]


def main():
    if len(sys.argv) > 1:
        data = json.load(open(sys.argv[1], encoding='utf-8'))
    else:
        with urllib.request.urlopen(SOURCE, timeout=300) as response:
            data = json.load(response)
    voivodeship = {}
    for f in data['features']:
        code = f['properties']['kod']
        rings = []
        for polygon in f['geometry']['coordinates']:
            for r in polygon:
                u = [[round(x, 4), round(y, 4)] for x, y in dp(r, TOLERANCE)]
                if len(u) >= 4:
                    rings.append(u)
        xs = [p[0] for r in rings for p in r]
        ys = [p[1] for r in rings for p in r]
        voivodeship[code] = {'bbox': [min(xs), min(ys), max(xs), max(ys)], 'pierscienie': rings}
    assert len(voivodeship) == 16, f'oczekiwano 16 województw, jest {len(voivodeship)}'
    result = {
        'zrodlo': 'Państwowy Rejestr Granic (PRG), GUGiK — ' + SOURCE,
        'stan': datetime.date.today().isoformat(),
        'tolerancja': TOLERANCE,
        'woj': dict(sorted(voivodeship.items())),
    }
    with open(TARGET, 'w', encoding='utf-8') as out:
        json.dump(result, out, ensure_ascii=False, separators=(',', ':'))
    print(TARGET, os.path.getsize(TARGET), 'B,', sum(len(r) for w in voivodeship.values() for r in w['pierscienie']), 'wierzchołków')


if __name__ == '__main__':
    main()
