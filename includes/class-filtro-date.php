<?php
/**
 * Olobuild_Filtro_Date — il filtro per data delle liste di contenuti: Query Loop, Sorgente dinamica (liste, slider,
 * card riempite da un tipo di contenuto), Post Grid e Portfolio. Le chiavi sono le stesse ovunque:
 * date_modo ('' = fra due date | ultimi | prossimi | periodo | da_oggi | fino_oggi), date_campo (post_date |
 * post_modified | meta), date_meta_key, date_meta_formato, date_after, date_before, date_quanti, date_unita,
 * date_oggi, date_periodo.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Filtro_Date {

    /** Aggiunge agli argomenti di WP_Query il filtro per data delle impostazioni (niente, se non c'è filtro). */
    public static function applica( array &$args, $s ) {
        $s          = is_array( $s ) ? $s : [];
        $intervallo = self::intervallo( $s );
        if ( ! $intervallo ) {
            return;
        }
        $campo = (string) ( $s['date_campo'] ?? 'post_date' );
        if ( 'meta' === $campo ) {
            $clausola = self::clausola_meta( $s, $intervallo );
            if ( $clausola ) {
                $mq   = isset( $args['meta_query'] ) ? (array) $args['meta_query'] : [];
                $mq[] = $clausola;
                if ( count( $mq ) > 1 && ! isset( $mq['relation'] ) ) {
                    $mq['relation'] = 'AND';
                }
                // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- filtro per campo data delle liste di contenuti; volume limitato (posts_per_page).
                $args['meta_query'] = $mq;
            }
            return;
        }
        $dq = [ 'inclusive' => true, 'column' => 'post_modified' === $campo ? 'post_modified' : 'post_date' ];
        if ( '' !== $intervallo['da'] ) {
            $dq['after'] = $intervallo['da'];
        }
        if ( '' !== $intervallo['a'] ) {
            $dq['before'] = $intervallo['a'];
        }
        $args['date_query'] = [ $dq ];
    }

    /**
     * L'intervallo del filtro per data: [ 'da' => 'Y-m-d H:i:s' | '', 'a' => … ], oppure null se non c'è filtro.
     * Gli intervalli che partono da oggi fanno scadere la pagina in cache a mezzanotte.
     */
    public static function intervallo( $s ) {
        $modo = (string) ( $s['date_modo'] ?? '' );
        if ( '' === $modo || 'fisse' === $modo ) {
            // Date fisse (le chiavi storiche): come prima.
            $da = sanitize_text_field( $s['date_after'] ?? '' );
            $a  = sanitize_text_field( $s['date_before'] ?? '' );
            if ( '' === $da && '' === $a ) {
                return null;
            }
            return [
                'da' => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $da ) ? $da . ' 00:00:00' : $da,
                'a'  => preg_match( '/^\d{4}-\d{2}-\d{2}$/', $a ) ? $a . ' 23:59:59' : $a,
            ];
        }
        $oggi  = new DateTimeImmutable( 'today', wp_timezone() );
        $unita = [ 'day' => 'days', 'week' => 'weeks', 'month' => 'months', 'year' => 'years' ];
        $u     = $unita[ $s['date_unita'] ?? 'day' ] ?? 'days';
        $n     = max( 1, min( 999, absint( $s['date_quanti'] ?? 30 ) ) );
        $con   = ! isset( $s['date_oggi'] ) || ! empty( $s['date_oggi'] );
        $da    = null;
        $a     = null;
        switch ( $modo ) {
            case 'ultimi':
                $a  = $con ? $oggi : $oggi->modify( '-1 day' );
                $da = $a->modify( "-{$n} {$u}" )->modify( '+1 day' );
                break;
            case 'prossimi':
                $da = $con ? $oggi : $oggi->modify( '+1 day' );
                $a  = $da->modify( "+{$n} {$u}" )->modify( '-1 day' );
                break;
            case 'da_oggi':
                $da = $oggi;
                break;
            case 'fino_oggi':
                $a = $oggi;
                break;
            case 'periodo':
                list( $quale, $cosa ) = array_pad( explode( '-', (string) ( $s['date_periodo'] ?? 'questo-mese' ) ), 2, 'mese' );
                $passo = [ 'scorso' => -1, 'questo' => 0, 'prossimo' => 1 ][ $quale ] ?? 0;
                if ( 'settimana' === $cosa ) {
                    $inizio = (int) get_option( 'start_of_week', 1 );
                    $giorni = ( (int) $oggi->format( 'w' ) - $inizio + 7 ) % 7;
                    $da     = $oggi->modify( "-{$giorni} days" )->modify( ( $passo * 7 ) . ' days' );
                    $a      = $da->modify( '+6 days' );
                } elseif ( 'anno' === $cosa ) {
                    $anno = (int) $oggi->format( 'Y' ) + $passo;
                    $da   = $oggi->setDate( $anno, 1, 1 );
                    $a    = $oggi->setDate( $anno, 12, 31 );
                } else {
                    $da = $oggi->modify( 'first day of this month' )->modify( "{$passo} months" );
                    $a  = $da->modify( 'last day of this month' );
                }
                break;
            default:
                return null;
        }
        if ( class_exists( 'Olobuild_FullPage_Cache' ) ) {
            Olobuild_FullPage_Cache::scade_alle( $oggi->modify( '+1 day' )->getTimestamp(), 'filtro per data' );
        }
        return [
            'da' => $da ? $da->format( 'Y-m-d' ) . ' 00:00:00' : '',
            'a'  => $a ? $a->format( 'Y-m-d' ) . ' 23:59:59' : '',
        ];
    }

    /** La clausola meta_query del filtro per data su un campo (formato del campo: Ymd di ACF, Y-m-d, data e ora, timestamp). */
    public static function clausola_meta( $s, $intervallo ) {
        $chiave = sanitize_text_field( $s['date_meta_key'] ?? '' );
        if ( '' === $chiave ) {
            return null;
        }
        $formato = (string) ( $s['date_meta_formato'] ?? 'Ymd' );
        $valore  = function ( $quando ) use ( $formato ) {
            if ( '' === $quando ) {
                return '';
            }
            $t = strtotime( $quando );
            if ( false === $t ) {
                return '';
            }
            switch ( $formato ) {
                case 'Y-m-d':
                    return substr( $quando, 0, 10 );
                case 'Y-m-d H:i:s':
                    return $quando;
                case 'timestamp':
                    return (string) ( new DateTimeImmutable( $quando, wp_timezone() ) )->getTimestamp();
                default:
                    return gmdate( 'Ymd', $t );
            }
        };
        $tipo = [ 'Y-m-d' => 'DATE', 'Y-m-d H:i:s' => 'DATETIME' ][ $formato ] ?? 'NUMERIC';
        $da   = $valore( $intervallo['da'] );
        $a    = $valore( $intervallo['a'] );
        if ( '' !== $da && '' !== $a ) {
            return [ 'key' => $chiave, 'value' => [ $da, $a ], 'compare' => 'BETWEEN', 'type' => $tipo ];
        }
        if ( '' !== $da ) {
            return [ 'key' => $chiave, 'value' => $da, 'compare' => '>=', 'type' => $tipo ];
        }
        if ( '' !== $a ) {
            return [ 'key' => $chiave, 'value' => $a, 'compare' => '<=', 'type' => $tipo ];
        }
        return null;
    }
}
