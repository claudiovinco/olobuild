# -*- coding: utf-8 -*-
"""Le composizioni delle fasce che si ripetevano (24 dic 2026). L'utente: «cerca soluzioni di composizione tile diverse tra i
temi in modo che non si possa dire "sono tutti uguali, cambia il colore"».

Il censimento: sotto aperture tutte diverse, 216 temi ripetevano la stessa fascia, una foto a tutta larghezza velata di
scuro col testo sopra (oltre 600 volte: 320 aperture di pagina interna, il resto fasce nelle pagine). Qui ogni fascia
tiene il suo contenuto (stessi testi, stessa foto o stesso video, stesso pulsante, stessi id) e cambia impaginazione:
dodici disposizioni, ciascuna a destra o a sinistra e su quattro fondi (pagina, tinta tenue, scuro, colore pieno).

Solo comandi del builder: sezione, righe con larghezze personalizzate, colonne (sfondo, spazi, margini anche negativi,
colonna fissa), tile Immagine e Video. Niente CSS su misura. I colori sono i ruoli della palette, scelti misurando il
contrasto sul fondo nuovo. La foto prende la proporzione più vicina alla sua (misure_media.json): nessuno resta tagliato.

Lo stesso per altre due famiglie: la citazione dentro un riquadro al centro (137, tutte uguali) e l'introduzione col
titolo a sinistra e il testo a destra. In queste due una parte dei temi tiene la disposizione di prima («resta»).

Non si toccano le fasce con un passaggio fra le sezioni (ruota, canali, mazzo…): lì la foto piena È l'effetto. Fa
eccezione il pannello che scopre la sezione dopo (reveal-h) quando è da solo: 44 home l'avevano nello stesso punto, ora
tre su cinque sono una fascia ricomposta. Sotto una testata trasparente il fondo si sceglie fra quelli su cui il menu
si legge, e la foto non ci finisce mai sotto nuda.
Le scelte stanno in composizioni.json (tema → id della sezione → disposizione): si possono cambiare a mano, e
base.write_theme le riapplica a chi rigenera un tema.

uso: python composizioni.py [--scegli [--daccapo]] [--scrivi] [tema …]
--scegli tocca solo i temi che in composizioni.json non ci sono ancora e parte dai temi originali; con --daccapo rifà tutto."""
import copy
import json
import os
import re
import sys
import zlib

QUI = os.path.dirname(os.path.abspath(__file__))
TEMI = os.path.normpath(os.path.join(QUI, '..', '..', 'assets', 'data', 'themes'))
SCELTE = os.path.join(QUI, 'composizioni.json')
MISURE = os.path.join(QUI, 'misure_media.json')
CREATI = os.path.normpath(os.path.join(QUI, '..', '..', 'assets', 'data', 'temi-creati.json'))
FUORI = {'theme.json', 'header.json', 'footer.json', '404.json'}
PRIVATI = {'clod-evoluzione', 'tutor-clod'}
TESTI = {'headline', 'text-block', 'button', 'section-header'}
NEGOZIO = {'account.json', 'carrello.json', 'cassa.json', 'negozio.json', 'preferiti.json', 'confronta.json', 'prodotto.json'}

V = 'var(--olo-color-%s)'


def mix(c, pct, altro='transparent'):
    return 'color-mix(in srgb, %s %d%%, %s)' % (c, pct, altro)


def leggi(p, vuoto=None):
    if not os.path.exists(p):
        return vuoto
    with open(p, encoding='utf-8') as f:
        return json.load(f)


def contenuto(j):
    return j.get('content', j) if isinstance(j, dict) else j


def tile_di(n):
    if n['type'] not in ('section', 'row', 'column', 'inner-columns', 'inner-column'):
        yield n
    for c in n.get('children') or []:
        yield from tile_di(c)


# ── colori ──────────────────────────────────────────────────────────────────────────────────────────────────────────
def _rgb(h):
    h = str(h).lstrip('#')
    if len(h) == 3:
        h = ''.join(x * 2 for x in h)
    return tuple(int(h[i:i + 2], 16) for i in (0, 2, 4))


def _lum(c):
    r = [x / 255 for x in c]
    r = [x / 12.92 if x <= .03928 else ((x + .055) / 1.055) ** 2.4 for x in r]
    return .2126 * r[0] + .7152 * r[1] + .0722 * r[2]


def contrasto(a, b):
    a, b = _lum(a), _lum(b)
    return (max(a, b) + .05) / (min(a, b) + .05)


class Colori:
    """La palette del tema: risolve i token e le miscele dei token, e misura i contrasti."""

    def __init__(self, tema):
        self.p = {k: v for k, v in tema['styles']['colors'].items() if re.match(r'^#[0-9a-fA-F]{3,6}$', str(v))}
        self.scuro = _lum(self.rgb(V % 'background')) < .2

    def rgb(self, c, sotto=None):
        c = str(c or '').strip()
        m = re.match(r'^var\(--olo-color-([a-z_0-9-]+)', c)
        if m:
            return _rgb(self.p.get(m.group(1).replace('-', '_'), '#888888'))
        m = re.match(r'^color-mix\(in srgb, (var\([^)]*\)|#\w+) (\d+)%, (.+)\)$', c)
        if m:
            a = self.rgb(m.group(1), sotto)
            b = (sotto or (128, 128, 128)) if m.group(3) == 'transparent' else self.rgb(m.group(3), sotto)
            q = int(m.group(2)) / 100
            return tuple(round(x * q + y * (1 - q)) for x, y in zip(a, b))
        return _rgb(c) if re.match(r'^#[0-9a-fA-F]{3,6}$', c) else (128, 128, 128)

    def su(self, c, fondo):
        f = self.rgb(fondo)
        return contrasto(self.rgb(c, f), f)

    def fondo(self, nome):
        """Un fondo e i colori che ci stanno sopra: testo, testo tenue, accento per i titoli."""
        testo = V % 'text'
        if nome == 'pagina':
            bg = V % 'background'
        elif nome == 'tenue':
            bg = V % 'muted'
        elif nome == 'scuro':
            bg, testo = V % 'dark', (V % 'text' if self.scuro else V % 'light')
        else:
            bg, testo = V % 'primary', V % 'primary-contrast'
        if self.su(testo, bg) < 4.5:
            testo = max((V % x for x in ('text', 'light', 'dark', 'background')), key=lambda c: self.su(c, bg))
        soft = next((mix(testo, q) for q in (76, 84, 92) if self.su(mix(testo, q), bg) >= 4.8), testo)
        return {'nome': nome, 'bg': bg, 'testo': testo, 'soft': soft, 'minimo': self.su(testo, bg)}

    def accento(self, c, f, soglia=3.2):
        """Il colore c se si legge sul fondo f, se no il primo ruolo della palette che si legge, se no il testo."""
        for x in [c] + [V % k for k in ('primary', 'accent', 'secondary', 'link')]:
            if x and x != 'transparent' and self.su(x, f['bg']) >= soglia:
                return x
        return f['testo']


# ── la fascia: cosa c'è dentro ──────────────────────────────────────────────────────────────────────────────────────
def media_di(sez):
    b = (sez.get('settings') or {}).get('bg') or (sez.get('style') or {}).get('bg') or {}
    if not isinstance(b, dict):
        return None
    if b.get('type') == 'video' and b.get('video_url') and b.get('video_poster'):
        return {'tipo': 'video', 'url': b['video_url'], 'poster': b['video_poster'],
                'pos': b.get('image_position') or 'center center', 'bg': b}
    if b.get('type') == 'image' and b.get('image_url'):
        return {'tipo': 'image', 'url': b['image_url'], 'poster': b['image_url'],
                'pos': b.get('image_position') or 'center center', 'bg': b}
    return None


def e_fascia(sez):
    """Una fascia da ricomporre: solo titoli, testi e un pulsante sopra una foto o un video, senza passaggi né luci."""
    s = sez.get('settings') or {}
    if s.get('sticky_effect') not in (None, '', 'none', 'reveal-h') or s.get('scroll_entrance') or s.get('scroll_snap') or s.get('sfondo_scorrendo'):
        return False
    if [k for k, v in (sez.get('advanced') or {}).items() if v and k != 'html_id']:
        return False
    if (sez.get('style') or {}).get('overflow') or any(str(r['id']).find('-k') > 0 for r in sez.get('children') or []):
        return False
    t = list(tile_di(sez))
    tipi = [x['type'] for x in t]
    if not t or not set(tipi) <= TESTI or not media_di(sez) or tipi.count('button') > 2 or len(t) > 6:
        return False
    if tipi.count('section-header') > 1 or tipi.count('headline') > 2 or (tipi.count('section-header') and tipi.count('headline')):
        return False
    h = [x for x in t if x['type'] in ('headline', 'section-header')]
    # un titolo gigante sulla foto è la firma del tema: resta
    if any(num(x['settings'].get('heading_font_size')) > 120 or num(x['settings'].get('headline_font_size')) > 120 for x in h):
        return False
    return bool(h) and not any((x.get('advanced') or {}).get('parallax') for x in t)


def num(v, d=0):
    try:
        return float(str(v).replace('px', ''))
    except (TypeError, ValueError):
        return d


def titolo_testo(n):
    s = n['settings']
    if n['type'] == 'headline':
        return re.sub(r'<br\s*/?>', ' ', s.get('heading') or '')
    return ' '.join((r.get('text') or '') for r in s.get('headline_lines') or [])


class Pezzi:
    def __init__(self, sez, colori, tema):
        self.sez, self.C, self.tema = sez, colori, tema
        t = [copy.deepcopy(x) for x in tile_di(sez)]
        tit = [x for x in t if x['type'] in ('headline', 'section-header')]
        self.titolo = tit[-1] if tit else None
        self.occhiello = tit[0] if len(tit) == 2 else None
        self.testi = [x for x in t if x['type'] == 'text-block']
        self.pulsanti = [x for x in t if x['type'] == 'button']
        self.media = media_di(sez)
        self.citazione = None
        self.n = 0
        if [x['type'] for x in t] == ['hero']:
            self._da_hero(t[0]['settings'])
        L = tema['styles'].get('layout') or {}
        # il raggio della foto è quello del tema (mai più di 28: gli angoli grandi mangiano la foto)
        self.r = int(min(28, num(L.get('border_radius'), 0)))

    def nid(self):
        self.n += 1
        return '%s-k%d' % (self.sez['id'], self.n)

    def _da_hero(self, h):
        """La tile Hero scomposta: occhiello, titolo, testo, pulsanti e video, con le stesse parole e gli stessi link."""
        def pulito(x):
            return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', '', re.sub(r'<br\s*/?>', ' ', x or '')).replace('\u00a0', '\u00a0')).strip()
        em = re.search(r'<em>(.*?)</em>', h['title'], re.S)
        base = {'alignment': 'left', 'decoration': 'none'}
        t = dict(base, heading=pulito(h['title']), tag=h.get('title_tag') or 'h1', heading_font='heading', heading_weight=str(h.get('title_font_weight') or '700'),
                 heading_uppercase=h.get('title_text_transform') == 'uppercase')
        if em:
            t.update(accent_text=pulito(em.group(1)), accent_italic=True, accent_color=h.get('accent') or V % 'accent')
        if h.get('text_effect') not in (None, '', 'none'):
            t.update({k: v for k, v in h.items() if k.startswith('text_effect')}, text_effect_target='heading')
        self.titolo = {'id': self.nid(), 'type': 'headline', 'settings': t, 'style': {}, 'advanced': {}}
        if h.get('eyebrow_text'):
            self.occhiello = {'id': self.nid(), 'type': 'headline', 'settings': dict(base, heading=h['eyebrow_text'], tag='p', heading_font_size=13, heading_weight='500',
                              heading_font='var(--olo-font-family-mono)'), 'style': {'padding_bottom': 16}, 'advanced': {}}
        self.testi = [{'id': self.nid(), 'type': 'text-block', 'settings': {'content': '<p>%s</p>' % h['subtitle'], 'font_size': 18, 'line_height': 1.65,
                       'tile_padding': {'top': 0, 'right': 0, 'bottom': 6, 'left': 0}},
                       'style': {}, 'advanced': {}}]
        rag = h.get('cta_radius') or 0
        com = {'alignment': 'left', 'border_radius': rag, 'font_size': int(num(h.get('cta_size'), 15)), 'font_weight': str(h.get('cta_font_weight') or '600'),
               'text_transform': h.get('cta_text_transform') or 'none', 'letter_spacing': h.get('cta_letter_spacing') or ''}
        self.pulsanti = [{'id': self.nid(), 'type': 'button', 'settings': dict(com, text=h['cta_text'], url=h['cta_url'], bg_color=h['cta_bg_color'], text_color=h['cta_text_color'],
                          hover_bg_color=V % 'light', hover_text_color=V % 'dark'), 'style': {}, 'advanced': {}}]
        if h.get('cta2_text'):
            self.pulsanti.append({'id': self.nid(), 'type': 'button', 'settings': dict(com, text=h['cta2_text'], url=h['cta2_url'], bg_color='transparent',
                                  border_width=1), 'style': {}, 'advanced': {}})
        m = h['media_bg']
        self.media = {'tipo': 'video', 'url': m['video_url'], 'poster': m['video_poster'], 'pos': m.get('video_position') or 'center center',
                      'bg': {'type': 'video', 'video_url': m['video_url'], 'video_poster': m['video_poster'], 'video_fit': 'cover',
                             'image_position': m.get('video_position') or 'center center'}}

    # nodi
    def col(self, figli, w, style=None, adv=None, entra=None, **s):
        fr = min((('1-6', .167), ('1-5', .2), ('1-4', .25), ('1-3', .333), ('2-5', .4), ('1-2', .5), ('3-5', .6),
                  ('2-3', .667), ('3-4', .75), ('4-5', .8), ('5-6', .833), ('1-1', 1)), key=lambda x: abs(x[1] - w / 100))[0]
        st = dict({'width_medium': fr, 'width_small': '1-1'}, **s)
        if entra:
            st.update(ruolo_entrata=entra)
        return {'id': self.nid(), 'type': 'column', 'settings': st, 'style': style or {}, 'advanced': adv or {},
                'children': [x for x in figli if x], '_w': w}

    def riga(self, cols, gap=48, valign='start', style=None, **s):
        cols = [c for c in cols if c]
        # Sul telefono le colonne vanno una sotto l'altra: il titolo non deve finire dopo il suo testo.
        for i, c in enumerate(cols):
            if c['settings'].get('ruolo_entrata') == 'titolo' and any(
                    x['type'] in ('text-block', 'button') for d in cols[:i] if d['settings'].get('ruolo_entrata') == 'testo' for x in d['children']):
                c['settings']['primo_in_pila'] = True
        w = [c.pop('_w') for c in cols]
        st = {'layout': '100', 'stack_mobile': True} if len(cols) == 1 and w[0] >= 100 else \
            {'layout': 'custom', 'stack_mobile': True, 'custom_widths': ','.join('%g' % x for x in w)}
        st.update(gap=str(gap), vertical_align=valign, **s)
        return {'id': self.nid(), 'type': 'row', 'settings': st, 'style': style or {}, 'advanced': {}, 'children': cols}

    def sezione(self, righe, f, width='large', top=96, bottom=96, padding='large', mobile=None):
        s = {k: v for k, v in self.sez['settings'].items() if k not in ('bg', 'bg_scope', 'width', 'padding')
             and not (k.startswith('sticky_') and self.sez['settings'].get('sticky_effect') in (None, '', 'none', 'reveal-h'))}
        s.update(width=width, padding=padding, bg={'type': 'solid', 'color': f['bg']}, bg_scope='section')
        st = {k: v for k, v in (self.sez.get('style') or {}).items() if k not in ('bg', 'padding_top', 'padding_bottom')
              and not k.startswith('padding_')}
        if padding != 'remove-vertical':
            st.update(padding_top=top, padding_bottom=bottom)
            if mobile is not None:
                st['padding_top_mobile'] = mobile
        return {'id': self.sez['id'], 'type': 'section', 'settings': s, 'style': st,
                'advanced': self.sez.get('advanced') or {}, 'children': righe}

    # contenuti
    def misura(self, larga, massimo, righe=4):
        """La grandezza del titolo in una colonna larga `larga` px: la parola più lunga ci sta, e non più di `righe` righe."""
        t = titolo_testo(self.titolo)
        s = self.titolo['settings']
        # quanto è larga in media una lettera di quel carattere: misurata nel browser, tema per tema
        q = CARATTERI.get(self.tema.get('id') or self.tema.get('slug'), .48) * 1.12
        if s.get('heading_uppercase') and (self.tema['styles'].get('typography') or {}).get('heading_text_transform') != 'uppercase':
            q *= 1.22
        parole = [len(p) for p in t.split()] or [1]
        px = min(massimo, larga / (max(parole) * q), righe * larga / (max(8, len(t)) * q * 1.12))
        return int(max(30, px // 2 * 2))

    def testata(self, f, larga, massimo=88, allinea='left', righe=4, occhiello=True):
        """Occhiello e titolo coi colori del fondo f, nella grandezza giusta per la colonna."""
        out = []
        if self.occhiello and occhiello:
            o = copy.deepcopy(self.occhiello)
            o['settings'].update(heading_color=f['soft'], alignment=allinea)
            self._pulisci(o)
            out.append(o)
        t = copy.deepcopy(self.titolo)
        s = t['settings']
        px = self.misura(larga, massimo, righe)
        if t['type'] == 'headline':
            s.update(heading_color=f['testo'], alignment=allinea, heading_font_size=px,
                     heading_font_size_tablet=str(int(max(30, px * .8))), heading_font_size_mobile=str(int(max(28, min(44, px * .62)))))
            t.setdefault('style', {})['padding_bottom'] = max(22, num(t['style'].get('padding_bottom')))
            if s.get('accent_text'):
                s['accent_color'] = self.C.accento(s.get('accent_color'), f)
            if s.get('text_effect') not in (None, '', 'none'):
                a = self.C.accento(s.get('text_effect_color') or V % 'primary', f)
                if s.get('text_effect_color'):
                    s['text_effect_color'] = a
                if s.get('text_effect_color_to') and self.C.su(s['text_effect_color_to'], f['bg']) < 3.2:
                    s['text_effect_color_to'] = f['testo']
            self._pulisci(t)
        else:
            s.update(layout='stack', eyebrow_color=f['soft'], headline_align=allinea, headline_font_size=px,
                     headline_font_size_tablet=int(max(30, px * .8)), headline_font_size_mobile=int(max(28, min(46, px * .62))))
            if s.get('eyebrow_dot_color'):
                s['eyebrow_dot_color'] = self.C.accento(s['eyebrow_dot_color'], f)
            for i, r in enumerate(s.get('headline_lines') or []):
                r['color'] = f['testo'] if i == 0 or not r.get('color') else self.C.accento(r['color'], f)
            for k in ('tagline_text_color', 'tagline_caption_color'):
                if s.get(k):
                    s[k] = f['soft']
            t.setdefault('style', {})['padding_bottom'] = 20
        out.append(t)
        return out

    @staticmethod
    def _pulisci(n):
        for k in [k for k in n['settings'] if k.startswith('text_shadow')]:
            del n['settings'][k]

    def corpo(self, f, allinea='left', grande=False, pulsanti=True):
        out = []
        for x in self.testi:
            b = copy.deepcopy(x)
            b['settings'].update(text_color=f['soft'], text_align=allinea)
            if grande:
                b['settings'].update(font_size=20, line_height=1.6)
            out.append(b)
        if pulsanti:
            out += self.bottoni(f, allinea)
        return out

    def bottoni(self, f, allinea='left'):
        out = []
        for x in self.pulsanti:
            b = copy.deepcopy(x)
            s = b['settings']
            s['alignment'] = allinea
            pieno = str(s.get('bg_color') or 'transparent') not in ('transparent', '')
            if pieno and self.C.su(s['bg_color'], f['bg']) >= 1.6:
                pass  # il pulsante pieno si stacca già dal fondo: resta com'è
            elif pieno:
                s.update(bg_color=f['testo'], text_color=f['bg'], hover_bg_color=f['bg'], hover_text_color=f['testo'])
            else:
                s.update(text_color=f['testo'], hover_bg_color=f['testo'], hover_text_color=f['bg'])
                if s.get('shadow_color'):
                    s['shadow_color'] = mix(f['testo'], 45)
            if s.get('border_width') and not pieno:
                s['border_color'] = mix(f['testo'], 60)
            b.setdefault('style', {})['padding_top'] = 22
            out.append(b)
        return out

    def coppia(self, f, allinea='left'):
        """I due pulsanti di un'apertura, uno accanto all'altro."""
        b = self.bottoni(f, allinea)
        if len(b) < 2:
            return b
        b[1]['style']['padding_top_mobile'] = 0

        def larga(x):
            z = x['settings']
            su = z.get('text_transform') == 'uppercase'
            return len(z.get('text') or '') * (z['font_size'] * (.68 if su else .56) + num(z.get('letter_spacing'))) + 64
        q = [larga(x) for x in b]
        if allinea == 'center':
            k = min(90, 100 * (sum(q) + 40) / 1060)
            w = q[0] / sum(q)
            return [self.riga([self.col([], (100 - k) / 2), self.col(b[:1], k * w), self.col(b[1:], k * (1 - w)), self.col([], (100 - k) / 2)], 12)]
        if sum(q) > 500:  # in una colonna non ci stanno affiancati: uno sotto l'altro, vicini
            b[1]['style']['padding_top'] = 12
            return b
        w = round(max(34, min(66, 100 * q[0] / sum(q))))
        return [self.riga([self.col(b[:1], w), self.col(b[1:], 100 - w)], 12)]

    def naturale(self):
        return MIS.get(self.media['poster'].split('/')[-1], 1.5)

    def foto(self, forma=None, raggio=None):
        """La foto (o il video che gira muto) come tile vera, nella proporzione più vicina alla sua."""
        n = self.naturale()
        if forma is None:
            forma = min((('16:9', 1.78), ('3:2', 1.5), ('4:3', 1.33), ('1:1', 1), ('4:5', .8)), key=lambda x: abs(x[1] - n))[0]
        r = self.r if raggio is None else raggio
        m = self.media
        alt = re.sub(r'<[^>]+>', '', titolo_testo(self.titolo)).strip(' .')
        if m['tipo'] == 'video':
            s = {'source_type': 'file', 'file_url': m['url'], 'poster_image': m['poster'], 'display_mode': forma,
                 'object_position': m['pos'], 'facade': False, 'autoplay': True, 'muted': True, 'loop': True, 'controls': False,
                 'show_play_icon': False, 'overlay_opacity': '0', 'border_radius': r, 'shadow': 'none'}
            return {'id': self.nid(), 'type': 'video', 'settings': s, 'style': {}, 'advanced': {}}
        s = {'image_url': m['url'], 'alt_text': alt, 'image_width': '100%', 'height': 'auto',
             'aspect_ratio': forma.replace(':', '/'), 'object_fit': 'cover', 'object_position': m['pos'],
             'image_alignment': 'center', 'border_radius': r}
        return {'id': self.nid(), 'type': 'image', 'settings': s, 'style': {}, 'advanced': {}}

    def sfondo_foto(self):
        b = {k: v for k, v in self.media['bg'].items() if not k.startswith('overlay')}
        return b


# ── le dodici disposizioni ──────────────────────────────────────────────────────────────────────────────────────────
# Ognuna: (pezzi, fondo, a destra?, apertura di pagina?) → la sezione. `apri` = prima fascia sotto la testata: più aria sopra.
def _gira(a, b, dx):
    return [b, a] if dx else [a, b]


def mezza(P, f, dx, apri):
    """Schermo diviso: la foto riempie sei decimi fino al bordo, il testo sta su un pannello di colore."""
    foto = P.col([], 60, {'bg': P.sfondo_foto(), 'tile_min_height': '640px', 'tile_min_height_mobile': '300px'}, entra='foto')
    testo = P.col(P.testata(f, 470, 72, righe=5) + P.corpo(f), 40,
                  {'padding_top': 170 if apri else 88, 'padding_bottom': 88, 'padding_left': 56, 'padding_right': 56,
                   'padding_left_mobile': 24, 'padding_right_mobile': 24, 'padding_top_mobile': 48 if not apri else 56, 'padding_bottom_mobile': 56},
                  entra='titolo', riempi_colonna='in_fondo' if apri else 'al_centro')
    if not dx:
        foto['settings']['primo_in_pila'] = True
    cols = [testo, foto] if not dx else [foto, testo]
    return P.sezione([P.riga(cols, 0, 'stretch')], f, 'fullbleed', padding='remove-vertical')


def sfalsata(P, f, dx, apri):
    """La foto larga e una scheda col testo che ci sale sopra e sporge in basso."""
    g = P.C.fondo('pagina' if f['nome'] != 'pagina' else ('scuro' if P.C.scuro else 'tenue'))
    foto = P.col([P.foto()], 66, entra='foto')
    lato = 'margin_left' if not dx else 'margin_right'
    scheda = P.col(P.testata(g, 400, 60, righe=5) + P.corpo(g), 40,
                   {'bg': {'type': 'solid', 'color': g['bg']}, 'padding_top': 48, 'padding_right': 44, 'padding_bottom': 48, 'padding_left': 44,
                    lato: -90, lato + '_tablet': 0, lato + '_mobile': 0, 'margin_bottom': -40, 'margin_bottom_tablet': 0, 'margin_bottom_mobile': 0,
                    'border_radius': {'tl': P.r, 'tr': P.r, 'br': P.r, 'bl': P.r}},
                   {'position_mode': 'relative', 'position_zindex': '2'}, entra='titolo')
    return P.sezione([P.riga(_gira(foto, scheda, dx), 0, 'end')], f, 'large', 168 if apri else 104, 136)


def manifesto(P, f, dx, apri):
    """Il titolo prende tutta la larghezza, sotto la foto lunga come al cinema, poi il testo stretto da un lato."""
    r1 = P.riga([P.col(P.testata(f, 1240, 132, righe=2), 100, entra='titolo')], 0)
    r2 = P.riga([P.col([P.foto('21:9')], 100, entra='foto')], 0, style={'margin_top': 40})
    vuota = P.col([], 58)
    r3 = P.riga(_gira(vuota, P.col(P.corpo(f, grande=True), 42, entra='testo'), dx), 48, style={'margin_top': 40})
    return P.sezione([r1, r2, r3], f, 'large', 170 if apri else 104, 104)


def cornice(P, f, dx, apri):
    """La foto dentro un passe-partout di colore, titolo e testo sotto come una didascalia."""
    r1 = P.riga([P.col([P.foto('21:9' if P.naturale() > 1.7 else '16:9')], 100, entra='foto')], 0)
    a, b = P.col(P.testata(f, 660, 68, righe=3), 58, entra='titolo'), P.col(P.corpo(f), 42, entra='testo')
    r2 = P.riga(_gira(a, b, dx), 56, 'start', {'margin_top': 44})
    return P.sezione([r1, r2], f, 'default', 128 if apri else 72, 80)


def rivista(P, f, dx, apri):
    """Tre colonne da rivista: l'occhiello in margine, la foto, il titolo col testo appoggiato in fondo."""
    filo = {'border': {'top': 1, 'right': 0, 'bottom': 0, 'left': 0, 'linked': False, 'style': 'solid', 'color': mix(f['testo'], 30)}, 'padding_top': 14}
    foto = P.col([P.foto()], 50 if P.occhiello else 60, entra='foto')
    if P.occhiello:
        o = P.testata(f, 400, 56, righe=6)
        cols = [P.col(o[:1], 16, filo, entra='testo'), foto, P.col(o[1:] + P.corpo(f), 34, entra='titolo')]
    else:
        cols = [foto, P.col(P.testata(f, 460, 60, righe=6) + P.corpo(f), 40, filo, entra='titolo')]
    if dx:
        cols.reverse()
        if P.occhiello:
            cols[-1]['settings']['primo_in_pila'] = True
    return P.sezione([P.riga(cols, 40, 'end' if not apri else 'end')], f, 'xlarge', 168 if apri else 104, 104)


def fissa(P, f, dx, apri):
    """Il titolo resta fermo mentre di fianco scorrono la foto e il testo."""
    a = P.col(P.testata(f, 480, 68, righe=6), 40, entra='titolo', sticky=True, sticky_offset=120)
    c = P.corpo(f, grande=True)
    if c:
        c[0].setdefault('style', {})['padding_top'] = 40
    b = P.col([P.foto()] + c, 60, entra='foto')
    return P.sezione([P.riga(_gira(a, b, dx), 72, 'stretch')], f, 'large', 170 if apri else 112, 112)


def bordo(P, f, dx, apri):
    """La foto esce dal bordo dello schermo, il testo le sta accanto con tanta aria."""
    r = P.r
    ang = {'tl': 0, 'bl': 0, 'tr': r, 'br': r} if not dx else {'tl': r, 'bl': r, 'tr': 0, 'br': 0}
    foto = P.col([P.foto(raggio=ang if P.media['tipo'] == 'image' else r)], 56, entra='foto')
    testo = P.col(P.testata(f, 480, 72, righe=5) + P.corpo(f), 44,
                  {'padding_left': 84, 'padding_right': 84, 'padding_left_tablet': 40, 'padding_right_tablet': 40, 'padding_left_mobile': 24,
                   'padding_right_mobile': 24, 'padding_top_mobile': 36}, entra='titolo')
    return P.sezione([P.riga(_gira(foto, testo, dx), 0, 'center')], f, 'fullbleed', 150 if apri else 88, 88)


def cresce(P, f, dx, apri):
    """La foto si allarga mentre si scorre, il testo le sta sotto al centro."""
    img = P.foto('21:9' if P.naturale() > 1.7 else '16:9')
    img['advanced'] = {'scroll_effect_scale': True, 'scroll_scale_start': 0.72, 'scroll_scale_end': 1}
    r1 = P.riga([P.col([img], 100)], 0)
    r2 = P.riga([P.col([], 18), P.col(P.testata(f, 760, 72, 'center', 3) + P.corpo(f, 'center'), 64, entra='titolo'), P.col([], 18)], 0,
                style={'margin_top': 48})
    return P.sezione([r1, r2], f, 'large', 150 if apri else 88, 104)


def bassa(P, f, dx, apri):
    """La foto resta a tutto schermo, senza riquadri: titolo in basso da un lato, testo dall'altro sulla stessa riga."""
    g = P.C.fondo('scuro')
    a, b = P.col(P.testata(g, 800, 92, righe=3), 64, entra='titolo'), P.col(P.corpo(g), 36, entra='testo')
    s = P.sezione([P.riga(_gira(a, b, dx), 56, 'end')], g, 'xlarge', 400, 64)
    s['settings']['bg'] = dict(P.sfondo_foto(), overlay_color=V % 'dark', overlay_opacity=92, overlay_fade='bottom', overlay_fade_reach=84)
    # sul telefono il testo è più alto: con la foto più alta l'occhiello resta nella parte scura (misurato sui pixel)
    s['style'].update(padding_top_mobile=410)
    return s


def colonna(P, f, dx, apri):
    """Una colonna sola, stretta e al centro: titolo, testo, e la foto sotto nella sua misura."""
    r1 = P.riga([P.col([], 14), P.col(P.testata(f, 820, 84, 'center', 3) + P.corpo(f, 'center', True), 72, entra='titolo'), P.col([], 14)], 0)
    r2 = P.riga([P.col([P.foto()], 100, entra='foto')], 0, style={'margin_top': 56})
    return P.sezione([r1, r2], f, 'default', 168 if apri else 112, 112)


def tinta(P, f, dx, apri):
    """Un titolo molto grande sul colore, e sotto la foto più piccola col testo di fianco."""
    r1 = P.riga(_gira(P.col(P.testata(f, 1000, 116, righe=3), 82, entra='titolo'), P.col([], 18), dx), 0)
    a, b = P.col(P.corpo(f, grande=True), 38, entra='testo'), P.col([P.foto()], 50, entra='foto')
    r2 = P.riga(_gira(a, b, dx) if dx else [a, P.col([], 12), b], 40, 'start' if dx else 'end', {'margin_top': 56})
    return P.sezione([r1, r2], f, 'large', 168 if apri else 112, 112)


def asse(P, f, dx, apri):
    """La foto fa da asse: il titolo in alto da una parte, il testo in basso dall'altra."""
    t, c = P.testata(f, 330, 52, righe=7), P.corpo(f)
    a = P.col(t, 26, entra='titolo')
    b = P.col([P.foto()], 50, entra='foto')
    z = P.col(c, 24, entra='testo', riempi_colonna='ultimo_in_fondo')
    return P.sezione([P.riga([z, b, a] if dx else [a, b, z], 40, 'stretch')], f, 'xlarge', 168 if apri else 112, 112)


DISPOSIZIONI = {'mezza': mezza, 'sfalsata': sfalsata, 'manifesto': manifesto, 'cornice': cornice, 'rivista': rivista, 'fissa': fissa,
                'bordo': bordo, 'cresce': cresce, 'bassa': bassa, 'colonna': colonna, 'tinta': tinta, 'asse': asse}
# i fondi che ogni disposizione regge, in ordine di preferenza
FONDI = {'mezza': ('scuro', 'pieno', 'tenue'), 'sfalsata': ('pagina', 'tenue'), 'manifesto': ('pagina', 'tenue', 'scuro'),
         'cornice': ('tenue', 'pieno', 'scuro'), 'rivista': ('pagina', 'tenue'), 'fissa': ('pagina', 'tenue'), 'bordo': ('pagina', 'tenue', 'scuro'),
         'cresce': ('pagina', 'scuro', 'tenue'), 'bassa': ('scuro',), 'colonna': ('pagina', 'tenue'), 'tinta': ('pieno', 'scuro', 'tenue'),
         'asse': ('tenue', 'pagina')}
MIS = leggi(MISURE, {}) or {}
CARATTERI = leggi(os.path.join(os.path.dirname(MISURE), 'misure_caratteri.json'), {}) or {}

# Scelte fatte a mano dopo averle guardate: vincono su quelle di --scegli.
A_MANO = {
    'cielo-buio-serate': {'mezza': 'colonna'},   # lettere a onda: in una colonna stretta la parola esce
    'spiedo-home': {'asse': 'bordo'},            # Archivo Black: in 26 % il titolo fa sette righe
    'strato-servizi': {'bordo': 'cornice'},      # titolo lungo e carattere largo: a 1000 px sette righe
}


# ── le citazioni ────────────────────────────────────────────────────────────────────────────────────────────────────
def e_citazione(sez):
    s = sez.get('settings') or {}
    t = [x for x in tile_di(sez)]
    if [x['type'] for x in t] not in (['testimonial'], ['quotation']) or media_di(sez):
        return False
    q = t[0]['settings']
    return not s.get('scroll_entrance') and not s.get('scroll_snap') and \
        q.get('preset') in (None, '', 'custom') and not q.get('items') and not (t[0].get('style') or {}) and not any(
            str(r['id']).find('-k') > 0 for r in sez.get('children') or []) and q.get('layout') not in ('carousel', 'grid')


def detta(P, f, larga, massimo, verso='left', righe=5, corsivo=False):
    """La citazione coi colori del fondo, senza riquadro né linea, grande quanto la colonna e la frase permettono."""
    n = next(copy.deepcopy(x) for x in tile_di(P.sez))
    s = n['settings']
    testo = re.sub(r'<[^>]+>', '', s.get('quote') or s.get('content') or '')
    # la grandezza con cui la frase sta in `righe` righe di questa colonna
    px = int(max(24, min(massimo, righe * larga / (max(40, len(testo)) * .54))) // 2 * 2)
    tab, tel = int(max(24, px * .78)), int(max(22, min(34, px * .58)))
    if n['type'] == 'testimonial':
        s.update(bg_color='transparent', text_color=f['testo'], author_color=f['soft'], show_line=False, border_radius='0',
                 quote_accent_color=P.C.accento(s.get('quote_accent_color'), f), star_color=P.C.accento(s.get('star_color'), f, 4.6),
                 quote_italic=corsivo, quote_uppercase=False, quote_size=px, quote_size_tablet=str(tab), quote_size_mobile=str(tel), quote_line_height=1.3 if px < 44 else 1.16,
                 card_padding={'top': 0, 'right': 0, 'bottom': 0, 'left': 0})
        s['layout'] = 'editorial' if verso != 'left' else 'single'
        s['quote_align'] = verso
        s['author_position'] = {'left': 'bottom-left', 'center': 'bottom-center', 'right': 'bottom-right'}[verso]
    else:
        s.update(content_color=f['testo'], author_color=f['soft'], show_line=False, alignment=verso, content_font_size=str(px),
                 content_font_size_tablet=str(tab), content_font_size_mobile=str(tel), content_line_height=1.3 if px < 44 else 1.16, content_font_style='italic' if corsivo else 'normal')
    return n


def voce(P, f, dx, apri):
    """La frase da sola, enorme, da un bordo all'altro del contenuto."""
    c = P.col([detta(P, f, 1180, 76, righe=4)], 92, entra='titolo')
    return P.sezione([P.riga([c, P.col([], 8)] if not dx else [P.col([], 8), c], 0)], f, 'large', 136, 136)


def margine(P, f, dx, apri):
    """La frase in una colonna spostata di lato, con un filo sopra."""
    filo = {'border': {'top': 1, 'right': 0, 'bottom': 0, 'left': 0, 'linked': False, 'style': 'solid', 'color': mix(f['testo'], 34)}, 'padding_top': 32}
    a, b = P.col([], 40), P.col([detta(P, f, 700, 40, righe=6, corsivo=True)], 60, filo, entra='testo')
    return P.sezione([P.riga([a, b] if dx else [b, a], 0)], f, 'default', 120, 120)


def piena(P, f, dx, apri):
    """Il colore da bordo a bordo e la frase al centro."""
    return P.sezione([P.riga([P.col([], 10), P.col([detta(P, f, 840, 54, 'center', 5)], 80, entra='titolo'), P.col([], 10)], 0)], f, 'default', 150, 150)


def scheda(P, f, dx, apri):
    """Una lastra di colore larga quanto il contenuto, con la frase da un lato."""
    p = {'bg': {'type': 'solid', 'color': f['bg']}, 'padding_top': 96, 'padding_bottom': 88, 'padding_left': 88, 'padding_right': 260,
         'padding_left_tablet': 48, 'padding_right_tablet': 48, 'padding_left_mobile': 26, 'padding_right_mobile': 26, 'padding_top_mobile': 56,
         'padding_bottom_mobile': 48, 'border_radius': {'tl': P.r, 'tr': P.r, 'br': P.r, 'bl': P.r}}
    if dx:
        p.update(padding_left=260, padding_right=88)
    fuori = P.C.fondo('pagina' if f['nome'] != 'pagina' else 'tenue')
    return P.sezione([P.riga([P.col([detta(P, f, 860, 48, righe=5)], 100, p, entra='foto')], 0)], fuori, 'large', 88, 88)


def fili(P, f, dx, apri):
    """La frase al centro fra due fili sottili, piccola e raccolta."""
    c = mix(f['testo'], 34)
    s = {'border': {'top': 1, 'right': 0, 'bottom': 1, 'left': 0, 'linked': False, 'style': 'solid', 'color': c}, 'padding_top': 64, 'padding_bottom': 60}
    return P.sezione([P.riga([P.col([], 20), P.col([detta(P, f, 700, 34, 'center', 6, corsivo=True)], 60, s, entra='testo'), P.col([], 20)], 0)], f, 'default', 112, 112)


def bicolore(P, f, dx, apri):
    """Due campi: una banda di colore pieno su un lato, la frase nell'altro."""
    g = P.C.fondo('pieno') if f['nome'] != 'pieno' else P.C.fondo('scuro')
    a = P.col([], 24, {'bg': {'type': 'solid', 'color': g['bg']}, 'tile_min_height': '420px', 'tile_min_height_mobile': '56px'}, entra='foto')
    b = P.col([detta(P, f, 880, 46, righe=5)], 76, riempi_colonna='al_centro', style={'padding_top': 104, 'padding_bottom': 104, 'padding_left': 88, 'padding_right': 120,
              'padding_left_tablet': 48, 'padding_right_tablet': 48, 'padding_left_mobile': 24, 'padding_right_mobile': 24,
              'padding_top_mobile': 56, 'padding_bottom_mobile': 64}, entra='titolo')
    return P.sezione([P.riga([b, a] if dx else [a, b], 0, 'stretch')], f, 'fullbleed', padding='remove-vertical')


# ── le introduzioni: titolo e testo, senza foto ─────────────────────────────────────────────────────────────────────
def e_introduzione(sez, nome=''):
    s = sez.get('settings') or {}
    t = list(tile_di(sez))
    tipi = [x['type'] for x in t]
    if nome in NEGOZIO or media_di(sez) or fondo_di(sez) == 'altro' or not tipi or not set(tipi) <= TESTI or len(tipi) > 5:
        return False
    if s.get('sticky_effect') not in (None, '', 'none') or s.get('scroll_entrance') or s.get('scroll_snap') or s.get('shape_top') or s.get('shape_bottom'):
        return False
    if [k for k, v in (sez.get('advanced') or {}).items() if v and k != 'html_id'] or (sez.get('style') or {}).get('overflow'):
        return False
    if any(str(r['id']).find('-k') > 0 for r in sez.get('children') or []) or len(sez.get('children') or []) != 1:
        return False
    if any(c.get('style') for r in sez['children'] for c in r['children']):
        return False
    h = [x for x in t if x['type'] in ('headline', 'section-header')]
    if not h or len(h) > 2 or tipi.count('section-header') > 1 or (len(h) == 2 and tipi.count('section-header')) or 'text-block' not in tipi or tipi.count('button') > 2:
        return False
    return not any(num(x['settings'].get('heading_font_size')) > 110 or num(x['settings'].get('headline_font_size')) > 110 for x in h)


def gradino(P, f, dx, apri):
    """Il titolo grande su tutta la larghezza, il testo un gradino sotto, spostato."""
    r1 = P.riga([P.col(P.testata(f, 1200, 104, righe=2), 100, entra='titolo')], 0)
    v, c = P.col([], 52), P.col(P.corpo(f, grande=True), 48, entra='testo')
    return P.sezione([r1, P.riga([v, c] if dx else [c, v], 0, style={'margin_top': 28})], f, 'large', 168 if apri else 132, 112)


def rovescio(P, f, dx, apri):
    """Prima il testo, piccolo e in basso, poi il titolo largo."""
    a = P.col(P.corpo(f), 32, entra='testo')
    b = P.col(P.testata(f, 780, 80, righe=3), 68, entra='titolo')
    return P.sezione([P.riga([a, b], 72, 'end')], f, 'large', 168 if apri else 128, 112)


def centro(P, f, dx, apri):
    """Tutto al centro, in una colonna."""
    return P.sezione([P.riga([P.col([], 14), P.col(P.testata(f, 820, 80, 'center', 3) + P.corpo(f, 'center', True), 72, entra='titolo'), P.col([], 14)], 0)],
                     f, 'default', 168 if apri else 136, 120)


def campo(P, f, dx, apri):
    """La stessa coppia dentro un campo di colore, col testo in alto a filo del titolo."""
    a, b = P.col(P.testata(f, 720, 76, righe=3), 62, entra='titolo'), P.col(P.corpo(f, grande=True), 38, entra='testo')
    return P.sezione([P.riga([b, a] if dx else [a, b], 64, 'start')], f, 'large', 168 if apri else 120, 120)


def filetto(P, f, dx, apri):
    """Un filo sopra ogni colonna, come in un indice: titolo stretto, testo largo e più grande."""
    filo = {'border': {'top': 1, 'right': 0, 'bottom': 0, 'left': 0, 'linked': False, 'style': 'solid', 'color': mix(f['testo'], 34)}, 'padding_top': 24}
    a, b = P.col(P.testata(f, 460, 54, righe=4), 40, dict(filo), entra='titolo'), P.col(P.corpo(f, grande=True), 60, dict(filo), entra='testo')
    return P.sezione([P.riga([b, a] if dx else [a, b], 40, 'stretch')], f, 'large', 168 if apri else 112, 104)


# ── le strisce: una foto e un titolo di due righe, senza testo (44 home avevano la stessa, col titolo al centro) ────
def e_striscia(sez):
    s = sez.get('settings') or {}
    t = list(tile_di(sez))
    return [x['type'] for x in t] == ['section-header'] and bool(media_di(sez)) and len(t[0]['settings'].get('headline_lines') or []) == 2 \
        and not s.get('scroll_entrance') and not s.get('scroll_snap') and not any('-k' in str(r['id']) for r in sez.get('children') or [])


ARIA = {'padding_left': 72, 'padding_right': 72, 'padding_left_tablet': 40, 'padding_right_tablet': 40, 'padding_left_mobile': 24, 'padding_right_mobile': 24}


def orizzonte(P, f, dx, apri):
    """La foto da bordo a bordo, nuda; il titolo sotto, grande, sul colore della pagina."""
    a = P.col([], 100, {'bg': P.sfondo_foto(), 'tile_min_height': '500px', 'tile_min_height_mobile': '280px'}, entra='foto')
    b = P.col(P.testata(f, 1240, 100, 'right' if dx else 'left', 2), 100, dict(ARIA, padding_top=56, padding_bottom=88), entra='titolo')
    return P.sezione([P.riga([a], 0), P.riga([b], 0)], f, 'fullbleed', padding='remove-vertical')


def insegna(P, f, dx, apri):
    """Il titolo come un'insegna, da un margine all'altro, e sotto un taglio basso di foto."""
    a = P.col(P.testata(f, 1260, 168, 'right' if dx else 'left', 2), 100, dict(ARIA, padding_top=104, padding_bottom=28), entra='titolo')
    b = P.col([], 100, {'bg': P.sfondo_foto(), 'tile_min_height': '300px', 'tile_min_height_mobile': '220px'}, entra='foto')
    return P.sezione([P.riga([a], 0), P.riga([b], 0)], f, 'fullbleed', padding='remove-vertical')


def angolo(P, f, dx, apri):
    """La foto intera senza velo; il titolo in un riquadro di colore incastrato nell'angolo in basso."""
    r = {'tl': 0 if dx is False else P.r, 'tr': P.r if dx is False else 0, 'br': 0, 'bl': 0}
    a = P.col(P.testata(f, 520, 68, righe=4), 46, dict(ARIA, bg={'type': 'solid', 'color': f['bg']}, border_radius=r, padding_top=60, padding_bottom=52,
                                                     padding_left=56, padding_right=56), entra='titolo')
    z = P.sezione([P.riga(_gira(a, P.col([], 54), dx), 0, 'end')], f, 'fullbleed', 400, 0)
    z['settings']['bg'] = P.sfondo_foto()
    z['style'].update(padding_top_mobile=260, padding_bottom_mobile=0)
    return z


def piastra(P, f, dx, apri):
    """Una lastra di colore taglia la foto da cima a fondo: il titolo sta lì."""
    a = P.col(P.testata(f, 400, 58, 'left', 5), 38, dict(ARIA, bg={'type': 'solid', 'color': f['bg']}, padding_top=190, padding_bottom=190, padding_left=52,
                                                       padding_right=52, padding_top_mobile=56, padding_bottom_mobile=56), entra='titolo')
    v1, v2 = P.col([], 12, {'tile_min_height_mobile': '260px'}), P.col([], 50)
    z = P.sezione([P.riga([P.col([], 50, {'tile_min_height_mobile': '260px'}), a, P.col([], 12)] if dx else [v1, a, v2], 0, 'stretch')], f, 'fullbleed',
                  padding='remove-vertical')
    z['settings']['bg'] = P.sfondo_foto()
    return z


def finestra(P, f, dx, apri):
    """Tanto colore, il titolo grande in basso e la foto piccola in alto dalla parte opposta."""
    a = P.col(P.testata(f, 820, 124, righe=3), 66, {'padding_top': 150, 'padding_top_mobile': 0}, entra='titolo', riempi_colonna='in_fondo')
    b = P.col([P.foto()], 34, entra='foto')
    return P.sezione([P.riga(_gira(a, b, dx), 48, 'stretch')], f, 'xlarge', 96, 96)


def intarsio(P, f, dx, apri):
    """La foto sta dentro il titolo: prima riga, poi la foto e la seconda riga sulla stessa linea."""
    t = P.testata(f, 1200, 140)[0]
    righe = t['settings']['headline_lines']
    piena, larga = P.titolo, 1240
    P.titolo = {'type': 'headline', 'settings': {'heading': righe[0]['text'].replace(' ', '\u00a0')}}
    px = P.misura(larga, 140, 1)
    P.titolo = {'type': 'headline', 'settings': {'heading': righe[1]['text'].replace(' ', '\u00a0')}}
    px = min(px, P.misura(820, 140, 1))
    P.titolo = piena
    corpi = dict(headline_font_size=px, headline_font_size_tablet=int(max(30, px * .66)), headline_font_size_mobile=int(max(28, min(46, px * .5))))
    due = copy.deepcopy(t)
    t['settings'].update(corpi, headline_lines=righe[:1])
    due['id'] = '%s-b' % t['id']
    due['settings'].update(corpi, headline_lines=righe[1:], eyebrow_show=False, eyebrow_text='')
    for x in (t, due):
        x['style']['padding_bottom'] = 0
    a = P.riga([P.col([t], 100, entra='titolo')], 0)
    foto = P.foto('16:9')
    b = P.riga(_gira(P.col([foto], 32, entra='foto'), P.col([due], 68, entra='titolo'), dx), 40, 'start' if dx else 'center', {'margin_top': 12 if dx else 20})
    return P.sezione([a, b], f, 'xlarge', 136, 136)


def fondo_foto(P, f, dx, apri):
    """La foto a tutto schermo, scura solo in basso, e il titolo grande che ci cammina sopra."""
    g = P.C.fondo('scuro')
    z = P.sezione([P.riga([P.col(P.testata(g, 1240, 120, 'right' if dx else 'left', 2), 100, entra='titolo')], 0)], g, 'xlarge', 420, 56)
    z['settings']['bg'] = dict(P.sfondo_foto(), overlay_color=V % 'dark', overlay_opacity=92, overlay_fade='bottom', overlay_fade_reach=80)
    z['style'].update(padding_top_mobile=300)
    return z


# ── le aperture: quindici temi di mestieri avevano la stessa, video velato e titolo in basso a sinistra ─────────────
APERTURE = ('baita-stua', 'carico-libero', 'doppia-mandata', 'fonderia-mella', 'giroscopio', 'leva-consulenza', 'linea-reno', 'marmi-lizza',
            'meriggio-energia', 'officine-quota', 'pastificio-sorgiva', 'scheda-madre', 'settimo-asse', 'tessiture-navetta', 'varco-nove')


def e_apertura(sez):
    t = list(tile_di(sez))
    if [x['type'] for x in t] != ['hero']:
        return False
    h = t[0]['settings']
    return not h.get('curtain_on') and not h.get('vf_on') and not h.get('module') and (h.get('media_bg') or {}).get('type') == 'video' and bool(h.get('subtitle'))


def ap_manifesto(P, f, dx, apri):
    """Il titolo prende due righe da un margine all'altro; sotto, il testo da una parte e il video dall'altra."""
    r1 = P.riga([P.col(P.testata(f, 1240, 148, righe=2), 100, entra='titolo')], 0)
    a, b = P.col(P.corpo(f, pulsanti=False) + P.coppia(f), 38, entra='testo'), P.col([P.foto('16:9')], 62, entra='foto')
    return P.sezione([r1, P.riga(_gira(a, b, dx), 56, 'end' if not dx else 'start', {'margin_top': 36})], f, 'xlarge', 148, 72, mobile=116)


def ap_lato(P, f, dx, apri):
    """Il testo da una parte, il video dall'altra: parte sotto il menu ed esce dal bordo dello schermo."""
    r = {'tl': 0 if dx else P.r, 'tr': P.r if dx else 0, 'br': 0, 'bl': 0}
    a = P.col(P.testata(f, 540, 84, righe=4) + P.corpo(f, pulsanti=False) + P.coppia(f), 48,
              dict(ARIA, padding_top=150, padding_bottom=88, padding_right=64, padding_top_mobile=112, padding_bottom_mobile=48) if not dx else
              dict(ARIA, padding_top=150, padding_bottom=88, padding_left=64, padding_top_mobile=112, padding_bottom_mobile=48),
              entra='titolo', riempi_colonna='in_fondo', primo_in_pila=True)
    b = P.col([], 52, {'bg': P.sfondo_foto(), 'tile_min_height': '720px', 'tile_min_height_mobile': '320px', 'margin_top': 112, 'margin_top_tablet': 0, 'margin_top_mobile': 0,
                       'border_radius': r}, entra='foto')
    return P.sezione([P.riga(_gira(a, b, dx), 0, 'stretch')], f, 'fullbleed', padding='remove-vertical')


def ap_centro(P, f, dx, apri):
    """Tutto al centro, e il video sotto che si allarga mentre si scorre."""
    v = P.foto('21:9' if dx else '16:9')
    v['advanced'] = {'scroll_effect_scale': True, 'scroll_scale_start': 0.8, 'scroll_scale_end': 1}
    r1 = P.riga([P.col([], 10), P.col(P.testata(f, 1000, 104, 'center', 2) + P.corpo(f, 'center', pulsanti=False) + P.coppia(f, 'center'), 80, entra='titolo'), P.col([], 10)], 0)
    return P.sezione([r1, P.riga([P.col([v], 100)], 0, style={'margin_top': 56})], f, 'xlarge', 160, 40)


def ap_riquadri(P, f, dx, apri):
    """Una griglia di riquadri: il video grande, il titolo su un campo pieno, il testo coi pulsanti su un altro."""
    g = P.C.fondo('pieno' if f['nome'] != 'pieno' else 'scuro')
    if g['minimo'] < 4.5:
        g = P.C.fondo('tenue')
    h = P.C.fondo('pagina' if not P.C.scuro else 'tenue')
    R = {'tl': P.r, 'tr': P.r, 'br': P.r, 'bl': P.r}
    v = P.col([], 58, {'bg': P.sfondo_foto(), 'tile_min_height': '680px', 'tile_min_height_mobile': '280px', 'border_radius': R}, entra='foto')
    pad = {'padding_top': 44, 'padding_bottom': 36, 'padding_left': 40, 'padding_right': 40, 'padding_left_mobile': 24, 'padding_right_mobile': 24, 'border_radius': R}
    a = P.riga([P.col(P.testata(g, 450, 62, righe=5), 100, dict(pad, bg={'type': 'solid', 'color': g['bg']}, tile_min_height='330px', tile_min_height_mobile='0'),
                      entra='titolo', riempi_colonna='ultimo_in_fondo')], 0)
    b = P.riga([P.col(P.corpo(h, pulsanti=False) + P.coppia(h), 100, dict(pad, bg={'type': 'solid', 'color': h['bg']}, tile_min_height='334px', tile_min_height_mobile='0'),
                      entra='testo', riempi_colonna='ultimo_in_fondo')], 0, style={'margin_top': 16})
    c = P.col([a, b], 42, primo_in_pila=True)
    z = P.sezione([P.riga(_gira(v, c, dx), 16, 'stretch')], f, 'fullbleed', 108, 16)
    z['style'].update(padding_left=16, padding_right=16)
    return z


def ap_banda(P, f, dx, apri):
    """Titolo e testo sulla stessa riga, e sotto il video come una striscia di pellicola da bordo a bordo."""
    a = P.col(P.testata(f, 800, 100, righe=3), 60, entra='titolo')
    b = P.col(P.corpo(f, pulsanti=False) + P.coppia(f), 40, entra='testo')
    pad = dict(ARIA, padding_top=156, padding_bottom=56, padding_top_mobile=120, padding_bottom_mobile=40)
    r1 = P.riga([P.col([P.riga(_gira(a, b, dx), 64, 'end')], 100, pad)], 0)
    r2 = P.riga([P.col([], 100, {'bg': P.sfondo_foto(), 'tile_min_height': '460px', 'tile_min_height_mobile': '260px'}, entra='foto')], 0)
    return P.sezione([r1, r2], f, 'fullbleed', padding='remove-vertical')


def ap_quadro(P, f, dx, apri):
    """Il video in cima, incorniciato dal colore; titolo e testo sotto, come la targa di un quadro."""
    r1 = P.riga([P.col([P.foto('21:9')], 100, entra='foto')], 0)
    a, b = P.col(P.testata(f, 760, 80, righe=2), 60, entra='titolo'), P.col(P.corpo(f, pulsanti=False) + P.coppia(f), 40, entra='testo')
    return P.sezione([r1, P.riga(_gira(a, b, dx), 64, 'start', {'margin_top': 40})], f, 'large', 112, 72)


APRE = {'ap_manifesto': ap_manifesto, 'ap_lato': ap_lato, 'ap_centro': ap_centro, 'ap_riquadri': ap_riquadri, 'ap_banda': ap_banda, 'ap_quadro': ap_quadro}
STRISCE = {'orizzonte': orizzonte, 'insegna': insegna, 'angolo': angolo, 'piastra': piastra, 'finestra': finestra, 'intarsio': intarsio, 'fondo': fondo_foto}
CITAZIONI = {'voce': voce, 'margine': margine, 'piena': piena, 'scheda': scheda, 'fili': fili, 'bicolore': bicolore}
INTRODUZIONI = {'gradino': gradino, 'rovescio': rovescio, 'centro': centro, 'campo': campo, 'filetto': filetto}
FONDI.update({'voce': ('pagina', 'tenue', 'scuro'), 'margine': ('pagina', 'tenue'), 'piena': ('pieno', 'scuro', 'tenue'),
              'scheda': ('pieno', 'scuro', 'tenue'), 'fili': ('pagina', 'tenue'), 'bicolore': ('tenue', 'pagina', 'scuro'),
              'gradino': ('pagina', 'tenue'), 'rovescio': ('pagina', 'tenue'), 'centro': ('pagina', 'tenue'), 'campo': ('scuro', 'pieno', 'tenue'),
              'filetto': ('pagina', 'tenue'),
              'orizzonte': ('pagina', 'tenue', 'scuro'), 'insegna': ('pagina', 'pieno', 'tenue', 'scuro'), 'angolo': ('pagina', 'pieno', 'scuro'),
              'piastra': ('pieno', 'scuro', 'pagina'), 'finestra': ('tenue', 'pagina', 'scuro'), 'intarsio': ('pagina', 'tenue', 'pieno', 'scuro'),
              'fondo': ('scuro',)})
FONDI.update({k: ('pieno', 'scuro') for k in APRE})
FAMIGLIE = {'fascia': DISPOSIZIONI, 'striscia': STRISCE, 'apertura': APRE, 'citazione': CITAZIONI, 'introduzione': INTRODUZIONI}
TUTTE = {k: v for d in FAMIGLIE.values() for k, v in d.items()}
RESTA = {'citazione': 14, 'introduzione': 24}  # quanto costa in più tenere la disposizione di prima


def famiglia(sez, nome=''):
    return 'fascia' if e_fascia(sez) else 'striscia' if e_striscia(sez) else 'apertura' if e_apertura(sez) else 'citazione' if e_citazione(sez) else 'introduzione' if e_introduzione(sez, nome) else None


def testata_del_tema(tid):
    """I colori del menu quando la testata è trasparente sopra la prima sezione (se no None)."""
    out = []

    def giro(n):
        if n['type'] == 'megamenu' and n['settings'].get('header_mode') == 'overlay':
            s = n['settings']
            out.append([c for c in (s.get('text_color'), s.get('logo_text_color'), s.get('active_color')) if c])
        for c in n.get('children') or []:
            giro(c)
    for n in contenuto(leggi(os.path.join(TEMI, tid, 'header.json'), [])):
        giro(n)
    return out[0] if out else None


def componi(sez, tema, scelta, apri):
    nome, lato, fondo = scelta.split('/')
    C = Colori(tema)
    P = Pezzi(sez, C, tema)
    return TUTTE[nome](P, C.fondo(fondo), lato == 'dx', apri)


def fondo_di(sez):
    b = (sez.get('settings') or {}).get('bg') or (sez.get('style') or {}).get('bg') or {}
    c = str(b.get('color') or '') if isinstance(b, dict) and b.get('type') == 'solid' else ''
    if isinstance(b, dict) and b.get('type') in ('image', 'video', 'gradient'):
        return 'altro'
    for k, n in (('muted', 'tenue'), ('dark', 'scuro'), ('primary', 'pieno')):
        if c == V % k:
            return n
    return 'pagina' if c in ('', V % 'background') else 'altro'


def ammesse(fam, nome, apri, n, lung, corpo, passa=False):
    """La disposizione sta bene a questa foto (n = larghezza/altezza) e a questi testi?"""
    if fam == 'citazione':
        return not (lung > 210 and nome in ('voce', 'piena')) and not (lung > 260 and nome == 'fili')
    if fam == 'striscia':
        return not (passa and nome == 'orizzonte')  # più alta dello schermo: col passaggio fra le sezioni il titolo resterebbe sotto
    if fam == 'introduzione':
        return not (lung > 46 and nome == 'filetto')
    if apri is not None and nome == 'cresce':
        return False
    if apri and nome in ('bassa', 'mezza'):
        return False  # sotto un menu trasparente la foto nuda non si legge
    if n < 1.4 and nome in ('manifesto', 'cresce', 'cornice', 'bassa', 'sfalsata'):
        return False
    if n < 1.15 and nome in ('colonna', 'mezza'):
        return False  # foto in piedi: solo dove la colonna è alta
    if not corpo and nome in ('asse', 'tinta', 'manifesto', 'rivista', 'cornice', 'bassa'):
        return False
    return not (corpo < 90 and nome == 'fissa') and not (lung > 44 and nome in ('asse', 'rivista', 'sfalsata'))


def scegli(temi, gia=None):
    """Assegna a ogni fascia la disposizione meno usata: nel tema, nei temi vicini (per nascita e per categoria) e in tutto."""
    creati = leggi(CREATI, {})
    ordine = sorted(temi, key=lambda t: (creati.get(t, 'z'), t))
    tot, scelte, recenti, percat = {k: 0 for k in TUTTE}, {}, [], {}
    tot['resta citazione'] = tot['resta introduzione'] = 0
    for t in ordine:
        if t in PRIVATI:
            continue
        tema = leggi(os.path.join(TEMI, t, 'theme.json'))
        C = Colori(tema)
        menu = testata_del_tema(t)
        if t in (gia or {}):  # già scelto e guardato: resta com'è, e conta per i temi che vengono dopo
            nomi = [x.split('/')[0] for x in gia[t].values()]
            for x in nomi:
                tot[x] = tot.get(x, 0) + 1
            scelte[t] = gia[t]
            recenti.insert(0, {True: set(nomi), False: set(nomi)})
            continue
        nel, mie, casa = {}, {}, set()
        file = sorted((f for f in os.listdir(os.path.join(TEMI, t)) if f.endswith('.json') and f not in FUORI), key=lambda f: (f != 'home.json', f))
        for f in file:
            c = contenuto(leggi(os.path.join(TEMI, t, f)))
            pagina = {}
            nuovi = {}  # indice → fondo scelto in questa pagina
            for i, sez in enumerate(c):
                fam = famiglia(sez, f)
                if not fam or (fam == 'apertura' and (t not in APERTURE or i or f != 'home.json')):
                    continue
                if (sez['settings'].get('sticky_effect') == 'reveal-h'):
                    vic = [c[j]['settings'].get('sticky_effect') for j in (i - 1, i + 1) if 0 <= j < len(c)]
                    if any(x not in (None, '', 'none') for x in vic) or zlib.crc32(('p' + t).encode()) % 5 > 2:
                        continue
                P = Pezzi(sez, C, tema)
                apri = None if i else bool(menu)
                if fam == 'citazione':
                    q = next(tile_di(sez))['settings']
                    n, corpo, lung = 1.5, 0, len(re.sub(r'<[^>]+>', '', q.get('quote') or q.get('content') or ''))
                else:
                    n = P.naturale() if P.media else 1.5
                    lung, corpo = len(titolo_testo(P.titolo)), sum(len(x['settings'].get('content') or '') for x in P.testi)
                vicini = [nuovi.get(j) or fondo_di(c[j]) for j in (i - 1, i + 1) if 0 <= j < len(c)]
                adesso = f == 'home.json'
                migliore = None
                if fam in RESTA and i and not (fam == 'citazione' and creati.get(t, 'z')[:10] <= '2026-10-10'):
                    migliore = (tot['resta ' + fam] + RESTA[fam] + 60 * nel.get('resta', 0), 'resta', '')
                for nome in FAMIGLIE[fam]:
                    if not ammesse(fam, nome, apri, n, lung, corpo, sez['settings'].get('sticky_effect') not in (None, '', 'none')):
                        continue
                    costo = tot[nome] * 1.0 + 60 * nel.get(nome, 0) + 400 * pagina.get(nome, 0)
                    costo += sum(26 - 5 * k for k, r in enumerate(recenti[:4]) if nome in r[adesso])
                    costo += 22 * (nome in percat.get(tema.get('category'), []))
                    costo += (zlib.crc32(('%s%s%s' % (t, sez['id'], nome)).encode()) % 100) / 9
                    fondi = FONDI[nome] + (tuple(x for x in ('scuro', 'tenue', 'pagina') if x not in FONDI[nome]) if apri else ())
                    for k, fo in enumerate(fondi):
                        g = C.fondo(fo)
                        if g['minimo'] < 4.5:
                            continue
                        if apri and any(C.su(x, g['bg']) < (4.5 if j < 2 else 3) for j, x in enumerate(menu)):
                            continue
                        # due campi dello stesso colore uno sull'altro si fondono; fra citazione a scheda e pagina no
                        cf = costo + k * 2 + 14 * (vicini.count(fo) if nome != 'scheda' else 0)
                        cf += 9 * nel.get('fondo ' + fo, 0) if fo in ('pieno', 'scuro') else 0
                        if migliore is None or cf < migliore[0]:
                            migliore = (cf, nome, fo)
                if not migliore:
                    continue
                _, nome, fo = migliore
                if nome == 'resta':
                    nel['resta'] = nel.get('resta', 0) + 1
                    tot['resta ' + fam] += 1
                    continue
                lato = 'dx' if (nel.get('lato', 0) + zlib.crc32(t.encode())) % 2 else 'sx'
                nel['lato'] = nel.get('lato', 0) + 1
                nel[nome] = nel.get(nome, 0) + 1
                nel['fondo ' + fo] = nel.get('fondo ' + fo, 0) + 1
                pagina[nome] = pagina.get(nome, 0) + 1
                nuovi[i] = fo if nome != 'scheda' else 'pagina'
                tot[nome] += 1
                mio = A_MANO.get('%s-%s' % (t, f[:-5]), {}).get(nome)
                if mio:
                    nome, fo = mio, next(x for x in FONDI[mio] if C.fondo(x)['minimo'] >= 4.5)
                mie[sez['id']] = '%s/%s/%s' % (nome, lato, fo)
            if f == 'home.json':
                casa = set(pagina)
        if mie:
            scelte[t] = mie
            recenti.insert(0, {True: casa, False: set(x.split('/')[0] for x in mie.values()) - casa})
            percat[tema.get('category')] = (list(casa) + percat.get(tema.get('category'), []))[:4]
    return scelte, tot


def applica_tema(tid, nome, built, tema=None):
    """Chiamata da base.write_theme e da qui: ricompone le fasce scelte (quelle già ricomposte si riconoscono dagli id -k)."""
    S = (leggi(SCELTE, {}) or {}).get(tid) or {}
    if not S or nome in FUORI:
        return 0
    tema = tema or leggi(os.path.join(TEMI, tid, 'theme.json'))
    c, n = contenuto(built), 0
    for i, sez in enumerate(c):
        if sez['id'] in S and famiglia(sez, nome):
            c[i] = componi(sez, tema, S[sez['id']], i == 0 and bool(testata_del_tema(tid)))
            n += 1
    if n:
        import regia
        regia.ruoli(tid, c)
    return n


def main():
    sys.stdout.reconfigure(encoding='utf-8')
    a = sys.argv[1:]
    scrivi, nuove = '--scrivi' in a, '--scegli' in a
    solo = [x for x in a if not x.startswith('--')]
    temi = [t for t in sorted(os.listdir(TEMI)) if os.path.isdir(os.path.join(TEMI, t))]
    if nuove:
        # Solo i temi nuovi: una scelta cambiata in un tema farebbe cambiare quelle di tutti i seguenti.
        s, tot = scegli(temi, None if '--daccapo' in a else leggi(SCELTE, {}))
        with open(SCELTE, 'w', encoding='utf-8', newline='\n') as f:
            json.dump(s, f, ensure_ascii=False, indent=1, sort_keys=True)
            f.write('\n')
        print('fasce scelte:', sum(len(x) for x in s.values()), 'in', len(s), 'temi', tot)
    fatte = 0
    for t in solo or temi:
        for f in sorted(os.listdir(os.path.join(TEMI, t))):
            if not f.endswith('.json') or f in FUORI:
                continue
            p = os.path.join(TEMI, t, f)
            j = leggi(p)
            n = applica_tema(t, f, j)
            fatte += n
            if n and scrivi:
                with open(p, 'w', encoding='utf-8', newline='\n') as fh:
                    fh.write(json.dumps(j, ensure_ascii=False, separators=(',', ':')))
    print(('ricomposte' if scrivi else 'da ricomporre'), fatte)


if __name__ == '__main__':
    main()
