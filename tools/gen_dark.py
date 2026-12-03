#!/usr/bin/env python3
"""Generates assets/dark.css from assets/app.css: every colour in a rule is remapped
for a dark theme depending on what it paints (background / text / border / shadow)."""
import re, sys, colorsys
import tinycss2

SRC, OUT = sys.argv[1], sys.argv[2]
css = open(SRC, encoding='utf-8').read()
rules = tinycss2.parse_stylesheet(css, skip_comments=True, skip_whitespace=True)

# variables
VARS = {}
for r in rules:
    if r.type == 'qualified-rule' and tinycss2.serialize(r.prelude).strip() == ':root':
        for d in tinycss2.parse_declaration_list(r.content, skip_comments=True, skip_whitespace=True):
            if d.type == 'declaration':
                VARS['--' + d.name.lstrip('-')] = tinycss2.serialize(d.value).strip()

NAMED = {'white': '#ffffff', '#fff': '#ffffff', 'black': '#000000'}

def hex2rgb(h):
    h = h.lstrip('#')
    if len(h) == 3: h = ''.join(c * 2 for c in h)
    return tuple(int(h[i:i + 2], 16) / 255 for i in (0, 2, 4))

def rgb2hex(r, g, b):
    return '#%02x%02x%02x' % tuple(max(0, min(255, round(v * 255))) for v in (r, g, b))

def hls(c):
    r, g, b = hex2rgb(c); return colorsys.rgb_to_hls(r, g, b)

def mk(h, l, s):
    return rgb2hex(*colorsys.hls_to_rgb(h, max(0, min(1, l)), max(0, min(1, s))))

ACCENT_S = 0.55  # saturated, mid-light colours (orange, reds used as fills) stay

def chroma(c):
    r, g, b = hex2rgb(c); return max(r, g, b) - min(r, g, b)

def map_bg(c):
    h, l, s = hls(c)
    if s > ACCENT_S and 0.35 < l < 0.75: return c                     # accent fill (orange, red X)
    if l >= 0.80:
        if chroma(c) > 0.06: return mk(h, 0.18, min(s, 0.45))          # tinted panel -> dark tint
        if l >= 0.95: return mk(0.6, max(0.07, 0.14 - (1 - l) * 1.0), 0.14)   # white 14%, page bg ~10%
        return mk(0.6, 0.14 + (0.95 - l) * 0.8, 0.12)                  # light greys (tracks, chips) -> a bit lighter than cards
    if l >= 0.55: return mk(h, 0.27 - (l - 0.55) * 0.3, min(s, 0.3))   # mid greys -> dark greys
    if l < 0.30: return mk(h, max(l, 0.09), s)                         # navy surfaces stay dark
    return c

def map_fg(c):
    h, l, s = hls(c)
    if s > ACCENT_S and 0.35 < l < 0.75: return c
    if l >= 0.55: return c                                             # light text / orange stays
    if s > 0.35: return mk(h, max(0.68, 1 - l), min(s, 0.75))          # coloured text -> lighter
    return mk(h, min(0.93, 1.02 - l), min(s, 0.30))                    # ink / navy -> light

def map_border(c):
    h, l, s = hls(c)
    if s > ACCENT_S and 0.35 < l < 0.75: return c
    if l >= 0.55: return mk(0.6 if chroma(c) < 0.06 else h, max(0.17, 1.1 - l), 0.12 if chroma(c) < 0.06 else min(s, 0.35))
    return mk(h, min(0.85, 1 - l), min(s, 0.5))

HEX = re.compile(r'#[0-9A-Fa-f]{3,6}\b|\bwhite\b|\bblack\b')
VAR = re.compile(r'var\((--[\w-]+)\)')

def resolve(v):
    for _ in range(3): v = VAR.sub(lambda m: VARS.get(m.group(1), m.group(0)), v)
    return v

def kind(prop):
    if prop in ('color', 'fill', 'stroke', 'caret-color', 'text-decoration-color', 'accent-color'): return 'fg'
    if prop.startswith('background'): return 'bg'
    if prop.startswith('border') or prop.startswith('outline'): return 'border'
    if prop == 'box-shadow': return 'shadow'
    return None

def remap(prop, value, rule_has_accent_bg):
    k = kind(prop)
    if not k: return None
    v = resolve(value)
    if not HEX.search(v): return None
    def rep(m):
        c = NAMED.get(m.group(0).lower(), m.group(0))
        if k == 'fg':
            if rule_has_accent_bg: return c
            return map_fg(c)
        if k == 'bg': return map_bg(c)
        if k == 'border': return map_border(c)
        if k == 'shadow':
            # light rings (e.g. 0 0 0 4px #fff) follow the surface colour
            return map_bg(c)
    nv = HEX.sub(rep, v)
    # color-mix(... , white) -> mix with dark surface
    return nv if nv != v or 'color-mix' in v else None

def is_accent(c):
    h, l, s = hls(NAMED.get(c.lower(), c))
    return s > ACCENT_S and 0.35 < l < 0.75

def prefix(sel):
    out = []
    for part in sel.split(','):
        p = part.strip()
        if not p: continue
        if p.startswith(':root'): return None
        if p.startswith('html'): p = 'html.dark' + p[4:]
        else: p = 'html.dark ' + p
        out.append(p)
    return ', '.join(out)

def process(rule_list, indent=''):
    out = []
    for r in rule_list:
        if r.type == 'qualified-rule':
            sel = tinycss2.serialize(r.prelude).strip()
            psel = prefix(sel)
            if not psel: continue
            decls = [d for d in tinycss2.parse_declaration_list(r.content, skip_comments=True, skip_whitespace=True) if d.type == 'declaration']
            accent_bg = False
            for d in decls:
                if kind(d.lower_name) == 'bg':
                    m = HEX.search(resolve(tinycss2.serialize(d.value)))
                    if m and is_accent(m.group(0)): accent_bg = True
            new = []
            for d in decls:
                val = tinycss2.serialize(d.value).strip()
                if not kind(d.lower_name): continue
                nv = remap(d.lower_name, val, accent_bg)
                if nv is None: nv = val          # változatlanul is kiírjuk, hogy a sorrend/specifikusság megmaradjon
                if True:
                    imp = ' !important' if d.important else ''
                    new.append('%s:%s%s' % (d.lower_name, nv, imp))
            if new: out.append(indent + psel + '{' + ';'.join(new) + '}')
        elif r.type == 'at-rule' and r.lower_at_keyword == 'media' and r.content:
            inner = process(tinycss2.parse_rule_list(r.content, skip_comments=True, skip_whitespace=True), '  ')
            if inner: out.append('@media ' + tinycss2.serialize(r.prelude).strip() + '{\n' + '\n'.join(inner) + '\n}')
    return out

body = process(rules)
head = '/* Sötét mód – automatikusan generálva az app.css-ből (tools/gen_dark.py). Kézzel ne szerkeszd. */\n'
head += 'html.dark{color-scheme:dark}\n'
extra = open(sys.argv[3], encoding='utf-8').read() if len(sys.argv) > 3 else ''
open(OUT, 'w', encoding='utf-8').write(head + '\n'.join(body) + '\n' + extra)
print(len(body), 'rules')
