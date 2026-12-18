#!/usr/bin/env python3
"""Prüft die Farbpaare der Tokens (dunkel und hell) gegen WCAG AA."""
import re
import sys

css = open(sys.argv[1], encoding='utf-8').read()
dark_block = css[css.index(':root {'):css.index(':root[data-theme="light"]')]
light_block = css[css.index(':root[data-theme="light"]'):]


def tokens(block, base=None):
    d = dict(base or {})
    for m in re.finditer(r'--dc-([a-z0-9-]+):\s*(#[0-9a-fA-F]{6})', block):
        d[m.group(1)] = m.group(2)
    grad = re.search(r'--dc-grad:\s*linear-gradient\(135deg,\s*(#[0-9a-fA-F]{6}) 0%,\s*(#[0-9a-fA-F]{6}) 100%\)', block)
    d['grad1'], d['grad2'] = grad.group(1), grad.group(2)
    return d


def lum(h):
    c = [int(h[i:i + 2], 16) / 255 for i in (1, 3, 5)]
    c = [x / 12.92 if x <= .03928 else ((x + .055) / 1.055) ** 2.4 for x in c]
    return .2126 * c[0] + .7152 * c[1] + .0722 * c[2]


def ratio(a, b):
    la, lb = lum(a), lum(b)
    if la < lb:
        la, lb = lb, la
    return (la + .05) / (lb + .05)


def mix(a, b, pa):
    """pa Prozent von a, Rest b (wie color-mix in srgb)."""
    ca = [int(a[i:i + 2], 16) for i in (1, 3, 5)]
    cb = [int(b[i:i + 2], 16) for i in (1, 3, 5)]
    return '#%02x%02x%02x' % tuple(round(x * pa / 100 + y * (100 - pa) / 100) for x, y in zip(ca, cb))


text_pairs = [
    ('ink', 'paper'), ('ink', 'surface'), ('ink', 'surface-2'), ('ink-soft', 'paper'), ('ink-soft', 'surface'), ('ink-soft', 'surface-2'),
    ('link', 'paper'), ('link', 'surface'), ('link', 'brand-tint'), ('brand-ink', 'brand'), ('brand-ink', 'grad1'), ('brand-ink', 'grad2'),
    ('solved', 'surface'), ('solved', 'solved-tint'), ('brand-ink', 'solved'), ('gold', 'gold-tint'), ('code', 'surface-2'),
    ('ink', 'brand-tint'), ('ink-soft', 'brand-tint'), ('danger', 'surface'), ('focus', 'paper'),
]
fail = 0
for name, block in (('DUNKEL', dark_block), ('HELL', light_block)):
    t = tokens(block, tokens(dark_block) if name == 'HELL' else None)
    print('==', name)
    for fg, bg in text_pairs:
        r = ratio(t[fg], t[bg])
        ok = r >= 4.5
        fail += not ok
        print('  %-9s auf %-10s %5.2f  %s' % (fg, bg, r, 'ok' if ok else 'ZU NIEDRIG (<4,5)'))
    # Treffer der Zeile mit Hover: Text auf Zeilenhintergrund mit Verlauf (solved)
    solved_row = mix(t['solved-tint'], t['surface'], 100)
    r = ratio(t['ink'], solved_row)
    print('  %-9s auf %-10s %5.2f  %s' % ('ink', 'solved-row', r, 'ok' if r >= 4.5 else 'ZU NIEDRIG'))
    fail += r < 4.5
    # Nicht-Text (Rahmen, Kategoriepunkte, Fokus): 3:1
    for k in ['cat-1', 'cat-2', 'cat-3', 'cat-4', 'cat-5', 'cat-6']:
        r = ratio(t[k], t['surface'])
        ok = r >= 3
        fail += not ok
        print('  Punkt %-6s auf surface %5.2f  %s' % (k, r, 'ok' if ok else 'ZU NIEDRIG (<3)'))
    r = ratio(t['brand'], t['surface'])
    print('  brand (Rahmen/Balken) auf surface %5.2f  %s' % (r, 'ok' if r >= 3 else 'ZU NIEDRIG (<3)'))
    fail += r < 3
print('FEHLER:', fail)
sys.exit(1 if fail else 0)
