<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

abstract class Olobuild_Tile_Base {

    protected $type     = '';
    protected $name     = '';
    protected $icon     = '';
    protected $category = 'general';
    protected $defaults = [];
    /**
     * Tile ritirata dall'elenco (5/12/2026): resta registrata e rende le pagine che la usano, ma non si propone più
     * nel pannello delle tile. Serve alle tile senza config JS (quelle dei software OLO che passano solo dal PHP):
     * per le altre basta `hidden: true` nel config. La rotta /tiles lo riporta, paletteTiles lo rispetta.
     */
    protected $hidden   = false;

    /** Tracks whether the delegated-events footer script has been enqueued. */
    private static $delegated_events_enqueued = false;

    /** Librerie di icone già lette in questa richiesta (vedi libreria_icone()). */
    private static $librerie_icone = [];

    /**
     * L'id del nodo (la tile nel template) che il renderer sta per rendere: lo imposta
     * Olobuild_Frontend_Renderer subito prima di render(). Le tile lo leggono all'inizio
     * di render(), prima di rendere altro (un template annidato lo cambierebbe).
     */
    public static $nodo_in_resa = '';

    /**
     * Un identificativo della tile che resta uguale fra un caricamento e l'altro, per
     * ciò che il browser deve ricordare (un popup già visto). L'id casuale dei selettori
     * cambia a ogni pagina: usato come chiave, «una volta per sessione» non limitava niente.
     * Senza id del nodo (anteprime fuori template) ripiega sulle impostazioni.
     */
    protected function chiave_stabile( $settings ) {
        $nodo = (string) self::$nodo_in_resa;
        if ( '' === $nodo ) {
            $s = is_array( $settings ) ? $settings : [];
            unset( $s['_builder_mode'] );
            $nodo = (string) wp_json_encode( $s );
        }
        return substr( md5( $this->type . '|' . $nodo ), 0, 12 );
    }

    /**
     * Funzione JS (un'espressione, da chiamare subito) che sposta un elemento in document.body.
     *
     * Il contenitore del template (.olo-template) esce a tutta larghezza con un transform, e un
     * antenato con transform fa da riferimento a ogni position:fixed che contiene: un velo «a
     * tutto schermo» copriva il template intero e scorreva con la pagina. Nel body il fixed torna
     * alla finestra. Fuori dal template però i token --olo-* non valgono, o vale quello di :root
     * (su mosaic un altro primario): l'elemento se li porta dietro, col font che ereditava.
     * Solo sul sito: nel canvas del builder l'elemento resta dov'è.
     *
     * Nello script della tile: (<?php echo self::js_nel_body(); ?>)(el);
     */
    public static function js_nel_body() {
        return 'function(el){'
            . 'if(!el){return;}'
            . 'if(el.parentNode===document.body){return;}'
            . 'var cs=getComputedStyle(el),i,p,v;'
            // Tutti i token che il browser elenca, poi i principali per chi non elenca le custom property.
            . 'for(i=0;i<cs.length;i++){p=cs[i];if(p.indexOf("--olo-")===0){el.style.setProperty(p,cs.getPropertyValue(p));}}'
            . 'p=["--olo-color-primary","--olo-color-primary-contrast","--olo-color-text","--olo-color-text-muted","--olo-color-background","--olo-color-surface","--olo-color-border","--olo-color-muted","--olo-font-family","--olo-font-family-heading"];'
            . 'for(i=0;i<p.length;i++){v=cs.getPropertyValue(p[i]);if(v){el.style.setProperty(p[i],v);}}'
            . 'el.style.fontFamily=cs.fontFamily;'
            . 'document.body.appendChild(el);'
            . '}';
    }

    /**
     * Funzione JS (un'espressione, da chiamare subito) che toglie il transform ai template che
     * contengono l'elemento, a parità di posizione: left:50% + translateX(-50%) diventano due
     * margini negativi (stesso conto, anche contro i margin:auto !important dei temi a blocchi)
     * e isolation:isolate tiene il contesto di sovrapposizione che il transform creava.
     *
     * Per i menu messi nel corpo della pagina: barra sticky, pannello mobile, velo e ricerca
     * sono position:fixed legati alla radice della tile da CSS e da stati (.uid.olo-mm-mob-active),
     * quindi non si possono spostare nel body come gli altri. Se il template non torna allo
     * stesso rettangolo, lo stile si ripristina. Nella zona header il template non ha transform:
     * nessun effetto. Solo sul sito.
     *
     * Nello script della tile: (<?php echo self::js_sgancia_template(); ?>)(root);
     */
    public static function js_sgancia_template() {
        return 'function(el){'
            . 'var t=el?el.closest(".olo-template"):null,s,prima,r0,r1;'
            . 'while(t){'
            . 'if(getComputedStyle(t).transform!=="none"){'
            . 'prima=t.getAttribute("style");r0=t.getBoundingClientRect();s=t.style;'
            . 's.setProperty("transform","none","important");s.setProperty("left","auto","important");s.setProperty("width","auto","important");'
            . 's.setProperty("margin-left","calc(50% - 50vw)","important");s.setProperty("margin-right","calc(50% - 50vw)","important");'
            . 's.setProperty("isolation","isolate");'
            . 'r1=t.getBoundingClientRect();'
            . 'if(Math.abs(r1.left-r0.left)>1||Math.abs(r1.width-r0.width)>1){if(prima===null){t.removeAttribute("style");}else{t.setAttribute("style",prima);}}'
            . '}'
            . 't=t.parentElement?t.parentElement.closest(".olo-template"):null;'
            . '}'
            . '}';
    }

    public function get_type() {
        return $this->type;
    }

    public function get_name() {
        return $this->name;
    }

    public function get_icon() {
        return $this->icon;
    }

    public function get_category() {
        return $this->category;
    }

    public function is_hidden() {
        return (bool) $this->hidden;
    }

    public function get_defaults() {
        return $this->defaults;
    }

    /**
     * Returns control definitions for the tile settings panel.
     * Each control: [ 'key' => string, 'type' => string, 'label' => string, 'default' => mixed ]
     */
    abstract public function get_controls();

    /**
     * Renders the frontend HTML for this tile.
     */
    /**
     * Render del tile.
     *
     * @param array $settings Settings del tile (tile.settings).
     *
     * Nota: dal v3.18+, il frontend renderer passa anche `$style` (tile.style)
     * come secondo argomento. I tile che vogliono usare `style.bg` come fallback
     * al loro `settings.bg_*` (es. iconbox, hero) devono dichiarare l'override:
     *   public function render( $settings, $style = [] ) { ... }
     * I tile che ignorano il secondo argomento (la maggioranza) funzionano
     * identici — PHP scarta silenziosamente i parametri extra.
     */
    abstract public function render( $settings );

    /**
     * Build a CSS style string from key-value pairs, skipping empty values.
     * Prevents invalid CSS like "color: ;" when a value is empty.
     *
     * @param array $pairs [ 'property' => 'value', ... ]
     * @return string e.g. "color: #fff; background: #000"
     */
    protected function build_style( $pairs ) {
        $parts = [];
        foreach ( $pairs as $prop => $value ) {
            $v = trim( (string) $value );
            if ( $v !== '' ) {
                $parts[] = $prop . ': ' . esc_attr( $v );
            }
        }
        return implode( '; ', $parts );
    }

    /**
     * Return escaped color value or empty string.
     * Use in HTML attribute context (data-color="...").
     * For CSS inline context (style="color:...") use safe_color_css() instead.
     */
    protected function safe_color( $value ) {
        $v = trim( (string) $value );
        return $v !== '' ? esc_attr( $v ) : '';
    }

    /**
     * Sanitize rich-text HTML for safe output preserving inline color styles.
     * WordPress `safecss_filter_attr` (used inside `wp_kses_post`) rejects
     * `color: rgb(r,g,b)` because its regex disallows commas in values —
     * Tiptap's parseHTML fallback can emit `style="color: rgb(...)"` when
     * the browser normalizes the inline color, so we convert any rgb/rgba
     * in CSS color properties to #hex (with alpha as 8-digit hex if needed)
     * BEFORE handing the string to wp_kses_post.
     */
    protected function safe_richtext_content( $html ) {
        if ( empty( $html ) || ! is_string( $html ) ) return '';
        $html = preg_replace_callback(
            '/(color|background-color|border-color|outline-color|text-decoration-color|caret-color|column-rule-color)\s*:\s*rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)(?:\s*,\s*([\d.]+))?\s*\)/i',
            function( $m ) {
                $r = max( 0, min( 255, intval( $m[2] ) ) );
                $g = max( 0, min( 255, intval( $m[3] ) ) );
                $b = max( 0, min( 255, intval( $m[4] ) ) );
                if ( isset( $m[5] ) && $m[5] !== '' ) {
                    $a = max( 0.0, min( 1.0, floatval( $m[5] ) ) );
                    if ( $a < 1.0 ) {
                        $a_int = (int) round( $a * 255 );
                        return $m[1] . ': ' . sprintf( '#%02x%02x%02x%02x', $r, $g, $b, $a_int );
                    }
                }
                return $m[1] . ': ' . sprintf( '#%02x%02x%02x', $r, $g, $b );
            },
            $html
        );
        return wp_kses_post( $html );
    }

    /**
     * Validate and return a CSS-safe color value, or empty string.
     * Use inside style="" attributes and <style> blocks.
     * Prevents CSS injection by allowing only valid color formats.
     */
    protected function safe_color_css( $value ) {
        $v = trim( (string) $value );
        if ( $v === '' ) return '';
        // Allow: #hex, rgb(), rgba(), hsl(), hsla(), CSS variables, color-mix(), named colors, transparent/inherit/initial/currentColor
        // 1.4.1435: anche una variabile con un'altra variabile di riserva, var(--mps-st-tinta, var(--olo-color-primary)) —
        // il «colore dello stato» del Pro Slider: prima veniva scartata e il livello restava senza colore (Due mani).
        if ( preg_match( '/^(#[0-9a-fA-F]{3,8}|rgba?\(\s*[\d\s,.%\/]+\)|hsla?\(\s*[\d\s,.%\/deg]+\)|var\(\s*--[\w-]+(?:\s*,\s*[^();{}<>\"\']+)?\)|var\(\s*--[\w-]+\s*,\s*var\(\s*--[\w-]+(?:\s*,\s*[^();{}<>\"\']+)?\)\s*\)|color-mix\([^;{}<>]*\)|transparent|inherit|initial|currentColor|[a-zA-Z]{3,20})$/', $v ) ) {
            return $v;
        }
        return '';
    }

    /**
     * Risolve il valore di un campo "famiglia font" in CSS pronto.
     * Gemello PHP di resolveFontFamily (oloTileDefaults.js) — UNICA mappa dei
     * valori-ruolo legacy ('serif','sans','mono','heading','body') salvati
     * dalle vecchie select per-tile. Il formato nuovo (type 'font') salva CSS
     * pronto: var(--olo-font-family-…) per i ruoli, "'Poppins', sans-serif"
     * per font specifici, '' = eredita.
     *
     * @param string $value      Valore salvato.
     * @param array  $legacy_map Mappa per-tile opzionale che sovrascrive i ruoli
     *                           legacy con gli stack storici della tile.
     * @return string font-family CSS-safe, '' se da ereditare.
     */
    protected function resolve_font_family( $value, $legacy_map = [] ) {
        $v = trim( (string) $value );
        if ( $v === '' ) return '';
        if ( $v === 'inherit' ) return 'inherit';
        if ( ! empty( $legacy_map[ $v ] ) ) return $legacy_map[ $v ];
        static $roles = [
            'body'       => "var(--olo-font-family, 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif)",
            'sans'       => "var(--olo-font-family, 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif)",
            'sans-serif' => "var(--olo-font-family, 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif)",
            'heading'    => "var(--olo-font-family-heading, Georgia, 'Times New Roman', serif)",
            'serif'      => "var(--olo-font-family-heading, 'Playfair Display', Georgia, serif)",
            'mono'       => "var(--olo-font-family-mono, ui-monospace, 'SF Mono', Menlo, Consolas, monospace)",
        ];
        if ( isset( $roles[ $v ] ) ) return $roles[ $v ];
        // Il token di ruolo SENZA ripiego, come lo salva il campo «Carattere» (Titoli, Monospazio): dove la
        // tipografia globale non sceglie un carattere la variabile vale «initial» e la dichiarazione ereditava il
        // testo (la citazione «Editoriale con grazie» usciva senza grazie). Prende il ripiego del suo ruolo. Il
        // token del Testo resta com'è: ereditare il testo del sito è proprio il suo ripiego giusto.
        static $token_ruolo = [
            'var(--olo-font-family-heading)' => 'heading',
            'var(--olo-font-family-mono)'    => 'mono',
        ];
        $compatto = preg_replace( '/\s+/', '', $v );
        if ( isset( $token_ruolo[ $compatto ] ) ) {
            $ruolo = $token_ruolo[ $compatto ];
            return ! empty( $legacy_map[ $ruolo ] ) ? $legacy_map[ $ruolo ] : $roles[ $ruolo ];
        }
        // CSS pronto: consenti solo caratteri leciti per un font-family
        // (lettere, cifre, spazi, virgole, apici, trattini, parentesi per var()).
        if ( preg_match( '/^[\w\s,\'"()\-]+$/u', $v ) && strpos( $v, '--' ) === false ) {
            return $v;
        }
        if ( preg_match( '/^var\(\s*--[\w-]+(?:\s*,\s*[^;{}<>]+)?\)$/', $v ) ) {
            return $v;
        }
        return '';
    }

    /**
     * Peso del carattere dal controllo tipografia, CSS-safe. '' = non impostato
     * (il testo tiene il peso che la tile gli dà di suo). Accetta i numeri
     * 100–900 e le parole chiave; tutto il resto viene scartato.
     *
     * @param mixed $value Valore salvato ('700', 700, 'bold', '').
     * @return string Peso valido o ''.
     */
    protected function font_weight_css( $value ) {
        $v = trim( (string) $value );
        return preg_match( '/^(?:[1-9]00|normal|bold|lighter|bolder)$/', $v ) ? $v : '';
    }

    /**
     * Le dichiarazioni CSS di un controllo `type:'typography'` salvato con le chiavi della convenzione
     * {prefisso}_font_family, _font_size, _font_weight, _text_transform, _letter_spacing, _line_height, _italic,
     * _color. Solo quelle impostate: coi campi vuoti la parte resta disegnata com'era, senza migrazioni. Va dopo le
     * dichiarazioni di sempre della parte, così le sostituisce. Il colore scelto toglie l'opacità di attenuazione.
     *
     * @param array  $s        Impostazioni della tile.
     * @param string $prefisso Prefisso delle chiavi.
     * @param array  $chiavi   Chiavi fuori convenzione, per nome di proprietà (es. [ 'family' => 'vf_font_family' ]).
     * @return string Dichiarazioni CSS, '' se nessuna è impostata.
     */
    protected function tipografia_css( $s, $prefisso, $chiavi = [] ) {
        $k   = array_merge( [
            'family'        => $prefisso . '_font_family',
            'size'          => $prefisso . '_font_size',
            'weight'        => $prefisso . '_font_weight',
            'transform'     => $prefisso . '_text_transform',
            'letterSpacing' => $prefisso . '_letter_spacing',
            'lineHeight'    => $prefisso . '_line_height',
            'italic'        => $prefisso . '_italic',
            'color'         => $prefisso . '_color',
        ], $chiavi );
        $css = '';
        $ff  = $this->resolve_font_family( $s[ $k['family'] ] ?? '' );
        if ( '' !== $ff ) {
            $css .= 'font-family:' . $ff . ';';
        }
        $fs = Olobuild_Tile_Utils::css_len( $s[ $k['size'] ] ?? '', 'px' );
        if ( '' !== $fs ) {
            $css .= 'font-size:' . $fs . ';';
        }
        $fw = $this->font_weight_css( $s[ $k['weight'] ] ?? '' );
        if ( '' !== $fw ) {
            $css .= 'font-weight:' . $fw . ';';
        }
        $tt = (string) ( $s[ $k['transform'] ] ?? '' );
        if ( in_array( $tt, [ 'none', 'uppercase', 'lowercase', 'capitalize' ], true ) ) {
            $css .= 'text-transform:' . $tt . ';';
        }
        $ls = Olobuild_Tile_Utils::css_len( $s[ $k['letterSpacing'] ] ?? '', 'px' );
        if ( '' !== $ls ) {
            $css .= 'letter-spacing:' . $ls . ';';
        }
        $lh = $s[ $k['lineHeight'] ] ?? '';
        if ( is_numeric( $lh ) && (float) $lh > 0 ) {
            $css .= 'line-height:' . (float) $lh . ';';
        }
        if ( ! empty( $s[ $k['italic'] ] ) ) {
            $css .= 'font-style:italic;';
        }
        $col = $this->safe_color_css( $s[ $k['color'] ] ?? '' );
        if ( $col ) {
            $css .= 'color:' . $col . ';opacity:1;';
        }
        return $css;
    }

    /**
     * Regole per dispositivo di un campo `responsive: true` dell'inspector, che
     * salva `<chiave>_tablet_landscape`, `_tablet`, `_mobile_landscape`, `_mobile`.
     * Una media query per ogni dispositivo che ha un valore, dalla più larga alla
     * più stretta: a parità di selettore vince l'ultima, cioè il dispositivo più
     * piccolo — la stessa cascata del canvas (useResponsiveValue.js).
     * Senza questo il selettore del dispositivo accanto al campo salvava valori
     * che nessuno leggeva. Soglie standard (come section-header).
     *
     * @param array    $s        Settings della tile.
     * @param string   $key      Chiave base (es. 'alignment').
     * @param string   $selector Selettore CSS (già sicuro: classe generata dalla tile).
     * @param callable $decl     Valore salvato → dichiarazioni CSS ('' = nessuna).
     * @return string CSS senza <style>, '' se nessun dispositivo ha un valore.
     */
    protected function css_per_dispositivo( $s, $key, $selector, $decl ) {
        $soglie = [ 'tablet_landscape' => 1200, 'tablet' => 960, 'mobile_landscape' => 640, 'mobile' => 480 ];
        $css    = '';
        foreach ( $soglie as $dispositivo => $px ) {
            $v = $s[ $key . '_' . $dispositivo ] ?? '';
            if ( $v === '' || $v === null ) {
                continue;
            }
            $d = (string) call_user_func( $decl, $v );
            if ( $d !== '' ) {
                $css .= '@media (max-width:' . $px . 'px){' . $selector . '{' . $d . '}}';
            }
        }
        return $css;
    }

    /**
     * Per css_per_dispositivo() sulle «Colonne» di una griglia CSS: N colonne uguali (1…$max).
     * !important: le tile hanno ripieghi responsive fissi (e a volte la griglia in linea), e il
     * valore scelto per il dispositivo deve vincere su quelli. Senza valore restano i ripieghi.
     */
    /**
     * Colonne che si adattano alla colonna della pagina: al massimo $n, mai più strette di $min px. In una colonna
     * stretta le schede vanno a capo da sole invece di ridursi a una parola per riga (Testimonianza, Process Steps:
     * 16 nov 2026). Valore per grid-template-columns.
     */
    protected function colonne_adattive( $n, $gap, $min = 180 ) {
        $n   = max( 1, (int) $n );
        $gap = max( 0, (int) $gap );
        return 'repeat(auto-fill,minmax(max(' . (int) $min . 'px,calc((100% - ' . ( ( $n - 1 ) * $gap ) . 'px) / ' . $n . ')),1fr))';
    }

    protected function decl_colonne( $max ) {
        return function ( $v ) use ( $max ) {
            $n = max( 1, min( (int) $max, absint( $v ) ) );
            return 'grid-template-columns:repeat(' . $n . ',minmax(0,1fr)) !important';
        };
    }

    /** Come decl_colonne() per le griglie UIkit (uk-child-width-1-N): la larghezza dei figli. */
    protected function decl_larghezza_figli( $max ) {
        return function ( $v ) use ( $max ) {
            $n = max( 1, min( (int) $max, absint( $v ) ) );
            return 'width:calc(100% * 1 / ' . $n . '.001) !important';
        };
    }

    /**
     * Convert a color (hex, rgb, rgba) to "r,g,b" triplet for use inside rgba().
     * V3.26.0 — shared helper used by audacious preset extra CSS.
     *
     * @param string $color
     * @return string e.g. "255,106,42"
     */
    protected function color_to_rgb( $color ) {
        $color = trim( (string) $color );
        if ( preg_match( '/^#([0-9a-f]{3})$/i', $color, $m ) ) {
            $h = $m[1];
            $r = hexdec( $h[0] . $h[0] );
            $g = hexdec( $h[1] . $h[1] );
            $b = hexdec( $h[2] . $h[2] );
            return "{$r},{$g},{$b}";
        }
        if ( preg_match( '/^#([0-9a-f]{6})$/i', $color, $m ) ) {
            $h = $m[1];
            $r = hexdec( substr( $h, 0, 2 ) );
            $g = hexdec( substr( $h, 2, 2 ) );
            $b = hexdec( substr( $h, 4, 2 ) );
            return "{$r},{$g},{$b}";
        }
        if ( preg_match( '/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/i', $color, $m ) ) {
            return "{$m[1]},{$m[2]},{$m[3]}";
        }
        // Token della Palette (var(--olo-color-*)): il suo colore, non più un grigio a caso
        $hex = Olobuild_Tile_Utils::colore_hex( $color );
        if ( '' !== $hex ) {
            return hexdec( substr( $hex, 1, 2 ) ) . ',' . hexdec( substr( $hex, 3, 2 ) ) . ',' . hexdec( substr( $hex, 5, 2 ) );
        }
        return '128,128,128';
    }

    /**
     * Mix a color with white (lighten) or black (darken). Amount: 0..1.
     */
    protected function color_mix( $color, $amount, $with_white ) {
        $rgb_str = $this->color_to_rgb( $color );
        list( $r, $g, $b ) = array_map( 'intval', explode( ',', $rgb_str ) );
        if ( $with_white ) {
            $r = round( $r + ( 255 - $r ) * $amount );
            $g = round( $g + ( 255 - $g ) * $amount );
            $b = round( $b + ( 255 - $b ) * $amount );
        } else {
            $r = round( $r * ( 1 - $amount ) );
            $g = round( $g * ( 1 - $amount ) );
            $b = round( $b * ( 1 - $amount ) );
        }
        return sprintf( '#%02x%02x%02x', max( 0, min( 255, $r ) ), max( 0, min( 255, $g ) ), max( 0, min( 255, $b ) ) );
    }

    protected function color_lighten( $c, $a ) { return $this->color_mix( $c, $a, true ); }
    protected function color_darken( $c, $a )  { return $this->color_mix( $c, $a, false ); }

    /**
     * Sanitize a CSS selector to make a valid CSS identifier suffix
     * (used for keyframes and animation names tied to a preset).
     */
    protected function preset_uid( $sel ) {
        return preg_replace( '/[^a-z0-9-]/i', '', (string) $sel );
    }

    /**
     * Build CSS for the 11 "wow effects" controls shared via wowEffectsFields()
     * helper (defined in src/config/elements/_shared.js). Each tile that uses the
     * audacious presets includes this helper in its style fields and calls this
     * method during render to emit the corresponding CSS — backdrop-filter,
     * border-style, font-family, transform rotate/perspective/tilt, glow-pulse
     * keyframe animation, title text-shadow glow, scanlines via background-image.
     *
     * Replaces hardcoded `!important` CSS that previously lived in each tile's
     * get_preset_extra_css() block — so every effect is now driven by an
     * inspector control and can be tweaked or disabled after picking a preset.
     *
     * The `wow_disable` toggle short-circuits the entire output: the user can
     * keep a wow preset's colors/typography but strip the special effects.
     *
     * @param array  $s        Tile settings.
     * @param string $sel      Base CSS selector for the wrapper (e.g. "#tile-123").
     * @param string $title    CSS selector (within $sel) for the title element. Pass '' to skip title glow.
     * @return string CSS (no <style> wrapper) — empty when wow_disable is on.
     */
    protected function build_wow_effects_css( $s, $sel, $title = '' ) {
        if ( ! empty( $s['wow_disable'] ) ) return '';

        $blur     = max( 0, min( 40, intval( $s['wow_backdrop_blur'] ?? 0 ) ) );
        $sat      = max( 100, min( 200, intval( $s['wow_backdrop_saturate'] ?? 100 ) ) );
        $bstyle_a = [ 'solid', 'dashed', 'dotted', 'double' ];
        $bstyle   = in_array( $s['wow_border_style'] ?? 'solid', $bstyle_a, true ) ? ( $s['wow_border_style'] ?? 'solid' ) : 'solid';
        $font_map = [
            'inherit'   => 'inherit',
            'monospace' => 'ui-monospace, SFMono-Regular, Menlo, monospace',
            'serif'     => 'Georgia, "Times New Roman", serif',
            'sans'      => '"Helvetica Neue", Helvetica, Arial, sans-serif',
        ];
        $font_key = $s['wow_font_family'] ?? 'inherit';
        $font     = $font_map[ $font_key ] ?? 'inherit';
        $rot      = max( -10, min( 10, floatval( $s['wow_rotation'] ?? 0 ) ) );
        $persp    = max( 0, min( 2000, intval( $s['wow_perspective'] ?? 0 ) ) );
        $tilt_x   = max( -10, min( 10, floatval( $s['wow_tilt_x'] ?? 0 ) ) );
        $glow     = ! empty( $s['wow_glow_pulse'] );
        $t_glow   = ! empty( $s['wow_title_glow'] );
        $scan     = ! empty( $s['wow_scanlines'] );
        $speed    = absint( $s['effect_speed'] ?? 0 );
        $color_in = $s['effect_color'] ?? '';
        $color    = $color_in ? $this->safe_color_css( $color_in ) : '';
        $uid      = $this->preset_uid( $sel );
        // Le trasparenze con color-mix: valgono anche coi colori della palette (var(--olo-color-…)), che color_to_rgb
        // non sa leggere; senza colore scelto, il primario del sito (prima un arancio scritto a mano, 16 nov 2026).
        $mix      = function ( $c, $alfa ) { return 'color-mix(in srgb, ' . $c . ' ' . round( floatval( $alfa ) * 100, 1 ) . '%, transparent)'; };
        // «Intensità effetto» (effect_intensity, 14 tile): prima nessun renderer la leggeva.
        // Scala bagliori e linee di scansione; «medio» = i valori di sempre.
        $int_map  = [ 'subtle' => 0.6, 'low' => 0.6, 'medium' => 1.0, 'high' => 1.6, 'intense' => 1.6, 'strong' => 1.6 ];
        $k        = $int_map[ $s['effect_intensity'] ?? 'medium' ] ?? 1.0;
        // Con «medio» si riscrive il valore di sempre, carattere per carattere.
        $px       = function ( $v ) use ( $k ) { return 1.0 === $k ? $v : (string) round( floatval( $v ) * $k, 1 ); };
        $al       = function ( $v ) use ( $k ) { return 1.0 === $k ? $v : (string) round( min( 1, floatval( $v ) * $k ), 3 ); };

        $css = '';

        $main_props = [];
        if ( $blur > 0 || $sat > 100 ) {
            $main_props[] = "backdrop-filter: blur({$blur}px) saturate({$sat}%)";
            $main_props[] = "-webkit-backdrop-filter: blur({$blur}px) saturate({$sat}%)";
        }
        if ( $bstyle !== 'solid' ) {
            $main_props[] = "border-style: {$bstyle}";
        }
        if ( $font !== 'inherit' ) {
            $main_props[] = "font-family: {$font}";
        }
        $tf = [];
        if ( $persp > 0 )            $tf[] = "perspective({$persp}px)";
        if ( abs( $tilt_x ) > 0.01 ) $tf[] = "rotateX({$tilt_x}deg)";
        if ( abs( $rot ) > 0.01 )    $tf[] = "rotate({$rot}deg)";
        if ( $tf ) $main_props[] = 'transform: ' . implode( ' ', $tf );

        if ( $main_props ) {
            $css .= $sel . '{' . implode( ';', $main_props ) . ';}';
        }

        if ( $scan ) {
            $sc_c   = $color ?: 'var(--olo-color-success, #22c55e)';
            $sc_l   = $mix( $sc_c, $al( '0.06' ) );
            $css   .= $sel . "{background-image:repeating-linear-gradient(0deg,transparent 0,transparent 2px,{$sc_l} 2px,{$sc_l} 3px);}";
        }

        if ( $glow ) {
            $g_c   = $color ?: 'var(--olo-color-primary)';
            $pulse = $speed > 0 ? $speed : 2200;
            $kf    = "olo-wow-glow-{$uid}";
            $g12 = $px( '12' ); $g24 = $px( '24' );
            $a05 = $mix( $g_c, $al( '0.5' ) ); $a015 = $mix( $g_c, $al( '0.15' ) ); $a085 = $mix( $g_c, $al( '0.85' ) ); $a030 = $mix( $g_c, $al( '0.30' ) );
            $css  .= "@keyframes {$kf}{0%,100%{box-shadow:0 0 {$g12}px {$a05},inset 0 0 {$g12}px {$a015}}50%{box-shadow:0 0 {$g24}px {$a085},inset 0 0 {$g24}px {$a030}}}";
            $css  .= $sel . "{animation:{$kf} {$pulse}ms ease-in-out infinite;}";
        }

        if ( $t_glow && $title !== '' ) {
            $tg_c   = $color ?: 'var(--olo-color-primary)';
            $t8     = $px( '8' ); $a06 = $mix( $tg_c, $al( '0.6' ) );
            $css   .= $sel . ' ' . $title . "{text-shadow:0 0 {$t8}px {$a06};}";
        }

        if ( ! empty( $s['wow_terminal_prompt'] ) && $title !== '' ) {
            $blink_ms = $speed > 0 ? $speed : 1000;
            $kf2      = "olo-wow-cursor-{$uid}";
            $css     .= "@keyframes {$kf2}{0%,49%{opacity:1}50%,100%{opacity:0}}";
            $css     .= $sel . ' ' . $title . "::before{content:'> ';opacity:0.7;}";
            $css     .= $sel . ' ' . $title . "::after{content:' \\2588';margin-left:2px;animation:{$kf2} {$blink_ms}ms steps(1) infinite;}";
        }

        return $css;
    }

    /**
     * Sanitize rich text from TipTap editor.
     * Strips block-level tags (<p>), converts rgb() colors to hex
     * (WordPress safecss_filter_attr doesn't support rgb()), then sanitizes.
     */
    /**
     * Build a CSS border-radius string from the border_radius setting.
     * Handles both uniform (number/string) and per-corner (object) values.
     *
     * @param mixed $br  Border radius value — number, string, or array { tl, tr, br, bl }
     * @return string    CSS value like "8px" or "8px 0px 12px 4px", or empty string
     */
    /**
     * Normalizza un valore border (object JSON) in array PHP uniforme.
     * Accetta array associativi o scalari (legacy 0).
     * Restituisce array { top, right, bottom, left, style, color } oppure null se il bordo è vuoto.
     */
    protected function parse_border( $b ) {
        if ( ! is_array( $b ) ) return null;
        $color = trim( $b['color'] ?? '' );
        if ( $color === '' ) return null;
        $style = $b['style'] ?? 'solid';
        $top    = max( 0, intval( $b['top']    ?? 0 ) );
        $right  = max( 0, intval( $b['right']  ?? 0 ) );
        $bottom = max( 0, intval( $b['bottom'] ?? 0 ) );
        $left   = max( 0, intval( $b['left']   ?? 0 ) );
        if ( ! $top && ! $right && ! $bottom && ! $left ) return null;
        return compact( 'top', 'right', 'bottom', 'left', 'style', 'color' );
    }

    /**
     * Media slot con sfondo/media di OGNI tipo — STESSO sistema del bg della tab Stile.
     * Dato un oggetto bg (type:'background': solid/gradient/pattern/image/video/gallery),
     * restituisce:
     *   - has    (bool)   : true se il bg è valorizzato (≠ none) → il chiamante lo usa al
     *                       posto del placeholder a righe / immagine semplice.
     *   - css    (string) : dichiarazioni CSS (solid/gradient/pattern/immagine) da mettere
     *                       nello style del media element.
     *   - markup (string) : HTML (video / slideshow gallery) da iniettare DENTRO il wrapper
     *                       del media (che deve essere position:relative; overflow:hidden).
     * Per i tipi solo-CSS markup è ''. $scope = classe univoca della tile (per lo scoping gallery).
     */
    /**
     * Sfondo dell'ELEMENTO di una tile atomica (badge, pulsante, icona, divisore,
     * spaziatore, interruttore). È lo stesso componente Sfondo di tutte le tile
     * (style.bg), con tutti i tipi, ma disegnato sull'elemento: il contenitore di
     * una tile atomica resta trasparente (regola HARD validata: lo sfondo
     * appartiene all'elemento, mai all'area attorno). Prima veniva scartato e
     * basta — si sceglieva uno sfondo per il badge e non compariva.
     * Tinta, gradiente, aurora, bagliori, pattern, CRT e immagine finiscono nello
     * stile dell'elemento; video, galleria e sovrapposizione sono livelli in uno
     * strato sotto il contenuto (z-index -1 dentro un contesto isolato).
     *
     * @param array  $style Stile del nodo (secondo argomento di render()).
     * @param string $scope Classe univoca della tile (per la galleria).
     * @return array{css:string,css_con_livelli:string,markup:string,has:bool}
     *   css = dichiarazioni dello sfondo; css_con_livelli = le stesse più
     *   position/isolation quando ci sono livelli; markup = livelli da
     *   mettere come PRIMO figlio dell'elemento ('' se non servono).
     */
    protected function sfondo_elemento( $style, $scope ) {
        $vuoto = [ 'css' => '', 'css_con_livelli' => '', 'markup' => '', 'has' => false ];
        $bg    = ( is_array( $style ) && is_array( $style['bg'] ?? null ) ) ? $style['bg'] : null;
        if ( ! $bg || ( $bg['type'] ?? 'none' ) === 'none' ) {
            return $vuoto;
        }
        $p = $this->bg_media_parts( $bg, $scope . '-bg', false ); // il velo lo aggiunge qui sotto
        $livelli = $p['markup'];
        $op = intval( $bg['overlay_opacity'] ?? 0 );
        if ( $op > 0 ) {
            $oc = $this->safe_color_css( $bg['overlay_color'] ?? '' ) ?: 'var(--olo-color-dark, #000000)';
            $livelli .= '<span style="position:absolute;inset:0;background-color:' . esc_attr( $oc ) . ';opacity:' . ( min( 100, $op ) / 100 ) . '"></span>';
        }
        if ( ! $p['has'] && $livelli === '' ) {
            return $vuoto;
        }
        $css = $p['css'] !== '' ? rtrim( trim( $p['css'] ), ';' ) . ';' : '';
        $out = [ 'css' => $css, 'css_con_livelli' => $css, 'markup' => '', 'has' => true ];
        if ( $livelli !== '' ) {
            // Niente overflow:hidden sull'elemento: lo strato si ritaglia da sé
            // (overflow + border-radius: inherit), e l'elemento può continuare a
            // sbordare (l'onda del pallino «live», le forme dello spaziatore).
            $out['css_con_livelli'] .= 'position:relative;isolation:isolate;';
            $out['markup'] = '<span class="olo-el-bg" aria-hidden="true" style="position:absolute;inset:0;z-index:-1;overflow:hidden;border-radius:inherit;pointer-events:none">' . $livelli . '</span>';
        }
        return $out;
    }

    protected function bg_media_parts( $bg, $scope = '', $con_velo = true ) {
        $out = [ 'has' => false, 'css' => '', 'markup' => '' ];
        if ( is_array( $bg ) && ! empty( $bg['type'] ) && $bg['type'] !== 'none' && class_exists( 'Olobuild_CSS_Builder' ) ) {
            $bg   = Olobuild_CSS_Builder::sfondo_dal_contenuto( $bg ); // la foto, il video o la galleria dal contenuto
            $cssb = new Olobuild_CSS_Builder();
            // con_velo: il velo dello Sfondo (overlay) sopra foto, video e galleria dello slot
            $out['css']    = trim( (string) $cssb->get_bg_inline_css( $bg, $con_velo ) );
            // Chiusa sempre da «;»: get_bg_inline_css() finisce senza, e chi accodava altre
            // dichiarazioni (Page Title Bar, Image Hero, Photo Cover col raggio) le fondeva con
            // l'ultima («scrollposition:relative»): si perdevano entrambe, col velo che usciva
            // dalla barra. Un «;» in più è innocuo in uno style e dentro una regola.
            if ( $out['css'] !== '' ) {
                $out['css'] = rtrim( $out['css'], '; ' ) . ';';
            }
            $out['markup'] = (string) $cssb->get_bg_html_markup( $bg, $scope, $con_velo );
            $out['has']    = ( $out['css'] !== '' || $out['markup'] !== '' );
        }
        return $out;
    }

    /**
     * Genera le proprietà CSS di bordo inline (senza selettore).
     * Restituisce stringa vuota se il bordo è inattivo.
     */
    protected function build_border_css( $b ) {
        $d = $this->parse_border( $b );
        if ( ! $d ) return '';
        ['top'=>$t,'right'=>$r,'bottom'=>$bo,'left'=>$l,'style'=>$s,'color'=>$c] = $d;
        if ( $t === $r && $r === $bo && $bo === $l ) {
            return "border:{$t}px {$s} {$c};";
        }
        $css = '';
        if ( $t  ) $css .= "border-top:{$t}px {$s} {$c};";
        if ( $r  ) $css .= "border-right:{$r}px {$s} {$c};";
        if ( $bo ) $css .= "border-bottom:{$bo}px {$s} {$c};";
        if ( $l  ) $css .= "border-left:{$l}px {$s} {$c};";
        return $css;
    }

    /**
     * Genera il blocco CSS hover + transizione per il bordo.
     * $uid   = selettore CSS univoco (es. ".olo-img-12345")
     * $base  = valore border base (array o null)
     * $hover = valore border hover (array)
     * $dur   = durata transizione in ms
     */
    protected function build_border_hover_css( $uid, $base, $hover, $dur = 300 ) {
        if ( ! is_array( $hover ) ) return '';

        $base_d  = $this->parse_border( $base );
        $h_color = trim( $hover['color'] ?? '' );
        $h_style = trim( $hover['style'] ?? '' );

        // Early-out: hover NON configurato (icona occhio mai aperta) →
        // tutti i lati 0 (o assenti) + style e color vuoti. Comportamento atteso:
        // al hover il bordo resta IDENTICO al base (niente decl :hover).
        $size_top    = intval( $hover['top']    ?? 0 );
        $size_right  = intval( $hover['right']  ?? 0 );
        $size_bottom = intval( $hover['bottom'] ?? 0 );
        $size_left   = intval( $hover['left']   ?? 0 );
        if ( $h_color === '' && $h_style === '' && $size_top === 0 && $size_right === 0 && $size_bottom === 0 && $size_left === 0 ) {
            return '';
        }

        // Per la logica downstream: distingue "non impostato" (assente o '') da "esplicito 0"
        $h_top   = ( ! array_key_exists( 'top',    $hover ) || $hover['top']    === '' ) ? null : max( 0, $size_top );
        $h_right = ( ! array_key_exists( 'right',  $hover ) || $hover['right']  === '' ) ? null : max( 0, $size_right );
        $h_bot   = ( ! array_key_exists( 'bottom', $hover ) || $hover['bottom'] === '' ) ? null : max( 0, $size_bottom );
        $h_left  = ( ! array_key_exists( 'left',   $hover ) || $hover['left']   === '' ) ? null : max( 0, $size_left );

        $dur_s  = max( 50, intval( $dur ) );
        $eff_c  = $h_color !== '' ? $h_color : ( $base_d['color'] ?? '' );
        $eff_s  = $h_style !== '' ? $h_style : ( $base_d['style'] ?? 'solid' );
        $eff_t  = $h_top   !== null ? $h_top   : ( $base_d['top']    ?? 0 );
        $eff_r  = $h_right !== null ? $h_right : ( $base_d['right']  ?? 0 );
        $eff_bo = $h_bot   !== null ? $h_bot   : ( $base_d['bottom'] ?? 0 );
        $eff_l  = $h_left  !== null ? $h_left  : ( $base_d['left']   ?? 0 );

        if ( ! $eff_c ) return '';

        $css = "{$uid}{transition:border {$dur_s}ms ease;}";
        if ( $eff_t === $eff_r && $eff_r === $eff_bo && $eff_bo === $eff_l ) {
            $css .= "{$uid}:hover{border:{$eff_t}px {$eff_s} {$eff_c};}";
        } else {
            $css .= "{$uid}:hover{";
            if ( $eff_t  ) $css .= "border-top:{$eff_t}px {$eff_s} {$eff_c};";
            if ( $eff_r  ) $css .= "border-right:{$eff_r}px {$eff_s} {$eff_c};";
            if ( $eff_bo ) $css .= "border-bottom:{$eff_bo}px {$eff_s} {$eff_c};";
            if ( $eff_l  ) $css .= "border-left:{$eff_l}px {$eff_s} {$eff_c};";
            $css .= '}';
        }
        return $css;
    }

    /**
     * Versione "decoupled" di build_border_hover_css: restituisce decl e transition
     * separate, così il caller può integrare la transition nella sua lista invece
     * di creare una regola CSS separata che sovrascriverebbe la transition base.
     *
     * Da preferire in tutti i NUOVI tile / refactor. Il vecchio metodo
     * `build_border_hover_css()` rimane per backward compat sui ~30 tile esistenti.
     *
     * @param mixed $base   Valore border base (array o null)
     * @param mixed $hover  Valore border hover (array)
     * @param int   $dur    Durata transizione in ms
     * @return array{ decls: string, transition: string }
     */
    protected function build_border_hover_props( $base, $hover, $dur = 300 ) {
        $empty = [ 'decls' => '', 'transition' => '' ];
        if ( ! is_array( $hover ) ) return $empty;

        $h_color = trim( $hover['color'] ?? '' );
        $h_style = trim( $hover['style'] ?? '' );
        $size_top    = intval( $hover['top']    ?? 0 );
        $size_right  = intval( $hover['right']  ?? 0 );
        $size_bottom = intval( $hover['bottom'] ?? 0 );
        $size_left   = intval( $hover['left']   ?? 0 );

        // Hover non configurato → niente decls, niente transition
        if ( $h_color === '' && $h_style === '' && $size_top === 0 && $size_right === 0 && $size_bottom === 0 && $size_left === 0 ) {
            return $empty;
        }

        $base_d = $this->parse_border( $base );
        $h_top   = ( ! array_key_exists( 'top',    $hover ) || $hover['top']    === '' ) ? null : max( 0, $size_top );
        $h_right = ( ! array_key_exists( 'right',  $hover ) || $hover['right']  === '' ) ? null : max( 0, $size_right );
        $h_bot   = ( ! array_key_exists( 'bottom', $hover ) || $hover['bottom'] === '' ) ? null : max( 0, $size_bottom );
        $h_left  = ( ! array_key_exists( 'left',   $hover ) || $hover['left']   === '' ) ? null : max( 0, $size_left );

        $eff_c  = $h_color !== '' ? $h_color : ( $base_d['color'] ?? '' );
        $eff_s  = $h_style !== '' ? $h_style : ( $base_d['style'] ?? 'solid' );
        $eff_t  = $h_top   !== null ? $h_top   : ( $base_d['top']    ?? 0 );
        $eff_r  = $h_right !== null ? $h_right : ( $base_d['right']  ?? 0 );
        $eff_bo = $h_bot   !== null ? $h_bot   : ( $base_d['bottom'] ?? 0 );
        $eff_l  = $h_left  !== null ? $h_left  : ( $base_d['left']   ?? 0 );

        if ( ! $eff_c ) return $empty;

        $decls = '';
        if ( $eff_t === $eff_r && $eff_r === $eff_bo && $eff_bo === $eff_l ) {
            $decls = "border:{$eff_t}px {$eff_s} {$eff_c};";
        } else {
            if ( $eff_t  ) $decls .= "border-top:{$eff_t}px {$eff_s} {$eff_c};";
            if ( $eff_r  ) $decls .= "border-right:{$eff_r}px {$eff_s} {$eff_c};";
            if ( $eff_bo ) $decls .= "border-bottom:{$eff_bo}px {$eff_s} {$eff_c};";
            if ( $eff_l  ) $decls .= "border-left:{$eff_l}px {$eff_s} {$eff_c};";
        }

        $dur_s = max( 50, intval( $dur ) );
        return [ 'decls' => $decls, 'transition' => "border {$dur_s}ms ease" ];
    }

    /**
     * Genera CSS per effetti bordo avanzati (neon, gradiente).
     * Restituisce stringa CSS (senza tag <style>) o ''.
     */
    protected function build_border_effect_css( $uid, $border, $settings, $arrotondato = false ) {
        $effect = $settings['border_effect'] ?? 'none';
        if ( $effect === 'none' || $effect === '' ) return '';

        $d = $this->parse_border( $border );
        if ( ! $d && ! in_array( $effect, [ 'gradient', 'gradient-spin' ], true ) ) return '';

        $color1 = $d['color'] ?? '#e1474f';
        $color2 = trim( $settings['border_effect_color2'] ?? '' ) ?: 'var(--olo-color-primary, #f4a23b)';

        switch ( $effect ) {

            case 'neon':
                $levels = [
                    'subtle'  => [ 4, 8 ],
                    'medium'  => [ 6, 18 ],
                    'intense' => [ 10, 30 ],
                ];
                $intensity = $settings['border_effect_intensity'] ?? 'medium';
                [$a, $b] = $levels[ $intensity ] ?? $levels['medium'];
                $alpha = $this->hex_to_rgba( $color1, 0.45 );
                return "{$uid}{box-shadow:0 0 {$a}px {$color1},0 0 {$b}px {$color1},0 0 " . ($b*2) . "px {$alpha};}";

            case 'neon-pulse':
                $intensity = $settings['border_effect_intensity'] ?? 'medium';
                $anim_id   = 'olo-np-' . substr( md5( $uid . $color1 ), 0, 6 );
                $a1 = $this->hex_to_rgba( $color1, 0.5 );
                $a2 = $this->hex_to_rgba( $color1, 0.8 );
                switch ( $intensity ) {
                    case 'subtle':  [$s1,$s2,$s3,$s4] = [3,6,5,12]; break;
                    case 'intense': [$s1,$s2,$s3,$s4] = [8,20,14,40]; break;
                    default:        [$s1,$s2,$s3,$s4] = [5,12,8,24]; break;
                }
                return "@keyframes {$anim_id}{0%,100%{box-shadow:0 0 {$s1}px {$color1},0 0 {$s2}px {$a1};}50%{box-shadow:0 0 {$s3}px {$color1},0 0 {$s4}px {$a2},0 0 " . ($s4*2) . "px {$a1};}}" .
                       "{$uid}{animation:{$anim_id} 2s ease-in-out infinite;}";

            case 'gradient':
                $angle = intval( $settings['border_effect_angle'] ?? 135 );
                if ( $arrotondato && $d ) {
                    return $this->anello_bordo( $uid, $d, $border, $settings, "linear-gradient({$angle}deg,{$color1},{$color2})" );
                }
                // border-image ignora il border-radius: con un raggio si passa dall'anello qui sopra
                return "{$uid}{border-image:linear-gradient({$angle}deg,{$color1},{$color2}) 1;}";

            case 'gradient-spin':
                $speed  = max( 1, intval( $settings['border_effect_speed'] ?? 4 ) );
                $prop   = '--olo-ba-' . substr( md5( $uid ), 0, 6 );
                $anim_id = 'olo-bs-' . substr( md5( $uid ), 0, 6 );
                $regole  = "@property {$prop}{syntax:'<angle>';initial-value:0deg;inherits:false;}" .
                           "@keyframes {$anim_id}{to{{$prop}:360deg;}}";
                if ( $arrotondato && $d ) {
                    // La proprietà animata non si eredita (inherits:false): l'animazione gira sull'anello stesso.
                    return $regole . $this->anello_bordo( $uid, $d, $border, $settings,
                        "conic-gradient(from var({$prop}),{$color1},{$color2},{$color1})", "animation:{$anim_id} {$speed}s linear infinite;" );
                }
                return $regole .
                       "{$uid}{border-image:conic-gradient(from var({$prop}),{$color1},{$color2},{$color1}) 1;" .
                       "animation:{$anim_id} {$speed}s linear infinite;}";
        }
        return '';
    }

    /**
     * Bordo a gradiente che segue il border-radius: border-image lascia sempre gli angoli vivi, quindi
     * il bordo vero resta (spessori, quindi misure) ma trasparente, e il gradiente sta in un ::after
     * grande quanto il riquadro col bordo, mascherato al solo anello (fuori il contenuto). Il raggio
     * lo eredita dall'elemento, anche quando cambia in hover. Con un Bordo in hover configurato
     * l'anello sparisce al passaggio, come prima il border-image sotto `border:` dell'hover.
     *
     * @param string $uid    Selettore dell'elemento.
     * @param array  $d      Bordo letto da parse_border() (spessori dei quattro lati).
     * @param mixed  $border Bordo salvato (per confrontarlo con quello in hover).
     * @param array  $s      Settings del tile (`border_hover` e la sua durata).
     * @param string $sfondo Gradiente CSS dell'anello.
     * @param string $extra  Dichiarazioni in più per l'anello (animazione del gradiente rotante).
     */
    private function anello_bordo( $uid, $d, $border, $s, $sfondo, $extra = '' ) {
        ['top' => $t, 'right' => $r, 'bottom' => $b, 'left' => $l] = $d;
        $css = "{$uid}{position:relative;border-color:transparent;}"
             . "{$uid}::after{content:'';position:absolute;inset:-{$t}px -{$r}px -{$b}px -{$l}px;padding:{$t}px {$r}px {$b}px {$l}px;"
             . "border-radius:inherit;background:{$sfondo};pointer-events:none;"
             . '-webkit-mask:linear-gradient(#000 0 0) content-box,linear-gradient(#000 0 0);-webkit-mask-composite:xor;'
             . "mask:linear-gradient(#000 0 0) content-box exclude,linear-gradient(#000 0 0);{$extra}}";
        $dur = intval( $s['border_hover_duration'] ?? 300 );
        if ( '' !== $this->build_border_hover_css( $uid, $border, $s['border_hover'] ?? null, $dur ) ) {
            $css .= "{$uid}::after{transition:opacity " . max( 50, $dur ) . "ms ease;}{$uid}:hover::after{opacity:0;}";
        }
        return $css;
    }

    /**
     * Il Bordo condiviso (chiavi `border`, `border_hover`, `border_hover_duration`, effetti) come
     * blocco <style> per l'elemento che la tile disegna, o ''. $sel = selettore di quell'elemento
     * così com'è nel markup: '#' . $uid se l'uid è un id, '.' . $uid se è una classe.
     * Va chiamato in OGNI ramo del render che restituisce markup (le tile a più modalità).
     */
    protected function stile_bordo( $s, $sel ) {
        $border_css        = $this->build_border_css( $s['border'] ?? [] );
        $border_hover_css  = $this->build_border_hover_css( $sel, $s['border'] ?? [], $s['border_hover'] ?? [], intval( $s['border_hover_duration'] ?? 300 ) );
        $border_effect_css = $this->build_border_effect_css( $sel, $s['border'] ?? [], $s );
        if ( ! $border_css && ! $border_hover_css && ! $border_effect_css ) return '';
        return '<style>' . ( $border_css ? $sel . '{' . $border_css . '}' : '' ) . $border_hover_css . $border_effect_css . '</style>';
    }

    /** Converte un colore hex in rgba(r,g,b,alpha). */
    private function hex_to_rgba( $hex, $alpha ) {
        // un token della Palette dà il suo colore (prima: rosso brand fisso)
        $hex = ltrim( Olobuild_Tile_Utils::colore_hex( $hex ) ?: (string) $hex, '#' );
        if ( strlen( $hex ) === 3 ) $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        if ( strlen( $hex ) !== 6 ) return "rgba(225,71,79,{$alpha})";
        $r = hexdec( substr( $hex, 0, 2 ) );
        $g = hexdec( substr( $hex, 2, 2 ) );
        $b = hexdec( substr( $hex, 4, 2 ) );
        return "rgba({$r},{$g},{$b},{$alpha})";
    }

    protected function build_border_radius_css( $br ) {
        if ( is_array( $br ) ) {
            $tl  = intval( $br['tl'] ?? 0 );
            $tr  = intval( $br['tr'] ?? 0 );
            $brr = intval( $br['br'] ?? 0 );
            $bl  = intval( $br['bl'] ?? 0 );
            if ( $tl || $tr || $brr || $bl ) {
                return "{$tl}px {$tr}px {$brr}px {$bl}px";
            }
            return '';
        }
        $n = intval( $br );
        return $n > 0 ? "{$n}px" : '';
    }

    /**
     * Genera dichiarazioni CSS inline da un oggetto style.bg (formato unificato
     * di BackgroundControls.vue) per i tile che vogliono usare style.bg come
     * fallback al loro settings.bg_* legacy (es. iconbox, hero).
     *
     * Gestisce tutti gli sfondi che vivono nelle sole dichiarazioni CSS:
     * solid/gradient/pattern e i decorativi mesh (Aurora), glow (Bagliori), crt.
     * I tipi image/video/gallery sono ignorati perché vengono già renderizzati a
     * livello wrapper .olo-tile dal frontend renderer (uk-position-cover etc.) —
     * replicare qui creerebbe duplicazioni visibili.
     *
     * @param array $bg Oggetto style.bg con almeno 'type'.
     * @return string CSS inline (es. "background-color: #fff;") o '' se nessun bg.
     */
    protected function build_bg_css_from_style_bg( $bg ) {
        if ( ! is_array( $bg ) || empty( $bg['type'] ) || $bg['type'] === 'none' ) {
            return '';
        }
        if ( ! class_exists( 'Olobuild_Css_Builder' ) ) {
            return '';
        }
        // Solo gli sfondi senza asset: image/video/gallery vanno al wrapper.
        $type = $bg['type'];
        if ( ! in_array( $type, [ 'solid', 'gradient', 'pattern', 'mesh', 'glow', 'crt', 'geo', 'gradini' ], true ) ) {
            return '';
        }
        static $css_builder = null;
        if ( $css_builder === null ) {
            $css_builder = new Olobuild_Css_Builder();
        }
        $decl = $css_builder->get_bg_inline_css( $bg );
        return $decl ? rtrim( $decl, ';' ) . ';' : '';
    }

    /**
     * Genera CSS :hover + transitions da una mappa dichiarativa di chiavi
     * settings → CSS property. Duale del helper JS `withHover()` in _shared.js.
     *
     * Per ogni voce della mappa legge `{key}_hover` (o opts.hover_key custom)
     * e `{key}_hover_duration` dai settings, e produce:
     *   - 'hover_decls'  → stringa con le dichiarazioni CSS per il blocco :hover
     *   - 'transitions'  → array di "css-prop {dur}ms ease" da concatenare
     *
     * Form della mappa:
     *   [ 'bg_color' => 'background-color' ]                                  (forma corta)
     *   [ 'bg_color' => [
     *         'css'        => 'background-color',
     *         'hover_key'  => 'hover_bg_color',     // override chiave
     *         'dur_key'    => 'hover_bg_duration',  // override chiave durata
     *         'important'  => true,                  // aggiunge !important
     *         'unit'       => 'px',                  // unit per valori numerici
     *     ]
     *   ]
     *
     * Tipi di valore auto-detected:
     *   - oggetto {tl,tr,br,bl} → "Xpx Ypx Zpx Wpx"  (border-radius)
     *   - oggetto {top,right,bottom,left} → "Xpx Ypx Zpx Wpx"  (spacing)
     *   - stringa con prop "*color*"/"background"/"fill"/"stroke" → safe_color_css
     *   - numero → "<n><unit>"
     *   - stringa generica → as-is
     *
     * @param array $s   Settings del tile.
     * @param array $map Mappa property hoverable → CSS.
     * @return array{ hover_decls: string, transitions: array }
     */
    protected function build_hover_css( $s, $map ) {
        $decls       = [];
        $transitions = [];

        foreach ( $map as $key => $cfg ) {
            $opts = is_array( $cfg ) ? $cfg : [ 'css' => $cfg ];
            $css_prop  = $opts['css'] ?? '';
            $hover_key = $opts['hover_key'] ?? ( $key . '_hover' );
            $dur_key   = $opts['dur_key']   ?? ( $key . '_hover_duration' );
            $important = ! empty( $opts['important'] );

            if ( $css_prop === '' ) continue;
            if ( ! array_key_exists( $hover_key, $s ) ) continue;

            $css_value = $this->normalize_hover_value( $css_prop, $s[ $hover_key ], $opts );
            if ( $css_value === '' ) continue;

            $imp = $important ? ' !important' : '';
            $decls[] = "{$css_prop}: {$css_value}{$imp};";

            $dur = absint( $s[ $dur_key ] ?? 300 );
            if ( $dur < 1 ) $dur = 300;
            $transitions[] = "{$css_prop} {$dur}ms ease";
        }

        return [
            'hover_decls' => implode( "\n                ", $decls ),
            'transitions' => $transitions,
        ];
    }

    /**
     * Converte un valore hover in stringa CSS valida per la property data.
     * Vedi build_hover_css() per i tipi supportati.
     */
    protected function normalize_hover_value( $css_prop, $value, $opts = [] ) {
        if ( $value === null || $value === '' ) return '';

        // Oggetto con 4 angoli (border-radius)
        if ( is_array( $value ) && isset( $value['tl'] ) ) {
            return $this->build_border_radius_css( $value );
        }
        // Oggetto con 4 lati (spacing/padding/margin)
        if ( is_array( $value ) && isset( $value['top'] ) ) {
            $t = absint( $value['top']    ?? 0 );
            $r = absint( $value['right']  ?? 0 );
            $b = absint( $value['bottom'] ?? 0 );
            $l = absint( $value['left']   ?? 0 );
            if ( $t === 0 && $r === 0 && $b === 0 && $l === 0 ) return '';
            return "{$t}px {$r}px {$b}px {$l}px";
        }
        // Color (euristica sul nome della CSS property)
        if ( is_string( $value ) && preg_match( '/(color|background|fill|stroke)/i', $css_prop ) ) {
            return $this->safe_color_css( $value );
        }
        // Numero con unit auto (default px)
        if ( is_numeric( $value ) ) {
            $unit = $opts['unit'] ?? 'px';
            return $value . $unit;
        }
        // Stringa generica (select, ecc.)
        return is_string( $value ) ? $value : '';
    }

    /**
     * Text-effects helper: returns [$class_fragment, $data_attrs_string] for the given semantic target.
     * If the target receives the active effect, returns class like " olo-tfx olo-tfx--gradient-anim"
     * (with leading space) and data-attributes string ready to inline-echo on the element.
     * Otherwise returns ['', ''].
     *
     * Pass `$plain_text` (the inner text of the element) so glitch/scramble can mirror it via data-fx-text.
     *
     * Usage:
     *   list( $h_cls, $h_data ) = $this->tfx_attrs( $s, 'heading', $heading_text );
     *   echo "<h2 class=\"olo-heading{$h_cls}\"{$h_data}>{$heading_text}</h2>";
     *
     * The tile must also:
     *   - Emit CSS for CSS-driven effects via Olobuild_Text_Effects::css($s, $sel)  (or style_block)
     *   - Print the runtime script via Olobuild_Text_Effects::print_script() once per render
     *
     * `'all'` is a shorthand target that matches anything except an explicit other target — used by
     * tiles that expose multiple text fields and want one effect to apply to all of them at once.
     *
     * @param array  $s          Settings.
     * @param string $target     The element's semantic target (e.g. 'heading', 'text', 'title', 'subtitle').
     * @param string $plain_text Inner text content (for data-fx-text mirror).
     * @return array [$class_fragment_with_lead_space, $data_attrs_with_lead_space]
     */
    protected function tfx_attrs( $s, $target, $plain_text = '' ) {
        if ( ! class_exists( 'Olobuild_Text_Effects' ) ) return [ '', '' ];
        if ( ! Olobuild_Text_Effects::active( $s ) ) return [ '', '' ];
        $tgt = $s['text_effect_target'] ?? 'heading';
        $hits = ( $tgt === 'all' ) || ( $tgt === 'both' && in_array( $target, [ 'heading', 'text' ], true ) ) || ( $tgt === $target );
        if ( ! $hits ) return [ '', '' ];
        // Fake a settings array where target matches so the helper greenlights it
        $faux = $s;
        $faux['text_effect_target'] = $target;
        return [
            Olobuild_Text_Effects::classes( $faux, $target ),
            Olobuild_Text_Effects::data_attrs( $faux, $target, $plain_text ),
        ];
    }

    /**
     * Convenience: return the CSS block (without <style>) for the active text effect, scoped to $sel.
     */
    protected function tfx_css( $s, $sel ) {
        if ( ! class_exists( 'Olobuild_Text_Effects' ) ) return '';
        return Olobuild_Text_Effects::css( $s, $sel );
    }

    /**
     * Convenience: print the runtime script once per request.
     */
    protected function tfx_print_script() {
        if ( ! class_exists( 'Olobuild_Text_Effects' ) ) return;
        Olobuild_Text_Effects::print_script();
    }

    /**
     * Render an icon — supports both UIkit icons and custom SVG icons.
     * Custom icons are stored with prefix "custom:" and saved in olo_custom_icons option.
     *
     * @param string $icon_name  e.g. "star" or "custom:my-logo"
     * @param float  $ratio      UIkit icon ratio (default 1)
     * @param string $extra_attr Extra HTML attributes
     * @return string  HTML for the icon
     */
    protected function render_icon_html( $icon_name, $ratio = 1, $extra_attr = '' ) {
        $icon_name = trim( (string) $icon_name );
        if ( $icon_name === '' ) return '';
        // `class` e `style` passati in $extra_attr si FONDONO con quelli dell'icona: due
        // attributi uguali sullo stesso tag, e il browser tiene il primo e scarta l'altro
        // (la classe della tile o il suo colore sparivano proprio sulle icone Lucide).
        $cls = '';
        $sty = '';
        if ( preg_match( '/\sclass="([^"]*)"|^class="([^"]*)"/', (string) $extra_attr, $m ) ) {
            $cls        = trim( $m[1] !== '' ? $m[1] : ( $m[2] ?? '' ) );
            $extra_attr = str_replace( $m[0], '', $extra_attr );
        }
        if ( preg_match( '/\sstyle="([^"]*)"|^style="([^"]*)"/', (string) $extra_attr, $m ) ) {
            $sty        = trim( $m[1] !== '' ? $m[1] : ( $m[2] ?? '' ) );
            $extra_attr = str_replace( $m[0], '', $extra_attr );
        }
        $extra_attr = trim( (string) $extra_attr );
        $attr = function ( $classe, $stile ) use ( $cls, $sty, $extra_attr ) {
            $c = trim( $classe . ' ' . $cls );
            $s = trim( rtrim( $stile, ';' ) . ( $stile !== '' && $sty !== '' ? ';' : '' ) . $sty );
            // Valori già pronti per l'attributo (chi chiama li ha già passati da esc_attr): qui si uniscono soltanto.
            return ( $c !== '' ? ' class="' . $c . '"' : '' ) . ( $s !== '' ? ' style="' . $s . '"' : '' ) . ( $extra_attr !== '' ? ' ' . $extra_attr : '' );
        };
        if ( str_starts_with( $icon_name, 'custom:' ) ) {
            $name = substr( $icon_name, 7 );
            $icons = get_option( 'olobuild_custom_icons', [] );
            if ( isset( $icons[ $name ] ) ) {
                $size = round( 20 * $ratio );
                // Sanitize SVG output to prevent stored XSS
                $safe_svg = function_exists( 'olobuild_sanitize_svg' ) ? olobuild_sanitize_svg( $icons[ $name ] ) : wp_kses_post( $icons[ $name ] );
                return '<span' . $attr( 'olo-custom-icon', 'display:inline-flex;width:' . $size . 'px;height:' . $size . 'px' ) . '>' . $safe_svg . '</span>';
            }
            return '';
        }
        // UIkit precede in caso di nome duplicato (preserva look storico): se la
        // 131-set UIkit conosce il nome, deleghiamo a uk-icon JS (più leggero).
        // Lucide (~1700 icone, ISC) coprono il resto via SVG inline server-side.
        $uikit_lib = self::libreria_icone( 'uikit' );
        if ( isset( $uikit_lib[ $icon_name ] ) ) {
            return '<span' . $attr( '', '' ) . ' uk-icon="icon: ' . esc_attr( $icon_name ) . '; ratio: ' . esc_attr( $ratio ) . '"></span>';
        }
        $lucide_lib = self::libreria_icone( 'lucide' );
        if ( isset( $lucide_lib[ $icon_name ] ) ) {
            $size = round( 20 * $ratio );
            $svg = $lucide_lib[ $icon_name ];
            $svg = preg_replace( '/width="\d+"/', 'width="' . $size . '"', $svg, 1 );
            $svg = preg_replace( '/height="\d+"/', 'height="' . $size . '"', $svg, 1 );
            return '<span' . $attr( 'olo-lucide-icon', 'display:inline-flex' ) . '>' . $svg . '</span>';
        }
        // Fallback: il nome non è in nessuno dei due dict — lascia che UIkit JS provi
        // (potrebbe essere un'icona nuova di una versione UIkit più recente).
        return '<span' . $attr( '', '' ) . ' uk-icon="icon: ' . esc_attr( $icon_name ) . '; ratio: ' . esc_attr( $ratio ) . '"></span>';
    }

    /**
     * Da quale libreria arriva un'icona, con le stesse precedenze di render_icon_html():
     * 'custom' (prefisso «custom:»), 'uikit', 'lucide', oppure '' se nessuna la conosce
     * (render_icon_html() la affida comunque a uk-icon).
     *
     * @param string $icon_name
     * @return string
     */
    protected function origine_icona( $icon_name ) {
        $icon_name = (string) $icon_name;
        if ( $icon_name === '' ) return '';
        if ( str_starts_with( $icon_name, 'custom:' ) ) return 'custom';
        $uikit_lib = self::libreria_icone( 'uikit' );
        if ( isset( $uikit_lib[ $icon_name ] ) ) return 'uikit';
        $lucide_lib = self::libreria_icone( 'lucide' );
        if ( isset( $lucide_lib[ $icon_name ] ) ) return 'lucide';
        return '';
    }

    /**
     * Una libreria di icone come dizionario nome → SVG: 'uikit' (131, rese da uk-icon) o
     * 'lucide' (~1700, SVG in linea). Letta una volta per richiesta e condivisa da
     * render_icon_html() e origine_icona() in tutte le tile.
     *
     * @param string $quale 'uikit' | 'lucide'
     * @return array
     */
    protected static function libreria_icone( $quale ) {
        if ( ! in_array( $quale, [ 'uikit', 'lucide' ], true ) ) return [];
        if ( ! isset( self::$librerie_icone[ $quale ] ) ) {
            $lib  = [];
            $path = OLOBUILD_PATH . 'assets/data/' . $quale . '-icons.json';
            if ( file_exists( $path ) ) {
                $raw = json_decode( file_get_contents( $path ), true );
                $lib = is_array( $raw ) ? $raw : [];
            }
            self::$librerie_icone[ $quale ] = $lib;
        }
        return self::$librerie_icone[ $quale ];
    }

    /**
     * Wrap an image in a hover-media container for image swap / video on hover.
     *
     * @param string $img_html  The original <img> (or inner HTML).
     * @param string $hover_image  URL of the alternative hover image.
     * @param string $hover_video  URL of an mp4 video to play on hover.
     * @return string  Wrapped HTML, or original if no hover media.
     */
    protected function render_hover_wrap( $img_html, $hover_image = '', $hover_video = '' ) {
        if ( empty( $hover_image ) && empty( $hover_video ) ) {
            return $img_html;
        }

        $hover_el = '';
        if ( ! empty( $hover_video ) ) {
            $hover_el = '<video src="' . esc_url( $hover_video ) . '" muted loop playsinline preload="none"></video>';
        } elseif ( ! empty( $hover_image ) ) {
            $hover_el = '<img src="' . esc_url( $hover_image ) . '" alt="" loading="lazy" />';
        }

        $vid_attrs = '';
        if ( ! empty( $hover_video ) ) {
            $vid_attrs = ' data-olo-hover-video="1"';
            self::enqueue_delegated_events();
        }

        return '<div class="olo-hover-wrap"' . $vid_attrs . '>'
             . $img_html
             . '<div class="olo-hover-media">' . $hover_el . '</div>'
             . '</div>';
    }

    protected function sanitize_richtext( $html ) {
        // Strip block-level wrappers (TipTap may wrap in <p>)
        $html = preg_replace( '/<\/?p[^>]*>/', '', $html );
        // Convert rgb() to hex (WordPress CSS sanitizer only allows hex/named colors)
        $html = preg_replace_callback(
            '/rgb\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*\)/',
            function( $m ) { return sprintf( '#%02x%02x%02x', $m[1], $m[2], $m[3] ); },
            $html
        );
        return wp_kses_post( $html );
    }

    /**
     * Enqueue a single footer script that handles all delegated tile events.
     * Replaces inline onmouseenter/onmouseleave/onclick handlers with
     * data-attribute-based event delegation (CSP-friendly).
     */
    public static function enqueue_delegated_events() {
        if ( self::$delegated_events_enqueued ) {
            return;
        }
        self::$delegated_events_enqueued = true;
        add_action( 'wp_footer', [ __CLASS__, 'print_delegated_events_script' ], 99 );
    }

    /**
     * Print the delegated events script in the footer.
     */
    public static function print_delegated_events_script() {
        ?>
        <script>
        (function(){
            /* Hover video: play on mouseenter, pause+rewind on mouseleave */
            document.addEventListener('mouseenter',function(e){
                var el=e.target.closest('[data-olo-hover-video]');
                if(!el)return;
                var v=el.querySelector('.olo-hover-media video');
                if(v)v.play();
            },true);
            document.addEventListener('mouseleave',function(e){
                var el=e.target.closest('[data-olo-hover-video]');
                if(!el)return;
                var v=el.querySelector('.olo-hover-media video');
                if(v){v.pause();v.currentTime=0}
            },true);
            /* ServiceVideo play button */
            document.addEventListener('click',function(e){
                var btn=e.target.closest('[data-olo-svid-play]');
                if(!btn)return;
                var wrap=btn.parentElement;
                if(wrap){
                    wrap.classList.add('olo-svid-playing');
                    var v=wrap.querySelector('video');
                    if(v)v.play();
                }
            },false);
        })();
        </script>
        <?php
    }

    /**
     * Render a "Widget" template (type=widget) inside a tile container's item.
     *
     * Used by tile container types (accordion, icontabs, panelslider, switcher,
     * slideshow, carousel, overlayslider, ecc.) per consentire all'utente di
     * inserire un template come contenuto della singola scheda/slide/pannello.
     *
     * Sicurezza:
     *  - Anti-loop: stack di ID già in render. Se l'ID è già presente, abort.
     *  - Max depth: 5 livelli di nesting widget→widget→widget...
     *  - Type check: il template deve essere effettivamente type='widget'
     *    (no `page` o altri type per evitare embedding casuali di pagine intere).
     *
     * @param int $widget_id  ID del template widget.
     * @return string  HTML del widget renderizzato, o '' se non valido.
     */
    protected function render_widget_template( $widget_id ) {
        $widget_id = absint( $widget_id );
        if ( ! $widget_id ) return '';

        static $stack = [];
        if ( in_array( $widget_id, $stack, true ) ) {
            return '<!-- olo: widget loop detected (id ' . esc_html( $widget_id ) . ') -->';
        }
        if ( count( $stack ) >= 5 ) {
            return '<!-- olo: widget max nesting depth reached -->';
        }

        $db  = new Olobuild_Database();
        $tpl = $db->get_template( $widget_id );
        if ( ! $tpl ) return '';
        if ( ( $tpl['type'] ?? '' ) !== 'widget' ) {
            return '<!-- olo: template ' . esc_html( $widget_id ) . ' is not a widget -->';
        }

        $stack[] = $widget_id;
        // Chiamiamo direttamente render_shortcode invece di do_shortcode per evitare
        // che WordPress applichi filtri the_content/wpautop/wptexturize all'HTML
        // del widget — quei filtri possono spostare elementi block-level (section,
        // div) fuori dal contesto annidato (es. fuori dai <li> di uno switcher).
        if ( class_exists( 'Olobuild_Frontend_Renderer' ) ) {
            $renderer = new Olobuild_Frontend_Renderer();
            $output = $renderer->render_shortcode( [ 'id' => $widget_id ] );
        } else {
            $output = do_shortcode( '[olo_template id="' . $widget_id . '"]' );
        }
        array_pop( $stack );

        // wpautop interferisce con HTML annidato dentro <li>/<td>/etc. trasformando
        // sequenze di newlines in <p>...</p> che possono rompere la chiusura di
        // elementi e far "estrarre" il content fuori dal contenitore. Rimuoviamo
        // i double-newlines (e collassiamo gli whitespace tra tag) per evitarlo.
        $output = preg_replace( '/\n\s*\n/', "\n", $output );
        $output = preg_replace( '/>\s+</', '><', $output );
        return $output;
    }
}
