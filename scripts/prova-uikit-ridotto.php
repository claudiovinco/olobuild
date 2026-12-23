<?php
/**
 * Prova del foglio UIkit ridotto (includes/class-uikit-subset.php), senza WordPress:
 *
 *   php scripts/prova-uikit-ridotto.php                     le prove
 *   php scripts/prova-uikit-ridotto.php --css=a,b,c > x.css  il foglio per quelle famiglie
 *
 * Il foglio ridotto deve comportarsi come quello intero: una regola che vale anche
 * senza le classi di un componente ([hidden], a, hr, .uk-light a…) ci sta sempre.
 * Nata il 23/12/2026: mancava `[hidden]{display:none!important}` e le fisarmoniche
 * restavano aperte.
 */

define( 'ABSPATH', __DIR__ );
define( 'OLOBUILD_PATH', dirname( __DIR__ ) . '/' );
define( 'OLOBUILD_VERSION', 'prova' );
require OLOBUILD_PATH . 'includes/class-uikit-subset.php';

function olo_prova_metodo( $nome, ...$dati ) {
    $m = new ReflectionMethod( 'Olobuild_Uikit_Subset', $nome );
    if ( PHP_VERSION_ID < 80100 ) {
        $m->setAccessible( true );
    }
    return $m->invoke( null, ...$dati );
}
function olo_prova_foglio( $famiglie ) {
    return olo_prova_metodo( 'build_css', olo_prova_metodo( 'expand_families', $famiglie ) );
}
/** Tutte le regole di un foglio: [ @media, selettori, corpo ]. */
function olo_prova_regole( $css, $dove = '' ) {
    $out = [];
    preg_match_all( '/([^{}]+)(\{(?:[^{}]++|(?2))*\})/', $css, $m, PREG_SET_ORDER );
    foreach ( $m as $r ) {
        $testa = trim( $r[1] );
        $corpo = substr( $r[2], 1, -1 );
        if ( preg_match( '/^@(media|supports)/', $testa ) ) {
            $out = array_merge( $out, olo_prova_regole( $corpo, $testa ) );
        } else {
            $out[] = [ $dove, $testa, $corpo ];
        }
    }
    return $out;
}

foreach ( array_slice( $argv, 1 ) as $a ) {
    if ( 0 === strpos( $a, '--css=' ) ) {
        echo olo_prova_foglio( array_filter( explode( ',', substr( $a, 6 ) ) ) );
        exit( 0 );
    }
}

$no    = 0;
$prova = function ( $nome, $ok, $nota = '' ) use ( &$no ) {
    $no += $ok ? 0 : 1;
    echo ( $ok ? 'ok   ' : 'NO   ' ) . $nome . ( $ok || '' === $nota ? '' : ' → ' . $nota ) . "\n";
};

$intero = preg_replace( '!/\*.*?\*/!s', '', file_get_contents( OLOBUILD_PATH . 'assets/vendor/uikit/css/uikit.min.css' ) );
$vuoto  = olo_prova_foglio( [] );
$prova( 'il foglio si costruisce', is_string( $vuoto ) && '' !== $vuoto );
foreach ( [ '.uk-hidden,[hidden]{display:none!important}', '.uk-link,a{', '.uk-hr,hr{', '.uk-h1,h1{', 'address,dl,fieldset,figure,ol,p,pre,ul{', '[data-uk-cover]:where(img,video)' ] as $r ) {
    $prova( 'c’è sempre: ' . $r, false !== strpos( (string) $vuoto, $r ) );
}

// Ogni regola con un selettore senza classi di componente sta anche nel foglio più piccolo.
// Moduli e tabelle fanno eccezione: la pagina li dichiara coi loro tag.
$chiave = function ( $r ) {
    return implode( '|', $r );
};
$ci_sono = array_fill_keys( array_map( $chiave, olo_prova_regole( (string) $vuoto ) ), 1 );
$persi   = [];
foreach ( olo_prova_regole( $intero ) as $r ) {
    if ( '@' === $r[1][0] || isset( $ci_sono[ $chiave( $r ) ] ) ) {
        continue;
    }
    // Le virgole dentro :where(…) non dividono i selettori; :not(…) non dice a chi serve la regola.
    $piatto = preg_replace_callback( '/\((?:[^()]++|\([^()]*\))*\)/', function ( $p ) {
        return str_replace( ',', ' ', $p[0] );
    }, preg_replace( '/:not\([^)]*\)/', '', $r[1] ) );
    foreach ( explode( ',', $piatto ) as $s ) {
        preg_match_all( '/(?<![a-z0-9_-])uk-[a-z][a-z0-9-]*/', $s, $c );
        if ( ! array_diff( $c[0], Olobuild_Uikit_Subset::TRANSPARENT )
            && ! preg_match( '/(^|[\s>+~])(input|select|textarea|fieldset|legend|optgroup|table|caption|thead|tbody|tfoot)\b|\[type=|::placeholder/', $s ) ) {
            $persi[] = trim( $s );
        }
    }
}
$prova( 'nessuna regola generale persa', ! $persi, count( $persi ) . ': ' . implode( ' · ', array_slice( array_unique( $persi ), 0, 12 ) ) );

// Con tutte le famiglie il foglio ridotto ha le stesse regole di quello intero.
$tutte = [];
preg_match_all( '/(?<![a-z0-9_-])uk-([a-z][a-z0-9]*)/', $intero, $f );
$tutto = olo_prova_foglio( array_merge( array_unique( $f[1] ), [ 'form', 'table' ] ) );
$a     = array_map( $chiave, olo_prova_regole( $intero ) );
$b     = array_map( $chiave, olo_prova_regole( (string) $tutto ) );
sort( $a );
sort( $b );
$prova( 'con tutte le famiglie è quello intero (' . count( $a ) . ' regole)', $a === $b, count( $b ) . ' regole' );
$prova( 'resta più piccolo: ' . round( strlen( $vuoto ) / 1024 ) . ' KB su ' . round( strlen( $intero ) / 1024 ), strlen( $vuoto ) < strlen( $intero ) * 0.6 );

echo $no ? "\n$no prove non passate\n" : "\ntutto a posto\n";
exit( $no ? 1 : 0 );
