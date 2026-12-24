# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1534 (entrate nuove, colonna, citazioni) nei .po di de_DE, en_GB,
en_US, es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1534'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Affioramento': ('Auftauchen', 'Surface', 'Emerger', 'Émergence'),
    'Apertura della foto': ('Foto öffnet sich', 'Photo opening', 'Apertura de la foto', 'Ouverture de la photo'),
    'Crescita lenta': ('Langsames Wachsen', 'Slow growth', 'Crecimiento lento', 'Croissance lente'),
    'Inclinazione morbida': ('Sanfte Neigung', 'Soft tilt', 'Inclinación suave', 'Inclinaison douce'),
    'Svelamento da sinistra': ('Enthüllen von links', 'Reveal from the left', 'Revelar desde la izquierda', 'Dévoilement depuis la gauche'),
    'Svelamento dal basso': ('Enthüllen von unten', 'Reveal from the bottom', 'Revelar desde abajo', 'Dévoilement depuis le bas'),
    'Svelamento dal centro': ('Enthüllen aus der Mitte', 'Reveal from the center', 'Revelar desde el centro', 'Dévoilement depuis le centre'),
    "Svelamento dall'alto": ('Enthüllen von oben', 'Reveal from the top', 'Revelar desde arriba', 'Dévoilement depuis le haut'),
    'Linea accanto alla citazione': ('Linie neben dem Zitat', 'Line beside the quote', 'Línea junto a la cita', 'Ligne à côté de la citation'),
    'Padding scheda': ('Padding der Karte', 'Card padding', 'Padding de la ficha', 'Padding de la fiche'),
    'Tutti al centro della colonna': ('Alle in der Spaltenmitte', 'All in the middle of the column', 'Todos en el centro de la columna', 'Tous au centre de la colonne'),
    'Tutti in fondo alla colonna': ('Alle unten in der Spalte', 'All at the bottom of the column', 'Todos al fondo de la columna', 'Tous en bas de la colonne'),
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
