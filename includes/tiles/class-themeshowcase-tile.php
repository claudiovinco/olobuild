<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

/**
 * Tile Vetrina temi — i temi inclusi nel plugin come siti da visitare: una scheda per tema con
 * l'anteprima che scorre al passaggio del mouse (come nel selettore dei temi), nell'angolo la
 * stessa home su un telefono che scorre insieme (se il tema ha l'anteprima mobile), i filtri per
 * categoria e per plugin richiesto («Con OLObooking», con la riga «Requisiti» e il bollino del
 * plugin nella scheda) e un visore a tutto schermo con la demo dal vivo (Olobuild_Demo_Temi) in
 * vista computer, tablet o telefono, col tema precedente e il successivo. Sopra i filtri la casella
 * di ricerca (dal 1.4.908, coi temi diventati più di 150): cerca nel nome, nella categoria, nell'effetto,
 * nella riga sotto il nome, nelle parole chiave del tema e nel plugin richiesto, senza badare ad
 * accenti e maiuscole; si somma ai filtri, anche nei numeri delle etichette.
 *
 * Si registra solo dove le demo sono accese: altrove non avrebbe niente da mostrare. Elenco,
 * nomi, categorie ed effetti vengono dai temi stessi (Olobuild_Theme_Importer::get_themes()),
 * così la vetrina segue da sola i temi del plugin installato.
 *
 * Le schede sono collegamenti veri alla demo: senza JavaScript, o con Ctrl/Cmd+clic, la demo si
 * apre come pagina. Il visore è un <dialog> modale: sta sopra la pagina anche dentro il template
 * (che ha un transform), eredita i token del sito e tiene da sé il focus. Ricorda il tema
 * nell'indirizzo (#demo-<tema>): si può condividere, e il tasto Indietro lo chiude.
 * Spazi e raggi dai token del sito (--olo-space-*, raggi e pulsanti della Palette).
 * Runtime inline senza '&&' né '<'/'>' (WordPress li altera).
 */
class Olobuild_ThemeShowcase_Tile extends Olobuild_Tile_Base {

    protected $type     = 'themeshowcase';
    protected $name     = 'Vetrina temi';
    protected $icon     = 'dashicons-admin-appearance';
    protected $category = 'dynamic';
    protected $defaults = [
        'filter_bar'          => true,
        'filter_all_label'    => 'Tutti',
        'search_bar'          => true,
        'search_placeholder'  => 'Cerca un tema: nome, settore, effetto…',
        'show_category'       => true,
        'show_zone'           => true,
        'show_phone'          => true,
        'show_video'          => true,
        // Temi per pagina (1.4.1518): oltre, i temi si dividono in pagine coi numeri sotto la griglia; 0 = tutti.
        'per_pagina'          => 50,
        'refine_bar'          => true,
        'card_label'          => 'Guarda la demo',
        'cta_text'            => 'Usa questo tema',
        'cta_url'             => '',
        // Stile
        'accent'              => '',
        'accent_on'           => '',
        'filter_color'        => '',
        'card_bg'             => '',
        'card_border'         => '',
        'card_radius'         => [ 'tl' => 16, 'tr' => 16, 'br' => 16, 'bl' => 16 ],
        'preview_ratio'       => '4:3',
        'name_font_family'    => '',
        'name_font_size'      => '20',
        'name_font_weight'    => '600',
        'name_text_transform' => 'none',
        'name_letter_spacing' => '0',
        'name_color'          => '',
        'meta_font_family'    => '',
        'meta_font_size'      => '12',
        'meta_font_weight'    => '600',
        'meta_text_transform' => 'uppercase',
        'meta_letter_spacing' => '1',
        'meta_color'          => '',
        'columns'             => 3,
        'gap'                 => 24,
        'filter_align'        => 'center',
    ];

    /** Icone dei comandi del visore (fisse: sono interfaccia, non contenuto). */
    private const ICONE = [
        'computer' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="1.5"/><path d="M8 20h8M12 16v4"/></svg>',
        'tablet'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="2.5" width="14" height="19" rx="2"/><path d="M11 18.5h2"/></svg>',
        'telefono' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="7" y="2.5" width="10" height="19" rx="2"/><path d="M11 18.5h2"/></svg>',
        'prec'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>',
        'succ'     => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>',
        'esterno'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 4h6v6M20 4l-9 9M19 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg>',
        'chiudi'   => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg>',
        'cerca'    => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.6-3.6"/></svg>',
        'freccia'  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>',
    ];

    public function get_controls() { return []; }

    /**
     * I temi con la demo accesa, dal più recente al più vecchio (l'ordine del catalogo). Categoria ed
     * effetto si traducono dal catalogo del plugin (gli stessi testi del selettore dei temi); il filtro
     * resta legato alla categoria originale.
     */
    private function temi() {
        if ( ! class_exists( 'Olobuild_Theme_Importer' ) ) {
            require_once OLOBUILD_PATH . 'includes/class-theme-importer.php';
        }
        $temi = [];
        // Le schede dei temi (menu «Temi», Olobuild_Schede_Temi): una riga sotto il nome e «Non mostrarlo nella Vetrina».
        $schede = class_exists( 'Olobuild_Schede_Temi' ) ? Olobuild_Schede_Temi::schede() : [];
        foreach ( Olobuild_Theme_Importer::get_themes() as $t ) {
            $id = (string) ( $t['id'] ?? '' );
            if ( ! empty( $schede[ $id ]['nascosto'] ) ) {
                continue;
            }
            // Solo i temi con una demo che si apre qui: un tema del catalogo remoto (es. un tema di OLObooking
            // su un sito senza OLObooking) avrebbe una scheda con la demo che porta a una pagina inesistente.
            if ( '' === $id || ! Olobuild_Demo_Temi::acceso( $id ) || '' === Olobuild_Demo_Temi::cartella( $id ) ) {
                continue;
            }
            $categoria = (string) ( $t['category'] ?? '' );
            $effetto   = (string) ( $t['zone'] ?? '' );
            // Il bollino «Colori del tema» del visore: primario e secondario del tema.
            $pal       = is_array( $t['pal'] ?? null ) ? array_values( $t['pal'] ) : [];
            $propri    = array_map( 'sanitize_hex_color', [ (string) ( $t['accent'] ?? '' ), (string) ( $pal[1] ?? '' ) ] );
            // Il plugin che il tema richiede (OLObooking per i temi delle strutture): filtro «Con …»
            // e riga «Requisiti» col suo bollino. Logo per superfici chiare: sta su una pastiglia bianca.
            $req       = is_array( $t['requires_plugin'] ?? null ) ? $t['requires_plugin'] : null;
            $req_nome  = $req ? (string) ( $req['label'] ?? ( $req['slug'] ?? '' ) ) : '';
            // Il testo della ricerca: nome, categoria ed effetto (originali e tradotti), riga sotto il nome,
            // parole chiave del tema, plugin richiesto. In minuscolo e senza accenti, come la ricerca.
            $parole    = array_merge( [ $id, (string) ( $t['name'] ?? '' ), (string) ( $schede[ $id ]['sottotitolo'] ?? '' ),
                $categoria, olobuild_t( $categoria ), $effetto, olobuild_t( $effetto ), $req_nome ],
                array_map( 'strval', is_array( $t['tags'] ?? null ) ? $t['tags'] : [] ) );
            $temi[]    = [
                'cerca'     => self::per_la_ricerca( implode( ' ', array_unique( array_filter( $parole ) ) ) ),
                'id'        => $id,
                'nome'      => (string) ( $t['name'] ?? $id ),
                'sottotitolo' => (string) ( $schede[ $id ]['sottotitolo'] ?? '' ),
                'categoria' => $categoria,
                'etichetta' => '' !== $categoria ? olobuild_t( $categoria ) : '',
                'effetto'   => '' !== $effetto ? olobuild_t( $effetto ) : '',
                'anteprima' => (string) ( $t['screenshot'] ?? '' ),
                'telefono'  => (string) ( $t['screenshot_mobile'] ?? '' ),
                'video'     => (string) ( $t['preview_video'] ?? '' ),
                'gesto'     => sanitize_key( (string) ( $t['filtri']['gesto'] ?? '' ) ),
                'carattere' => sanitize_key( (string) ( $t['filtri']['carattere'] ?? '' ) ),
                'famiglia'  => self::famiglia_colore( (string) ( $t['accent'] ?? '' ) ),
                'demo'      => Olobuild_Demo_Temi::indirizzo_tema( $id ),
                'colore'    => (string) sanitize_hex_color( (string) ( $t['accent'] ?? '' ) ),
                'scuro'     => empty( $t['light'] ),
                'propri'    => 2 === count( array_filter( $propri ) ) ? implode( ',', $propri ) : '',
                'req'       => '' !== $req_nome ? ( sanitize_key( (string) ( $req['slug'] ?? '' ) ) ?: sanitize_title( $req_nome ) ) : '',
                'req_nome'  => $req_nome,
                // L'edizione del plugin (OLObooking: il modulo del tema), scritta sotto il nome nel suo logo.
                'req_edizione' => $req ? (string) ( $req['edition'] ?? '' ) : '',
                'req_logo'  => $req ? (string) ( $req['logo'] ?? '' ) : '',
                'req_logo_scuro' => $req ? (string) ( $req['logo_light'] ?? '' ) : '',
                // Il pulsante del visore porta alla pagina del plugin richiesto: i prezzi di Olobuild non bastano.
                'req_url'   => $req ? esc_url_raw( (string) ( $req['purchase_url'] ?? '' ) ) : '',
                // OLObuild Free o Pro (1.4.1349): bollino sull'anteprima e filtro «Edizione»; '' per i temi dei plugin fratelli.
                'edizione'  => in_array( (string) ( $t['edizione'] ?? '' ), [ 'free', 'pro' ], true ) ? (string) $t['edizione'] : '',
            ];
        }
        // L'ordine è quello del catalogo: per data di creazione, dal più recente (Olobuild_Theme_Importer::get_themes).
        return $temi;
    }

    /** Un testo come lo confronta la ricerca: minuscolo, senza accenti, spazi semplici (il gemello JS è norma()). */
    /**
     * La famiglia di colore dell'accento del tema, per il filtro «Colore» (1.4.1218): rosso, arancio, giallo, verde,
     * azzurro, blu, viola, rosa, o neutro (grigi, nero, bianco).
     */
    private static function famiglia_colore( $hex ) {
        $hex = ltrim( (string) sanitize_hex_color( $hex ), '#' );
        if ( strlen( $hex ) !== 6 ) {
            return '';
        }
        $r = hexdec( substr( $hex, 0, 2 ) ) / 255;
        $g = hexdec( substr( $hex, 2, 2 ) ) / 255;
        $b = hexdec( substr( $hex, 4, 2 ) ) / 255;
        $max = max( $r, $g, $b );
        $min = min( $r, $g, $b );
        $l   = ( $max + $min ) / 2;
        $d   = $max - $min;
        if ( $d < 0.06 || $l < 0.1 || $l > 0.95 ) {
            return 'neutro';
        }
        $s = $d / ( 1 - abs( 2 * $l - 1 ) );
        if ( $s < 0.16 ) {
            return 'neutro';
        }
        if ( $max === $r ) {
            $h = fmod( ( $g - $b ) / $d, 6 );
        } elseif ( $max === $g ) {
            $h = ( $b - $r ) / $d + 2;
        } else {
            $h = ( $r - $g ) / $d + 4;
        }
        $h = fmod( $h * 60 + 360, 360 );
        foreach ( [ 14 => 'rosso', 40 => 'arancio', 66 => 'giallo', 165 => 'verde', 200 => 'azzurro', 252 => 'blu', 290 => 'viola', 345 => 'rosa' ] as $fino => $nome ) {
            if ( $h < $fino ) {
                return $nome;
            }
        }
        return 'rosso';
    }

    private static function per_la_ricerca( $testo ) {
        $testo = function_exists( 'remove_accents' ) ? remove_accents( $testo ) : $testo;
        $testo = function_exists( 'mb_strtolower' ) ? mb_strtolower( $testo, 'UTF-8' ) : strtolower( $testo );
        return trim( preg_replace( '/\s+/u', ' ', str_replace( [ '’', "'" ], ' ', $testo ) ) );
    }

    /** «4:3», «4/3» o «4-3» (i formati storici delle proporzioni) → «4/3» per aspect-ratio. */
    private function proporzione( $v ) {
        if ( preg_match( '/^(\d{1,2})\s*[:\/-]\s*(\d{1,2})$/', trim( (string) $v ), $m ) && (int) $m[1] > 0 && (int) $m[2] > 0 ) {
            return (int) $m[1] . '/' . (int) $m[2];
        }
        return '4/3';
    }

    /** Dichiarazioni CSS di un controllo tipografia (chiavi piatte con prefisso). */
    private function tipografia( $s, $p ) {
        $css = '';
        $ff  = $this->resolve_font_family( (string) ( $s[ $p . '_font_family' ] ?? '' ) );
        if ( '' !== $ff ) {
            $css .= 'font-family:' . $ff . ';';
        }
        $fs = intval( $s[ $p . '_font_size' ] ?? 0 );
        if ( $fs > 0 ) {
            $css .= 'font-size:' . max( 8, min( 72, $fs ) ) . 'px;';
        }
        $fw = $this->font_weight_css( $s[ $p . '_font_weight' ] ?? '' );
        if ( '' !== $fw ) {
            $css .= 'font-weight:' . $fw . ';';
        }
        $tt = (string) ( $s[ $p . '_text_transform' ] ?? '' );
        if ( in_array( $tt, [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ) {
            $css .= 'text-transform:' . $tt . ';';
        }
        $ls = (float) ( $s[ $p . '_letter_spacing' ] ?? 0 );
        if ( 0.0 !== $ls ) {
            $css .= 'letter-spacing:' . max( -5, min( 20, $ls ) ) . 'px;';
        }
        $col = $this->safe_color_css( $s[ $p . '_color' ] ?? '' );
        if ( '' !== $col ) {
            $css .= 'color:' . $col . ';';
        }
        return $css;
    }

    public function render( $settings, $style = [] ) {
        $s       = wp_parse_args( $settings, $this->defaults );
        $builder = ! empty( $s['_builder_mode'] );
        $temi    = $this->temi();
        if ( empty( $temi ) ) {
            return $builder ? '<p>' . esc_html( olobuild_t( 'Nessun tema con la demo accesa su questo sito.' ) ) . '</p>' : '';
        }
        $uid = 'ovt-' . $this->chiave_stabile( $settings );

        // categoria originale => [ etichetta tradotta, quanti temi ]
        $categorie = [];
        // plugin richiesto => [ nome, quanti temi ]: un filtro «Con {plugin}» che si somma alla categoria
        $requisiti = [];
        foreach ( $temi as $t ) {
            if ( '' !== $t['categoria'] ) {
                $categorie[ $t['categoria'] ] = [ $t['etichetta'], ( $categorie[ $t['categoria'] ][1] ?? 0 ) + 1 ];
            }
            if ( '' !== $t['req'] ) {
                $requisiti[ $t['req'] ] = [ $t['req_nome'], ( $requisiti[ $t['req'] ][1] ?? 0 ) + 1 ];
            }
        }

        $acc    = $this->safe_color_css( $s['accent'] ) ?: 'var(--olo-color-primary, #e1474f)';
        $on     = $this->safe_color_css( $s['accent_on'] ) ?: 'var(--olo-color-primary-contrast, #ffffff)';
        $card   = $this->safe_color_css( $s['card_bg'] ) ?: 'var(--olo-color-surface, #ffffff)';
        $bordo  = Olobuild_Tile_Utils::border_css( $s['card_border'] ?? null, [ 'width' => 1, 'color' => 'var(--olo-color-border, #e5e7eb)' ] );
        $raggio = $this->build_border_radius_css( $s['card_radius'] ?? null ) ?: 'var(--olo-border-radius-large)';
        $ratio  = $this->proporzione( $s['preview_ratio'] );
        $cols   = max( 1, min( 4, intval( $s['columns'] ) ) );
        $gap    = max( 0, min( 64, intval( $s['gap'] ) ) );
        $per    = max( 0, min( 500, intval( $s['per_pagina'] ?? 50 ) ) );
        $giust  = [ 'left' => 'flex-start', 'center' => 'center', 'right' => 'flex-end' ][ (string) $s['filter_align'] ] ?? 'center';
        // Filtri non attivi: testo e bordo (il bordo è il testo al 20%); vuoto = il colore del testo intorno.
        $filtri = $this->safe_color_css( $s['filter_color'] ?? '' );
        $cta    = trim( (string) $s['cta_url'] );
        $ico    = self::ICONE;
        $meta   = ( '' === $this->safe_color_css( $s['meta_color'] ) ? 'opacity:.65;' : '' ) . $this->tipografia( $s, 'meta' );
        $nome   = $this->tipografia( $s, 'name' );
        // «Requisiti» prende il colore della categoria (o del nome): sulle card scure il testo intorno è scuro.
        $col_req = $this->safe_color_css( $s['meta_color'] ?? '' ) ?: $this->safe_color_css( $s['name_color'] ?? '' );
        // «Guarda la demo» si mescola col colore del nome: è quello che regge sul fondo della scheda (chiara o scura).
        $col_az  = $this->safe_color_css( $s['name_color'] ?? '' ) ?: 'currentColor';
        // Bollini del visore: i colori del tema e le palette da provare (versione chiara e scura del bollino:
        // il visore mostra quella che il tema aperto riceverà).
        $palette = [];
        if ( ! $builder ) {
            foreach ( Olobuild_Demo_Temi::palette() as $pid => $p ) {
                $v = [];
                foreach ( [ 'chiaro' => 'c', 'scuro' => 's' ] as $versione => $sigla ) {
                    foreach ( [ 'primary' => 1, 'accent' => 2 ] as $ruolo => $n ) {
                        $hex = sanitize_hex_color( (string) ( $p[ $versione ][ $ruolo ] ?? '' ) );
                        if ( $hex ) {
                            $v[] = '--' . $sigla . $n . ':' . $hex;
                        }
                    }
                }
                $palette[ $pid ] = [ 'nome' => (string) $p['nome'], 'stile' => implode( ';', $v ) ];
            }
        }

        ob_start();
        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- CSS costruito solo da valori ripuliti qui sopra: colori dalla whitelist safe_color_css() con ripieghi var() fissi, bordo da Olobuild_Tile_Utils::border_css(), raggio da build_border_radius_css() (interi) o token, proporzione da proporzione() (interi), allineamento da mappa fissa, colonne e gap interi limitati, tipografia da tipografia() (whitelist e interi); $uid interno. Icone: SVG fissi della classe.
        ?>
        <style>
            .<?php echo $uid; ?>{--ovt-acc:<?php echo $acc; ?>;--ovt-on:<?php echo $on; ?>;--ovt-card:<?php echo $card; ?>;--ovt-r:<?php echo $raggio; ?>;}
            .<?php echo $uid; ?> .ovt-filtri{display:flex;flex-wrap:wrap;gap:var(--olo-space-sm);justify-content:<?php echo $giust; ?>;margin:0 0 var(--olo-space-lg);<?php echo '' !== $filtri ? 'color:' . $filtri . ';' : ''; ?>}
            .<?php echo $uid; ?> .ovt-filtro{font:inherit;font-size:14px;font-weight:600;line-height:1.2;display:inline-flex;align-items:center;gap:var(--olo-space-xs);padding:var(--olo-space-sm) var(--olo-space-md);border-radius:var(--olo-btn-border-radius);border:1px solid color-mix(in srgb,currentColor 20%,transparent);background:transparent;color:inherit;cursor:pointer;transition:background-color .2s ease,border-color .2s ease,color .2s ease;}
            .<?php echo $uid; ?> .ovt-filtro:hover{border-color:var(--ovt-acc);}
            .<?php echo $uid; ?> .ovt-filtro .ovt-n{font-size:12px;font-weight:500;opacity:.6;}
            .<?php echo $uid; ?> .ovt-filtro.is-on{background:var(--ovt-acc);border-color:var(--ovt-acc);color:var(--ovt-on);}
            .<?php echo $uid; ?> .ovt-filtro.is-on .ovt-n{opacity:1;}
            .<?php echo $uid; ?> .ovt-cerca{display:flex;justify-content:<?php echo $giust; ?>;margin:0 0 var(--olo-space-md);<?php echo '' !== $filtri ? 'color:' . $filtri . ';' : ''; ?>}
            .<?php echo $uid; ?> .ovt-cerca-box{display:flex;align-items:center;gap:var(--olo-space-sm);width:min(100%,480px);height:50px;padding:0 var(--olo-space-xs) 0 var(--olo-space-md);border-radius:var(--olo-btn-border-radius);border:1px solid color-mix(in srgb,currentColor 24%,transparent);background:color-mix(in srgb,currentColor 5%,transparent);color:inherit;cursor:text;transition:border-color .2s ease,background-color .2s ease;}
            .<?php echo $uid; ?> .ovt-cerca-box:hover{border-color:color-mix(in srgb,currentColor 45%,transparent);}
            .<?php echo $uid; ?> .ovt-cerca-box:focus-within{border-color:var(--ovt-acc);background:color-mix(in srgb,currentColor 8%,transparent);outline:2px solid var(--ovt-acc);outline-offset:3px;}
            .<?php echo $uid; ?> .ovt-cerca-box svg{flex:none;width:20px;height:20px;opacity:.7;}
            .<?php echo $uid; ?> .ovt-cerca-in{flex:1;min-width:0;height:100%;margin:0;padding:0;border:0;background:transparent;color:inherit;font:inherit;font-size:16px;outline:none;box-shadow:none;-webkit-appearance:none;appearance:none;}
            .<?php echo $uid; ?> .ovt-cerca-in::placeholder{color:currentColor;opacity:.62;}
            /* l'anello del focus lo porta tutta la casella (:focus-within): via quello generico dei campi del sito */
            .<?php echo $uid; ?> .ovt-cerca-box .ovt-cerca-in:focus,.<?php echo $uid; ?> .ovt-cerca-box .ovt-cerca-in:focus-visible{border:0;box-shadow:none;outline:none;}
            .<?php echo $uid; ?> .ovt-cerca-in::-webkit-search-cancel-button,.<?php echo $uid; ?> .ovt-cerca-in::-webkit-search-decoration{-webkit-appearance:none;}
            .<?php echo $uid; ?> .ovt-cerca-x{flex:none;display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;padding:0;border:0;border-radius:var(--olo-btn-border-radius);background:transparent;color:inherit;cursor:pointer;}
            .<?php echo $uid; ?> .ovt-cerca-x:hover{background:color-mix(in srgb,currentColor 12%,transparent);}
            .<?php echo $uid; ?> .ovt-cerca-x:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:1px;}
            .<?php echo $uid; ?> .ovt-cerca-x[hidden]{display:none;}
            .<?php echo $uid; ?> .ovt-cerca-x svg{width:18px;height:18px;opacity:1;}
            .<?php echo $uid; ?> .ovt-vuoto{display:flex;flex-direction:column;align-items:center;gap:var(--olo-space-sm);padding:var(--olo-space-xl) var(--olo-space-md);text-align:center;font-size:16px;<?php echo '' !== $filtri ? 'color:' . $filtri . ';' : ''; ?>}
            .<?php echo $uid; ?> .ovt-vuoto[hidden]{display:none;}
            .<?php echo $uid; ?> .ovt-vuoto p{margin:0;}
            .<?php echo $uid; ?> .ovt-sep{flex:none;align-self:center;width:1px;height:22px;margin:0 var(--olo-space-xs);background:color-mix(in srgb,currentColor 20%,transparent);}
            .<?php echo $uid; ?> .ovt-griglia{list-style:none;margin:0;padding:0;display:grid;grid-template-columns:repeat(<?php echo $cols; ?>,minmax(0,1fr));gap:<?php echo $gap; ?>px;}
            .<?php echo $uid; ?> .ovt-voce{margin:0;padding:0;}
            .<?php echo $uid; ?> .ovt-voce[hidden],.<?php echo $uid; ?> .ovt-voce.ovt-fuori{display:none;}
            /* Le pagine (1.4.1518): numeri sotto la griglia, coi pulsanti dei filtri */
            .<?php echo $uid; ?> .ovt-pagine{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:var(--olo-space-xs);margin:var(--olo-space-xl) 0 0;<?php echo '' !== $filtri ? 'color:' . $filtri . ';' : ''; ?>}
            .<?php echo $uid; ?> .ovt-pagine[hidden]{display:none;}
            .<?php echo $uid; ?> .ovt-pagine .ovt-filtro{min-width:44px;min-height:44px;justify-content:center;padding:var(--olo-space-xs) var(--olo-space-sm);}
            .<?php echo $uid; ?> .ovt-pagine .ovt-filtro[disabled]{opacity:.35;cursor:default;border-color:color-mix(in srgb,currentColor 20%,transparent);}
            .<?php echo $uid; ?> .ovt-pagine .ovt-filtro svg{width:18px;height:18px;}
            .<?php echo $uid; ?> .ovt-pagine .ovt-salto{min-width:24px;text-align:center;opacity:.6;}
            .<?php echo $uid; ?> .ovt-numeri{display:contents;}
            .<?php echo $uid; ?> .ovt-card{display:flex;flex-direction:column;height:100%;text-decoration:none;color:inherit;background:var(--ovt-card);<?php echo $bordo; ?>border-radius:var(--ovt-r);overflow:hidden;transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease;}
            .<?php echo $uid; ?> .ovt-card:hover{transform:translateY(-4px);box-shadow:var(--olo-shadow-large);border-color:var(--ovt-acc);}
            .<?php echo $uid; ?> .ovt-card:focus-visible,.<?php echo $uid; ?> .ovt-filtro:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:3px;}
            .<?php echo $uid; ?> .ovt-anteprima{position:relative;display:block;aspect-ratio:<?php echo $ratio; ?>;overflow:hidden;background:color-mix(in srgb,currentColor 6%,transparent);}
            .<?php echo $uid; ?> .ovt-anteprima img{display:block;width:100%;height:100%;object-fit:cover;object-position:top center;transition:object-position .6s ease;}
            .<?php echo $uid; ?> .ovt-card:hover .ovt-anteprima:not(.con-video) img,.<?php echo $uid; ?> .ovt-card:focus-visible .ovt-anteprima:not(.con-video) img,.<?php echo $uid; ?> .ovt-card:hover .ovt-anteprima.ovt-finito img,.<?php echo $uid; ?> .ovt-card:focus-visible .ovt-anteprima.ovt-finito img{object-position:bottom center;transition:object-position 9s linear;}
            /* L'anteprima in movimento: al passaggio parte l'apertura ripresa col suo gesto; finita, si vede scorrere la pagina */
            .<?php echo $uid; ?> .ovt-video{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;object-position:top center;opacity:0;transition:opacity .35s ease;pointer-events:none;}
            .<?php echo $uid; ?> .ovt-anteprima.ovt-gioca .ovt-video.pronto{opacity:1;}
            .<?php echo $uid; ?> .ovt-effetto{position:absolute;left:var(--olo-space-sm);bottom:var(--olo-space-sm);max-width:calc(100% - 2 * var(--olo-space-sm));display:inline-flex;align-items:center;gap:var(--olo-space-xs);padding:var(--olo-space-xs) var(--olo-space-sm);border-radius:var(--olo-btn-border-radius);font-size:12px;font-weight:600;line-height:1.3;background:color-mix(in srgb,var(--olo-color-dark) 74%,transparent);color:var(--olo-color-light);-webkit-backdrop-filter:blur(6px);backdrop-filter:blur(6px);}
            .<?php echo $uid; ?> .ovt-effetto i{flex:none;width:7px;height:7px;border-radius:50%;background:var(--ovt-tema, var(--ovt-acc));}
            /* L'edizione (1.4.1349): Free chiaro, Pro nel primario, in alto a destra dell'anteprima. */
            .<?php echo $uid; ?> .ovt-edizione{position:absolute;right:var(--olo-space-sm);top:var(--olo-space-sm);z-index:2;padding:var(--olo-space-xs) var(--olo-space-sm);border-radius:var(--olo-btn-border-radius);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;line-height:1.3;}
            .<?php echo $uid; ?> .ovt-edizione.is-free{background:var(--olo-color-light);color:var(--olo-color-dark);box-shadow:0 0 0 1px color-mix(in srgb,var(--olo-color-dark) 16%,transparent);}
            .<?php echo $uid; ?> .ovt-edizione.is-pro{background:var(--olo-color-primary);color:var(--olo-color-primary-contrast, var(--olo-color-light));}
            .<?php echo $uid; ?> .ovt-tel{position:absolute;right:var(--olo-space-sm);bottom:var(--olo-space-sm);width:24%;aspect-ratio:390/844;overflow:hidden;border:3px solid var(--olo-color-dark);border-radius:13%/6%;background:var(--olo-color-light);box-shadow:0 0 0 1px color-mix(in srgb,var(--olo-color-light) 35%,transparent),0 10px 26px color-mix(in srgb,var(--olo-color-dark) 38%,transparent);}
            .<?php echo $uid; ?> .ovt-anteprima.con-tel .ovt-effetto{max-width:calc(76% - 3 * var(--olo-space-sm));}
            .<?php echo $uid; ?> .ovt-corpo{flex:1;display:flex;flex-direction:column;gap:var(--olo-space-xs);padding:var(--olo-space-md);}
            .<?php echo $uid; ?> .ovt-cat{<?php echo $meta; ?>}
            .<?php echo $uid; ?> .ovt-nome{line-height:1.2;font-family:var(--olo-font-family-heading, inherit);<?php echo $nome; ?>}
            .<?php echo $uid; ?> .ovt-sotto{display:block;margin-top:var(--olo-space-xs);font-size:.875em;line-height:1.4;opacity:.75;}
            .<?php echo $uid; ?> .ovt-req{display:flex;flex-wrap:wrap;align-items:center;gap:var(--olo-space-xs) var(--olo-space-sm);margin-top:var(--olo-space-xs);}
            .<?php echo $uid; ?> .ovt-req-lab{font-size:10px;font-weight:700;line-height:1.2;letter-spacing:.1em;text-transform:uppercase;<?php echo '' !== $col_req ? 'color:' . $col_req . ';opacity:.8;' : 'opacity:.6;'; ?>}
            .<?php echo $uid; ?> .ovt-bollino{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:7px;background:#fff;color:#1f2937;box-shadow:0 0 0 1px rgba(17,24,39,.1);font-size:12px;font-weight:700;line-height:1;}
            .<?php echo $uid; ?> .ovt-bollino.is-scuro{background:#111827;color:#f9fafb;box-shadow:0 0 0 1px rgba(255,255,255,.14);}
            .<?php echo $uid; ?> .ovt-bollino img{display:block;height:14px;width:auto;max-width:110px;}
            .<?php echo $uid; ?> .ovt-bollino.is-edizione{gap:8px;padding:6px 10px;}
            .<?php echo $uid; ?> .ovt-bollino.is-edizione img{height:30px;max-width:150px;}
            /* «Guarda la demo»: l'accento tirato verso il colore del nome (o del testo della scheda), leggibile sulle card
               chiare e scure (l'accento pieno è fatto per fare da fondo col suo testo sopra: come testo sul fondo scuro restava a 3,7) */
            .<?php echo $uid; ?> .ovt-azione{margin-top:auto;padding-top:var(--olo-space-sm);display:inline-flex;align-items:center;gap:var(--olo-space-xs);font-size:14px;font-weight:600;color:color-mix(in srgb,var(--ovt-acc) 65%,<?php echo $col_az; ?>);}
            .<?php echo $uid; ?> .ovt-azione svg{width:16px;height:16px;transition:transform .2s ease;}
            .<?php echo $uid; ?> .ovt-card:hover .ovt-azione svg{transform:translateX(3px);}
            @media (max-width:959px){.<?php echo $uid; ?> .ovt-griglia{grid-template-columns:repeat(<?php echo min( 2, $cols ); ?>,minmax(0,1fr));}}
            @media (max-width:639px){.<?php echo $uid; ?> .ovt-griglia{grid-template-columns:minmax(0,1fr);}
                .<?php echo $uid; ?> .ovt-filtri{flex-wrap:nowrap;justify-content:flex-start;overflow-x:auto;scroll-snap-type:x proximity;margin-left:calc(-1 * var(--olo-space-md));margin-right:calc(-1 * var(--olo-space-md));padding:0 var(--olo-space-md) var(--olo-space-xs);scrollbar-width:none;}
                .<?php echo $uid; ?> .ovt-filtri::-webkit-scrollbar{display:none;}
                .<?php echo $uid; ?> .ovt-filtro{flex:none;scroll-snap-align:start;}}
            <?php echo $this->css_per_dispositivo( $s, 'columns', '.' . $uid . ' .ovt-griglia', $this->decl_colonne( 4 ) ); ?>
            .<?php echo $uid; ?> .ovt-visore{position:fixed;inset:0;width:100%;height:100%;max-width:none;max-height:none;margin:0;padding:0;border:0;display:none;flex-direction:column;overflow:hidden;background:var(--olo-color-dark);color:var(--olo-color-light);font-family:var(--olo-font-family, inherit);}
            .<?php echo $uid; ?> .ovt-visore[open]{display:flex;}
            .<?php echo $uid; ?> .ovt-visore::backdrop{background:transparent;}
            .<?php echo $uid; ?> .ovt-barra{flex:none;display:flex;align-items:center;gap:var(--olo-space-sm);min-height:58px;padding:var(--olo-space-sm) var(--olo-space-md);border-bottom:1px solid color-mix(in srgb,currentColor 14%,transparent);}
            .<?php echo $uid; ?> .ovt-titolo{flex:1;min-width:0;display:flex;flex-direction:column;line-height:1.25;}
            .<?php echo $uid; ?> .ovt-titolo strong{font-size:16px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
            .<?php echo $uid; ?> .ovt-titolo span{font-size:12px;opacity:.65;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
            .<?php echo $uid; ?> .ovt-gruppo{display:flex;align-items:center;gap:var(--olo-space-xs);}
            .<?php echo $uid; ?> .ovt-dispositivi{padding:var(--olo-space-xs);border-radius:var(--olo-border-radius-large);background:color-mix(in srgb,currentColor 9%,transparent);}
            .<?php echo $uid; ?> .ovt-btn{font:inherit;display:inline-flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:0;border-radius:var(--olo-border-radius);background:transparent;color:inherit;cursor:pointer;text-decoration:none;transition:background-color .15s ease,color .15s ease;}
            .<?php echo $uid; ?> .ovt-btn svg{width:20px;height:20px;}
            .<?php echo $uid; ?> .ovt-btn:hover{background:color-mix(in srgb,currentColor 12%,transparent);}
            .<?php echo $uid; ?> .ovt-btn[aria-pressed="true"]{background:var(--ovt-acc);color:var(--ovt-on);}
            .<?php echo $uid; ?> .ovt-btn:focus-visible,.<?php echo $uid; ?> .ovt-cta:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:2px;}
            .<?php echo $uid; ?> .ovt-barra.con-palette .ovt-titolo{flex:0 1 auto;}
            .<?php echo $uid; ?> .ovt-palette{flex:1 1 auto;justify-content:center;gap:2px;min-width:0;}
            .<?php echo $uid; ?> .ovt-pal{display:inline-grid;place-items:center;width:34px;height:34px;padding:0;border:0;border-radius:50%;background:transparent;color:inherit;cursor:pointer;--p1:var(--c1,var(--ovt-tema,currentColor));--p2:var(--c2,currentColor);}
            .<?php echo $uid; ?> .ovt-palette.is-scuro .ovt-pal{--p1:var(--s1,var(--c1,currentColor));--p2:var(--s2,var(--c2,currentColor));}            .<?php echo $uid; ?> .ovt-pal i{display:block;width:24px;height:24px;border-radius:50%;background:linear-gradient(135deg,var(--p1) calc(50% - .5px),var(--p2) calc(50% + .5px));box-shadow:0 0 0 1px color-mix(in srgb,currentColor 30%,transparent);transition:transform .15s ease,box-shadow .15s ease;}
            .<?php echo $uid; ?> .ovt-pal:hover i{transform:scale(1.12);}
            .<?php echo $uid; ?> .ovt-pal[aria-pressed="true"] i{box-shadow:0 0 0 2px var(--olo-color-dark),0 0 0 4px var(--ovt-acc);}
            .<?php echo $uid; ?> .ovt-pal:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:1px;}
            @media (max-width:1199px){.<?php echo $uid; ?> .ovt-barra.con-palette{flex-wrap:wrap;row-gap:var(--olo-space-xs);}
                .<?php echo $uid; ?> .ovt-barra.con-palette .ovt-titolo{flex:1 1 0;}
                .<?php echo $uid; ?> .ovt-palette{order:9;flex:0 0 100%;}}
            .<?php echo $uid; ?> .ovt-cta{display:inline-flex;align-items:center;height:40px;padding:0 var(--olo-space-md);border-radius:var(--olo-btn-border-radius);background:var(--ovt-acc);color:var(--ovt-on);font-size:14px;font-weight:700;text-decoration:none;white-space:nowrap;}
            .<?php echo $uid; ?> .ovt-palco{flex:1;min-height:0;display:flex;justify-content:center;align-items:stretch;overflow:hidden;}
            .<?php echo $uid; ?> .ovt-schermo{position:relative;width:100%;height:100%;transition:width .35s ease,margin .35s ease,border-radius .35s ease;}
            .<?php echo $uid; ?> .ovt-schermo[data-vista="tablet"],.<?php echo $uid; ?> .ovt-schermo[data-vista="telefono"]{width:834px;max-width:calc(100% - 2 * var(--olo-space-md));height:calc(100% - 2 * var(--olo-space-md));margin:var(--olo-space-md) 0;border-radius:var(--olo-space-md);overflow:hidden;box-shadow:0 0 0 10px color-mix(in srgb,currentColor 10%,transparent),var(--olo-shadow-large);}
            .<?php echo $uid; ?> .ovt-schermo[data-vista="telefono"]{width:390px;border-radius:var(--olo-space-lg);}
            .<?php echo $uid; ?> .ovt-schermo iframe{display:block;width:100%;height:100%;border:0;background:var(--olo-color-light);}
            .<?php echo $uid; ?> .ovt-attesa{position:absolute;inset:0;display:none;align-items:center;justify-content:center;flex-direction:column;gap:var(--olo-space-sm);font-size:14px;background:var(--olo-color-dark);}
            .<?php echo $uid; ?> .ovt-schermo.is-attesa .ovt-attesa{display:flex;}
            .<?php echo $uid; ?> .ovt-ruota{width:34px;height:34px;border-radius:50%;border:3px solid color-mix(in srgb,currentColor 20%,transparent);border-top-color:var(--ovt-acc);animation:<?php echo $uid; ?>-ruota .8s linear infinite;}
            @keyframes <?php echo $uid; ?>-ruota{to{transform:rotate(360deg);}}
            @media (max-width:639px){.<?php echo $uid; ?> .ovt-dispositivi,.<?php echo $uid; ?> .ovt-cta{display:none;}
                .<?php echo $uid; ?> .ovt-schermo[data-vista]{width:100%;max-width:none;height:100%;margin:0;border-radius:0;box-shadow:none;}
                .<?php echo $uid; ?> .ovt-barra{gap:var(--olo-space-xs);padding:var(--olo-space-xs) var(--olo-space-sm);}}
            html.ovt-aperto,html.ovt-aperto body{overflow:hidden;}
            .<?php echo $uid; ?> .ovt-affina{display:flex;flex-wrap:wrap;gap:var(--olo-space-sm) var(--olo-space-md);align-items:center;justify-content:<?php echo $giust; ?>;margin:0 0 var(--olo-space-md);<?php echo '' !== $filtri ? 'color:' . $filtri . ';' : ''; // il colore dei filtri e della ricerca: su un fondo scuro la barra si legge come loro ?>}
            .<?php echo $uid; ?> .ovt-affina-sel option{color:#1f2937;background:#fff;}
            .<?php echo $uid; ?> .ovt-affina-voce{display:inline-flex;align-items:center;gap:var(--olo-space-sm);margin:0;}
            .<?php echo $uid; ?> .ovt-affina-nome{font-size:12px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;opacity:.7;}
            .<?php echo $uid; ?> .ovt-affina-sel{appearance:none;-webkit-appearance:none;font:inherit;font-size:14px;color:inherit;background:transparent url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%23888' stroke-width='2.5'%3E%3Cpath d='m6 9 6 6 6-6'/%3E%3C/svg%3E") no-repeat right 10px center;border:1px solid color-mix(in srgb,currentColor 22%,transparent);border-radius:100vmax;padding:var(--olo-space-sm) calc(var(--olo-space-sm) * 4) var(--olo-space-sm) calc(var(--olo-space-sm) * 1.75);cursor:pointer;max-width:100%;}
            .<?php echo $uid; ?> .ovt-affina-sel.is-on{border-color:var(--ovt-acc);box-shadow:0 0 0 1px var(--ovt-acc) inset;}
            .<?php echo $uid; ?> .ovt-affina-sel:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:2px;}
            .<?php echo $uid; ?> .ovt-affina-sel option{color:#111;background:#fff;}
            /* Edizione: due interruttori (1.4.1411). La scritta è il bollino delle card: Free chiaro, Pro nel primario. */
            .<?php echo $uid; ?> .ovt-switch{font:inherit;font-size:14px;font-weight:600;line-height:1.2;display:inline-flex;align-items:center;gap:var(--olo-space-sm);padding:var(--olo-space-xs) var(--olo-space-sm) var(--olo-space-xs) var(--olo-space-xs);color:inherit;background:transparent;border:1px solid color-mix(in srgb,currentColor 22%,transparent);border-radius:100vmax;cursor:pointer;transition:border-color .2s ease;}
            .<?php echo $uid; ?> .ovt-switch:hover,.<?php echo $uid; ?> .ovt-switch[aria-checked="true"]{border-color:var(--ovt-acc);}
            .<?php echo $uid; ?> .ovt-switch .ovt-n{font-size:12px;font-weight:500;opacity:.6;}
            .<?php echo $uid; ?> .ovt-switch-traccia{position:relative;flex:none;width:32px;height:20px;border-radius:100vmax;background:color-mix(in srgb,currentColor 22%,transparent);transition:background-color .2s ease;}
            .<?php echo $uid; ?> .ovt-switch-traccia::after{content:"";position:absolute;top:3px;left:3px;width:14px;height:14px;border-radius:50%;background:var(--olo-color-light);box-shadow:0 1px 2px color-mix(in srgb,var(--olo-color-dark) 35%,transparent);transition:transform .2s ease;}
            .<?php echo $uid; ?> .ovt-switch[aria-checked="true"] .ovt-switch-traccia{background:var(--ovt-acc);}
            .<?php echo $uid; ?> .ovt-switch[aria-checked="true"] .ovt-switch-traccia::after{transform:translateX(12px);}
            .<?php echo $uid; ?> .ovt-switch-ed{padding:calc(var(--olo-space-xs) / 2) var(--olo-space-sm);border-radius:var(--olo-btn-border-radius);font-size:11px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;line-height:1.3;}
            .<?php echo $uid; ?> .ovt-switch.is-free .ovt-switch-ed{background:var(--olo-color-light);color:var(--olo-color-dark);box-shadow:0 0 0 1px color-mix(in srgb,var(--olo-color-dark) 16%,transparent);}
            .<?php echo $uid; ?> .ovt-switch.is-pro .ovt-switch-ed{background:var(--olo-color-primary);color:var(--olo-color-primary-contrast, var(--olo-color-light));}
            /* Colore: pallini da premere, nella tinta media dei temi di quella famiglia; il premuto ha l'anello. */
            .<?php echo $uid; ?> .ovt-pallini{display:inline-flex;flex-wrap:wrap;align-items:center;gap:var(--olo-space-sm);}
            .<?php echo $uid; ?> .ovt-pallino{width:24px;height:24px;padding:0;border:0;border-radius:50%;background:var(--ovt-p);box-shadow:inset 0 0 0 1px color-mix(in srgb,var(--olo-color-dark) 18%,transparent);cursor:pointer;transition:transform .15s ease,box-shadow .15s ease;}
            .<?php echo $uid; ?> .ovt-pallino:hover{transform:scale(1.12);}
            .<?php echo $uid; ?> .ovt-pallino[aria-pressed="true"]{box-shadow:0 0 0 2px var(--olo-color-light),0 0 0 4px currentColor;}
            .<?php echo $uid; ?> .ovt-switch:focus-visible,.<?php echo $uid; ?> .ovt-pallino:focus-visible{outline:2px solid var(--ovt-acc);outline-offset:3px;}
            @media (prefers-reduced-motion:reduce){.<?php echo $uid; ?> .ovt-pallino,.<?php echo $uid; ?> .ovt-switch-traccia,.<?php echo $uid; ?> .ovt-switch-traccia::after{transition:none;}}
            @media (prefers-reduced-motion:reduce){.<?php echo $uid; ?> .ovt-card,.<?php echo $uid; ?> .ovt-anteprima img,.<?php echo $uid; ?> .ovt-schermo,.<?php echo $uid; ?> .ovt-pal i{transition:none;}
                .<?php echo $uid; ?> .ovt-card:hover .ovt-anteprima img{object-position:top center;}}
        </style>
        <div class="olo-themeshowcase <?php echo esc_attr( $uid ); ?>" data-ovt="<?php echo esc_attr( $uid ); ?>" data-per-pagina="<?php echo (int) $per; ?>">
            <?php if ( ! empty( $s['search_bar'] ) ) :
                $segnaposto = trim( (string) $s['search_placeholder'] );
                // il testo predefinito (non salvato nel template) si traduce come gli altri testi della tile
                if ( $segnaposto === $this->defaults['search_placeholder'] ) {
                    $segnaposto = olobuild_t( $segnaposto );
                }
                ?>
            <div class="ovt-cerca" role="search" data-olo-interactive>
                <label class="ovt-cerca-box">
                    <?php echo $ico['cerca']; ?>
                    <input type="search" class="ovt-cerca-in" autocomplete="off" spellcheck="false" enterkeyhint="search" aria-label="<?php echo esc_attr( olobuild_t( 'Cerca un tema' ) ); ?>" placeholder="<?php echo esc_attr( '' !== $segnaposto ? $segnaposto : olobuild_t( 'Cerca un tema' ) ); ?>" />
                    <button type="button" class="ovt-cerca-x" hidden aria-label="<?php echo esc_attr( olobuild_t( 'Azzera la ricerca' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Azzera la ricerca' ) ); ?>"><?php echo $ico['chiudi']; ?></button>
                </label>
            </div>
            <?php endif; ?>
            <?php
            // Una sola barra compatta (1.4.1411, utente: «sistemi in modo più compatto i filtri? evidenzia free e pro con due
            // tasti switch, il colore come pallini colorati da premere, le tipologie in un menu a discesa, tranne la
            // categoria extra OLObooking e WooCommerce»): Tipologia (tendina) · Edizione (due interruttori) · Effetto, Fondo,
            // Carattere (tendine) · Colore (pallini) · «Con WooCommerce», «Con OLObooking» (pulsanti).
            $con_affina = ! empty( $s['refine_bar'] );
            $con_filtri = ! empty( $s['filter_bar'] ) && ( count( $categorie ) > 1 || ! empty( $requisiti ) );
            if ( $con_affina || $con_filtri ) :
                // «Affina» (1.4.1218): gesto, fondo, carattere e colore, come i filtri delle gallerie di siti (Land-book).
                $assi = [
                    'edizione'  => [ olobuild_t( 'Edizione' ), olobuild_t( 'Free e Pro' ), [ 'free' => 'OLObuild Free', 'pro' => 'OLObuild Pro' ] ],
                    'gesto'     => [ olobuild_t( 'Effetto' ), olobuild_t( 'Tutti gli effetti' ), [ 'scorri' => olobuild_t( 'Si muove scorrendo' ), 'mouse' => olobuild_t( 'Segue il mouse' ), 'clic' => olobuild_t( 'Cambia al clic' ), 'fermo' => olobuild_t( 'Si muove da solo' ) ] ],
                    'fondo'     => [ olobuild_t( 'Fondo' ), olobuild_t( 'Chiaro e scuro' ), [ 'scuro' => olobuild_t( 'Scuro' ), 'chiaro' => olobuild_t( 'Chiaro' ) ] ],
                    'carattere' => [ olobuild_t( 'Carattere' ), olobuild_t( 'Tutti i caratteri' ), [ 'grazie' => olobuild_t( 'Con le grazie' ), 'senza' => olobuild_t( 'Senza grazie' ), 'decorativo' => olobuild_t( 'Decorativo' ) ] ],
                    'colore'    => [ olobuild_t( 'Colore' ), olobuild_t( 'Tutti i colori' ), [ 'rosso' => olobuild_t( 'Rosso' ), 'arancio' => olobuild_t( 'Arancio' ), 'giallo' => olobuild_t( 'Giallo' ), 'verde' => olobuild_t( 'Verde' ), 'azzurro' => olobuild_t( 'Azzurro' ), 'blu' => olobuild_t( 'Blu' ), 'viola' => olobuild_t( 'Viola' ), 'rosa' => olobuild_t( 'Rosa' ), 'neutro' => olobuild_t( 'Neutro' ) ] ],
                ];
                $chiave_tema = [ 'edizione' => 'edizione', 'gesto' => 'gesto', 'fondo' => null, 'carattere' => 'carattere', 'colore' => 'famiglia' ];
                // La tinta di ogni pallino: la media degli accenti dei temi di quella famiglia (i colori veri dei temi).
                $tinte = [];
                foreach ( $temi as $t ) {
                    if ( '' !== $t['famiglia'] && '' !== $t['colore'] ) {
                        $rgb = sscanf( strlen( $t['colore'] ) === 4 ? '#' . $t['colore'][1] . $t['colore'][1] . $t['colore'][2] . $t['colore'][2] . $t['colore'][3] . $t['colore'][3] : $t['colore'], '#%02x%02x%02x' );
                        $tinte[ $t['famiglia'] ][] = $rgb;
                    }
                }
                $tinta = function ( $famiglia ) use ( $tinte ) {
                    if ( empty( $tinte[ $famiglia ] ) ) {
                        return '';
                    }
                    $n = count( $tinte[ $famiglia ] );
                    $m = [ 0, 0, 0 ];
                    foreach ( $tinte[ $famiglia ] as $c ) {
                        for ( $k = 0; $k < 3; $k++ ) {
                            $m[ $k ] += (int) $c[ $k ];
                        }
                    }
                    return sprintf( '#%02x%02x%02x', (int) round( $m[0] / $n ), (int) round( $m[1] / $n ), (int) round( $m[2] / $n ) );
                };
                ?>
            <div class="ovt-affina" role="group" aria-label="<?php echo esc_attr( olobuild_t( 'Affina la ricerca' ) ); ?>" data-olo-interactive>
                <?php if ( $con_filtri && count( $categorie ) > 1 ) : ?>
                <label class="ovt-affina-voce"><span class="ovt-affina-nome"><?php echo esc_html( olobuild_t( 'Tipo di sito' ) ); ?></span>
                    <select class="ovt-affina-sel ovt-cat-sel">
                        <option value="" data-nome="<?php echo esc_attr( (string) $s['filter_all_label'] ); ?>"><?php echo esc_html( (string) $s['filter_all_label'] . ' (' . count( $temi ) . ')' ); ?></option>
                        <?php foreach ( $categorie as $nome_cat => $cat ) : ?>
                        <option value="<?php echo esc_attr( $nome_cat ); ?>" data-nome="<?php echo esc_attr( $cat[0] ); ?>"><?php echo esc_html( $cat[0] . ' (' . (int) $cat[1] . ')' ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <?php endif; ?>
                <?php if ( $con_affina ) : foreach ( $assi as $asse => $a ) :
                    $ci = [];
                    foreach ( $temi as $t ) {
                        $val = null === $chiave_tema[ $asse ] ? ( $t['scuro'] ? 'scuro' : 'chiaro' ) : $t[ $chiave_tema[ $asse ] ];
                        if ( '' !== $val ) {
                            $ci[ $val ] = ( $ci[ $val ] ?? 0 ) + 1;
                        }
                    }
                    if ( count( $ci ) < 2 ) {
                        continue;
                    }
                    if ( 'edizione' === $asse ) : ?>
                <div class="ovt-affina-voce" role="group" aria-label="<?php echo esc_attr( $a[0] ); ?>"><span class="ovt-affina-nome" aria-hidden="true"><?php echo esc_html( $a[0] ); ?></span>
                    <?php foreach ( [ 'free' => 'Free', 'pro' => 'Pro' ] as $v => $nome_ed ) : if ( empty( $ci[ $v ] ) ) { continue; } ?>
                    <button type="button" class="ovt-switch is-<?php echo esc_attr( $v ); ?>" role="switch" aria-checked="false" data-edizione="<?php echo esc_attr( $v ); ?>" title="<?php echo esc_attr( $a[2][ $v ] . ' (' . $ci[ $v ] . ')' ); ?>"><span class="ovt-switch-traccia" aria-hidden="true"></span><span class="ovt-switch-ed"><?php echo esc_html( $nome_ed ); ?></span><span class="ovt-n"><?php echo (int) $ci[ $v ]; ?></span></button>
                    <?php endforeach; ?>
                </div>
                    <?php elseif ( 'colore' === $asse ) : ?>
                <div class="ovt-affina-voce" role="group" aria-label="<?php echo esc_attr( $a[0] ); ?>"><span class="ovt-affina-nome" aria-hidden="true"><?php echo esc_html( $a[0] ); ?></span>
                    <span class="ovt-pallini">
                    <?php foreach ( $a[2] as $v => $etichetta ) : if ( empty( $ci[ $v ] ) || '' === $tinta( $v ) ) { continue; } ?>
                        <button type="button" class="ovt-pallino" aria-pressed="false" data-colore="<?php echo esc_attr( $v ); ?>" style="--ovt-p:<?php echo esc_attr( $tinta( $v ) ); ?>" aria-label="<?php echo esc_attr( $etichetta . ' (' . $ci[ $v ] . ')' ); ?>" title="<?php echo esc_attr( $etichetta . ' (' . $ci[ $v ] . ')' ); ?>"></button>
                    <?php endforeach; ?>
                    </span>
                </div>
                    <?php else : ?>
                <label class="ovt-affina-voce"><span class="ovt-affina-nome"><?php echo esc_html( $a[0] ); ?></span>
                    <select class="ovt-affina-sel" data-asse="<?php echo esc_attr( $asse ); ?>">
                        <option value=""><?php echo esc_html( $a[1] ); ?></option>
                        <?php foreach ( $a[2] as $v => $etichetta ) : if ( empty( $ci[ $v ] ) ) { continue; } ?>
                        <option value="<?php echo esc_attr( $v ); ?>"><?php echo esc_html( $etichetta . ' (' . $ci[ $v ] . ')' ); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                    <?php endif; ?>
                <?php endforeach; endif; ?>
                <?php if ( $con_filtri && $requisiti ) : ?>
                <span class="ovt-sep" aria-hidden="true"></span>
                <?php foreach ( $requisiti as $chiave_req => $r ) : ?>
                <button type="button" class="ovt-filtro" aria-pressed="false" data-req="<?php echo esc_attr( $chiave_req ); ?>"><?php echo esc_html( sprintf( olobuild_t( 'Con %s' ), $r[0] ) ); ?><span class="ovt-n"><?php echo (int) $r[1]; ?></span></button>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <?php endif; ?>
            <ul class="ovt-griglia" role="list">
                <?php foreach ( $temi as $t ) : ?>
                <li class="ovt-voce" data-cat="<?php echo esc_attr( $t['categoria'] ); ?>" data-req="<?php echo esc_attr( $t['req'] ); ?>" data-cerca="<?php echo esc_attr( $t['cerca'] ); ?>" data-gesto="<?php echo esc_attr( $t['gesto'] ); ?>" data-fondo="<?php echo $t['scuro'] ? 'scuro' : 'chiaro'; ?>" data-carattere="<?php echo esc_attr( $t['carattere'] ); ?>" data-colore="<?php echo esc_attr( $t['famiglia'] ); ?>" data-edizione="<?php echo esc_attr( $t['edizione'] ); ?>">
                    <a class="ovt-card" href="<?php echo esc_url( $t['demo'] ); ?>" data-tema="<?php echo esc_attr( $t['id'] ); ?>" data-nome="<?php echo esc_attr( $t['nome'] ); ?>" data-categoria="<?php echo esc_attr( trim( $t['etichetta'] . ( '' !== $t['edizione'] ? ' · OLObuild ' . ( 'pro' === $t['edizione'] ? 'Pro' : 'Free' ) : '' ), ' ·' ) ); ?>"<?php echo $t['scuro'] ? ' data-scuro="1"' : ''; ?><?php echo '' !== $t['propri'] ? ' data-colori="' . esc_attr( $t['propri'] ) . '"' : ''; ?><?php echo '' !== $t['colore'] ? ' style="--ovt-tema:' . esc_attr( $t['colore'] ) . '"' : ''; ?><?php echo '' !== $t['req_url'] ? ' data-cta-url="' . esc_url( $t['req_url'] ) . '" data-cta-testo="' . esc_attr( sprintf( olobuild_t( 'Scopri %s' ), $t['req_nome'] ) ) . '"' : ''; ?>>
                        <?php $tel = ! empty( $s['show_phone'] ) && '' !== $t['telefono'] && '' !== $t['anteprima']; ?>
                        <?php $video = ! empty( $s['show_video'] ) && '' !== $t['video'] && '' !== $t['anteprima']; ?>
                        <span class="ovt-anteprima<?php echo $tel ? ' con-tel' : ''; ?><?php echo $video ? ' con-video' : ''; ?>">
                            <?php if ( '' !== $t['anteprima'] ) : ?><img src="<?php echo esc_url( $t['anteprima'] ); ?>" alt="" loading="lazy" decoding="async" /><?php endif; ?>
                            <?php if ( $video ) : ?><video class="ovt-video" muted playsinline preload="none" aria-hidden="true" tabindex="-1" data-src="<?php echo esc_url( $t['video'] ); ?>"></video><?php endif; ?>
                            <?php if ( '' !== $t['edizione'] ) : ?><span class="ovt-edizione is-<?php echo esc_attr( $t['edizione'] ); ?>" title="<?php echo esc_attr( 'pro' === $t['edizione'] ? 'OLObuild Pro' : 'OLObuild Free' ); ?>"><?php echo 'pro' === $t['edizione'] ? 'Pro' : 'Free'; ?></span><?php endif; ?>
                            <?php if ( ! empty( $s['show_zone'] ) && '' !== $t['effetto'] ) : ?><span class="ovt-effetto"><i></i><?php echo esc_html( $t['effetto'] ); ?></span><?php endif; ?>
                            <?php if ( $tel ) : // la stessa home sul telefono: scorre col mouse insieme a quella del computer (stesse regole di .ovt-anteprima img) ?><span class="ovt-tel"><img src="<?php echo esc_url( $t['telefono'] ); ?>" alt="" loading="lazy" decoding="async" /></span><?php endif; ?>
                        </span>
                        <span class="ovt-corpo">
                            <?php if ( ! empty( $s['show_category'] ) && '' !== $t['categoria'] ) : ?><span class="ovt-cat"><?php echo esc_html( $t['etichetta'] ); ?></span><?php endif; ?>
                            <span class="ovt-nome"><?php echo esc_html( $t['nome'] ); ?></span>
                            <?php if ( '' !== $t['sottotitolo'] ) : ?><span class="ovt-sotto"><?php echo esc_html( $t['sottotitolo'] ); ?></span><?php endif; ?>
                            <?php if ( '' !== $t['req_nome'] ) :
                                $logo_req  = '' !== $t['req_logo'] ? $t['req_logo'] : $t['req_logo_scuro'];
                                // Col nome dell'edizione («OLObooking appointments»): testo alternativo e titolo.
                                $nome_req  = '' !== $t['req_edizione'] ? $t['req_nome'] . ' ' . $t['req_edizione'] : $t['req_nome'];
                                // Il bollino dice solo che serve il plugin, senza la versione (utente, 30 ott 2026): la
                                // versione minima conta all'importazione, dove il selettore la controlla davvero.
                                $titolo_req = sprintf( olobuild_t( 'Richiede %s' ), $nome_req );
                                $cls_req   = ( ( '' === $t['req_logo'] && '' !== $t['req_logo_scuro'] ) ? ' is-scuro' : '' )
                                    . ( ( '' !== $logo_req && '' !== $t['req_edizione'] ) ? ' is-edizione' : '' );
                                ?>
                            <span class="ovt-req" title="<?php echo esc_attr( $titolo_req ); ?>">
                                <span class="ovt-req-lab"><?php echo esc_html( olobuild_t( 'Requisiti' ) ); ?></span>
                                <span class="ovt-bollino<?php echo esc_attr( $cls_req ); ?>"><?php if ( '' !== $logo_req ) : ?><img src="<?php echo esc_url( $logo_req ); ?>" alt="<?php echo esc_attr( $nome_req ); ?>" loading="lazy" decoding="async" /><?php else : echo esc_html( $nome_req ); endif; ?></span>
                            </span>
                            <?php endif; ?>
                            <?php if ( '' !== trim( (string) $s['card_label'] ) ) : ?><span class="ovt-azione"><?php echo esc_html( (string) $s['card_label'] ); ?><?php echo $ico['freccia']; ?></span><?php endif; ?>
                        </span>
                    </a>
                </li>
                <?php endforeach; ?>
            </ul>
            <?php if ( $per > 0 && count( $temi ) > $per ) : ?>
            <nav class="ovt-pagine" aria-label="<?php echo esc_attr( olobuild_t( 'Pagine dei temi' ) ); ?>" data-pagina="<?php echo esc_attr( olobuild_t( 'Pagina %s' ) ); ?>" hidden>
                <button type="button" class="ovt-filtro" data-pag="-1" aria-label="<?php echo esc_attr( olobuild_t( 'Pagina precedente' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Pagina precedente' ) ); ?>"><?php echo $ico['prec']; ?></button>
                <span class="ovt-numeri"></span>
                <button type="button" class="ovt-filtro" data-pag="1" aria-label="<?php echo esc_attr( olobuild_t( 'Pagina successiva' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Pagina successiva' ) ); ?>"><?php echo $ico['succ']; ?></button>
            </nav>
            <?php endif; ?>
            <div class="ovt-vuoto" hidden aria-live="polite">
                <p data-vuoto="<?php echo esc_attr( olobuild_t( 'Nessun tema per «%s».' ) ); ?>" data-vuoto-filtri="<?php echo esc_attr( olobuild_t( 'Nessun tema con questi filtri.' ) ); ?>"></p>
                <button type="button" class="ovt-filtro" data-tutti><?php echo esc_html( olobuild_t( 'Mostra tutti i temi' ) ); ?></button>
            </div>
            <?php if ( ! $builder ) : ?>
            <dialog class="ovt-visore" aria-labelledby="<?php echo esc_attr( $uid ); ?>-nome">
                <div class="ovt-barra<?php echo $palette ? ' con-palette' : ''; ?>">
                    <div class="ovt-titolo"><strong id="<?php echo esc_attr( $uid ); ?>-nome" data-nome></strong><span data-categoria></span></div>
                    <?php if ( $palette ) : ?>
                    <div class="ovt-gruppo ovt-palette" role="group" aria-label="<?php echo esc_attr( olobuild_t( 'Colori da provare' ) ); ?>">
                        <button type="button" class="ovt-pal" data-palette="" aria-pressed="true" aria-label="<?php echo esc_attr( olobuild_t( 'Colori del tema' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Colori del tema' ) ); ?>"><i></i></button>
                        <?php foreach ( $palette as $pid => $p ) : ?>
                        <button type="button" class="ovt-pal" data-palette="<?php echo esc_attr( $pid ); ?>" aria-pressed="false" aria-label="<?php echo esc_attr( $p['nome'] ); ?>" title="<?php echo esc_attr( $p['nome'] ); ?>" style="<?php echo esc_attr( $p['stile'] ); ?>"><i></i></button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                    <div class="ovt-gruppo ovt-dispositivi" role="group" aria-label="<?php echo esc_attr( olobuild_t( 'Vista' ) ); ?>">
                        <button type="button" class="ovt-btn" data-vista="computer" aria-pressed="true" aria-label="<?php echo esc_attr( olobuild_t( 'Computer' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Computer' ) ); ?>"><?php echo $ico['computer']; ?></button>
                        <button type="button" class="ovt-btn" data-vista="tablet" aria-pressed="false" aria-label="<?php echo esc_attr( olobuild_t( 'Tablet' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Tablet' ) ); ?>"><?php echo $ico['tablet']; ?></button>
                        <button type="button" class="ovt-btn" data-vista="telefono" aria-pressed="false" aria-label="<?php echo esc_attr( olobuild_t( 'Telefono' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Telefono' ) ); ?>"><?php echo $ico['telefono']; ?></button>
                    </div>
                    <div class="ovt-gruppo">
                        <button type="button" class="ovt-btn" data-passo="-1" aria-label="<?php echo esc_attr( olobuild_t( 'Tema precedente' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Tema precedente' ) ); ?>"><?php echo $ico['prec']; ?></button>
                        <button type="button" class="ovt-btn" data-passo="1" aria-label="<?php echo esc_attr( olobuild_t( 'Tema successivo' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Tema successivo' ) ); ?>"><?php echo $ico['succ']; ?></button>
                        <a class="ovt-btn" data-nuova href="#" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( olobuild_t( 'Apri in una nuova scheda' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Apri in una nuova scheda' ) ); ?>"><?php echo $ico['esterno']; ?></a>
                        <?php if ( '' !== $cta && '' !== trim( (string) $s['cta_text'] ) ) : ?><a class="ovt-cta" href="<?php echo esc_url( $cta ); ?>"><?php echo esc_html( (string) $s['cta_text'] ); ?></a><?php endif; ?>
                        <button type="button" class="ovt-btn" data-chiudi aria-label="<?php echo esc_attr( olobuild_t( 'Chiudi' ) ); ?>" title="<?php echo esc_attr( olobuild_t( 'Chiudi' ) ); ?>"><?php echo $ico['chiudi']; ?></button>
                    </div>
                </div>
                <div class="ovt-palco">
                    <div class="ovt-schermo" data-vista="computer" data-titolo="<?php echo esc_attr( olobuild_t( 'Demo del tema %s' ) ); ?>">
                        <div class="ovt-attesa" aria-hidden="true"><span class="ovt-ruota"></span><span><?php echo esc_html( olobuild_t( 'Caricamento della demo…' ) ); ?></span></div>
                    </div>
                </div>
            </dialog>
            <?php endif; ?>
        </div>
        <?php
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
        $this->runtime( $uid, $builder );
        return ob_get_clean();
    }

    /** Filtri (anche nel builder) e visore (solo sul sito). Senza '&&' né '<'/'>'. */
    private function runtime( $uid, $builder ) {
        ?>
        <script>
        (function () {
            var root = document.querySelector('[data-ovt="<?php echo esc_js( $uid ); ?>"]');
            if (!root) { return; }
            var voci = [].slice.call(root.querySelectorAll('.ovt-voce'));
            // «Con WooCommerce», «Con OLObooking»: i pulsanti rimasti; la tipologia è una tendina, l'edizione due
            // interruttori (Free, Pro: acceso = solo quella; tutti e due = tutte e due; spenti = tutti i temi), il colore
            // pallini da premere (uno alla volta, ripremuto si spegne) (1.4.1411).
            var filtri = [].slice.call(root.querySelectorAll('.ovt-affina .ovt-filtro[data-req]'));
            var catSel = root.querySelector('.ovt-cat-sel');
            var interruttori = [].slice.call(root.querySelectorAll('.ovt-switch[data-edizione]'));
            var pallini = [].slice.call(root.querySelectorAll('.ovt-pallino[data-colore]'));
            // Due gruppi che si sommano: la categoria (uno alla volta, «Tutti» = nessuna) e il plugin
            // richiesto («Con OLObooking»: un clic lo accende, un altro lo spegne). I numeri contano
            // i temi che si vedrebbero scegliendo quel filtro, con l'altro gruppo com'è.
            // La ricerca si somma ai due gruppi: ogni parola scritta deve stare nel testo del tema (data-cerca,
            // già minuscolo e senza accenti dal PHP), in qualsiasi ordine.
            var stato = { cat: '', req: '', q: [], assi: {}, ed: [], pag: 1 };
            // Le pagine (1.4.1518): dei temi che passano i filtri se ne vede una pagina alla volta (classe ovt-fuori,
            // non hidden: il visore sfoglia tutti i temi filtrati, non solo la pagina). Ogni filtro torna alla pagina 1.
            var perPagina = parseInt(root.getAttribute('data-per-pagina'), 10) || 0;
            var pagine = root.querySelector('.ovt-pagine');
            var numeri = pagine ? pagine.querySelector('.ovt-numeri') : null;
            var vaiPiano = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)').matches : false;
            function visibili() { return voci.filter(function (v) { return !v.hidden; }); }
            function quantePagine() { return perPagina ? Math.max(1, Math.ceil(visibili().length / perPagina)) : 1; }
            function disegnaPagine(tot) {
                if (!pagine) { return; }
                pagine.hidden = tot === 1;
                while (numeri.firstChild) { numeri.removeChild(numeri.firstChild); }
                var prima = 0;
                Array.from({ length: tot }, function (x, i) { return i + 1; }).filter(function (n) {
                    return n === 1 ? true : (n === tot ? true : [0, 1].indexOf(Math.abs(n - stato.pag)) !== -1);
                }).forEach(function (n) {
                    if (prima ? n - prima !== 1 : false) {
                        var salto = document.createElement('span');
                        salto.className = 'ovt-salto';
                        salto.setAttribute('aria-hidden', 'true');
                        salto.textContent = '\u2026';
                        numeri.appendChild(salto);
                    }
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'ovt-filtro' + (n === stato.pag ? ' is-on' : '');
                    b.textContent = String(n);
                    b.setAttribute('data-n', String(n));
                    b.setAttribute('aria-label', pagine.getAttribute('data-pagina').replace('%s', String(n)));
                    if (n === stato.pag) { b.setAttribute('aria-current', 'page'); }
                    numeri.appendChild(b);
                    prima = n;
                });
                pagine.querySelector('[data-pag="-1"]').disabled = stato.pag === 1;
                pagine.querySelector('[data-pag="1"]').disabled = stato.pag === tot;
            }
            function impagina(scorri) {
                var tot = quantePagine();
                stato.pag = Math.min(Math.max(1, stato.pag), tot);
                voci.forEach(function (v) { v.classList.remove('ovt-fuori'); });
                if (perPagina) {
                    visibili().forEach(function (v, i) { v.classList.toggle('ovt-fuori', Math.floor(i / perPagina) + 1 !== stato.pag); });
                }
                disegnaPagine(tot);
                if (scorri) {
                    var su = root.getBoundingClientRect().top;
                    if (Math.sign(su) === -1) { window.scrollTo({ top: su + window.pageYOffset - 24, behavior: vaiPiano ? 'auto' : 'smooth' }); }
                }
            }
            // La pagina che contiene un tema (aperto dall'indirizzo, o l'ultimo guardato nel visore).
            function paginaDi(v) {
                var i = visibili().indexOf(v);
                if (perPagina ? i !== -1 : false) { stato.pag = Math.floor(i / perPagina) + 1; impagina(false); }
            }
            if (pagine) {
                pagine.addEventListener('click', function (e) {
                    var b = e.target.closest ? e.target.closest('button') : null;
                    if (!b ? true : b.disabled) { return; }
                    stato.pag = b.hasAttribute('data-n') ? parseInt(b.getAttribute('data-n'), 10) : stato.pag + parseInt(b.getAttribute('data-pag'), 10);
                    impagina(true);
                });
            }
            var affina = [].slice.call(root.querySelectorAll('.ovt-affina-sel'));
            var cerca = root.querySelector('.ovt-cerca-in'), azzera = root.querySelector('.ovt-cerca-x');
            var vuoto = root.querySelector('.ovt-vuoto');
            function norma(s) {
                return String(s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/[\u2019\u0027]/g, ' ');
            }
            function passa(v, cat, req) {
                var ok = cat ? v.getAttribute('data-cat') === cat : true;
                if (req) { ok = ok ? v.getAttribute('data-req') === req : false; }
                if (ok) {
                    var testo = v.getAttribute('data-cerca') || '';
                    ok = stato.q.every(function (w) { return testo.indexOf(w) !== -1; });
                }
                if (ok) {
                    ok = Object.keys(stato.assi).every(function (a) { return !stato.assi[a] || v.getAttribute('data-' + a) === stato.assi[a]; });
                }
                if (ok && stato.ed.length) { ok = stato.ed.indexOf(v.getAttribute('data-edizione')) !== -1; }
                return ok;
            }
            function conta(cat, req) {
                return voci.filter(function (v) { return passa(v, cat, req); }).length;
            }
            function filtra(cat, req) {
                stato.cat = cat;
                stato.req = req;
                filtri.forEach(function (b) {
                    var perReq = b.hasAttribute('data-req');
                    var on = perReq ? b.getAttribute('data-req') === stato.req : b.getAttribute('data-cat') === stato.cat;
                    var n = b.querySelector('.ovt-n');
                    b.classList.toggle('is-on', on);
                    b.setAttribute('aria-pressed', on ? 'true' : 'false');
                    if (n) { n.textContent = perReq ? conta(stato.cat, b.getAttribute('data-req')) : conta(b.getAttribute('data-cat'), stato.req); }
                });
                if (catSel) {
                    [].forEach.call(catSel.options, function (o) { o.textContent = o.getAttribute('data-nome') + ' (' + conta(o.value, stato.req) + ')'; });
                    catSel.value = stato.cat;
                    catSel.classList.toggle('is-on', stato.cat !== '');
                }
                var visti = 0;
                voci.forEach(function (v) { v.hidden = !passa(v, stato.cat, stato.req); if (!v.hidden) { visti++; } });
                stato.pag = 1;
                impagina(false);
                if (vuoto) {
                    vuoto.hidden = visti !== 0;
                    var p = vuoto.querySelector('p');
                    p.textContent = stato.q.length ? p.getAttribute('data-vuoto').replace('%s', cerca.value.trim()) : p.getAttribute('data-vuoto-filtri');
                }
            }
            function cercaOra() {
                stato.q = norma(cerca.value).split(/\s+/).filter(function (w) { return w !== ''; });
                if (azzera) { azzera.hidden = cerca.value === ''; }
                filtra(stato.cat, stato.req);
            }
            if (cerca) {
                cerca.addEventListener('input', cercaOra);
                cerca.addEventListener('keydown', function (e) {
                    // Esc svuota la casella (e non chiude niente intorno); Invio non manda nessun modulo
                    if (e.key === 'Escape') { if (cerca.value !== '') { e.preventDefault(); e.stopPropagation(); cerca.value = ''; cercaOra(); } }
                    if (e.key === 'Enter') { e.preventDefault(); }
                });
                if (azzera) { azzera.addEventListener('click', function () { cerca.value = ''; cercaOra(); cerca.focus(); }); }
            }
            if (vuoto) {
                vuoto.querySelector('[data-tutti]').addEventListener('click', function () {
                    if (cerca) { cerca.value = ''; if (azzera) { azzera.hidden = true; } }
                    stato.q = [];
                    stato.assi = {};
                    stato.ed = [];
                    affina.forEach(function (sel) { sel.value = ''; sel.classList.remove('is-on'); });
                    interruttori.forEach(function (b) { b.setAttribute('aria-checked', 'false'); });
                    pallini.forEach(function (b) { b.setAttribute('aria-pressed', 'false'); });
                    filtra('', '');
                });
            }
            if (catSel) {
                catSel.addEventListener('change', function () { filtra(catSel.value, stato.req); });
            }
            interruttori.forEach(function (b) {
                b.addEventListener('click', function () {
                    b.setAttribute('aria-checked', b.getAttribute('aria-checked') === 'true' ? 'false' : 'true');
                    stato.ed = interruttori.filter(function (x) { return x.getAttribute('aria-checked') === 'true'; }).map(function (x) { return x.getAttribute('data-edizione'); });
                    filtra(stato.cat, stato.req);
                });
            });
            pallini.forEach(function (b) {
                b.addEventListener('click', function () {
                    var c = b.getAttribute('data-colore');
                    stato.assi.colore = stato.assi.colore === c ? '' : c;
                    pallini.forEach(function (x) { x.setAttribute('aria-pressed', x.getAttribute('data-colore') === stato.assi.colore ? 'true' : 'false'); });
                    filtra(stato.cat, stato.req);
                });
            });
            affina.filter(function (sel) { return sel !== catSel; }).forEach(function (sel) {
                sel.addEventListener('change', function () {
                    stato.assi[sel.getAttribute('data-asse')] = sel.value;
                    sel.classList.toggle('is-on', sel.value !== '');
                    filtra(stato.cat, stato.req);
                });
            });
            filtri.forEach(function (b) {
                b.addEventListener('click', function () {
                    if (b.hasAttribute('data-req')) {
                        filtra(stato.cat, stato.req === b.getAttribute('data-req') ? '' : b.getAttribute('data-req'));
                    } else {
                        filtra(b.getAttribute('data-cat'), stato.req);
                    }
                });
            });
            // All'apertura: la prima pagina (dal visore aperto da un indirizzo si va poi a quella del tema).
            impagina(false);
            <?php if ( $builder ) : ?>
        })();
        </script>
            <?php
            return;
        endif;
        ?>
            var visore = root.querySelector('.ovt-visore');
            if (!visore) { return; }
            if (typeof visore.showModal !== 'function') { return; }
            var schermo = visore.querySelector('.ovt-schermo'), frame = null;
            var nuova = visore.querySelector('[data-nuova]'), chiudiBtn = visore.querySelector('[data-chiudi]');
            var attuale = null, ritorno = null, spinto = false;
            // Bollini dei colori: la palette scelta va all'indirizzo della demo (?palette=) e resta passando
            // da un tema all'altro; alla chiusura si torna ai colori di ogni tema.
            var gruppoPal = visore.querySelector('.ovt-palette'), scelta = '';
            var bollini = gruppoPal ? [].slice.call(gruppoPal.querySelectorAll('[data-palette]')) : [];
            function conPalette(url) {
                var u = null;
                try { u = new URL(url, location.href); } catch (err) { return url; }
                if (scelta) { u.searchParams.set('palette', scelta); } else { u.searchParams.delete('palette'); }
                return u.href;
            }
            function segnaPalette() {
                bollini.forEach(function (b) { b.setAttribute('aria-pressed', (b.getAttribute('data-palette') || '') === scelta ? 'true' : 'false'); });
            }
            // Il primo bollino ha i colori del tema aperto; sui temi scuri gli altri mostrano la versione scura.
            function bolliniDelTema(a) {
                if (!gruppoPal) { return; }
                gruppoPal.classList.toggle('is-scuro', a.getAttribute('data-scuro') === '1');
                var c = (a.getAttribute('data-colori') || '').split(','), t = bollini[0];
                if (t) {
                    if (c.length === 2) { t.style.setProperty('--c1', c[0]); t.style.setProperty('--c2', c[1]); }
                }
            }
            // Un riquadro nuovo per ogni tema, tolto alla chiusura: un iframe che cambia pagina lascia la
            // sua voce nella cronologia della finestra, e «Indietro» lo riportava (nascosto) alla demo di prima.
            function riquadro(url, titolo) {
                var f = document.createElement('iframe');
                f.title = titolo;
                f.src = url;
                f.addEventListener('load', caricato);
                if (frame) { schermo.replaceChild(f, frame); } else { schermo.insertBefore(f, schermo.firstChild); }
                frame = f;
            }
            function togli() { if (frame) { schermo.removeChild(frame); frame = null; } }
            function caricato() {
                if (this !== frame) { return; }
                schermo.classList.remove('is-attesa');
                var w = null;
                // «Apri in una nuova scheda» porta alla pagina della demo che si sta guardando.
                try { w = frame.contentWindow; nuova.href = w.location.href; } catch (err) { w = null; }
                if (w) { w.addEventListener('click', trattieni); }
            }
            // Dentro la demo i link cambiano pagina senza aggiungere voci alla cronologia («Indietro»
            // chiude il visore); quelli verso altri siti si aprono in una nuova scheda.
            function trattieni(e) {
                if (e.defaultPrevented || e.button || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) { return; }
                var a = e.target.closest ? e.target.closest('a[href]') : null, w = frame ? frame.contentWindow : null, u = null;
                if (!a || !w || a.hasAttribute('download')) { return; }
                if ((a.getAttribute('target') || '_self').toLowerCase() !== '_self') { return; }
                try { u = new URL(a.getAttribute('href'), w.location.href); } catch (err) { return; }
                if (u.protocol !== 'http:' ? u.protocol !== 'https:' : false) { return; }
                e.preventDefault();
                if (u.origin !== w.location.origin) { window.open(u.href, '_blank', 'noopener'); return; }
                w.location.replace(u.href);
            }
            function lista() { return voci.filter(function (v) { return !v.hidden; }).map(function (v) { return v.querySelector('.ovt-card'); }); }
            function card(id) { var c = null; voci.forEach(function (v) { var a = v.querySelector('.ovt-card'); if (a.getAttribute('data-tema') === id) { c = a; } }); return c; }
            function mostra(a, storia) {
                attuale = a;
                visore.querySelector('[data-nome]').textContent = a.getAttribute('data-nome');
                visore.querySelector('[data-categoria]').textContent = a.getAttribute('data-categoria');
                // Un tema che richiede un plugin (OLObooking) porta il pulsante alla pagina del plugin.
                var cta = visore.querySelector('.ovt-cta');
                if (cta) {
                    if (!cta.hasAttribute('data-base-href')) { cta.setAttribute('data-base-href', cta.getAttribute('href') || ''); cta.setAttribute('data-base-testo', cta.textContent); }
                    var ctaUrl = a.getAttribute('data-cta-url') || '';
                    cta.setAttribute('href', ctaUrl ? ctaUrl : cta.getAttribute('data-base-href'));
                    cta.textContent = ctaUrl ? (a.getAttribute('data-cta-testo') || cta.getAttribute('data-base-testo')) : cta.getAttribute('data-base-testo');
                }
                bolliniDelTema(a);
                nuova.href = conPalette(a.href);
                if (!visore.open) {
                    ritorno = document.activeElement;
                    visore.showModal();
                    document.documentElement.classList.add('ovt-aperto');
                    chiudiBtn.focus();
                }
                var segno = '#demo-' + a.getAttribute('data-tema');
                if (storia === 'nuova') { history.pushState({ ovt: 1 }, '', segno); spinto = true; }
                else if (storia === 'sostituisci') { history.replaceState(history.state, '', segno); }
                // Il riquadro nasce dopo la voce della cronologia: quella di prima non lo conosce.
                schermo.classList.add('is-attesa');
                riquadro(conPalette(a.href), schermo.getAttribute('data-titolo').replace('%s', a.getAttribute('data-nome')));
            }
            function chiudi(daStoria) {
                if (!visore.open) { return; }
                visore.close();
                togli();
                schermo.classList.remove('is-attesa');
                document.documentElement.classList.remove('ovt-aperto');
                // Chiudendo si torna alla pagina dell'ultimo tema guardato (col visore si sfogliano anche le altre pagine).
                if (attuale) { paginaDi(attuale.closest('.ovt-voce')); ritorno = attuale; }
                attuale = null;
                scelta = '';
                segnaPalette();
                if (ritorno) { ritorno.focus(); }
                if (!daStoria) {
                    // Indietro toglie la voce aggiunta all'apertura; aperto da un indirizzo col tema,
                    // si toglie solo il tema dall'indirizzo.
                    if (spinto) { spinto = false; history.back(); }
                    else { history.replaceState(history.state, '', location.pathname + location.search); }
                }
            }
            function passo(n) {
                var l = lista(), i = l.indexOf(attuale);
                if (!l.length) { return; }
                mostra(l[(i + n + l.length) % l.length], 'sostituisci');
            }
            // L'anteprima in movimento: parte al passaggio del mouse (o col fuoco della tastiera), si ferma all'uscita;
            // quando finisce lascia il posto alla pagina che scorre. Niente video per chi ha chiesto meno movimento.
            var menoMoto = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (!menoMoto) {
                voci.forEach(function (v) {
                    var a = v.querySelector('.ovt-card'), ant = a.querySelector('.ovt-anteprima.con-video'), vid = ant && ant.querySelector('.ovt-video');
                    if (!vid) { return; }
                    function via() {
                        if (!vid.getAttribute('src')) { vid.setAttribute('src', vid.getAttribute('data-src')); }
                        ant.classList.remove('ovt-finito');
                        ant.classList.add('ovt-gioca');
                        try { vid.currentTime = 0; } catch (e) { /* non ancora caricato */ }
                        var p = vid.play();
                        if (p && p.catch) { p.catch(function () {}); }
                    }
                    function ferma() { ant.classList.remove('ovt-gioca', 'ovt-finito'); vid.pause(); }
                    a.addEventListener('mouseenter', via);
                    a.addEventListener('mouseleave', ferma);
                    a.addEventListener('focus', via);
                    a.addEventListener('blur', ferma);
                    vid.addEventListener('playing', function () { vid.classList.add('pronto'); });
                    vid.addEventListener('ended', function () { ant.classList.remove('ovt-gioca'); ant.classList.add('ovt-finito'); });
                });
            }
            voci.forEach(function (v) {
                var a = v.querySelector('.ovt-card');
                a.addEventListener('click', function (e) {
                    if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button) { return; }
                    e.preventDefault();
                    mostra(a, visore.open ? 'sostituisci' : 'nuova');
                });
            });
            [].slice.call(visore.querySelectorAll('button[data-vista]')).forEach(function (b) {
                b.addEventListener('click', function () {
                    schermo.setAttribute('data-vista', b.getAttribute('data-vista'));
                    [].slice.call(visore.querySelectorAll('button[data-vista]')).forEach(function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
                });
            });
            // Un bollino ricarica la pagina della demo che si sta guardando, coi colori scelti.
            bollini.forEach(function (b) {
                b.addEventListener('click', function () {
                    scelta = b.getAttribute('data-palette') || '';
                    segnaPalette();
                    if (!attuale) { return; }
                    var qui = attuale.href;
                    try { if (frame) { qui = frame.contentWindow.location.href; } } catch (err) { qui = attuale.href; }
                    if (qui.indexOf('http') !== 0) { qui = attuale.href; }
                    schermo.classList.add('is-attesa');
                    riquadro(conPalette(qui), frame ? frame.title : attuale.getAttribute('data-nome'));
                });
            });
            [].slice.call(visore.querySelectorAll('[data-passo]')).forEach(function (b) {
                b.addEventListener('click', function () { passo(parseInt(b.getAttribute('data-passo'), 10)); });
            });
            chiudiBtn.addEventListener('click', function () { chiudi(false); });
            // Esc: il dialogo lo chiuderebbe da sé, senza togliere il tema dall'indirizzo.
            visore.addEventListener('cancel', function (e) { e.preventDefault(); chiudi(false); });
            visore.addEventListener('keydown', function (e) {
                if (e.key !== 'ArrowLeft' ? e.key !== 'ArrowRight' : false) { return; }
                if (e.target === frame) { return; }
                passo(e.key === 'ArrowLeft' ? -1 : 1);
            });
            function dallIndirizzo() {
                var h = location.hash;
                if (h.indexOf('#demo-') !== 0) { chiudi(true); return; }
                var a = card(h.slice(6));
                if (!a) { return; }
                if (a.closest('.ovt-voce').hidden) { filtra('', ''); }
                paginaDi(a.closest('.ovt-voce'));
                mostra(a, '');
            }
            window.addEventListener('popstate', function () { spinto = false; dallIndirizzo(); });
            if (location.hash.indexOf('#demo-') === 0) { dallIndirizzo(); }
        })();
        </script>
        <?php
    }
}
