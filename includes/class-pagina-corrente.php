<?php
/**
 * Olobuild_Pagina_Corrente — quale voce di un menu porta alla pagina che si sta guardando.
 *
 * Un solo confronto per tutte le tile di menu (Mega Menu, NavMenu, Barra mobile, Sottonavigazione). Fino alla 1.4.1543
 * lo faceva bene solo il Mega Menu: NavMenu e Barra mobile confrontavano gli indirizzi interi con
 * home_url( add_query_arg( [], false ) ), che nei siti in sottocartella ripeteva la cartella (/olobuild/olobuild/…) e
 * con ?lang=xx metteva la barra dopo la query: la voce non si accendeva mai.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Pagina_Corrente {

    /** @var int|null Quanti parametri dell'indirizzo combaciano nella voce più precisa (null: nessuna voce porta qui). */
    private $piu_precisa = null;

    /**
     * Le voci di un menu, prima di disegnarlo: si passano voci, sottovoci e sotto-sottovoci, come elenchi di voci o
     * come elenchi raccolti per voce madre.
     *
     * @param array ...$gruppi
     * @return self
     */
    public static function fra( ...$gruppi ) {
        $io  = new self();
        $max = -1;
        array_walk_recursive( $gruppi, static function ( $voce ) use ( &$max ) {
            if ( is_object( $voce ) ) {
                $max = max( $max, self::precisione( $voce->url ?? '' ) );
            }
        } );
        $io->piu_precisa = $max >= 0 ? $max : null;
        return $io;
    }

    /**
     * La voce porta alla pagina che si sta guardando? Fra le voci della stessa pagina si accende la più precisa: su
     * «/caffe/?product_cat=capsule» «Capsule» sì, «Il caffè» (/caffe/) no.
     *
     * @param string $url Indirizzo della voce.
     * @return bool
     */
    public function e( $url ) {
        $precisione = self::precisione( $url );
        return $precisione >= 0 && ( null === $this->piu_precisa || $precisione >= $this->piu_precisa );
    }

    /**
     * -1 se la voce non porta alla pagina che si sta guardando, altrimenti quanti parametri del suo indirizzo
     * (lingua esclusa) combaciano con quelli della richiesta: 0 per «/caffe/», 1 per «/caffe/?product_cat=capsule».
     *
     * Si confrontano i PERCORSI, non gli indirizzi interi: le voci possono essere relative («/una-scuola-intera/», come
     * vogliono i collegamenti portabili) mentre home_url() è assoluto, e la lingua di OLOlang viaggia in ?lang=, che non
     * cambia pagina. Non sono «correnti» le ancore (#…), mailto:/tel: e i collegamenti verso un altro sito.
     *
     * @param string $url Indirizzo della voce.
     * @return int
     */
    public static function precisione( $url ) {
        static $corrente = null;
        if ( $corrente === null ) {
            $req = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/'; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- only parsed and compared, never output
            $p   = wp_parse_url( (string) $req );
            $q   = [];
            if ( is_array( $p ) && ! empty( $p['query'] ) ) {
                wp_parse_str( $p['query'], $q );
            }
            $corrente = [ 'path' => self::percorso_normale( is_array( $p ) ? ( $p['path'] ?? '/' ) : '/' ), 'query' => $q ];
        }
        $url = trim( (string) $url );
        if ( $url === '' || $url[0] === '#' ) return -1;
        $v = wp_parse_url( $url );
        if ( ! is_array( $v ) ) return -1;
        // «/pagina/#sezione» porta a una sezione, come «#sezione»: la voce non si accende sulla pagina
        // (nella home le voci delle ancore risultavano tutte attive appena aperta).
        if ( isset( $v['fragment'] ) && $v['fragment'] !== '' ) return -1;
        if ( ! empty( $v['scheme'] ) && ! in_array( strtolower( $v['scheme'] ), [ 'http', 'https' ], true ) ) return -1;
        if ( ! empty( $v['host'] ) ) {
            $casa = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
            if ( strcasecmp( $v['host'], $casa ) !== 0 ) return -1;
        }
        $path = (string) ( $v['path'] ?? '/' );
        if ( $path === '' ) $path = '/';
        if ( $path[0] !== '/' ) {
            // Relativo alla home («pagina/»): si risolve sotto la cartella del sito.
            $path = trailingslashit( (string) ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) ) . $path;
        }
        if ( self::percorso_normale( $path ) !== $corrente['path'] ) return -1;
        // ?page_id=73 e simili: i parametri della voce (tranne la lingua) devono esserci uguali,
        // e un parametro che sceglie la pagina presente solo nella richiesta esclude la voce
        // (con i permalink semplici «/» non è anche la pagina ?page_id=73).
        $vq = [];
        if ( ! empty( $v['query'] ) ) {
            wp_parse_str( $v['query'], $vq );
            unset( $vq['lang'] );
            foreach ( $vq as $k => $val ) {
                if ( ! isset( $corrente['query'][ $k ] ) || $corrente['query'][ $k ] !== $val ) return -1;
            }
        }
        foreach ( [ 'page_id', 'p', 'cat', 'tag', 's', 'author', 'post_type', 'name', 'pagename', 'm' ] as $k ) {
            if ( isset( $corrente['query'][ $k ] ) && ! isset( $vq[ $k ] ) ) return -1;
        }
        return count( $vq );
    }

    /** Percorso confrontabile: decodificato, con una sola barra in testa e in coda. */
    private static function percorso_normale( $p ) {
        $p = '/' . trim( rawurldecode( (string) $p ), '/' );
        return $p === '/' ? '/' : $p . '/';
    }
}
