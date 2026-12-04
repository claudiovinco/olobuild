# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1514 (i numeri della stagione degli Spettacoli) nei .po di de_DE, en_GB, en_US,
es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1514'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Anno della stagione': ('Jahr der Saison', 'Season year', 'Año de la temporada', 'Année de la saison'),
    'Appuntamenti della stagione': ('Termine der Saison', 'Season events', 'Citas de la temporada', 'Rendez-vous de la saison'),
    'Periodo della stagione': ('Zeitraum der Saison', 'Season period', 'Periodo de la temporada', 'Période de la saison'),
    '1 appuntamento': ('1 Termin', '1 event', '1 cita', '1 rendez-vous'),
    '%d appuntamenti': ('%d Termine', '%d events', '%d citas', '%d rendez-vous'),
    'il %s': ('am %s', 'on %s', 'el %s', 'le %s'),
    'dal %1$s al %2$s': ('vom %1$s bis %2$s', 'from %1$s to %2$s', 'del %1$s al %2$s', 'du %1$s au %2$s'),
}
FILE = {'de_DE': 0, 'en_GB': 1, 'en_US': 1, 'es_ES': 2, 'fr_FR': 3}


def esc(s):
    return s.replace('\\', '\\\\').replace('"', '\\"')


def main():
    for loc, i in FILE.items():
        po = os.path.join(LANG, 'olobuild-%s.po' % loc)
        testo = open(po, encoding='utf-8').read()
        nuove = []
        for it, tr in V.items():
            if '\nmsgid "%s"\n' % esc(it) in testo:
                continue
            nuove.append('\n#: %s\nmsgid "%s"\nmsgstr "%s"\n' % (VERSIONE, esc(it), esc(tr[i])))
        if nuove:
            if not testo.endswith('\n'):
                nuove[0] = '\n' + nuove[0]
            with open(po, 'a', encoding='utf-8', newline='\n') as f:
                f.write(''.join(nuove))
        subprocess.run([sys.executable, MSGFMT, '-o', po[:-3] + '.mo', po], check=True)
        print(loc, 'voci nuove:', len(nuove))


if __name__ == '__main__':
    main()
