# -*- coding: utf-8 -*-
"""
Le scritte nuove della 1.4.1513 (Solo quelli in arrivo, i dati degli spettacoli nel Pro Slider) nei .po di de_DE, en_GB, en_US,
es_ES, fr_FR (+ .mo). Si può rilanciare: aggiunge solo le voci che mancano.
"""
import os
import subprocess
import sys

VERSIONE = '1.4.1513'
LANG = r'T:\TECNICA\olobuild\languages'
MSGFMT = os.path.join(os.path.dirname(sys.executable), 'Tools', 'i18n', 'msgfmt.py')

# italiano: (de, en, es, fr)
V = {
    'Solo quelli in arrivo': ('Nur kommende', 'Upcoming only', 'Solo los próximos', 'Seulement à venir'),
    'Gli spettacoli che non sono ancora finiti, dal più vicino: con 1 elemento è il prossimo spettacolo. Quando va in scena, il suo posto lo prende da solo quello dopo.': (
        'Die Aufführungen, die noch nicht vorbei sind, die nächste zuerst: mit 1 Element ist es die nächste Aufführung. Sobald sie stattgefunden hat, rückt die folgende von selbst nach.',
        'The shows that are not over yet, nearest first: with 1 item it is the next show. Once it has gone on stage, the one after takes its place by itself.',
        'Los espectáculos que aún no han terminado, del más cercano: con 1 elemento es el próximo espectáculo. Cuando sube al escenario, su lugar lo ocupa solo el siguiente.',
        'Les spectacles qui ne sont pas encore terminés, du plus proche : avec 1 élément, c’est le prochain spectacle. Une fois joué, le suivant prend sa place tout seul.'),
    'Uno spettacolo resta finché dura: fino alla fine della giornata se ha la data di fine, se no tre ore dopo l’inizio (o la sua durata).': (
        'Eine Aufführung bleibt, solange sie dauert: bis zum Ende des Tages, wenn sie ein Enddatum hat, sonst drei Stunden nach Beginn (oder ihre Dauer).',
        'A show stays as long as it lasts: until the end of the day if it has an end date, otherwise three hours after it starts (or its duration).',
        'Un espectáculo se queda mientras dura: hasta el final del día si tiene fecha de fin, si no tres horas después del inicio (o su duración).',
        'Un spectacle reste tant qu’il dure : jusqu’à la fin de la journée s’il a une date de fin, sinon trois heures après le début (ou sa durée).'),
    'Giorno del mese': ('Tag des Monats', 'Day of the month', 'Día del mes', 'Jour du mois'),
    'Mese': ('Monat', 'Month', 'Mes', 'Mois'),
    'Giorno della settimana e ora': ('Wochentag und Uhrzeit', 'Weekday and time', 'Día de la semana y hora', 'Jour de la semaine et heure'),
    'Link dei biglietti': ('Ticket-Link', 'Tickets link', 'Enlace de las entradas', 'Lien des billets'),
    'Descrizione breve': ('Kurzbeschreibung', 'Short description', 'Descripción breve', 'Description courte'),
    'Data a parole': ('Datum in Worten', 'Date in words', 'Fecha en palabras', 'Date en toutes lettres'),
    'Data breve': ('Kurzes Datum', 'Short date', 'Fecha corta', 'Date courte'),
    'Date e orari': ('Daten und Uhrzeiten', 'Dates and times', 'Fechas y horarios', 'Dates et horaires'),
    'Prezzo e disponibilità': ('Preis und Verfügbarkeit', 'Price and availability', 'Precio y disponibilidad', 'Prix et disponibilité'),
    'Autore, compagnia, interpreti': ('Autor, Ensemble, Darsteller', 'Author, company, cast', 'Autor, compañía, intérpretes', 'Auteur, compagnie, interprètes'),
    'Testo del pulsante dei biglietti': ('Text der Ticket-Schaltfläche', 'Tickets button text', 'Texto del botón de las entradas', 'Texte du bouton des billets'),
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
