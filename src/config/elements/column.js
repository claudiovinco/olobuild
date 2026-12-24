import { columnWidthOptions, flexContainerFields } from './_shared';
import { t } from '@/i18n';

/**
 * Tile Column — container puro: nessun contenuto editabile.
 *   fields[]      → comportamento sticky (sticky è funzionale, non puro aspetto)
 *   styleFields[] → sfondo, larghezza responsive, flex
 *   AVANZATE      → meta tecnico
 */
export default {
  type: 'column',
  name: t('Colonna'),
  icon: 'dashicons-editor-insertmore',
  category: 'structure',
  defaults: {
    bg: { type: 'none' },
    width_default: '',
    width_small: '',
    width_medium: '',
    width_large: '',
    flex_direction: '',
    flex_justify: '',
    flex_align: '',
    flex_wrap: '',
    flex_column_gap: '',
    flex_row_gap: '',
    sticky: false,
    sticky_offset: 50,
    riempi_colonna: '',
    sfondo_scorrendo: '',
    sfondo_scorrendo_tratto: 'entra',
  },

  // ─── CONTENUTO ─────────────────────────────────────────────
  fields: [
    { type: 'description', description: t('La Colonna è un contenitore. Trascina al suo interno le tile, oppure passa al tab Stile per configurare sfondo, larghezza e allineamento.') },

    { type: 'separator', label: t('Scroll fisso (sticky)') },
    { key: '_sticky_hint', type: 'description', label: '',
      description: t('Mantiene questa colonna ferma mentre le altre colonne della stessa riga scorrono. Per layout immagine + testo: attiva sulla colonna che contiene l\'immagine.') },
    { key: 'sticky', label: t('Attiva scroll fisso'), type: 'toggle' },
    { key: 'sticky_offset', label: t('Distanza dal bordo superiore'), type: 'range', min: 0, max: 300, step: 5,
      condition: { field: 'sticky', value: true } },
  ],

  // ─── STILE ─────────────────────────────────────────────────
  // «Larghezza responsive» c'è per OGNI colonna. Due gruppi con le stesse
  // etichette, e l'inspector (campiStileElemento) ne mostra uno solo secondo la
  // riga genitore: riga Flex → width_* (classi uk-width-*); riga a griglia →
  // grid_width_* (+ la spiegazione), rese dal PHP nel <style> della riga
  // (css_larghezze_griglia). Chiavi separate: i width_* salvati in righe a
  // griglia non hanno mai agito e non devono cominciare adesso.
  styleFields: [
    { type: 'separator', label: t('Larghezza responsive') },
    { key: '_grid_width_hint', type: 'description', label: '', soloGriglia: true,
      description: t('Riga a griglia: una misura vuota prende la larghezza della prima misura impostata sopra di lei nell’elenco, cioè per uno schermo più piccolo (desktop vuoto → quella del tablet, se no del telefono). Nelle misure in cui almeno una colonna della riga ha una larghezza, le colonne vanno in fila, in ordine: quelle ad «Auto» prendono come larghezza la loro parte della griglia (il 100% dove la riga si impila) e, se la fila non basta, vanno a capo. Lì le posizioni della griglia e le colonne alte più righe non valgono, l’altezza minima della colonna comprende il padding e, con colonne del modello di larghezze diverse (1fr 2fr 1fr…) e un gap, le larghezze possono scostarsi di qualche pixel da quelle della griglia (meno di un gap con i modelli del pannello). Nelle altre misure vale la griglia della riga.') },
    { key: 'width_default', label: t('Larghezza telefono'), type: 'select', options: columnWidthOptions, soloFlex: true },
    { key: 'width_small', label: t('Larghezza tablet'), type: 'select', options: columnWidthOptions, soloFlex: true },
    { key: 'width_medium', label: t('Larghezza desktop'), type: 'select', options: columnWidthOptions, soloFlex: true },
    { key: 'width_large', label: t('Larghezza schermo grande'), type: 'select', options: columnWidthOptions, soloFlex: true },
    // 13 nov 2026: una colonna a destra che sul telefono deve venire prima (il titolo accanto alle domande, il testo
    // accanto al modulo) — prima l'ordine sul telefono era per forza quello del computer.
    { key: 'primo_in_pila', label: t('Prima quando le colonne vanno in pila'), type: 'toggle', soloFlex: true,
      description: t('Quando le colonne vanno una sotto l’altra (sul telefono, e sul tablet se la colonna non ha una larghezza per il tablet), questa viene per prima. Utile per un titolo o un testo che sul computer sta a destra.') },
    { key: 'grid_width_default', label: t('Larghezza telefono'), type: 'select', options: columnWidthOptions, soloGriglia: true },
    { key: 'grid_width_small', label: t('Larghezza tablet'), type: 'select', options: columnWidthOptions, soloGriglia: true },
    { key: 'grid_width_medium', label: t('Larghezza desktop'), type: 'select', options: columnWidthOptions, soloGriglia: true },
    { key: 'grid_width_large', label: t('Larghezza schermo grande'), type: 'select', options: columnWidthOptions, soloGriglia: true },

    ...flexContainerFields,
    { type: 'separator', label: t('Spazio della colonna') },
    { key: 'riempi_colonna', label: t('Elementi'), type: 'select', options: [
      { value: '', label: t('Uno sotto l’altro, in alto') },
      { value: 'al_centro', label: t('Tutti al centro della colonna') },
      { value: 'in_fondo', label: t('Tutti in fondo alla colonna') },
      { value: 'ultimo_in_fondo', label: t('L’ultimo in fondo alla colonna') },
      { value: 'allunga_ultimo', label: t('L’ultimo allungato fino in fondo') },
      { value: 'allunga_tutti', label: t('Tutti allungati, a pari altezza') },
    ], description: t('Con colonne affiancate di altezza diversa: per esempio il pulsante di una card in fondo, alla stessa altezza nelle colonne vicine. La colonna è alta quanto la riga (Allineamento verticale della riga: Stretch).') },
    { type: 'separator', label: t('Sfondo mentre scorri') },
    { key: 'sfondo_scorrendo', label: t('Colore mentre scorri'), type: 'color',
      description: t('Lo sfondo passa a questo colore mentre si scorre la pagina. Funziona su Chrome, Edge e Safari recenti; negli altri browser lo sfondo resta quello di sempre.') },
    { key: 'sfondo_scorrendo_tratto', label: t('Quando'), type: 'select', options: [
      { value: 'entra', label: t('Mentre entra, e resta') },
      { value: 'ritorna', label: t('A metà, e torna mentre esce') },
    ], show: (s) => !!s.sfondo_scorrendo },

  ],
};
