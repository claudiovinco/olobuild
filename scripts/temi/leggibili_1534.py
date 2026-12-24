"""Testi leggibili nei temi (24 dic 2026, 1.4.1534): i difetti di contrasto trovati misurando dal vivo i pannelli dei
passaggi e i fondi pieni di tutte le pagine. Si può rilanciare senza danni.

- Pannelli con la foto a tutto schermo: il velo uniforme (48-50%) spegneva la foto e non bastava al testo; ora la
  sovrapposizione sfuma dal basso, dove sta il testo, e sopra la foto resta com'è.
- «Passaggi»: numeri dello stesso colore del cerchio o della scheda (Moneta, Volo Leggero, Mare Pulito…).
- Testi piccoli nel colore primario troppo chiaro sul fondo chiaro: lo stesso colore, scurito col testo del tema.
"""
import json
import os

TEMI = os.path.join(os.path.dirname(__file__), '..', '..', 'assets', 'data', 'themes')
V = 'var(--olo-color-%s)'


def misto(colore, quota):
    return 'color-mix(in srgb, %s %d%%, %s)' % (V % colore, quota, V % 'text')


def giro(o):
    if isinstance(o, dict):
        yield o
        for v in o.values():
            yield from giro(v)
    elif isinstance(o, list):
        for v in o:
            yield from giro(v)


def quinte(j):
    return [x for x in giro(j) if isinstance(x.get('settings'), dict) and x['settings'].get('sticky_effect')]


def pannelli(j, opacita, fino, solo=None, testo=''):
    n = 0
    for i, o in enumerate(quinte(j)):
        bg = o['settings'].get('bg')
        if isinstance(bg, dict) and bg.get('type') in ('image', 'video') and (solo is None or i in solo):
            bg.update(overlay_opacity=opacita, overlay_fade='bottom', overlay_fade_reach=fino)
            if testo:
                o['settings']['sticky_h_align'] = testo
            n += 1
    return n


def chiavi(j, tipi, cambi):
    """cambi: {chiave: (valore di prima, valore nuovo)}; tipi: None = tutte le tile."""
    n = 0
    for o in giro(j):
        s = o.get('settings')
        if isinstance(s, dict) and (tipi is None or o.get('type') in tipi):
            for k, (da, a) in cambi.items():
                if s.get(k) == da:
                    s[k] = a
                    n += 1
    return n


P, SEC, ACC, CH = V % 'primary', V % 'secondary', V % 'accent', V % 'light'
TONDO = ('process-steps',), {'number_style': ('plain', 'circle')}
LAVORI = [
    ('venatura', 'home', lambda j: pannelli(j, 94, 100) + chiavi(j, ('headline',), {'heading_color': (ACC, 'color-mix(in srgb, %s 65%%, %s)' % (ACC, CH))})),
    ('lunga-posa', 'home', lambda j: pannelli(j, 92, 95)),
    ('solleone', 'home', lambda j: pannelli(j, 90, 90)),
    ('penombra', 'home', lambda j: pannelli(j, 92, 90)),
    ('ventiquattro', 'home', lambda j: pannelli(j, 96, 100) + sum(chiavi(x, ('headline',), {'heading_color': (P, misto('primary', 60))}) for x in quinte(j))),
    ('marmi-lizza', 'home', lambda j: pannelli(j, 94, 100, (0,), 'bottom') + sum(chiavi(x, ('section-header',), {'eyebrow_color': (P, CH)}) for x in quinte(j)[:1])),
    ('moneta', 'home', lambda j: chiavi(j, ('process-steps',), {'number_color': (P, V % 'dark')})),
    ('volo-leggero', 'home', lambda j: chiavi(j, *TONDO)),
    ('mare-pulito', 'home', lambda j: chiavi(j, *TONDO)),
    ('leva-consulenza', 'parliamone', lambda j: chiavi(j, *TONDO)),
    ('raggiera', 'officina', lambda j: chiavi(j, ('pagetitlebar',), {'breadcrumb_color': ('rgba(255,255,255,0.62)', V % 'primary-contrast'), 'subtitle_color': ('rgba(255,255,255,0.84)', V % 'primary-contrast')})),
    ('ora-blu', 'home', lambda j: chiavi(j, ('headline',), {'accent_color': (SEC, misto('secondary', 60))})),
    ('ora-blu', 'atelier', lambda j: chiavi(j, ('headline',), {'accent_color': (SEC, misto('secondary', 60))})),
    ('ora-blu', 'campioni', lambda j: chiavi(j, ('configuratore',), {'colore_prezzo': (ACC, misto('accent', 55))})),
    ('solleone', 'servizi', lambda j: chiavi(j, ('pricelist',), {'price_color': (P, misto('primary', 70))})),
    ('tornanti', 'prenota', lambda j: chiavi(j, ('section-header',), {'eyebrow_color': (P, misto('primary', 75))})),
    ('casa-scogliera', 'esperienze', lambda j: chiavi(j, ('headline',), {'heading_color': (P, 'color-mix(in srgb, %s 35%%, %s)' % (P, CH))})),
] + [('capriola', p, lambda j: chiavi(j, ('section-header', 'pricelist', 'hoursstrip', 'team', 'stackscroll'),
      {k: (P, misto('primary', 60)) for k in ('eyebrow_color', 'price_color', 'day_color', 'role_color', 'num_color_default')})) for p in ('corsi', 'la-scuola', 'prova')]


def main():
    for tema, pagina, fai in LAVORI:
        p = os.path.join(TEMI, tema, pagina + '.json')
        testo = open(p, encoding='utf-8').read()
        j = json.loads(testo)
        n = fai(j)
        nuovo = json.dumps(j, ensure_ascii=False, separators=(',', ':'))
        if nuovo != testo:
            with open(p, 'w', encoding='utf-8', newline='\n') as fh:
                fh.write(nuovo)
        print('%-16s %-12s %d' % (tema, pagina, n))
    # Marmi Lizza: la riga in corsivo del pannello della cava, oro sulla roccia grigia
    p = os.path.join(TEMI, 'marmi-lizza', 'home.json')
    testo = open(p, encoding='utf-8').read()
    riga = '"text":"tagliata a gradoni.","color":"%s"'
    with open(p, 'w', encoding='utf-8', newline='\n') as fh:
        fh.write(testo.replace(riga % P, riga % ('color-mix(in srgb, %s 45%%, %s)' % (P, CH))))
    # Rewind Vintage: due tile «Passaggi» nella stessa pagina, solo quella coi numeri chiari sulle schede chiare
    p = os.path.join(TEMI, 'rewind-vintage', 'vendi.json')
    j = json.load(open(p, encoding='utf-8'))
    for o in giro(j):
        s = o.get('settings')
        if o.get('type') == 'process-steps' and s.get('number_color') == CH and s.get('card_bg') == CH:
            s['number_style'] = 'circle'
    with open(p, 'w', encoding='utf-8', newline='\n') as fh:
        fh.write(json.dumps(j, ensure_ascii=False, separators=(',', ':')))


if __name__ == '__main__':
    main()
