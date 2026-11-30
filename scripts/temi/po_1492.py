# -*- coding: utf-8 -*-
"""
«Video in una finestra» (1.4.1492) e «Video o PDF in una finestra» (1.4.1494) nei .po di de_DE, en_GB, en_US, es_ES, fr_FR (+ .mo): la nuova scelta di «Apri in»
del Pulsante e della «Destinazione» dei pulsanti del Pro Slider, con la sua spiegazione. Si può rilanciare: aggiunge
solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1494'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Video o PDF in una finestra': ('Video oder PDF in einem Fenster', 'Video or PDF in a pop-up', 'Vídeo o PDF en una ventana', 'Vidéo ou PDF dans une fenêtre'),
    'Video o PDF in una finestra: un video di YouTube (anche uno short), di Vimeo o un file mp4, un PDF di Google Drive o un file .pdf si aprono sopra la pagina; il video parte solo al clic, il PDF ha anche «Apri in una nuova scheda». Si chiude con la ×, con Esc o cliccando fuori. Sul telefono un file .pdf si apre in una nuova scheda; un indirizzo che non è un video né un PDF apre la pagina nella stessa scheda.': (
        'Video oder PDF in einem Fenster: Ein Video von YouTube (auch ein Short), Vimeo oder eine MP4-Datei, ein PDF auf Google Drive oder eine .pdf-Datei öffnen sich über der Seite; das Video startet erst beim Klick, das PDF hat zusätzlich „In neuem Tab öffnen“. Geschlossen wird mit dem ×, mit Esc oder per Klick daneben. Auf dem Smartphone öffnet sich eine .pdf-Datei in einem neuen Tab; eine Adresse, die weder Video noch PDF ist, öffnet die Seite im selben Tab.',
        'Video or PDF in a pop-up: a YouTube video (shorts too), a Vimeo video or an mp4 file, a Google Drive PDF or a .pdf file open over the page; the video only starts when clicked, and the PDF also has “Open in a new tab”. Close it with the ×, with Esc or by clicking outside. On phones a .pdf file opens in a new tab; an address that is neither a video nor a PDF opens the page in the same tab.',
        'Vídeo o PDF en una ventana: un vídeo de YouTube (también un short), de Vimeo o un archivo mp4, un PDF de Google Drive o un archivo .pdf se abren sobre la página; el vídeo solo empieza al hacer clic y el PDF tiene además «Abrir en una pestaña nueva». Se cierra con la ×, con Esc o haciendo clic fuera. En el móvil un archivo .pdf se abre en una pestaña nueva; una dirección que no es ni vídeo ni PDF abre la página en la misma pestaña.',
        'Vidéo ou PDF dans une fenêtre : une vidéo YouTube (même un short), Vimeo ou un fichier mp4, un PDF Google Drive ou un fichier .pdf s’ouvrent au-dessus de la page ; la vidéo ne démarre qu’au clic, et le PDF propose aussi « Ouvrir dans un nouvel onglet ». Elle se ferme avec la ×, avec Échap ou en cliquant à côté. Sur téléphone, un fichier .pdf s’ouvre dans un nouvel onglet ; une adresse qui n’est ni une vidéo ni un PDF ouvre la page dans le même onglet.'),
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
