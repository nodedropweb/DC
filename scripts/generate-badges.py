#!/usr/bin/env python3
"""Zeichnet die Abzeichen in den Farben von Drupal Deutschland (ADR-0051).

Navy, Rot und Gelb sowie der dreiteilige Ring folgen dem Erscheinungsbild, ohne
dessen Logo zu verwenden. Das Symbol wird aus der vorhandenen Datei übernommen,
das Skript kann deshalb beliebig oft laufen. Die Fläche zeigt die Gruppe.
"""
import pathlib
import re

ROOT = pathlib.Path(__file__).resolve().parent.parent
MODULE = ROOT / 'drupal/web/modules/custom/dc_community'
NAVY, RED, YELLOW, WHITE = '#12285f', '#f46351', '#ffc423', '#ffffff'
# Gruppe: (Fläche, Symbol).
GROUPS = {
    'start': (WHITE, NAVY),
    'community': (RED, WHITE),
    'write': (NAVY, WHITE),
    'levels': (NAVY, YELLOW),
    'special': (YELLOW, NAVY),
}
# Die Grafik endet knapp vor dem Bildrand (Radius 62), sonst franst die Kante aus.
# Ring im Uhrzeigersinn ab 12 Uhr: je ein Drittel Navy, Rot, Gelb.
RING = ((NAVY, 'M64 7A57 57 0 0 1 113.36 92.5'), (RED, 'M113.36 92.5A57 57 0 0 1 14.64 92.5'), (YELLOW, 'M14.64 92.5A57 57 0 0 1 64 7'))


def badge(label: str, group: str, glyph: str) -> str:
    fill, ink = GROUPS[group]
    ring = ''.join(f'<path d="{d}" fill="none" stroke="{color}" stroke-width="10"/>\n' for color, d in RING)
    return (
        f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 128 128" width="256" height="256" role="img" aria-label="{label}">\n'
        f'<circle cx="64" cy="64" r="62" fill="{WHITE}"/>\n'
        f'{ring}'
        f'<circle cx="64" cy="64" r="48" fill="{fill}"/>\n'
        + (f'<circle cx="64" cy="64" r="47" fill="none" stroke="{NAVY}" stroke-width="2"/>\n' if fill == WHITE else '')
        + f'<g transform="translate(34 34) scale(2.5)" fill="none" stroke="{ink}" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">{glyph}</g>\n'
        '</svg>\n'
    )


def main() -> None:
    catalog = (MODULE / 'src/Badge/BadgeCatalog.php').read_text(encoding='utf-8')
    groups = dict(re.findall(r"^      '(\w+)' => \[\n(?:        .*\n)*?        'group' => '(\w+)',", catalog, re.M))
    files = sorted((MODULE / 'badges/art').glob('*.svg'))
    for path in files:
        old = path.read_text(encoding='utf-8')
        label = re.search(r'aria-label="([^"]*)"', old).group(1)
        glyph = re.findall(r'<g [^>]*>(.*?)</g>', old, re.S)[-1]
        path.write_text(badge(label, groups[path.stem], glyph), encoding='utf-8', newline='\n')
    print(f'{len(files)} Abzeichen gezeichnet.')


if __name__ == '__main__':
    main()
