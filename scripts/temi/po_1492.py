# -*- coding: utf-8 -*-
"""
«Video in una finestra» (1.4.1492) nei .po di de_DE, en_GB, en_US, es_ES, fr_FR (+ .mo): la nuova scelta di «Apri in»
del Pulsante e della «Destinazione» dei pulsanti del Pro Slider, con la sua spiegazione. Si può rilanciare: aggiunge
solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1492'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Video in una finestra': ('Video in einem Fenster', 'Video in a pop-up', 'Vídeo en una ventana', 'Vidéo dans une fenêtre'),
    'Video in una finestra: un indirizzo di YouTube (anche uno short), di Vimeo o di un file mp4 si apre sopra la pagina e parte solo al clic; si chiude con la ×, con Esc o cliccando fuori. Con un indirizzo che non è un video il pulsante apre la pagina nella stessa scheda.': (
        'Video in einem Fenster: Eine Adresse von YouTube (auch ein Short), Vimeo oder einer MP4-Datei öffnet sich über der Seite und startet erst beim Klick; geschlossen wird mit dem ×, mit Esc oder per Klick daneben. Mit einer Adresse, die kein Video ist, öffnet der Button die Seite im selben Tab.',
        'Video in a pop-up: a YouTube address (shorts too), a Vimeo address or an mp4 file opens over the page and only starts when clicked; close it with the ×, with Esc or by clicking outside. With an address that isn’t a video, the button opens the page in the same tab.',
        'Vídeo en una ventana: una dirección de YouTube (también un short), de Vimeo o de un archivo mp4 se abre sobre la página y solo empieza al hacer clic; se cierra con la ×, con Esc o haciendo clic fuera. Con una dirección que no es un vídeo, el botón abre la página en la misma pestaña.',
        'Vidéo dans une fenêtre : une adresse YouTube (même un short), Vimeo ou un fichier mp4 s’ouvre au-dessus de la page et ne démarre qu’au clic ; elle se ferme avec la ×, avec Échap ou en cliquant à côté. Avec une adresse qui n’est pas une vidéo, le bouton ouvre la page dans le même onglet.'),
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
