<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Shared utility constants and helpers for all Olobuild tiles.
 * Centralizes shadow maps, border helpers, and color utilities
 * to avoid duplication across 80+ tile renderers.
 */
class Olobuild_Tile_Utils {

    /**
     * Sostituisce i dynamic tag (es. {{site_name}}, {{current_year}}) nei testi
     * dei tile con i valori reali al momento del rendering.
     *
     * Inserito dall'editor rich text via il dropdown "campo dinamico".
     * Applicato globalmente in Olobuild_Frontend_Renderer dopo il render di ogni tile.
     *
     * @param string $text HTML/testo del tile.
     * @return string Testo con tag sostituiti.
     */
    public static function process_dynamic_tags( $text ) {
        if ( ! is_string( $text ) || strpos( $text, '{{' ) === false ) {
            return $text;
        }

        $replacements = [
            '{{site_name}}'    => get_bloginfo( 'name' ),
            '{{site_tagline}}' => get_bloginfo( 'description' ),
            '{{site_url}}'     => home_url( '/' ),
            '{{current_year}}' => date_i18n( 'Y' ),
            '{{current_date}}' => date_i18n( get_option( 'date_format' ) ),
            '{{current_time}}' => date_i18n( get_option( 'time_format' ) ),
        ];

        // Tag context-aware (post corrente) — solo se esiste un post in queried object
        $post = get_post();
        if ( $post ) {
            $replacements['{{post_title}}']   = get_the_title( $post );
            $replacements['{{post_excerpt}}'] = wp_strip_all_tags( get_the_excerpt( $post ) );
            $replacements['{{author_name}}']  = get_the_author_meta( 'display_name', $post->post_author );
            $replacements['{{page_url}}']     = get_permalink( $post );
        } else {
            $replacements['{{post_title}}']   = '';
            $replacements['{{post_excerpt}}'] = '';
            $replacements['{{author_name}}']  = '';
            $replacements['{{page_url}}']     = '';
        }

        // I numeri della stagione degli Spettacoli (1.4.1514), letti solo se il testo li usa.
        if ( false !== strpos( $text, '{{stagione_' ) ) {
            foreach ( [ 'anno', 'appuntamenti', 'periodo' ] as $k ) {
                $replacements[ '{{stagione_' . $k . '}}' ] = class_exists( 'Olobuild_Spettacoli' ) ? esc_html( Olobuild_Spettacoli::stagione( $k ) ) : '';
            }
        }

        return strtr( $text, $replacements );
    }

    /**
     * Standard shadow presets (card / element level).
     * Lingua d'ombra unica "claude design": due strati navy-tinted (un contact
     * shadow stretto + un ambient morbido) invece del nero piatto a strato singolo.
     * sm/md sono i valori esatti dei REFERENCE_*.html; lg/xl ne sono l'estensione coerente.
     */
    const SHADOW_MAP = [
        'none' => 'none',
        'sm'   => '0 1px 2px rgba(16,24,40,.06), 0 6px 16px -10px rgba(16,24,40,.18)',
        'md'   => '0 2px 4px rgba(16,24,40,.06), 0 14px 28px -12px rgba(22,38,61,.28)',
        'lg'   => '0 8px 24px -6px rgba(16,24,40,.18), 0 18px 40px -12px rgba(22,38,61,.30)',
        'xl'   => '0 12px 32px -8px rgba(16,24,40,.20), 0 28px 56px -14px rgba(22,38,61,.34)',
    ];

    /**
     * Photo / avatar shadow presets (slightly more present). Stesso tono navy.
     */
    const SHADOW_PHOTO = [
        'none' => 'none',
        'sm'   => '0 2px 6px -1px rgba(16,24,40,.16)',
        'md'   => '0 6px 16px -4px rgba(16,24,40,.24)',
        'lg'   => '0 12px 28px -6px rgba(22,38,61,.30)',
    ];

    /**
     * Panel / dropdown shadow presets (larger, softer). Stesso tono navy.
     */
    const SHADOW_PANEL = [
        'none' => 'none',
        'sm'   => '0 4px 12px -2px rgba(16,24,40,.10)',
        'md'   => '0 8px 30px -6px rgba(16,24,40,.16)',
        'lg'   => '0 16px 48px -12px rgba(22,38,61,.22)',
    ];

    /**
     * Button shadow presets — più visibili degli standard, pensate per essere
     * visibili sotto un bottone con sfondo colorato pieno (dove sm/md della
     * mappa standard a 8-15% di alpha quasi spariscono).
     */
    const SHADOW_BUTTON = [
        'none' => 'none',
        'sm'   => '0 1px 2px rgba(15,23,42,.12), 0 4px 12px -4px rgba(15,23,42,.22)',
        'md'   => '0 2px 4px rgba(15,23,42,.14), 0 8px 20px -6px rgba(15,23,42,.30)',
        'lg'   => '0 4px 8px -2px rgba(15,23,42,.16), 0 14px 30px -8px rgba(15,23,42,.36)',
        'xl'   => '0 8px 16px -4px rgba(15,23,42,.18), 0 24px 48px -12px rgba(15,23,42,.42)',
    ];

    /**
     * Get a box-shadow CSS value from a preset key.
     *
     * @param string $key     Shadow key (none|sm|md|lg|xl).
     * @param string $variant Map variant: 'standard', 'photo', 'panel'.
     * @return string CSS box-shadow value.
     */
    public static function shadow( $key, $variant = 'standard' ) {
        switch ( $variant ) {
            case 'photo':
                return self::SHADOW_PHOTO[ $key ] ?? 'none';
            case 'panel':
                return self::SHADOW_PANEL[ $key ] ?? 'none';
            case 'button':
                return self::SHADOW_BUTTON[ $key ] ?? 'none';
            default:
                return self::SHADOW_MAP[ $key ] ?? 'none';
        }
    }

    /**
     * Get a box-shadow CSS value from tile style array.
     * Supports preset (sm/md/lg/xl) and custom (prefix_h/v/blur/spread/color/inset).
     *
     * @param array  $style   Tile style array.
     * @param string $prefix  Field prefix (e.g. 'shadow', 'card_shadow', 'widget_shadow').
     * @param string $variant Map variant for presets: 'standard', 'photo', 'panel'.
     * @return string CSS box-shadow value.
     */
    public static function shadow_value( $style, $prefix = 'shadow', $variant = 'standard' ) {
        $key = $style[ $prefix ] ?? 'none';
        if ( ! $key || $key === 'none' ) {
            return 'none';
        }
        if ( $key === 'custom' ) {
            $h      = intval( $style[ "{$prefix}_h" ] ?? 0 );
            $v      = intval( $style[ "{$prefix}_v" ] ?? 0 );
            $blur   = intval( $style[ "{$prefix}_blur" ] ?? 0 );
            $spread = intval( $style[ "{$prefix}_spread" ] ?? 0 );
            $color  = esc_attr( $style[ "{$prefix}_color" ] ?? 'rgba(0,0,0,0.15)' );
            $inset  = ! empty( $style[ "{$prefix}_inset" ] ) ? 'inset ' : '';
            return "{$inset}{$h}px {$v}px {$blur}px {$spread}px {$color}";
        }
        return self::shadow( $key, $variant );
    }

    /**
     * Build a border CSS string from width, style, color.
     *
     * @param int|string $width Border width in px.
     * @param string     $color Border color (hex).
     * @param string     $style Border style (solid, dashed, dotted).
     * @return string CSS border value or empty string.
     */
    public static function border( $width, $color, $style = 'solid' ) {
        $w = absint( $width );
        if ( $w < 1 || empty( $color ) ) {
            return '';
        }
        return $w . 'px ' . esc_attr( $style ) . ' ' . esc_attr( $color );
    }

    /**
     * Build a border-radius CSS string.
     * Accepts a single value (int/string) or an associative array with tl, tr, br, bl keys.
     *
     * @param mixed $value Single px value or array [ 'tl' => int, 'tr' => int, 'br' => int, 'bl' => int ].
     * @return string CSS border-radius value or empty string.
     */
    public static function border_radius( $value ) {
        if ( is_array( $value ) ) {
            $tl = absint( $value['tl'] ?? 0 );
            $tr = absint( $value['tr'] ?? 0 );
            $br = absint( $value['br'] ?? 0 );
            $bl = absint( $value['bl'] ?? 0 );
            if ( $tl === 0 && $tr === 0 && $br === 0 && $bl === 0 ) {
                return '';
            }
            return "{$tl}px {$tr}px {$br}px {$bl}px";
        }
        $v = absint( $value );
        return $v > 0 ? $v . 'px' : '';
    }

    /**
     * Coerce a border-radius value (int OR { tl, tr, br, bl } array) to a single int.
     * Used by legacy callers that expect a scalar radius. For 4-corner objects
     * returns the max corner so symmetric usages keep their visual weight.
     *
     * @param mixed $value Raw radius input.
     * @return int Numeric radius in px.
     */
    public static function radius_int( $value ) {
        if ( is_array( $value ) ) {
            return max(
                absint( $value['tl'] ?? 0 ),
                absint( $value['tr'] ?? 0 ),
                absint( $value['br'] ?? 0 ),
                absint( $value['bl'] ?? 0 )
            );
        }
        return absint( $value );
    }

    /**
     * Tell whether a hover-radius value is "set" — i.e. the user has touched it.
     * 4-corner arrays count as set even if all corners are 0 (so the user can
     * animate to "square" via hover).
     *
     * @param mixed $value Raw hover input.
     * @return bool
     */
    public static function has_radius_hover( $value ) {
        return is_array( $value ) || ( is_string( $value ) && $value !== '' ) || ( is_int( $value ) && $value > 0 );
    }

    /**
     * Build a border-radius CSS value, NEVER short-circuiting on all-zeros.
     * Required for hover animations where the target is `0 0 0 0` and we need the
     * declaration to actually be emitted so the transition starts from the base.
     *
     * @param mixed $value Single px or array { tl, tr, br, bl }.
     * @return string CSS value (e.g. "0px 0px 0px 0px") or empty string if input is null/''.
     */
    public static function radius_force_css( $value ) {
        if ( ! self::has_radius_hover( $value ) ) return '';
        if ( is_array( $value ) ) {
            $tl = absint( $value['tl'] ?? 0 );
            $tr = absint( $value['tr'] ?? 0 );
            $br = absint( $value['br'] ?? 0 );
            $bl = absint( $value['bl'] ?? 0 );
            return "{$tl}px {$tr}px {$br}px {$bl}px";
        }
        return absint( $value ) . 'px';
    }

    /**
     * Raggio in hover di un elemento: gemello PHP del campo «Raggio» con il toggle
     * Normale/Hover (withHover() in _shared.js). Legge `$hover_key` (numero o 4 angoli;
     * 4 angoli tutti a 0 = angoli vivi in hover) e `{$hover_key}_duration` (predefinita
     * 300 ms, la stessa che mostra l'inspector).
     *
     * `transition` va AGGIUNTA a quella che l'elemento ha già, mai sostituita: una
     * `transition:border-radius …` da sola spegnerebbe le altre animazioni (sollevamento,
     * ombra, colori).
     *
     * @param array  $s         Settings del tile.
     * @param string $hover_key Chiave del valore hover (es. 'card_radius_hover').
     * @param string $unit      'px' oppure '%' (quando il raggio base è reso in percentuale: max 50).
     * @return array{css:string,tl:int,tr:int,br:int,bl:int,dur:int,transition:string}|null  null se l'hover non è impostato.
     */
    public static function radius_hover( $s, $hover_key, $unit = 'px' ) {
        $v = is_array( $s ) ? ( $s[ $hover_key ] ?? null ) : null;
        if ( ! self::has_radius_hover( $v ) ) return null;
        if ( is_array( $v ) ) {
            $c = [ absint( $v['tl'] ?? 0 ), absint( $v['tr'] ?? 0 ), absint( $v['br'] ?? 0 ), absint( $v['bl'] ?? 0 ) ];
        } else {
            $c = array_fill( 0, 4, absint( $v ) );
        }
        $u = $unit === '%' ? '%' : 'px';
        if ( $u === '%' ) $c = array_map( static function ( $x ) { return min( 50, $x ); }, $c );
        $d = $s[ $hover_key . '_duration' ] ?? '';
        $d = ( $d === '' || $d === null ) ? 300 : min( 3000, absint( $d ) );
        return [
            'css'        => "{$c[0]}{$u} {$c[1]}{$u} {$c[2]}{$u} {$c[3]}{$u}",
            'tl'         => $c[0],
            'tr'         => $c[1],
            'br'         => $c[2],
            'bl'         => $c[3],
            'dur'        => $d,
            'transition' => "border-radius {$d}ms cubic-bezier(.4,0,.2,1)",
        ];
    }

    /**
     * Regole CSS complete del raggio in hover per `$sel`: transizione (che conserva
     * `$altre_transizioni`, cioè la transition che l'elemento ha già) + `:hover`.
     * '' se l'hover non è impostato. Con `$hover_sel` il raggio cambia su un'altra
     * regola (es. `.card:hover .img`).
     *
     * @return string CSS già pronto (selettori generati dal tile, valori interi).
     */
    /**
     * La `transition` scritta in un blocco CSS già generato (es. da build_border_hover_css()),
     * da ripetere quando un'altra regola sullo STESSO elemento aggiunge la sua: in CSS vince
     * una sola dichiarazione `transition`, e l'ultima spegnerebbe l'animazione del bordo.
     */
    public static function transizione_di( $css ) {
        return ( is_string( $css ) && preg_match( '/\{\s*transition:\s*([^;}]+)/', $css, $m ) ) ? trim( $m[1] ) : '';
    }

    public static function radius_hover_rules( $sel, $s, $hover_key, $altre_transizioni = '', $hover_sel = '', $unit = 'px' ) {
        $h = self::radius_hover( $s, $hover_key, $unit );
        if ( ! $h ) return '';
        $tr = trim( (string) $altre_transizioni ) !== '' ? trim( $altre_transizioni ) . ', ' . $h['transition'] : $h['transition'];
        return $sel . '{transition:' . $tr . '}' . ( $hover_sel !== '' ? $hover_sel : $sel . ':hover' ) . '{border-radius:' . $h['css'] . ' !important}';
    }

    /**
     * La «Durata» del toggle Normale/Hover di un campo (withHover() in _shared.js), pronta
     * per una `transition`: `$chiave` è la sua {key}_hover_duration.
     *
     * Non salvata → `$predefinita` TALE E QUALE: il letterale CSS che il renderer scriveva
     * prima ('.2s', '0.4s'…), così l'HTML dei template che non l'hanno mai toccata resta
     * identico; '' = nessuna transizione (il chiamante non la scrive). Salvata → 0–3000 ms
     * (l'input dell'inspector ha minimo 0 e un campo svuotato salva 0). Il risultato ha già
     * l'unità: mai aggiungerne un'altra.
     *
     * @param array  $s           Settings del tile.
     * @param string $chiave      Chiave della durata (es. 'cta_bg_hover_duration').
     * @param string $predefinita Durata CSS quando la chiave non è salvata.
     * @return string
     */
    public static function durata_hover( $s, $chiave, $predefinita = '' ) {
        $v = is_array( $s ) ? ( $s[ $chiave ] ?? '' ) : '';
        if ( $v === '' || $v === null || ! is_numeric( $v ) ) return (string) $predefinita;
        return min( 3000, absint( $v ) ) . 'ms';
    }

    /**
    /**
     * Sanitize a hex color. Returns empty string if invalid.
     *
     * @param string $color Raw color input.
     * @return string Sanitized color or empty string.
     */
    public static function safe_color( $color ) {
        $c = trim( (string) $color );
        if ( $c === '' ) {
            return '';
        }
        // Difesa-in-profondita per il contesto CSS: un valore colore legittimo
        // (hex / rgb() / hsl() / var() / color-mix() / nome / currentColor / transparent)
        // non contiene MAI caratteri di breakout CSS. Se presenti, scarta il valore:
        // esc_attr da solo non protegge dentro un blocco <style> ( ; { } @ ecc.).
        if ( preg_match( '#[;{}<>@\\\\"\']|/\*|\*/|[\x00-\x1f]#', $c ) ) {
            return '';
        }
        return esc_attr( $c );
    }

    /**
     * Un colore con l'alfa scritta come le due cifre esadecimali che le tile attaccavano in coda
     * ('40' = 25%). Con un esadecimale a 6 cifre il risultato è la stessa stringa di sempre
     * (#e1474f40, pagine invariate); con #rgb si espande; con un token var(--olo-color-*), rgb() o
     * color-mix() passa da color-mix(), perché `var(--x)40` non è CSS e la dichiarazione cadeva.
     *
     * @param string $color Colore già sanificato.
     * @param string $hex2  Alfa in due cifre esadecimali ('00'…'ff').
     * @return string
     */
    public static function con_alfa( $color, $hex2 ) {
        $c = trim( (string) $color );
        $h = strtolower( (string) $hex2 );
        if ( '' === $c || ! preg_match( '/^[0-9a-f]{2}$/', $h ) ) {
            return $c;
        }
        if ( preg_match( '/^#[0-9a-f]{6}$/i', $c ) ) {
            return $c . $h;
        }
        if ( preg_match( '/^#([0-9a-f])([0-9a-f])([0-9a-f])$/i', $c, $m ) ) {
            return '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3] . $h;
        }
        $pct = round( hexdec( $h ) / 255 * 100, 1 );
        return 'color-mix(in srgb, ' . $c . ' ' . $pct . '%, transparent)';
    }

    /**
     * Un colore come #rrggbb, risolvendo i token della Palette sul server: per i calcoli che
     * vogliono numeri (matrice SVG del duotone, rgba() costruiti da una terna). Accetta #rgb,
     * #rrggbb, #rrggbbaa, rgb()/rgba() e var(--olo-color-x[, riserva]) anche annidati, con i
     * valori che generate_css() scrive nella regola .olo-template (colori dello stile, poi i
     * colori globali che vincono, poi gli alias). '' se non si risolve.
     * Dove basta il CSS, meglio color-mix() (con_alfa()): segue anche una palette ridefinita.
     *
     * @param string $color
     * @return string '#rrggbb' o ''.
     */
    public static function colore_hex( $color, $prof = 0 ) {
        $c = trim( (string) $color );
        if ( '' === $c || $prof > 5 ) {
            return '';
        }
        if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $c, $m ) ) {
            $h = strtolower( $m[1] );
            if ( 3 === strlen( $h ) ) {
                $h = $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
            }
            return '#' . substr( $h, 0, 6 );
        }
        if ( preg_match( '/^rgba?\(\s*(\d{1,3})\s*[, ]\s*(\d{1,3})\s*[, ]\s*(\d{1,3})/i', $c, $m ) ) {
            return sprintf( '#%02x%02x%02x', min( 255, (int) $m[1] ), min( 255, (int) $m[2] ), min( 255, (int) $m[3] ) );
        }
        if ( preg_match( '/^var\(\s*--olo-color-([a-z0-9_-]+)\s*(?:,\s*(.+))?\)$/is', $c, $m ) ) {
            $token = self::token_colori();
            $hex   = isset( $token[ $m[1] ] ) ? self::colore_hex( $token[ $m[1] ], $prof + 1 ) : '';
            if ( '' === $hex && isset( $m[2] ) ) {
                $hex = self::colore_hex( $m[2], $prof + 1 );
            }
            return $hex;
        }
        // color-mix(in srgb, A P%, B): la media pesata dei due (Scuro e Chiaro ricavati dalla palette)
        if ( preg_match( '/^color-mix\(\s*in\s+srgb\s*,\s*(.+?)\s+([\d.]+)%\s*,\s*(.+)\)$/is', $c, $m ) ) {
            $a = self::colore_hex( $m[1], $prof + 1 );
            $b = 'transparent' === strtolower( trim( $m[3] ) ) ? $a : self::colore_hex( $m[3], $prof + 1 );
            if ( '' === $a || '' === $b ) {
                return '';
            }
            $p   = max( 0, min( 100, (float) $m[2] ) ) / 100;
            $mix = [];
            for ( $i = 1; $i <= 5; $i += 2 ) {
                $mix[] = (int) round( hexdec( substr( $a, $i, 2 ) ) * $p + hexdec( substr( $b, $i, 2 ) ) * ( 1 - $p ) );
            }
            return vsprintf( '#%02x%02x%02x', $mix );
        }
        return '';
    }

    /**
     * Luminanza relativa (WCAG) di un colore coi token della Palette risolti; null se è vuoto,
     * velato sotto il 50% o non si risolve.
     */
    public static function luminanza( $color ) {
        $c = trim( (string) $color );
        if ( '' === $c || 'transparent' === strtolower( $c ) ) {
            return null;
        }
        if ( preg_match( '/^color-mix\(.+\s([\d.]+)%\s*,\s*transparent\s*\)$/is', $c, $m ) && (float) $m[1] < 50 ) {
            return null;
        }
        $hex = self::colore_hex( $c );
        if ( '' === $hex ) {
            return null;
        }
        $l = 0.0;
        foreach ( [ 1 => 0.2126, 3 => 0.7152, 5 => 0.0722 ] as $i => $k ) {
            $v  = hexdec( substr( $hex, $i, 2 ) ) / 255;
            $l += $k * ( $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 ) );
        }
        return $l;
    }

    /**
     * Il testo di un pulsante sul suo sfondo in hover, quando lo sfondo è scelto e il colore del
     * testo in hover no: '' se il testo di sempre si legge (4,5:1), altrimenti il chiaro o lo scuro
     * della Palette, quello che si legge meglio. Prima restava il testo di sempre: chiaro su un
     * hover giallo, bianco su un hover quasi bianco (1,05:1).
     */
    /**
     * Il prodotto da mostrare nel builder quando la pagina non è la scheda di un prodotto (5/12/2026): l'ultimo
     * pubblicato (in offerta, se chiesto e se ce n'è uno). Le tile della scheda prodotto appena trascinate in una
     * pagina mostravano solo «Nessun prodotto disponibile in questo contesto»; ora mostrano com'è fatta la tile. Solo
     * nel canvas: il visitatore continua a non vedere niente.
     */
    /**
     * Il menu da mostrare nel builder quando la tile non ne ha ancora uno (5/12/2026): quello assegnato a una posizione
     * del tema, se no il primo menu del sito; 0 se il sito non ne ha. Menu Nav e Mega Menu appena trascinati
     * mostravano solo «Scegli un menu»; ora mostrano com'è fatta la tile. Il menu scelto resta da scegliere: sul sito,
     * finché non lo si sceglie, vale quello di prima.
     */
    public static function menu_di_prova() {
        static $id = null;
        if ( null !== $id ) {
            return $id;
        }
        $id = 0;
        foreach ( (array) get_nav_menu_locations() as $menu ) {
            if ( $menu && wp_get_nav_menu_object( $menu ) ) {
                $id = (int) $menu;
                return $id;
            }
        }
        $menus = wp_get_nav_menus( [ 'orderby' => 'name' ] );
        if ( $menus ) {
            $id = (int) $menus[0]->term_id;
        }
        return $id;
    }

    public static function prodotto_di_prova( $in_offerta = false ) {
        static $cache = [];
        if ( ! function_exists( 'wc_get_products' ) ) {
            return null;
        }
        $k = $in_offerta ? 'offerta' : 'ultimo';
        if ( array_key_exists( $k, $cache ) ) {
            return $cache[ $k ];
        }
        $args = [ 'limit' => 1, 'status' => 'publish', 'orderby' => 'date', 'order' => 'DESC' ];
        if ( $in_offerta && function_exists( 'wc_get_product_ids_on_sale' ) ) {
            $ids = array_map( 'absint', (array) wc_get_product_ids_on_sale() );
            if ( $ids ) {
                $args['include'] = $ids;
            }
        }
        $trovati      = wc_get_products( $args );
        $cache[ $k ] = $trovati ? $trovati[0] : null;
        return $cache[ $k ];
    }

    public static function testo_su_fondo( $fondo, $testo ) {
        $lf = self::luminanza( $fondo );
        if ( null === $lf ) {
            return '';
        }
        $rapporto = static function ( $a, $b ) {
            return ( max( $a, $b ) + 0.05 ) / ( min( $a, $b ) + 0.05 );
        };
        $lt = self::luminanza( $testo );
        if ( null !== $lt && $rapporto( $lf, $lt ) >= 4.5 ) {
            return '';
        }
        $chiaro = self::luminanza( 'var(--olo-color-light, #ffffff)' );
        $scuro  = self::luminanza( 'var(--olo-color-dark, #14161c)' );
        $chiaro = null === $chiaro ? 1.0 : $chiaro;
        $scuro  = null === $scuro ? 0.0085 : $scuro;
        return $rapporto( $lf, $chiaro ) >= $rapporto( $lf, $scuro ) ? 'var(--olo-color-light, #ffffff)' : 'var(--olo-color-dark, #14161c)';
    }

    /** I token --olo-color-* come li scrive Olobuild_Style_System::generate_css(), per richiesta. */
    private static function token_colori() {
        static $mappa = null;
        if ( null !== $mappa ) {
            return $mappa;
        }
        $mappa = [];
        if ( ! class_exists( 'Olobuild_Style_System' ) ) {
            return $mappa;
        }
        $ss  = Olobuild_Style_System::instance();
        $sty = $ss->get_styles();
        foreach ( (array) ( $sty['colors'] ?? [] ) as $k => $v ) {
            $mappa[ str_replace( '_', '-', (string) $k ) ] = (string) $v;
        }
        foreach ( Olobuild_Style_System::ruoli_derivati_mancanti( $sty['colors'] ?? [], $ss->get_global_colors() ) as $ruolo => $valore ) {
            $mappa[ $ruolo ] = $valore;
        }
        foreach ( (array) $ss->get_global_colors() as $gc ) {
            if ( ! empty( $gc['id'] ) && ! empty( $gc['value'] ) ) {
                $mappa[ sanitize_html_class( $gc['id'] ) ] = (string) $gc['value'];
            }
        }
        foreach ( Olobuild_Style_System::ALIAS_COLORI as $alias => $valore ) {
            $mappa[ $alias ] = $valore;
        }
        return $mappa;
    }

    /**
     * Convert a hex color + opacity (0-100) to rgba().
     *
     * @param string    $hex     Hex color (e.g. #ff0000).
     * @param int|float $opacity Opacity 0-100.
     * @return string rgba() CSS value or empty string.
     */
    public static function hex_to_rgba( $hex, $opacity = 100 ) {
        $hex = ltrim( trim( (string) $hex ), '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( strlen( $hex ) !== 6 ) {
            return '';
        }
        // Use intval to avoid the falsy-zero bug: parseInt("00",16) = 0 which is valid
        $r = intval( substr( $hex, 0, 2 ), 16 );
        $g = intval( substr( $hex, 2, 2 ), 16 );
        $b = intval( substr( $hex, 4, 2 ), 16 );
        $a = max( 0, min( 1, floatval( $opacity ) / 100 ) );

        if ( $a >= 1 ) {
            return '#' . $hex;
        }
        return "rgba({$r},{$g},{$b},{$a})";
    }

    /**
     * Build an <img> tag with srcset/sizes from a WordPress attachment ID.
     * Falls back to a simple <img> with just the URL if attachment not found.
     *
     * @param int    $attachment_id WP attachment ID.
     * @param string $url          Fallback image URL.
     * @param string $alt          Alt text.
     * @param string $class        CSS classes.
     * @param string $size         WP image size for src (default 'full').
     * @param string $extra_attrs  Additional HTML attributes string.
     * @return string <img> HTML tag.
     */
    /** @var bool La prossima immagine è la candidata LCP (prima della prima sezione). */
    private static $lcp_armato = false;
    /** @var bool La candidata LCP di questa pagina è già stata data. */
    private static $lcp_usato = false;

    /**
     * «fetchpriority hero image» (scheda Performance): il renderer arma la prima
     * sezione della pagina, e la prima immagine che esce senza scelte proprie
     * parte subito (eager) con priorità alta. Una sola per pagina.
     */
    public static function arma_lcp( $on ) {
        self::$lcp_armato = $on && ! self::$lcp_usato;
    }

    /** Vero mentre la prima immagine della prima sezione deve ancora prendersi la precedenza dell'LCP. */
    public static function lcp_armato() {
        return self::$lcp_armato;
    }

    public static function img_srcset( $attachment_id, $url, $alt = '', $class = '', $size = 'full', $extra_attrs = '', $options = [] ) {
        if ( self::$lcp_armato && empty( $options['loading'] ) && empty( $options['fetchpriority'] ) ) {
            $options['loading']       = 'eager';
            $options['fetchpriority'] = 'high';
            self::$lcp_armato         = false;
            self::$lcp_usato          = true;
        }
        $att_id = absint( $attachment_id );
        $src    = esc_url( $url );
        $alt_s  = esc_attr( $alt );
        $cls    = $class ? ' class="' . esc_attr( $class ) . '"' : '';
        $extra  = $extra_attrs ? ' ' . $extra_attrs : '';

        // Loading strategy & fetch priority
        $loading   = ! empty( $options['loading'] ) ? $options['loading'] : 'lazy';
        $priority  = ! empty( $options['fetchpriority'] ) ? ' fetchpriority="' . esc_attr( $options['fetchpriority'] ) . '"' : '';
        $load_attr = ' loading="' . esc_attr( $loading ) . '" decoding="async"' . $priority;

        // If no attachment ID, try to resolve from URL
        if ( $att_id <= 0 && $src ) {
            $resolved = attachment_url_to_postid( $url );
            if ( $resolved ) {
                $att_id = $resolved;
            }
        }

        if ( $att_id > 0 ) {
            $srcset = wp_get_attachment_image_srcset( $att_id, $size );
            $sizes  = wp_get_attachment_image_sizes( $att_id, $size );
            $meta   = wp_get_attachment_metadata( $att_id );
            $w_attr = '';
            $h_attr = '';
            if ( ! empty( $meta['width'] ) ) {
                $w_attr = ' width="' . intval( $meta['width'] ) . '"';
                $h_attr = ' height="' . intval( $meta['height'] ) . '"';
            }

            if ( $srcset ) {
                $responsive_sizes = $sizes ?: '(max-width: 480px) 100vw, (max-width: 768px) 100vw, (max-width: 1200px) 50vw, 33vw';
                return '<img src="' . $src . '" srcset="' . esc_attr( $srcset ) . '" sizes="' . esc_attr( $responsive_sizes ) . '" alt="' . $alt_s . '"' . $cls . $w_attr . $h_attr . $load_attr . $extra . ' />';
            }

            return '<img src="' . $src . '" alt="' . $alt_s . '"' . $cls . $w_attr . $h_attr . $load_attr . $extra . ' />';
        }

        return '<img src="' . $src . '" alt="' . $alt_s . '"' . $cls . $load_attr . $extra . ' />';
    }

    /**
     * Punto focale (object-position / background-position) di un campo immagine.
     * Gemello PHP dell'helper JS `focalPos` (src/utils/focalPoint.js) e del config
     * `focalField` (_shared.js). Legge `<image_key>_object_position` dai settings,
     * con fallback a 'center center'. Il valore è una stringa CSS valida sia per
     * object-position sia per background-position.
     *
     * Difesa CSS: la position è keyword ('center', 'top left') o percentuali
     * ('34% 23%') — non contiene mai caratteri di breakout. Se presenti, scarta.
     *
     * @param array  $settings  Tile settings.
     * @param string $image_key Chiave del campo immagine (es. 'bg_image').
     * @param string $default   Fallback (default 'center center').
     * @return string CSS position già sicura per contesto inline/<style>.
     */
    public static function focal_pos( $settings, $image_key, $default = 'center center' ) {
        return self::css_pos( $settings, $image_key . '_object_position', $default );
    }

    /**
     * Legge una chiave posizione CSS DIRETTA (es. 'object_position' globale delle
     * tile multi-item, o 'bg_position'/'image_position' legacy) con fallback e
     * difesa breakout. Gemello base di focal_pos().
     *
     * @param array  $settings Tile settings.
     * @param string $key      Chiave settings diretta.
     * @param string $default  Fallback.
     * @return string CSS position sicura.
     */
    public static function css_pos( $settings, $key, $default = 'center center' ) {
        $v = isset( $settings[ $key ] ) ? trim( (string) $settings[ $key ] ) : '';
        if ( $v === '' ) {
            return $default;
        }
        if ( preg_match( '#[;{}<>@\\\\"\']|/\*|\*/|[\x00-\x1f]#', $v ) ) {
            return $default;
        }
        return $v;
    }

    /**
     * Parse a spacing value (from FieldSpacing) to CSS shorthand.
     * Accepts: array {top,right,bottom,left}, string 'N', int N.
     * Falls back to $fallback (int) if value is missing/invalid.
     *
     * @param  mixed  $val      The spacing value from tile settings.
     * @param  int    $fallback Default uniform value if $val is empty.
     * @return string CSS shorthand, e.g. "16px 20px 16px 20px".
     */
    public static function spacing_css( $val, $fallback = 0 ) {
        if ( is_array( $val ) ) {
            $t = intval( $val['top'] ?? $fallback );
            $r = intval( $val['right'] ?? $fallback );
            $b = intval( $val['bottom'] ?? $fallback );
            $l = intval( $val['left'] ?? $fallback );
            return "{$t}px {$r}px {$b}px {$l}px";
        }
        $n = ( $val !== '' && $val !== null ) ? intval( $val ) : $fallback;
        return "{$n}px";
    }

    /**
     * Scompone una spaziatura nei suoi 4 lati numerici, accettando il formato
     * nuovo (oggetto del controllo `spacing`), quello scalare e — in ripiego —
     * le vecchie chiavi piatte y/x o singola.
     *
     * Gemello PHP di `toSpacingSides()` (useBoxModel.js). È l'helper da usare
     * quando il renderer deve fare aritmetica su un lato (es. `top - 2`) e non
     * gli basta la shorthand di spacing_css().
     *
     * @param  mixed $val      Valore del campo spacing (array|scalare|vuoto).
     * @param  array $legacy   [ 'y' => mixed, 'x' => mixed, 'all' => mixed ] chiavi piatte storiche.
     * @param  array $fallback [ top, right, bottom, left ] quando non c'è nulla.
     * @return array [ 'top' => int, 'right' => int, 'bottom' => int, 'left' => int ]
     */
    public static function spacing_sides( $val, $legacy = [], $fallback = [ 0, 0, 0, 0 ] ) {
        $fb = array_pad( array_values( (array) $fallback ), 4, 0 );
        // Array VUOTO = "non impostato": si ricade sulle chiavi piatte/fallback.
        if ( is_array( $val ) && count( array_intersect_key( $val, array_flip( [ 'top', 'right', 'bottom', 'left' ] ) ) ) === 0 ) {
            $val = null;
        }
        if ( is_array( $val ) ) {
            return [
                'top'    => intval( $val['top'] ?? $fb[0] ),
                'right'  => intval( $val['right'] ?? $fb[1] ),
                'bottom' => intval( $val['bottom'] ?? $fb[2] ),
                'left'   => intval( $val['left'] ?? $fb[3] ),
            ];
        }
        if ( $val !== null && $val !== '' ) {
            $n = intval( $val );
            return [ 'top' => $n, 'right' => $n, 'bottom' => $n, 'left' => $n ];
        }
        $has = static function ( $v ) {
            return $v !== null && $v !== '';
        };
        $all = $has( $legacy['all'] ?? null ) ? intval( $legacy['all'] ) : null;
        $y   = $has( $legacy['y'] ?? null ) ? intval( $legacy['y'] ) : $all;
        $x   = $has( $legacy['x'] ?? null ) ? intval( $legacy['x'] ) : $all;
        // Chiavi legacy per-lato (es. section: padding_top_custom / padding_bottom_custom).
        $side = static function ( $key, $axis, $fallback ) use ( $legacy, $has ) {
            if ( $has( $legacy[ $key ] ?? null ) ) {
                return intval( $legacy[ $key ] );
            }
            return $axis === null ? $fallback : $axis;
        };
        return [
            'top'    => $side( 'top', $y, $fb[0] ),
            'right'  => $side( 'right', $x, $fb[1] ),
            'bottom' => $side( 'bottom', $y, $fb[2] ),
            'left'   => $side( 'left', $x, $fb[3] ),
        ];
    }

    /**
     * Shorthand CSS dai 4 lati restituiti da spacing_sides().
     *
     * @param  array $sides [ top, right, bottom, left ]
     * @return string "Tpx Rpx Bpx Lpx"
     */
    public static function sides_css( $sides ) {
        return intval( $sides['top'] ?? 0 ) . 'px ' . intval( $sides['right'] ?? 0 ) . 'px '
             . intval( $sides['bottom'] ?? 0 ) . 'px ' . intval( $sides['left'] ?? 0 ) . 'px';
    }

    /**
     * Normalizza una LUNGHEZZA CSS accettando sia il numero nudo sia la stringa
     * con unità. Serve a rendere i renderer indifferenti al controllo che ha
     * scritto il valore: FieldUnit salva "0.2em", il pannello Tipografia salva
     * 0.2 — entrambi devono produrre CSS valido.
     *
     * @param  mixed  $val      Valore grezzo ('0.2em', 0.2, '12', '').
     * @param  string $unit     Unità da applicare quando il valore è numerico.
     * @param  string $fallback CSS restituito se il valore è vuoto/non valido.
     * @return string Lunghezza CSS pronta ('0.2em', '12px') o $fallback.
     */
    /**
     * Le sei cifre esadecimali di un colore, anche quando arriva come TOKEN con
     * riserva: `var(--olo-color-dark, #16263d)` -> `16263d`.
     *
     * Serve ai renderer che devono scomporre il colore in r,g,b per costruire una
     * `rgba()`: a quelli un token da solo non basta, perché il CSS non si può
     * scomporre in PHP. Leggendo la riserva scritta dentro il token, la resa resta
     * esattamente quella di prima invece di cadere su un colore di ripiego.
     *
     * @param mixed  $value    Colore salvato (hex, hex a 3 cifre, o var(--x, #hex)).
     * @param string $fallback Cosa restituire se non si ricava nessun hex.
     * @return string Sei cifre esadecimali SENZA cancelletto, oppure $fallback.
     */
    /**
     * CORNICE DELL'IMMAGINE — proporzione, adattamento e punto focale, in un colpo solo.
     *
     * E' la forma che la tile Immagine ha già e che va estesa ovunque si inserisca
     * un'immagine: si sceglie una maschera di ritaglio (1:1, 16:9, ...), come la foto
     * la riempie, e quale punto resta al centro dell'inquadratura.
     *
     * Chiavi lette (tutte facoltative, tutte con lo stesso schema):
     *   <key>_ratio          'auto' | '16/9' | ... | 'custom'
     *   <key>_ratio_custom   usata solo quando _ratio vale 'custom'
     *   <key>_fit            cover | contain | fill | none | scale-down
     *   <key>_object_position   punto focale (già gestito da focal_pos())
     *
     * @param array  $settings  settings della tile
     * @param string $key       chiave del campo immagine (es. 'cover_image')
     * @param array  $def       default che riproducono la resa ATTUALE della tile:
     *                          [ 'ratio' => 'auto', 'fit' => 'cover', 'pos' => 'center center' ]
     * @return array [ 'contenitore' => 'aspect-ratio: …;', 'immagine' => 'object-fit: …; object-position: …;' ]
     *               Entrambe possono essere stringhe vuote: in quel caso non si
     *               emette niente e la tile rende esattamente come prima.
     */
    public static function image_frame( $settings, $key, $def = [] ) {
        $settings = is_array( $settings ) ? $settings : [];
        $ratio_def = $def['ratio'] ?? 'auto';
        $fit_def   = $def['fit'] ?? '';
        $pos_def   = $def['pos'] ?? 'center center';

        // ── proporzione ──
        $ratio = trim( (string) ( $settings[ $key . '_ratio' ] ?? $ratio_def ) );
        if ( $ratio === 'custom' ) {
            $ratio = trim( (string) ( $settings[ $key . '_ratio_custom' ] ?? '' ) );
        }
        $contenitore = '';
        // Cinque tile storiche salvano la proporzione col DUE PUNTI ('16:9'), che in
        // CSS non e' valido: si normalizza qui, così i valori già salvati continuano
        // a rendere e si può usare un formato solo d'ora in avanti.
        $ratio = str_replace( ':', '/', $ratio );
        // Whitelist stretta: "W/H" oppure un numero. Niente altro finisce nel CSS.
        if ( $ratio !== '' && $ratio !== 'auto'
            && preg_match( '/^\d+(?:\.\d+)?(?:\s*\/\s*\d+(?:\.\d+)?)?$/', $ratio ) ) {
            $contenitore = 'aspect-ratio: ' . str_replace( ' ', '', $ratio ) . ';';
        }

        // ── adattamento + punto focale ──
        $immagine = '';
        $fit = (string) ( $settings[ $key . '_fit' ] ?? $fit_def );
        if ( in_array( $fit, [ 'cover', 'contain', 'fill', 'none', 'scale-down' ], true ) ) {
            $immagine .= 'object-fit: ' . $fit . ';';
        }
        // Il focale si emette solo se c'e' un ritaglio da spostare: con object-fit
        // assente o 'fill' non cambierebbe niente.
        if ( $immagine !== '' && $fit !== 'fill' ) {
            $pos = self::focal_pos( $settings, $key, $pos_def );
            if ( $pos !== '' ) {
                $immagine .= 'object-position: ' . $pos . ';';
            }
        }

        return [ 'contenitore' => $contenitore, 'immagine' => $immagine ];
    }

    public static function hex_digits( $value, $fallback = '' ) {
        $v = trim( (string) $value );
        if ( $v === '' ) {
            return $fallback;
        }
        // Token: il colore della Palette (colore_hex), se no l'hex della riserva dopo la virgola.
        if ( stripos( $v, 'var(' ) === 0 ) {
            $risolto = self::colore_hex( $v );
            if ( '' !== $risolto ) {
                $v = $risolto;
            } elseif ( preg_match( '/#([0-9a-fA-F]{3,8})\s*\)\s*$/', $v, $m ) ) {
                $v = '#' . $m[1];
            }
        }
        $hex = ltrim( $v, '#' );
        if ( strlen( $hex ) === 3 ) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if ( strlen( $hex ) === 8 ) {
            $hex = substr( $hex, 0, 6 );
        }
        return preg_match( '/^[0-9a-fA-F]{6}$/', $hex ) ? $hex : $fallback;
    }

    public static function css_len( $val, $unit = 'px', $fallback = '' ) {
        if ( is_array( $val ) ) {
            return $fallback;
        }
        $v = trim( (string) $val );
        if ( $v === '' ) {
            return $fallback;
        }
        // Già con unità (o parola chiave tipo 'normal'/'inherit'): passa verbatim,
        // ma solo se non contiene caratteri che romperebbero il contesto CSS.
        if ( ! is_numeric( $v ) ) {
            if ( preg_match( '#[;{}<>@\\\\"\']|/\*|\*/|[\x00-\x1f]#', $v ) ) {
                return $fallback;
            }
            return $v;
        }
        $u = preg_match( '/^[a-z%]{1,4}$/i', (string) $unit ) ? $unit : 'px';
        return $v . $u;
    }

    /**
     * Costruisce le proprietà CSS di un BORDO a partire dal controllo standard
     * `type:'border'` — `{ top, right, bottom, left, linked, style, color }` —
     * accettando in ripiego le vecchie chiavi piatte (spessore/stile/colore).
     *
     * Gemello PHP del ponte `fieldLegacyBridge.js`: una tile può passare al
     * controllo completo nell'inspector e il frontend segue senza migrazioni.
     *
     * @param  mixed  $val    Valore del campo bordo (array composito) o null.
     * @param  array  $legacy [ 'width' => mixed, 'style' => string, 'color' => string ]
     *                        valori piatti usati se $val non è un array.
     * @return string Dichiarazioni CSS ('border:1px solid #000;') o '' se inattivo.
     */
    /**
     * Colore di un bordo, indipendentemente dal formato in cui è salvato.
     *
     * Dopo l'uniformazione dei controlli una chiave come `card_border` può
     * contenere la vecchia stringa colore OPPURE l'oggetto del controllo
     * standard. Passare l'oggetto a safe_color_css() darebbe "Array".
     *
     * @param  mixed  $val      Valore della chiave (stringa colore o array bordo).
     * @param  string $fallback Colore da usare se non c'è nulla di valido.
     * @return string Colore sicuro per il contesto CSS.
     */
    /**
     * True se l'array di un bordo contiene qualcosa di davvero impostato
     * (almeno un lato > 0 oppure un colore). Serve a distinguere il valore
     * "non toccato" (`[]`) da un bordo azzerato di proposito.
     *
     * @param  mixed $val Valore del campo bordo.
     * @return bool
     */
    public static function border_is_set( $val ) {
        if ( ! is_array( $val ) ) {
            return $val !== null && $val !== '';
        }
        if ( trim( (string) ( $val['color'] ?? '' ) ) !== '' ) {
            return true;
        }
        foreach ( [ 'top', 'right', 'bottom', 'left' ] as $side ) {
            if ( intval( $val[ $side ] ?? 0 ) > 0 ) {
                return true;
            }
        }
        return false;
    }

    public static function border_color( $val, $fallback = '' ) {
        if ( is_array( $val ) ) {
            $c = self::safe_color( $val['color'] ?? '' );
            return $c !== '' ? $c : $fallback;
        }
        $c = self::safe_color( $val );
        return $c !== '' ? $c : $fallback;
    }

    public static function border_css( $val, $legacy = [] ) {
        // Un array VUOTO (o senza alcun valore utile) significa "non impostato":
        // va ignorato per ricadere sulle chiavi piatte. Diverse tile hanno già
        // `'border' => []` nei default e senza questo controllo il bordo storico
        // sparirebbe.
        if ( is_array( $val ) && ! self::border_is_set( $val ) ) {
            $val = null;
        }
        if ( is_array( $val ) ) {
            $t     = max( 0, intval( $val['top'] ?? 0 ) );
            $r     = max( 0, intval( $val['right'] ?? 0 ) );
            $b     = max( 0, intval( $val['bottom'] ?? 0 ) );
            $l     = max( 0, intval( $val['left'] ?? 0 ) );
            $style = trim( (string) ( $val['style'] ?? 'solid' ) );
            $color = self::safe_color( $val['color'] ?? '' );
        } else {
            $w     = max( 0, intval( $legacy['width'] ?? 0 ) );
            $t     = $w;
            $r     = $w;
            $b     = $w;
            $l     = $w;
            $style = trim( (string) ( $legacy['style'] ?? 'solid' ) );
            $color = self::safe_color( $legacy['color'] ?? '' );
        }
        if ( $color === '' || ( $t === 0 && $r === 0 && $b === 0 && $l === 0 ) ) {
            return '';
        }
        if ( ! preg_match( '/^(solid|dashed|dotted|double|groove|ridge|inset|outset|none|hidden)$/', $style ) ) {
            $style = 'solid';
        }
        if ( $t === $r && $r === $b && $b === $l ) {
            return "border:{$t}px {$style} {$color};";
        }
        $css = '';
        if ( $t ) { $css .= "border-top:{$t}px {$style} {$color};"; }
        if ( $r ) { $css .= "border-right:{$r}px {$style} {$color};"; }
        if ( $b ) { $css .= "border-bottom:{$b}px {$style} {$color};"; }
        if ( $l ) { $css .= "border-left:{$l}px {$style} {$color};"; }
        return $css;
    }

    /**
     * IL COLORE DI UN TERMINE (pallini dei colori del negozio, scelta del colore nella Quick View).
     *
     * WooCommerce non salva un colore per i termini degli attributi: si prende quello che un plugin dei colori ha
     * scritto nei meta del termine, se c'è, altrimenti si ricava dal nome («Nero», «Grigio fumo», «Navy»).
     * Il filtro `olobuild_colore_termine` permette di correggerlo. '' = colore sconosciuto (niente pallino).
     *
     * @param WP_Term $term termine di un attributo (pa_colore, pa_color…)
     * @return string colore CSS (#rrggbb) o ''
     */
    public static function colore_termine( $term ) {
        if ( ! $term || empty( $term->term_id ) ) {
            return '';
        }
        $c = '';
        foreach ( [ 'color', 'colore', 'colour', 'swatch_color', 'product_attribute_color', 'pa_color', '_swatch_color', 'term_color' ] as $chiave ) {
            $v = trim( (string) get_term_meta( $term->term_id, $chiave, true ) );
            if ( preg_match( '/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $v ) ) {
                $c = $v;
                break;
            }
        }
        if ( '' === $c ) {
            $c = self::colore_da_nome( $term->name );
        }
        if ( '' === $c ) {
            $c = self::colore_da_nome( str_replace( '-', ' ', $term->slug ) );
        }
        return (string) apply_filters( 'olobuild_colore_termine', $c, $term );
    }

    /** Il colore di un nome («Grigio fumo» → grigio): prima il nome intero, poi parola per parola. */
    public static function colore_da_nome( $nome ) {
        static $tinte = [
            'nero' => '#1d1d1f', 'black' => '#1d1d1f', 'antracite' => '#383b3f', 'grafite' => '#45484d', 'bianco' => '#f7f7f5',
            'white' => '#f7f7f5', 'avorio' => '#f3eddc', 'panna' => '#f2ead3', 'crema' => '#efe3c6', 'cream' => '#efe3c6',
            'grigio' => '#8a8d91', 'grey' => '#8a8d91', 'gray' => '#8a8d91', 'fumo' => '#6b6e72', 'argento' => '#c3c6ca',
            'silver' => '#c3c6ca', 'rosso' => '#c62f2b', 'red' => '#c62f2b', 'bordeaux' => '#6d1a2a', 'vinaccia' => '#5e1f2c',
            'burgundy' => '#6d1a2a', 'corallo' => '#ef6f5e', 'rosa' => '#e8a2b6', 'pink' => '#e8a2b6', 'cipria' => '#e9c6c0',
            'fucsia' => '#d4247c', 'arancio' => '#ea7a2a', 'arancione' => '#ea7a2a', 'orange' => '#ea7a2a', 'giallo' => '#f2c230',
            'yellow' => '#f2c230', 'senape' => '#c9a227', 'ocra' => '#c58d31', 'oro' => '#c9a54b', 'gold' => '#c9a54b',
            'verde' => '#3f7d4e', 'green' => '#3f7d4e', 'oliva' => '#6b6f32', 'olive' => '#6b6f32', 'salvia' => '#9bab8e',
            'sage' => '#9bab8e', 'smeraldo' => '#13795b', 'menta' => '#a8d8c1', 'bosco' => '#2f4f37', 'blu' => '#2a4f9e',
            'blue' => '#2a4f9e', 'navy' => '#1f2a44', 'notte' => '#1f2a44', 'marina' => '#1f2f4f', 'azzurro' => '#6fa8dc',
            'celeste' => '#a9cfe8', 'turchese' => '#2fb3ad', 'petrolio' => '#155e6b', 'teal' => '#1d7874', 'viola' => '#6c3f97',
            'purple' => '#6c3f97', 'lilla' => '#b39ad1', 'lavanda' => '#b7a7d6', 'prugna' => '#5b2c4f', 'marrone' => '#6b4329',
            'brown' => '#6b4329', 'cioccolato' => '#4a2c1d', 'caffe' => '#5a3a24', 'cognac' => '#9a5b2e', 'cuoio' => '#a8754a',
            'tabacco' => '#7a5230', 'camel' => '#b98a57', 'beige' => '#d8c3a5', 'sabbia' => '#d5c09a', 'sand' => '#d5c09a',
            'tortora' => '#a99a8a', 'taupe' => '#8b7d70', 'naturale' => '#d9c7a7', 'bronzo' => '#8c6239', 'rame' => '#b26a3c',
        ];
        $n = strtolower( remove_accents( trim( (string) $nome ) ) );
        if ( '' === $n ) {
            return '';
        }
        if ( isset( $tinte[ $n ] ) ) {
            return $tinte[ $n ];
        }
        foreach ( preg_split( '/[\s\/,+-]+/', $n ) as $parola ) {
            if ( isset( $tinte[ $parola ] ) ) {
                return $tinte[ $parola ];
            }
        }
        return '';
    }
}
