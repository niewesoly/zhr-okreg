#!/usr/bin/env python3
"""Polish towns for the plugin: PRNG (GUGiK) → plugin/zhr-okreg-ustawienia/dane/miasta.json, [[name, lat, lng, voivodeship TERYT code], …].

Source: Państwowy Rejestr Nazw Geograficznych, GUGiK WFS (layer M1_UrzedoweNazwyMiejscowosci, object type „miasto”).
Data is free of charge. Coordinates rounded to 3 decimal places (approx. 100 m). Standard library only.

Usage: python3 -I bin/miasta.py [response.gml]   (without an argument it downloads from GUGiK)
"""
import datetime
import json
import os
import re
import sys
import urllib.parse
import urllib.request
import xml.etree.ElementTree as ET

SERVICE = 'https://mapy.geoportal.gov.pl/wss/service/PZGiK/PRNG/WFS/GeographicalNames'
FILTER = ('<fes:Filter xmlns:fes="http://www.opengis.net/fes/2.0"><fes:PropertyIsEqualTo><fes:ValueReference>RODZAJOBIEKTU'
          '</fes:ValueReference><fes:Literal>miasto</fes:Literal></fes:PropertyIsEqualTo></fes:Filter>')
TARGET = os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', 'plugin', 'zhr-okreg-ustawienia', 'dane', 'miasta.json')


def local(tag):
    return tag.rsplit('}', 1)[-1]


def main():
    if len(sys.argv) > 1:
        raw = open(sys.argv[1], 'rb').read()
    else:
        query = urllib.parse.urlencode({'SERVICE': 'WFS', 'VERSION': '2.0.0', 'REQUEST': 'GetFeature', 'COUNT': 5000,
                                        'TYPENAMES': 'ms:M1_UrzedoweNazwyMiejscowosci', 'SRSNAME': 'urn:ogc:def:crs:EPSG::4326', 'FILTER': FILTER})
        raw = urllib.request.urlopen(SERVICE + '?' + query, timeout=120).read()
    towns = set()
    for feature in ET.fromstring(raw).iter():
        if local(feature.tag) != 'M1_UrzedoweNazwyMiejscowosci':
            continue
        values = {local(e.tag): (e.text or '').strip() for e in feature.iter()}
        if values.get('RODZAJOBIEKTU') != 'miasto':
            continue
        lat, lng = (float(v) for v in re.split(r'[ ,]+', values.get('pos') or values['coordinates'])[:2])
        if not (49 <= lat <= 55 and 14 <= lng <= 24.2):
            sys.exit(f'Coordinates outside Poland (axis order?): {values["NAZWAGLOWNA"]} {lat} {lng}')
        towns.add((values['NAZWAGLOWNA'], round(lat, 3), round(lng, 3), values['IDENTYFIKATORGMINY'][:2]))
    if not 950 <= len(towns) <= 1200:
        sys.exit(f'Unexpected number of towns: {len(towns)}')
    data = {'zrodlo': 'Państwowy Rejestr Nazw Geograficznych, GUGiK', 'stan': datetime.date.today().isoformat(), 'miasta': sorted(towns)}
    with open(TARGET, 'w', encoding='utf-8') as f:
        json.dump(data, f, ensure_ascii=False, separators=(',', ':'))
        f.write('\n')
    print(f'{len(towns)} towns, {os.path.getsize(TARGET)} B')


if __name__ == '__main__':
    main()
