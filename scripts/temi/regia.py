# -*- coding: utf-8 -*-
"""La regia dei movimenti di ogni tema (24 dic 2026). L'utente: «se ci sono animazioni od effetti cerca di renderle tutte
più professionali».

Il censimento: su 6.700 righe con un'entrata, 4.442 usavano la stessa («Scorrimento dal basso», 800 ms), in 124 temi era
l'unica; una trentina di temi ne aveva una vistosa su ogni riga (scatola sorpresa, velocità luce, capovolgimento…).
Qui ogni tema ha una regia: un movimento per i titoli, uno per le foto, uno discreto per tutto il resto (la regola degli
effetti dosati, 30 ott 2026), con la sua durata, il suo passo e la sua curva. Dodici regie per tre andature.

Restano com'erano: le entrate scelte apposta che non sono fra quelle grezze (dissolvenza, sfocatura, tendina, zoom), quella
a rotazione di Controtempo, i temi privati. Le scelte stanno in regia.json e si cambiano a mano.

uso: python regia.py [--scegli] [--scrivi] [tema …]"""
import json
import os
import sys

QUI = os.path.dirname(os.path.abspath(__file__))
TEMI = os.path.normpath(os.path.join(QUI, '..', '..', 'assets', 'data', 'themes'))
SCELTE = os.path.join(QUI, 'regia.json')
CREATI = os.path.normpath(os.path.join(QUI, '..', '..', 'assets', 'data', 'temi-creati.json'))
FUORI = {'theme.json', 'header.json', 'footer.json'}
PRIVATI = {'clod-evoluzione', 'tutor-clod'}
INTATTI = {('controtempo', 'roll-in')}

# regia: (titoli, foto, il resto)
REGIE = {
    'editoriale': ('svela-giu', 'apri-foto', 'affiora'),
    'taglio': ('svela-lato', 'svela-lato', 'fade'),
    'calma': ('affiora', 'cresci', 'fade'),
    'verticale': ('svela-su', 'svela-su', 'fade-up'),
    'scena': ('inclina', 'inclina', 'fade-up'),
    'sipario': ('svela-centro', 'svela-centro', 'fade'),
    'fuoco': ('affiora', 'apri-foto', 'affiora'),
    'pagina': ('svela-giu', 'svela-lato', 'fade-up'),
    'quadro': ('fade-up', 'svela-centro', 'affiora'),
    'respiro': ('fade-up', 'cresci', 'fade'),
    'vetrina': ('svela-lato', 'apri-foto', 'cresci'),
    'rilievo': ('svela-su', 'inclina', 'affiora'),
}
# andatura: (durata titoli, foto, resto, passo fra i figli)
ANDATURE = {'svelta': (700, 850, 550, 70), 'giusta': (1000, 1200, 800, 100), 'lenta': (1400, 1700, 1100, 140)}
CURVE = {'svelta': 'cubic-bezier(.2,.8,.2,1)', 'giusta': 'cubic-bezier(.16,1,.3,1)', 'lenta': 'cubic-bezier(.19,1,.22,1)'}

# le regie che stanno bene al carattere del tema (categoria del catalogo)
SVELTE = {'Tecnologia', 'Sport e benessere', 'Negozi online', 'Industria e manifattura', 'Artigiani e mestieri', 'Noleggio'}
LENTE = {'Ospitalità e viaggi', 'Moda e bellezza', 'Cultura e formazione', 'Ristorazione', 'Salute e cura', 'Associazioni e cause'}

# le entrate generiche o grezze da rifare; ciò che non è qui resta com'è
GREZZE = {'slide-up', 'jack-in-box', 'roll-in', 'lightspeed-left', 'lightspeed-right', 'zoom-in-up', 'zoom-in-down', 'back-in-left',
          'back-in-right', 'flip-x', 'flip-y', 'flip', 'skew-in', 'fade-up-big', 'fade-down-big', 'blur-zoom', 'zoom-out', 'slide-down',
          'bounce', 'elastic', 'rubber', 'jello', 'swing', 'hinge'}
TITOLI = {'headline', 'section-header', 'blendtext', 'pagetitlebar'}
TESTI = {'text-block', 'button', 'icon', 'divider', 'spacer', 'shapedivider'}
FOTO = {'image', 'video', 'beforeafter'}


def leggi(p, vuoto=None):
    if not os.path.exists(p):
        return vuoto
    with open(p, encoding='utf-8') as f:
        return json.load(f)


def contenuto(j):
    return j.get('content', j) if isinstance(j, dict) else j


def tipi(n):
    if n['type'] not in ('section', 'row', 'column', 'inner-columns', 'inner-column'):
        yield n['type']
    for c in n.get('children') or []:
        yield from tipi(c)


def metti(s, regia, andatura, ruolo, figli):
    i = {'titolo': 0, 'foto': 1, 'testo': 2}[ruolo]
    d = ANDATURE[andatura]
    for k in ('entrance_delay', 'entrance_intensity'):
        s.pop(k, None)
    s['entrance_animation'] = REGIE[regia][i]
    s['entrance_duration'] = d[i]
    s['entrance_easing'] = CURVE[andatura]
    s['entrance_stagger'] = figli > 1
    s['entrance_stagger_delay'] = d[3]


def ruolo_di(n):
    t = set(tipi(n))
    if not t:
        return None
    if t <= FOTO:
        return 'foto'
    if t & TITOLI and t <= TITOLI | TESTI:
        return 'titolo'
    return 'testo'


def ruoli(tid, nodi):
    """Le colonne nuove di composizioni.py dicono il loro ruolo: qui diventa l'entrata del tema."""
    r = (leggi(SCELTE, {}) or {}).get(tid) or 'editoriale/giusta'
    regia, andatura = r.split('/')

    def giro(n):
        s = n.get('settings') or {}
        if 'ruolo_entrata' in s:
            metti(s, regia, andatura, s.pop('ruolo_entrata'), 1)
        for c in n.get('children') or []:
            giro(c)
    for n in nodi:
        giro(n)


def applica_tema(tid, nome, built):
    r = (leggi(SCELTE, {}) or {}).get(tid)
    if not r or nome in FUORI:
        return 0
    regia, andatura = r.split('/')
    fatte = 0

    def giro(n):
        nonlocal fatte
        s = n.get('settings') or {}
        e = s.get('entrance_animation')
        if n['type'] in ('section', 'row', 'column') and e in GREZZE and (tid, e) not in INTATTI:
            ruolo = ruolo_di(n)
            if ruolo:
                metti(s, regia, andatura, ruolo, len([c for c in n.get('children') or [] if c.get('children') or n['type'] == 'column']))
                fatte += 1
        for c in n.get('children') or []:
            giro(c)
    for n in contenuto(built):
        giro(n)
    return fatte


def scegli(temi):
    creati = leggi(CREATI, {})
    ordine = sorted(temi, key=lambda t: (creati.get(t, 'z'), t))
    out, conta, recenti, percat = {}, {}, [], {}
    for t in ordine:
        if t in PRIVATI:
            continue
        cat = (leggi(os.path.join(TEMI, t, 'theme.json')) or {}).get('category') or ''
        andature = ['svelta', 'giusta'] if cat in SVELTE else (['lenta', 'giusta'] if cat in LENTE else ['giusta', 'svelta', 'lenta'])
        meglio = None
        for i, r in enumerate(REGIE):
            for k, a in enumerate(andature):
                x = '%s/%s' % (r, a)
                costo = 4 * conta.get(x, 0) + conta.get(r, 0) + 12 * (r in recenti[:5]) + 9 * (r in percat.get(cat, [])[:6]) + k * 2
                costo += 6 * (a == 'svelta' and r in ('calma', 'respiro')) + ((i * 7 + len(out) * 5) % 12) / 12
                if meglio is None or costo < meglio[0]:
                    meglio = (costo, x, r)
        _, x, r = meglio
        out[t] = x
        conta[x] = conta.get(x, 0) + 1
        conta[r] = conta.get(r, 0) + 1
        recenti.insert(0, r)
        percat.setdefault(cat, []).insert(0, r)
    return out


def main():
    sys.stdout.reconfigure(encoding='utf-8')
    a = sys.argv[1:]
    temi = [t for t in sorted(os.listdir(TEMI)) if os.path.isdir(os.path.join(TEMI, t))]
    if '--scegli' in a:
        s = scegli(temi)
        with open(SCELTE, 'w', encoding='utf-8', newline='\n') as f:
            json.dump(s, f, ensure_ascii=False, indent=1, sort_keys=True)
            f.write('\n')
        c = {}
        for x in s.values():
            c[x] = c.get(x, 0) + 1
        print('regie diverse:', len(c), '- la più usata in', max(c.values()), 'temi')
    tot = 0
    for t in [x for x in a if not x.startswith('--')] or temi:
        for f in sorted(os.listdir(os.path.join(TEMI, t))):
            if not f.endswith('.json') or f in FUORI:
                continue
            p = os.path.join(TEMI, t, f)
            j = leggi(p)
            n = applica_tema(t, f, j)
            tot += n
            if n and '--scrivi' in a:
                with open(p, 'w', encoding='utf-8', newline='\n') as fh:
                    fh.write(json.dumps(j, ensure_ascii=False, separators=(',', ':')))
    print('entrate rifatte' if '--scrivi' in a else 'entrate da rifare', tot)


if __name__ == '__main__':
    main()
