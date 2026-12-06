<?php
/**
 * Olobuild_Video_Clic — i video di YouTube e Vimeo che si caricano solo al clic, nelle tile che mostrano un lettore
 * incorporato (Video playlist, Accordion, Timeline). L'iframe resta quello di prima, con le sue misure e il suo CSS,
 * ma dentro c'è la copertina (srcdoc): il clic porta lo stesso riquadro al lettore, che parte da solo. Prima del clic
 * nessuna richiesta va a Google o a Vimeo: anche la copertina è copiata sul sito. Con il banner dei cookie la
 * copertina dice da dove arriva il video, e il clic vale come consenso a quel servizio.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Video_Clic {

    /** YouTube o Vimeo dall'indirizzo: [ 'youtube'|'vimeo', id ] oppure null. */
    public static function riconosci( $url ) {
        $url = (string) $url;
        if ( preg_match( '/(?:youtube(?:-nocookie)?\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{6,})/', $url, $m ) ) {
            return [ 'youtube', $m[1] ];
        }
        if ( preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m ) ) {
            return [ 'vimeo', $m[1] ];
        }
        return null;
    }

    /** La copertina del video copiata sul sito (vuoto se non si trova). */
    public static function copertina( $url ) {
        $v = self::riconosci( $url );
        if ( ! $v ) {
            return '';
        }
        $chiave = 'olo_cop_' . $v[0] . '_' . $v[1];
        $c      = get_transient( $chiave );
        if ( false !== $c ) {
            return (string) $c;
        }
        $remota = '';
        if ( 'youtube' === $v[0] ) {
            $max = 'https://img.youtube.com/vi/' . $v[1] . '/maxresdefault.jpg';
            $r   = wp_remote_head( $max, [ 'timeout' => 3 ] );
            $remota = ( ! is_wp_error( $r ) && 200 === (int) wp_remote_retrieve_response_code( $r ) ) ? $max : 'https://img.youtube.com/vi/' . $v[1] . '/hqdefault.jpg';
        } else {
            $r = wp_remote_get( 'https://vimeo.com/api/oembed.json?url=' . rawurlencode( 'https://vimeo.com/' . $v[1] ), [ 'timeout' => 5 ] );
            if ( ! is_wp_error( $r ) ) {
                $d      = json_decode( wp_remote_retrieve_body( $r ), true );
                $remota = is_array( $d ) && ! empty( $d['thumbnail_url'] ) ? (string) $d['thumbnail_url'] : '';
            }
        }
        $locale = '' !== $remota ? self::copia_locale( $remota, $v[0] . '-' . $v[1] ) : '';
        set_transient( $chiave, $locale, WEEK_IN_SECONDS );
        return $locale;
    }

    /** Copia un'immagine remota nella cache dei caricamenti; se non riesce resta l'indirizzo originale. */
    public static function copia_locale( $remota, $nome ) {
        $up = wp_upload_dir();
        if ( ! empty( $up['error'] ) ) {
            return $remota;
        }
        $nome = sanitize_file_name( $nome );
        $dir  = trailingslashit( $up['basedir'] ) . 'olobuild-cache/copertine-video';
        $file = $dir . '/' . $nome . '.jpg';
        $url  = trailingslashit( $up['baseurl'] ) . 'olobuild-cache/copertine-video/' . rawurlencode( $nome ) . '.jpg';
        if ( file_exists( $file ) && filesize( $file ) > 0 ) {
            return $url;
        }
        $r = wp_remote_get( $remota, [ 'timeout' => 6 ] );
        if ( is_wp_error( $r ) || 200 !== (int) wp_remote_retrieve_response_code( $r ) ) {
            return $remota;
        }
        $corpo = wp_remote_retrieve_body( $r );
        if ( strlen( $corpo ) < 500 || ! wp_mkdir_p( $dir ) ) {
            return $remota;
        }
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents -- copia della copertina nella cache dei caricamenti, come gli altri file di olobuild-cache.
        return false !== file_put_contents( $file, $corpo ) ? $url : $remota;
    }

    /** Il banner dei cookie blocca video e mappe? Allora la copertina dice da dove arriva il video. */
    public static function con_avviso() {
        if ( ! class_exists( 'Olobuild_Cookie_Consent' ) ) {
            return false;
        }
        $cc = Olobuild_Cookie_Consent::get_options();
        return ! empty( $cc['enabled'] ) && ! empty( $cc['block_iframes'] );
    }

    /**
     * Il documento della copertina, da mettere nello srcdoc dell'iframe: immagine, pulsante play, avviso; il link porta
     * l'iframe al lettore con autoplay. $src = indirizzo del lettore (embed), $url = indirizzo del video (copertina).
     */
    public static function srcdoc( $src, $url, $titolo = '', $poster = '' ) {
        $v = self::riconosci( $url ?: $src );
        if ( ! $v ) {
            return '';
        }
        $poster = $poster ?: self::copertina( $url ?: $src );
        $play   = $src . ( false !== strpos( $src, '?' ) ? '&' : '?' ) . 'autoplay=1';
        $nome   = 'vimeo' === $v[0] ? 'Vimeo' : 'YouTube';
        $sfondo = $poster ? 'url(\'' . esc_url( $poster ) . '\') center/cover no-repeat,' : '';
        $avviso = self::con_avviso()
            /* translators: %s: YouTube o Vimeo */
            ? '<small>' . esc_html( sprintf( __( 'Cliccando, il video si carica da %s', 'olobuild' ), $nome ) ) . '</small>'
            : '';
        $etichetta = '' !== (string) $titolo ? sprintf( __( 'Riproduci: %s', 'olobuild' ), $titolo ) : __( 'Riproduci video', 'olobuild' );
        return '<!DOCTYPE html><html><head><meta charset="utf-8"><style>'
            . '*{margin:0;padding:0;box-sizing:border-box}html,body{height:100%;overflow:hidden;background:#000}'
            . 'a{position:absolute;inset:0;display:block;background:' . $sfondo . '#000;cursor:pointer}'
            . 'i{position:absolute;top:50%;left:50%;width:68px;height:48px;margin:-24px 0 0 -34px;border-radius:14px;background:rgba(0,0,0,.7);transition:background .2s}'
            . 'i:after{content:"";position:absolute;left:27px;top:14px;border-style:solid;border-width:10px 0 10px 17px;border-color:transparent transparent transparent #fff}'
            . 'a:hover i,a:focus-visible i{background:#e1474f}a:focus-visible{outline:3px solid #fff;outline-offset:-3px}'
            . 'small{position:absolute;left:0;right:0;bottom:0;padding:1.6em 1em .7em;font:12px/1.3 system-ui,-apple-system,sans-serif;color:#fff;text-align:center;background:linear-gradient(transparent,rgba(0,0,0,.72))}'
            . '</style></head><body><a href="' . esc_url( $play ) . '" aria-label="' . esc_attr( $etichetta ) . '"><i></i>' . $avviso . '</a>'
            . '<script>document.querySelector("a").addEventListener("click",function(){try{var c=parent.oloCookieConsent;if(c&&c.accettaServizio){c.accettaServizio("' . esc_js( $v[0] ) . '");}}catch(e){}});</script>'
            . '</body></html>';
    }

    /** L'attributo srcdoc pronto da mettere nel tag iframe al posto di src (vuoto se il video non è YouTube o Vimeo). */
    public static function attr( $src, $url = '', $titolo = '', $poster = '' ) {
        $doc = self::srcdoc( $src, $url, $titolo, $poster );
        return '' === $doc ? ' src="' . esc_url( $src ) . '"' : ' srcdoc="' . esc_attr( $doc ) . '"';
    }
}
