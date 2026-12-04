# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1515 (Padding riga della Lista coi numeri, Anno dello spettacolo) nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1515'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Con i numeri, alto e basso contano sotto i 20 px (righe compatte); da 20 in su il margine cresce da solo con lo schermo, da 20 a 32 px.': (
        'Mit Nummern zählen oben und unten unter 20 px (kompakte Zeilen); ab 20 wächst der Abstand von selbst mit dem Bildschirm, von 20 bis 32 px.',
        'With numbers, top and bottom count below 20 px (compact rows); from 20 up the spacing grows by itself with the screen, from 20 to 32 px.',
        'Con números, arriba y abajo cuentan por debajo de 20 px (filas compactas); desde 20 el margen crece solo con la pantalla, de 20 a 32 px.',
        'Avec les numéros, haut et bas comptent sous 20 px (lignes compactes) ; à partir de 20, la marge grandit toute seule avec l’écran, de 20 à 32 px.'),
    'Anno': ('Jahr', 'Year', 'Año', 'Année'),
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
