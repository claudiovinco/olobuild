<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Form_Handler {

    /**
     * Option con l'ultimo errore di ogni servizio del form (autoload no): la scrive
     * note_integration_response(), la legge la scheda «Integrazioni form».
     */
    const INTEGRATION_ERRORS_OPTION = 'olobuild_form_integrations_last_error';

    /**
     * Disegni CAD che il campo file accetta anche se WordPress non ne conosce il tipo (1.4.756): il preventivo di
     * un'officina arriva col disegno. Valgono solo se la tile li mette fra le estensioni ammesse.
     */
    const ESTENSIONI_CAD = [ '.step', '.stp', '.igs', '.iges', '.dwg', '.dxf', '.stl', '.3mf' ];

    /**
     * Secret key used to sign form tokens (HMAC).
     * Derived from WordPress AUTH_SALT for uniqueness per-site.
     *
     * NOTA: non includiamo user_id nel secret perché questo è un form pubblico
     * (contact form) — gli utenti non loggati avrebbero sempre user_id = 0,
     * rendendo inutile il binding per-session. Il token è protetto da:
     * - HMAC con salt unico per sito (wp_salt)
     * - Scadenza lunga, che segue la cache di pagina (vedi token_ttl())
     * - Binding al config del form (impedisce mass-assignment del payload server-side)
     * - Rate limiting per IP (configurabile)
     */
    private static function get_token_secret() {
        return wp_salt( 'auth' ) . '|olo_form_token';
    }

    /**
     * Validità del token del form, in secondi.
     *
     * Il token è stampato nella pagina al render: deve durare più a lungo di quanto la
     * pagina può restare in cache, più il tempo di chi la apre e compila con calma. Con
     * 12 ore fisse una pagina servita dalla cache per più tempo rispondeva 403 a ogni
     * invio, e «Ricarica la pagina» non serviva: tornava lo stesso token scaduto.
     *
     *  - base 7 giorni (copre il TTL pubblico predefinito di LiteSpeed Cache);
     *  - con la cache di pagina di Olobuild attiva, almeno il suo TTL (full_page_ttl in ore,
     *    stesso calcolo di Olobuild_FullPage_Cache::write_config; predefinito 8, non
     *    esposto nella Configurazione, tetto di 720 solo dal vecchio form options.php);
     *  - più 1 giorno di margine per la scheda rimasta aperta.
     * Cache esterne più lunghe (es. Cloudflare «Cache Everything»): filtro
     * `olobuild_form_token_ttl` (secondi), mai sotto le 12 ore.
     *
     * La scadenza NON va tolta: honeypot, limite di invii, reCAPTCHA, risposta automatica
     * e webhook stanno DENTRO il config firmato, e la scadenza è l'unico modo per ritirare
     * un config archiviato dopo che il proprietario ha stretto le difese del form.
     *
     * @return int
     */
    public static function token_ttl() {
        $ttl = 7 * DAY_IN_SECONDS;

        $perf = get_option( 'olobuild_performance', [] );
        if ( is_array( $perf ) && ! empty( $perf['full_page_cache'] ) ) {
            $fpc_hours = isset( $perf['full_page_ttl'] ) ? max( 1, (int) $perf['full_page_ttl'] ) : 8;
            $ttl       = max( $ttl, $fpc_hours * HOUR_IN_SECONDS );
        }

        $ttl += DAY_IN_SECONDS;

        return max( 12 * HOUR_IN_SECONDS, (int) apply_filters( 'olobuild_form_token_ttl', $ttl ) );
    }

    /**
     * Generate a time-limited token bound to a specific form config payload.
     * Token format: v2:{timestamp}:{hmac(timestamp + sha256(config_b64), secret)}
     * Il binding al config impedisce a un attaccante di prendere un token valido
     * (es. da una pagina contact pubblica) e riusarlo modificando email_to/subject/
     * auto_reply_message per trasformare il sito in relay phishing.
     *
     * Valid for token_ttl() seconds.
     *
     * @param string $config_b64 Il payload base64-encoded del form config (lo stesso
     *                            che finisce in `_olo_form_config`). Stringa vuota per
     *                            casi senza config (sconsigliato).
     */
    public static function generate_token( $config_b64 = '' ) {
        $timestamp     = time();
        $config_digest = hash( 'sha256', (string) $config_b64 );
        $hmac          = hash_hmac( 'sha256', $timestamp . ':' . $config_digest, self::get_token_secret() );
        return 'v2:' . $timestamp . ':' . $hmac;
    }

    /**
     * Validate a form token. Returns true if valid, not expired, and bound to the
     * supplied config payload.
     *
     * I token v1 legacy (senza binding al config) vengono rifiutati: dopo l'aggiornamento
     * gli utenti con form aperti vedranno "Ricarica la pagina" — accettabile per il fix
     * di sicurezza (relay email arbitrarie). La durata dei v2 è token_ttl().
     */
    private function validate_token( $token, $config_b64 = '' ) {
        if ( empty( $token ) || ! is_string( $token ) ) {
            return false;
        }

        $parts = explode( ':', $token, 3 );
        if ( count( $parts ) !== 3 || $parts[0] !== 'v2' ) {
            return false;
        }

        $timestamp = (int) $parts[1];
        $hmac      = $parts[2];

        // Check expiration (vedi token_ttl)
        if ( abs( time() - $timestamp ) > self::token_ttl() ) {
            return false;
        }

        // Verify HMAC binds to this specific config (impedisce manomissione email_to)
        $config_digest = hash( 'sha256', (string) $config_b64 );
        $expected      = hash_hmac( 'sha256', $timestamp . ':' . $config_digest, self::get_token_secret() );
        return hash_equals( $expected, $hmac );
    }

    /**
     * Whitelist server-side per i destinatari email dei form.
     *
     * Anche con token v2 (config bound), trattiamo l'`email_to`/`email_cc` come dati
     * untrusted: validiamo contro un set sicuro.
     *
     *  - Sempre permesso: admin_email del sito
     *  - Sempre permesso: qualsiasi email con dominio uguale all'admin_email
     *    (l'utente sta inviando a sé stesso/al team dello stesso dominio)
     *  - Permesse anche le email in `olo_allowed_form_recipients` (CSV in option)
     *    — utile per chi vuole un destinatario su dominio diverso.
     *
     * Tutto il resto → fallback su admin_email (vedi chiamante).
     */
    private function is_recipient_allowed( $email, $admin_email ) {
        if ( ! is_email( $email ) ) return false;
        if ( strcasecmp( $email, $admin_email ) === 0 ) return true;

        $email_domain = strtolower( substr( strrchr( $email, '@' ), 1 ) );
        $admin_domain = strtolower( substr( strrchr( $admin_email, '@' ), 1 ) );
        if ( $email_domain && $email_domain === $admin_domain ) return true;

        $extra = (string) get_option( 'olobuild_allowed_form_recipients', '' );
        if ( $extra !== '' ) {
            $list = array_filter( array_map( 'trim', explode( ',', strtolower( $extra ) ) ) );
            if ( in_array( strtolower( $email ), $list, true ) ) return true;
        }
        return false;
    }

    /**
     * Get the client IP, checking proxy headers (sanitized) first.
     */
    private function get_client_ip() {
        // Check X-Forwarded-For (first IP in the chain is the client)
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only di $_SERVER per derivare l'IP client (rate-limit/log); nessuna modifica di stato; il modello anti-abuso del form è HMAC token v2 + honeypot + rate-limit, non un nonce (pagine cache); valore sanitizzato sotto.
        if ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only header proxy; vedi nota sopra.
            $ips = explode( ',', sanitize_text_field( wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) );
            $ip  = trim( $ips[0] );
            if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                return sanitize_text_field( $ip );
            }
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only di $_SERVER['REMOTE_ADDR'] per l'IP client; nessuna modifica di stato; modello anti-abuso HMAC token + honeypot + rate-limit; valore sanitizzato.
        return isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '0.0.0.0';
    }

    public function init() {
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );

        // Schedule cleanup of old uploads (every day)
        add_action( 'olo_cleanup_form_uploads', [ __CLASS__, 'cleanup_old_uploads' ] );
        if ( ! wp_next_scheduled( 'olo_cleanup_form_uploads' ) ) {
            wp_schedule_event( time(), 'daily', 'olo_cleanup_form_uploads' );
        }

        // File allegati ai moduli: la cartella è chiusa, si scaricano solo da qui con l'accesso da amministratore
        // (dalla pagina Invii o dal link dell'email; senza accesso porta al login).
        add_action( 'admin_post_olobuild_form_file', [ __CLASS__, 'scarica_file' ] );
        add_action( 'admin_post_nopriv_olobuild_form_file', [ __CLASS__, 'scarica_file' ] );
    }

    public function register_routes() {
        register_rest_route( 'olobuild/v1', '/form/submit', [
            'methods'             => 'POST',
            'callback'            => [ $this, 'handle_submit' ],
            'permission_callback' => '__return_true', // Public endpoint (contact form)
        ] );

        register_rest_route( 'olobuild/v1', '/submissions/export', [
            'methods'             => 'GET',
            'callback'            => [ $this, 'export_csv' ],
            'permission_callback' => function () {
                return current_user_can( 'manage_options' );
            },
            'args' => [
                'form_id' => [
                    'required' => false,
                    'type'     => 'string',
                ],
            ],
        ] );
    }

    /**
     * Handle form submission.
     */
    public function handle_submit( $request ) {
        // 1. Decode form config — validate base64 before json_decode.
        //    Lo facciamo PRIMA del token check perché il token v2 è legato al config:
        //    se il config arriva corrotto/mancante, il token non potrà mai validare.
        $config_raw    = (string) $request->get_param( '_olo_form_config' );
        $config_decoded = base64_decode( $config_raw, true ); // strict mode
        if ( $config_decoded === false ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => olobuild_t( 'Configurazione form non valida.' ) ],
            ], 400 );
        }
        $config = json_decode( $config_decoded, true );
        if ( ! is_array( $config ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => olobuild_t( 'Configurazione form non valida.' ) ],
            ], 400 );
        }

        // 2. Validate token (anti-CSRF / anti-replay / anti-tampering).
        //    Il token è legato all'EXACT config payload: se l'attaccante modifica
        //    email_to (o qualsiasi altra chiave) il digest cambia e l'HMAC non torna.
        $token = $request->get_param( '_olo_form_token' );
        if ( ! $this->validate_token( $token, $config_raw ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => olobuild_t( 'Token non valido o scaduto. Ricarica la pagina e riprova.' ) ],
            ], 403 );
        }

        // 2b. Modulo di una demo dei temi (Olobuild_Demo_Temi): nessuna email, nessun salvataggio,
        //     nessun servizio collegato. Risponde come un invio riuscito, col testo che lo dice.
        if ( ! empty( $config['demo'] ) ) {
            return new WP_REST_Response( [
                'success' => true,
                'data'    => [ 'message' => olobuild_t( 'Questa è una demo: i moduli non inviano nulla.' ) ],
            ], 200 );
        }

        // 3. Honeypot checks
        if ( ! empty( $config['honeypot'] ) ) {
            $honeypot_value = $request->get_param( 'olo_website_url' );
            if ( ! empty( $honeypot_value ) ) {
                // Silently pretend success to not tip off bots
                return new WP_REST_Response( [
                    'success' => true,
                    'data'    => [ 'message' => $config['success_message'] ?? olobuild_t( 'Inviato!' ) ],
                ], 200 );
            }
        }

        // Il consenso (1.4.1344): la casella del modulo era controllata solo nel browser. Chi la salta riceve il
        // messaggio d'errore del modulo (dal browser non succede: la casella è obbligatoria).
        if ( ! empty( $config['privacy_checkbox'] ) && empty( $request->get_param( '_olo_privacy_consent' ) ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => (string) ( $config['error_message'] ?? '' ) !== '' ? (string) $config['error_message'] : olobuild_t( 'Configurazione form non valida.' ) ],
            ], 400 );
        }

        // Secondary honeypot field (hidden field named olo_hp_field)
        $hp_field_value = $request->get_param( 'olo_hp_field' );
        if ( ! empty( $hp_field_value ) ) {
            // Bot filled in the hidden field — silently reject
            return new WP_REST_Response( [
                'success' => true,
                'data'    => [ 'message' => $config['success_message'] ?? olobuild_t( 'Inviato!' ) ],
            ], 200 );
        }

        // 4. Rate limiting
        if ( ! empty( $config['rate_limit'] ) ) {
            $ip     = $this->get_client_ip();
            $max    = absint( $config['rate_limit_max'] ?? 5 );
            $window = absint( $config['rate_limit_window'] ?? 60 ) * MINUTE_IN_SECONDS;

            // Doppia chiave: l'IP dichiarato (X-Forwarded-For) è spoofabile — da solo
            // bastava ruotare l'header per azzerare il contatore. REMOTE_ADDR non lo è:
            // backstop più largo (10x) che non penalizza utenti dietro proxy/CDN condivisi.
            $limits = [ 'olo_form_rl_' . md5( $ip ) => $max ];
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only di $_SERVER['REMOTE_ADDR'] come backstop rate-limit; nessuna modifica di stato; modello anti-abuso HMAC token + honeypot + rate-limit; valore sanitizzato.
            $remote = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
            if ( $remote && $remote !== $ip ) {
                $limits[ 'olo_form_rl_r_' . md5( $remote ) ] = $max * 10;
            }

            foreach ( $limits as $key => $limit ) {
                if ( (int) get_transient( $key ) >= $limit ) {
                    return new WP_REST_Response( [
                        'success' => false,
                        'data'    => [ 'message' => olobuild_t( 'Troppe richieste. Riprova tra qualche minuto.' ) ],
                    ], 429 );
                }
            }
            foreach ( $limits as $key => $limit ) {
                set_transient( $key, (int) get_transient( $key ) + 1, $window );
            }
        }

        // 4a. Numero massimo di invii: il modulo col suo nome (firmato nel config) si chiude quando li ha
        //     ricevuti tutti, prima di mandare email e servizi.
        $nome_modulo = sanitize_text_field( $config['form_name'] ?? '' );
        $limite      = absint( $config['submissions_limit'] ?? 0 );
        if ( '' !== $nome_modulo && $limite > 0 && class_exists( 'Olobuild_Form_Submissions' )
            && Olobuild_Form_Submissions::count_for( $nome_modulo ) >= $limite ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => sanitize_text_field( $config['limit_message'] ?? '' ) ?: olobuild_t( 'Il modulo è chiuso: sono arrivati tutti gli invii previsti.' ) ],
            ], 409 );
        }

        // 4a-bis. Posti a numero chiuso: con gli ammessi arrivati al totale (firmato nel config) il modulo è chiuso.
        $posti_totale = absint( $config['seats_total'] ?? 0 );
        if ( '' !== $nome_modulo && $posti_totale > 0 && class_exists( 'Olobuild_Form_Submissions' )
            && Olobuild_Form_Submissions::admitted_for( $nome_modulo ) >= $posti_totale ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => sanitize_text_field( $config['limit_message'] ?? '' ) ?: olobuild_t( 'Il modulo è chiuso: sono arrivati tutti gli invii previsti.' ) ],
            ], 409 );
        }

        // 4b. reCAPTCHA v3 verification
        if ( ! empty( $config['recaptcha_enabled'] ) ) {
            $recaptcha_secret = get_option( 'olobuild_recaptcha_secret_key', '' );
            $recaptcha_token  = sanitize_text_field( $request->get_param( '_olo_recaptcha_token' ) ?? '' );
            if ( $recaptcha_secret ) {
                if ( empty( $recaptcha_token ) ) {
                    return new WP_REST_Response( [
                        'success' => false,
                        'data'    => [ 'message' => olobuild_t( 'Verifica reCAPTCHA mancante. Ricarica la pagina.' ) ],
                    ], 403 );
                }
                $verify = wp_remote_post( 'https://www.google.com/recaptcha/api/siteverify', [
                    'body' => [
                        'secret'   => $recaptcha_secret,
                        'response' => $recaptcha_token,
                        'remoteip' => $this->get_client_ip(),
                    ],
                ] );
                if ( ! is_wp_error( $verify ) ) {
                    $body = json_decode( wp_remote_retrieve_body( $verify ), true );
                    if ( empty( $body['success'] ) || ( isset( $body['score'] ) && $body['score'] < 0.5 ) ) {
                        return new WP_REST_Response( [
                            'success' => false,
                            'data'    => [ 'message' => olobuild_t( 'Verifica anti-spam non superata. Riprova.' ) ],
                        ], 403 );
                    }
                }
            }
        }

        // 5. Get fields
        $fields = $request->get_param( 'fields' );
        if ( ! is_array( $fields ) || empty( $fields ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => olobuild_t( 'Nessun dato ricevuto.' ) ],
            ], 400 );
        }

        // 6. Sanitize all fields
        $sanitized = [];
        foreach ( $fields as $key => $value ) {
            $clean_key = sanitize_key( $key );
            if ( is_array( $value ) ) {
                // Checkbox arrays
                $sanitized[ $clean_key ] = array_map( 'sanitize_text_field', $value );
            } else {
                $sanitized[ $clean_key ] = sanitize_textarea_field( $value );
            }
        }

        // 6a. Date in coppia (dal config firmato): la fine di un intervallo non può cadere prima dell'inizio.
        //     I campi data arrivano in formato ISO (AAAA-MM-GG, con l'ora per data e ora): il confronto fra
        //     stringhe segue il calendario. Il browser lo impedisce già; qui vale anche per chi lo aggira.
        foreach ( (array) ( $config['date_pairs'] ?? [] ) as $coppia ) {
            if ( ! is_array( $coppia ) || count( $coppia ) !== 2 ) {
                continue;
            }
            $inizio = $sanitized[ sanitize_key( (string) $coppia[0] ) ] ?? '';
            $fine   = $sanitized[ sanitize_key( (string) $coppia[1] ) ] ?? '';
            if ( is_string( $inizio ) && is_string( $fine ) && '' !== trim( $inizio ) && '' !== trim( $fine ) && strcmp( trim( $fine ), trim( $inizio ) ) < 0 ) {
                return new WP_REST_Response( [
                    'success' => false,
                    'data'    => [ 'message' => olobuild_t( 'La data finale non può essere prima di quella iniziale' ) . '.' ],
                ], 400 );
            }
        }

        // 6b. Handle file uploads
        // File salvati (per toglierli se il controllo della pagina rifiuta la richiesta) e pagine .json.
        $olo_file_salvati = [];
        $olo_json         = [];
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- callback REST pubblica (form contatto): il modello anti-abuso è HMAC token v2 validato sopra (validate_token) + honeypot + rate-limit, non un nonce (form spesso serviti da pagine cache); upload validati con is_uploaded_file/wp_check_filetype/finfo + allowlist estensioni.
        if ( ! empty( $_FILES ) ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            require_once ABSPATH . 'wp-admin/includes/media.php';
            require_once ABSPATH . 'wp-admin/includes/image.php';

            // Ensure upload directory exists
            $upload_dir = wp_upload_dir();
            $olo_upload_path = $upload_dir['basedir'] . '/olobuild-uploads';
            wp_mkdir_p( $olo_upload_path );

            // Cartella chiusa: niente accesso diretto ai file, si scaricano solo da scarica_file()
            self::proteggi_cartella( $olo_upload_path );

            // Global fallback settings
            $global_max_size = absint( $config['file_max_size'] ?? 5 ) * 1024 * 1024;
            $global_allowed  = array_map( 'trim', explode( ',', $config['file_types'] ?? '.pdf,.jpg,.png' ) );
            // Col controllo della pagina (firmato) il file della pagina è sempre ammesso.
            if ( ! empty( $config['page_check'] ) && ! in_array( '.json', $global_allowed, true ) ) {
                $global_allowed[] = '.json';
            }

            // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized, WordPress.Security.ValidatedSanitizedInput.MissingUnslash -- callback REST pubblica protetta da HMAC token v2 + honeypot + rate-limit; i campi $_FILES vengono validati a valle (is_uploaded_file su tmp_name, sanitize_file_name + wp_check_filetype + finfo sul nome, allowlist/blocklist estensioni).
            foreach ( $_FILES as $file_key => $file_data ) {
                // Handle both single and multiple file uploads
                $is_multi = is_array( $file_data['name'] );
                $files_to_process = [];

                if ( $is_multi ) {
                    for ( $fi = 0; $fi < count( $file_data['name'] ); $fi++ ) {
                        if ( $file_data['error'][ $fi ] !== UPLOAD_ERR_OK ) {
                            continue;
                        }
                        $files_to_process[] = [
                            'name'     => $file_data['name'][ $fi ],
                            'type'     => $file_data['type'][ $fi ],
                            'tmp_name' => $file_data['tmp_name'][ $fi ],
                            'error'    => $file_data['error'][ $fi ],
                            'size'     => $file_data['size'][ $fi ],
                        ];
                    }
                } else {
                    if ( $file_data['error'] === UPLOAD_ERR_OK ) {
                        $files_to_process[] = $file_data;
                    }
                }

                $uploaded_urls = [];
                foreach ( $files_to_process as $single_file ) {
                    // Validate file size
                    if ( $single_file['size'] > $global_max_size ) {
                        continue;
                    }

                    // Validate file extension
                    $ext = '.' . strtolower( pathinfo( $single_file['name'], PATHINFO_EXTENSION ) );
                    if ( ! in_array( $ext, $global_allowed, true ) ) {
                        continue;
                    }

                    // Hard-block di estensioni eseguibili o renderizzabili nel browser
                    // (SVG/HTML/XML/JS -> stored XSS) ANCHE se inserite nell'allowlist admin.
                    $blocked_ext = [ '.svg', '.svgz', '.html', '.htm', '.xhtml', '.xml', '.js', '.mjs', '.php', '.php3', '.php4', '.php5', '.php7', '.phtml', '.phar', '.htaccess' ];
                    if ( in_array( $ext, $blocked_ext, true ) ) {
                        continue;
                    }

                    // Validate MIME type matches extension. I disegni CAD (STEP, IGES, DWG, DXF, STL, 3MF) WordPress non li
                    // conosce e prima si perdevano in silenzio: passano se la tile li ammette (elenco qui sopra), restano
                    // nella cartella chiusa e si scaricano solo come allegato (scarica_file: octet-stream, nosniff).
                    $mime_check = wp_check_filetype( $single_file['name'] );
                    if ( ! $mime_check['type'] && ! in_array( $ext, self::ESTENSIONI_CAD, true ) ) {
                        continue;
                    }
                    // Block dangerous file types regardless of extension
                    $dangerous_mimes = [ 'application/x-httpd-php', 'application/x-php', 'text/x-php', 'application/x-executable', 'application/x-msdownload', 'image/svg+xml', 'text/html', 'application/xhtml+xml', 'application/xml', 'text/xml' ];
                    $real_mime = '';
                    if ( function_exists( 'finfo_open' ) ) {
                        $finfo     = finfo_open( FILEINFO_MIME_TYPE );
                        $real_mime = finfo_file( $finfo, $single_file['tmp_name'] );
                        finfo_close( $finfo );
                    } elseif ( function_exists( 'mime_content_type' ) ) {
                        $real_mime = mime_content_type( $single_file['tmp_name'] );
                    }
                    if ( $real_mime && in_array( $real_mime, $dangerous_mimes, true ) ) {
                        continue;
                    }

                    // Nome casuale davanti a quello originale: dove il server ignora il .htaccess (Nginx) l'indirizzo
                    // di un file non si indovina (prima: olobuild-La-tua-pagina.json, poi -1, -2…). Si scarica col nome
                    // originale (nome_originale()).
                    $safe_name = wp_unique_filename( $olo_upload_path, strtolower( wp_generate_password( 16, false ) ) . '-' . sanitize_file_name( $single_file['name'] ) );
                    $dest_path = $olo_upload_path . '/' . $safe_name;

                    // Move uploaded file — is_uploaded_file() valida l'upload HTTP,
                    // copy() sostituisce move_uploaded_file() (vietato da wp.org).
                    if ( is_uploaded_file( $single_file['tmp_name'] ) && copy( $single_file['tmp_name'], $dest_path ) ) {
                        $file_url = $upload_dir['baseurl'] . '/olobuild-uploads/' . $safe_name;
                        $uploaded_urls[] = esc_url_raw( $file_url );
                        $olo_file_salvati[] = $dest_path;
                        if ( '.json' === $ext ) {
                            $olo_json[] = $dest_path;
                        }
                    }
                }

                // Store in sanitized data
                $clean_key = sanitize_key( str_replace( '[]', '', $file_key ) );
                if ( count( $uploaded_urls ) === 1 ) {
                    $sanitized[ $clean_key ] = $uploaded_urls[0];
                } elseif ( count( $uploaded_urls ) > 1 ) {
                    $sanitized[ $clean_key ] = $uploaded_urls;
                }
            }
        }

        // 6c. Controllo della pagina allegata (prova d'ingresso): il file .json deve essere una pagina vera, fatta con
        //     le tile ammesse e scritta da chi la manda. Se non lo è la richiesta non parte (i file appena salvati si
        //     tolgono) e il messaggio dice che cosa cambiare; se passa, chi valuta legge il riepilogo fra i campi.
        if ( ! empty( $config['page_check'] ) && class_exists( 'Olobuild_Page_Check' ) ) {
            $esito = null;
            if ( empty( $olo_json ) ) {
                $problemi = [ olobuild_t( 'Allega il file della pagina (.json) che hai scaricato dal builder.' ) ];
            } else {
                $esito    = Olobuild_Page_Check::controlla( $olo_json[0], [
                    'ambito'        => $config['page_check_scope'] ?? 'sandbox',
                    'min_tile'      => $config['page_min_tiles'] ?? 8,
                    'min_sezioni'   => $config['page_min_sections'] ?? 3,
                    'min_personale' => $config['page_min_personal'] ?? 50,
                ] );
                $problemi = $esito['problemi'];
            }
            if ( $problemi ) {
                foreach ( $olo_file_salvati as $f ) {
                    wp_delete_file( $f );
                }
                return new WP_REST_Response( [
                    'success' => false,
                    'data'    => [ 'message' => implode( "\n", $problemi ) ],
                ], 422 );
            }
            $sanitized['controllo_pagina'] = $esito['riepilogo'];
        }

        // 7. Basic validation: at least one non-empty field
        $has_content = false;
        foreach ( $sanitized as $v ) {
            if ( is_array( $v ) ) {
                if ( ! empty( array_filter( $v ) ) ) $has_content = true;
            } elseif ( trim( $v ) !== '' ) {
                $has_content = true;
            }
        }
        if ( ! $has_content ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => olobuild_t( 'Compila almeno un campo.' ) ],
            ], 400 );
        }

        // 8. Build email
        // Defense-in-depth: anche se il token v2 lega il config (impedendo il tamper
        // del destinatario), validiamo email_to contro una whitelist server-side.
        // Se non passa, fallback su admin_email — il form non spegne la submission,
        // ma la spedizione va sempre verso un destinatario di fiducia.
        $admin_email = get_option( 'admin_email' );
        $to          = sanitize_email( $config['email_to'] ?? '' );
        if ( empty( $to ) || ! $this->is_recipient_allowed( $to, $admin_email ) ) {
            $to = $admin_email;
        }

        $subject   = sanitize_text_field( $config['email_subject'] ?? 'Nuovo messaggio dal sito' );
        $site_name = get_bloginfo( 'name' );
        $from_name = sanitize_text_field( $config['email_from_name'] ?? '' ) ?: $site_name;

        // Build readable email body
        $body_lines = [];
        $body_lines[] = "Nuovo messaggio da {$site_name}";
        $body_lines[] = str_repeat( '─', 40 );
        $body_lines[] = '';

        foreach ( $sanitized as $key => $value ) {
            $label = ucfirst( str_replace( [ '_', '-' ], ' ', $key ) );
            // I file allegati: il link che li scarica con l'accesso da amministratore (la cartella è chiusa)
            $value = self::link_file( $value );
            if ( is_array( $value ) ) {
                $body_lines[] = "{$label}: " . implode( ', ', $value );
            } elseif ( false !== strpos( (string) $value, "\n" ) ) {
                $body_lines[] = "{$label}:\n" . trim( (string) $value ) . "\n"; // un testo su più righe (il preventivo) va a capo
            } else {
                $body_lines[] = "{$label}: {$value}";
            }
        }

        $body_lines[] = '';
        $body_lines[] = str_repeat( '─', 40 );
        $body_lines[] = 'IP: ' . $this->get_client_ip();
        $body_lines[] = 'Data: ' . wp_date( 'd/m/Y H:i:s' );
        $body_lines[] = 'Pagina: ' . wp_get_referer();
        if ( ! empty( $config['lingua'] ) ) {
            $body_lines[] = 'Lingua: ' . sanitize_key( (string) $config['lingua'] ); // per rispondere nella sua lingua
        }

        $body = implode( "\n", $body_lines );

        // Headers. Il mittente è un indirizzo del dominio del sito (mittente()): le email partono dal server del sito,
        // e con la gmail dell'amministratore come mittente SPF e DMARC non tornavano (spam o rifiuto).
        $from_email = self::mittente( $to, $admin_email );
        $headers    = [
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . $from_name . ' <' . $from_email . '>',
        ];
        // Busta (Return-Path) con lo stesso indirizzo: SPF allineato al mittente. Solo per le email di questo invio.
        $busta = function ( $phpmailer ) use ( $from_email ) {
            $phpmailer->Sender = $from_email;
        };

        // Reply-To: use email field if present
        $reply_email = '';
        foreach ( $sanitized as $key => $value ) {
            if ( ! is_array( $value ) && is_email( $value ) ) {
                $reply_email = $value;
                break;
            }
        }
        if ( $reply_email ) {
            $reply_name = '';
            foreach ( $sanitized as $key => $value ) {
                if ( ! is_array( $value ) && ! is_email( $value ) && strlen( $value ) > 1 && strlen( $value ) < 100 ) {
                    $reply_name = $value;
                    break;
                }
            }
            $headers[] = 'Reply-To: ' . ( $reply_name ? "{$reply_name} <{$reply_email}>" : $reply_email );
        }

        // CC — stessa whitelist del destinatario principale per evitare relay
        $cc = sanitize_email( $config['email_cc'] ?? '' );
        if ( $cc && $this->is_recipient_allowed( $cc, $admin_email ) ) {
            $headers[] = 'Cc: ' . $cc;
        }

        // 9. Send email
        add_action( 'phpmailer_init', $busta );
        $sent = wp_mail( $to, "[{$site_name}] {$subject}", $body, $headers );

        // 10. Auto-reply
        if ( $sent && ! empty( $config['auto_reply'] ) && $reply_email ) {
            $ar_subject = sanitize_text_field( $config['auto_reply_subject'] ?? 'Grazie per averci contattato' );
            $ar_message = sanitize_textarea_field( $config['auto_reply_message'] ?? '' );

            if ( $ar_message ) {
                $copia    = ! empty( $config['auto_reply_copia'] );
                $ar_body  = $ar_message . "\n\n";
                // Copia dei dati: solo i campi del modulo con la loro etichetta (nella lingua della pagina), mai i
                // campi nascosti, i file, le password o quelli che il gestore aggiunge (controllo della pagina).
                if ( $copia ) {
                    $righe = [];
                    foreach ( (array) ( $config['etichette'] ?? [] ) as $nome => $etichetta ) {
                        $v = $sanitized[ sanitize_key( (string) $nome ) ] ?? '';
                        $v = is_array( $v ) ? implode( ', ', array_filter( array_map( 'strval', $v ) ) ) : trim( (string) $v );
                        if ( '' === $v ) {
                            continue;
                        }
                        $righe[] = sanitize_text_field( (string) $etichetta ) . ":\n" . $v . "\n";
                    }
                    if ( $righe ) {
                        $titolo   = sanitize_text_field( (string) ( $config['copia_titolo'] ?? '' ) );
                        $ar_body .= ( '' !== $titolo ? $titolo . "\n" . str_repeat( '─', 40 ) . "\n\n" : '' ) . implode( "\n", $righe ) . "\n";
                    }
                }
                $ar_body .= str_repeat( '─', 40 ) . "\n";
                /* translators: %s: nome del sito */
                $piede    = $copia && ! empty( $config['copia_piede'] ) ? sanitize_text_field( (string) $config['copia_piede'] ) : olobuild_t( 'Questo è un messaggio automatico da %s.' );
                $ar_body .= ( false !== strpos( $piede, '%s' ) ? sprintf( $piede, $site_name ) : $piede ) . "\n";
                if ( ! $copia ) {
                    $ar_body .= olobuild_t( 'Non rispondere a questa email.' ) . "\n";
                }

                $ar_headers = [
                    'Content-Type: text/plain; charset=UTF-8',
                    'From: ' . $from_name . ' <' . $from_email . '>',
                ];
                // Con la copia si può rispondere: la risposta va a chi riceve le richieste.
                if ( $copia ) {
                    $ar_headers[] = 'Reply-To: ' . $from_name . ' <' . $to . '>';
                }

                wp_mail( $reply_email, "[{$site_name}] {$ar_subject}", $ar_body, $ar_headers );
            }
        }
        remove_action( 'phpmailer_init', $busta );

        // 11. Mailchimp integration
        if ( ! empty( $config['mailchimp_enabled'] ) ) {
            $this->send_to_mailchimp( $sanitized, $config );
        }

        // 12. Webhook integration
        if ( ! empty( $config['webhook_enabled'] ) ) {
            $this->send_webhook( $sanitized, $config );
        }

        // 12b. HubSpot integration
        if ( ! empty( $config['hubspot_enabled'] ) ) {
            $this->send_to_hubspot( $sanitized, $config );
        }

        // 12c. ActiveCampaign integration
        if ( ! empty( $config['activecampaign_enabled'] ) ) {
            $this->send_to_activecampaign( $sanitized, $config );
        }

        // 12d. ConvertKit integration
        if ( ! empty( $config['convertkit_enabled'] ) ) {
            $this->send_to_convertkit( $sanitized, $config );
        }

        // 12e. Brevo (Sendinblue) integration
        if ( ! empty( $config['brevo_enabled'] ) ) {
            $this->send_to_brevo( $sanitized, $config );
        }

        // 12f. 1.4.1509: chi ascolta l'invio del modulo (OLOnews iscrive col doppio consenso chi ha spuntato la casella
        //      della newsletter). La spunta conta solo se la casella era nel modulo: il config firmato lo dice, nessuno
        //      la aggiunge dal browser.
        $dati_azione = $sanitized;
        if ( ! empty( $config['newsletter_olonews'] ) && $request->get_param( '_olo_newsletter' ) ) {
            $dati_azione['_olo_newsletter'] = '1';
        }
        do_action( 'olobuild_modulo_inviato', $dati_azione, $config );

        // 13. Store submission in database if enabled
        $form_id = sanitize_text_field( $request->get_param( '_olo_form_id' ) ?? '' );
        $da_salvare = $sanitized;
        if ( ! $sent ) {
            // La notifica non è partita: l'invio si salva lo stesso e chi l'ha mandato vede la conferma (sotto), ma
            // nella pagina Invii si legge che l'email non è arrivata a nessuno.
            $da_salvare['avviso_email'] = __( 'La notifica via email non è partita: questo invio è salvato solo qui.', 'olobuild' );
        }
        $this->store_submission( $form_id, $da_salvare, $config );

        // 14. Store in form submissions dashboard table
        $salvato = false;
        if ( class_exists( 'Olobuild_Form_Submissions' ) ) {
            // Col «Nome del modulo» gli invii stanno insieme; senza, il nome è l'id della resa, che cambia
            // a ogni caricamento della pagina.
            $form_name = '' !== $nome_modulo ? $nome_modulo : ( $form_id ?: sanitize_text_field( $config['email_subject'] ?? 'Form' ) );
            $salvato   = (bool) Olobuild_Form_Submissions::save_submission( $form_name, $da_salvare, $this->get_client_ip() );
            // L'invio che chiude il modulo svuota la cache delle pagine: chi arriva dopo vede il messaggio
            // a modulo chiuso, non il modulo.
            if ( '' !== $nome_modulo && $limite > 0 && Olobuild_Form_Submissions::count_for( $nome_modulo ) >= $limite
                && class_exists( 'Olobuild_FullPage_Cache' ) ) {
                Olobuild_FullPage_Cache::purge_all();
            }
        }

        // Riuscito se l'email è partita O se l'invio è salvato in Invii. Prima un'email non partita dava «Errore
        // durante l'invio. Riprova.» con l'invio già salvato: chi riprovava faceva un doppione, che nei moduli a
        // posti contava fra gli invii del mese.
        if ( $sent || $salvato ) {
            return new WP_REST_Response( [
                'success' => true,
                'data'    => [
                    'message'  => $config['success_message'] ?? olobuild_t( 'Messaggio inviato con successo!' ),
                    'redirect' => ! empty( $config['redirect_url'] ) ? esc_url( $config['redirect_url'] ) : '',
                ],
            ], 200 );
        }

        return new WP_REST_Response( [
            'success' => false,
            'data'    => [ 'message' => $config['error_message'] ?? olobuild_t( 'Errore durante l\'invio. Riprova.' ) ],
        ], 500 );
    }

    /**
     * Store form submission in the database if enabled.
     */
    private function store_submission( $form_id, $data, $form_settings ) {
        if ( empty( $form_settings['store_submissions'] ) ) {
            return;
        }

        global $wpdb;
        $table = $wpdb->prefix . 'olobuild_submissions';

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- tabella custom del plugin (olo_submissions); nessun equivalente WP_Query; insert (scrittura) non cacheabile.
        $wpdb->insert( $table, [
            'form_id'    => sanitize_text_field( $form_id ),
            'data'       => wp_json_encode( $data ),
            'ip_address' => $this->get_client_ip(),
            'created_at' => current_time( 'mysql' ),
        ], [ '%s', '%s', '%s', '%s' ] );
    }

    /**
     * Quali servizi del form hanno le chiavi globali (Configurazione → Integrazioni form).
     *
     * Solo sì/no, mai le chiavi: serve all'inspector per dire nell'etichetta del
     * servizio che manca la chiave, invece di lasciare un interruttore che non fa
     * niente. Stesse option che leggono i send_to_* qui sotto e il render del form
     * (reCAPTCHA: la site key per stampare lo script, la secret per verificare).
     * HubSpot e webhook non hanno chiavi globali: bastano i dati nel form.
     *
     * @return array<string,bool>
     */
    public static function integrations_status() {
        $has = function ( $option ) {
            $value = get_option( $option, '' );
            return is_scalar( $value ) && trim( (string) $value ) !== '';
        };
        return [
            'recaptcha'      => $has( 'olobuild_recaptcha_site_key' ) && $has( 'olobuild_recaptcha_secret_key' ),
            'mailchimp'      => $has( 'olobuild_mailchimp_api_key' ),
            'activecampaign' => $has( 'olobuild_activecampaign_url' ) && $has( 'olobuild_activecampaign_key' ),
            'convertkit'     => $has( 'olobuild_convertkit_key' ),
            'brevo'          => $has( 'olobuild_brevo_key' ),
        ];
    }

    /**
     * Ultimo errore di ogni servizio del form: [ servizio => { code, time, message } ].
     * code 0 = il servizio non è stato raggiunto (rete, o dati mancanti lato nostro).
     *
     * @return array<string,array>
     */
    public static function integrations_errors() {
        $errors = get_option( self::INTEGRATION_ERRORS_OPTION, [] );
        return is_array( $errors ) ? $errors : [];
    }

    /**
     * Dimentica l'ultimo errore di un servizio (chiave cambiata in Configurazione:
     * l'errore era della chiave vecchia).
     */
    public static function forget_integration_error( $service ) {
        $errors = self::integrations_errors();
        if ( isset( $errors[ $service ] ) ) {
            unset( $errors[ $service ] );
            update_option( self::INTEGRATION_ERRORS_OPTION, $errors, false );
        }
    }

    /**
     * Legge l'esito della chiamata a un servizio del form. Un errore di rete o una
     * risposta non 2xx non ferma l'invio (l'email è già partita) né gli altri servizi,
     * ma non resta muto: si ricorda l'ultimo errore del servizio, che la scheda
     * «Integrazioni form» mostra al posto di «Pronto». Una risposta 2xx lo cancella.
     *
     * @param string         $service  mailchimp|webhook|hubspot|activecampaign|convertkit|brevo
     * @param array|WP_Error $response Risultato di wp_remote_*.
     * @param string[]       $redact   Testi da non salvare mai (chiave API, email di chi scrive).
     * @return bool True se il servizio ha accettato la chiamata.
     */
    private static function note_integration_response( $service, $response, $redact = [] ) {
        if ( is_wp_error( $response ) ) {
            self::save_integration_error( $service, 0, $response->get_error_message(), $redact );
            return false;
        }
        $code = (int) wp_remote_retrieve_response_code( $response );
        if ( $code >= 200 && $code < 300 ) {
            self::forget_integration_error( $service );
            return true;
        }
        self::save_integration_error( $service, $code, self::provider_message( wp_remote_retrieve_body( $response ) ), $redact );
        return false;
    }

    /**
     * Il messaggio d'errore del provider, dal corpo della risposta: HubSpot e
     * ActiveCampaign lo mettono in errors[0], Mailchimp in detail, Brevo e ConvertKit
     * in message/error. Se il corpo non è JSON, il testo com'è (poi ripulito).
     */
    private static function provider_message( $body ) {
        $json = json_decode( (string) $body, true );
        if ( is_array( $json ) ) {
            $first      = ( isset( $json['errors'] ) && is_array( $json['errors'] ) && isset( $json['errors'][0] ) && is_array( $json['errors'][0] ) ) ? $json['errors'][0] : [];
            $candidates = [
                $first['message'] ?? null,
                $first['detail'] ?? null,
                $first['title'] ?? null,
                $json['detail'] ?? null,
                $json['message'] ?? null,
                $json['error'] ?? null,
                $json['title'] ?? null,
            ];
            foreach ( $candidates as $candidate ) {
                if ( is_string( $candidate ) && trim( $candidate ) !== '' ) {
                    return $candidate;
                }
            }
        }
        return (string) $body;
    }

    /**
     * Salva l'ultimo errore di un servizio: codice HTTP, data e un estratto del
     * messaggio, MAI la chiave né l'email di chi ha scritto.
     */
    private static function save_integration_error( $service, $code, $message, $redact = [] ) {
        // Testo semplice su una riga (una pagina d'errore HTML diventa il suo testo).
        $message = sanitize_text_field( wp_check_invalid_utf8( (string) $message, true ) );
        foreach ( (array) $redact as $secret ) {
            if ( is_string( $secret ) && strlen( $secret ) >= 4 ) {
                $message = str_ireplace( $secret, '***', $message );
            }
        }
        $message = function_exists( 'mb_substr' ) ? mb_substr( $message, 0, 200 ) : substr( $message, 0, 200 );

        $errors             = self::integrations_errors();
        $errors[ $service ] = [
            'code'    => (int) $code,
            'time'    => time(),
            'message' => $message,
        ];
        update_option( self::INTEGRATION_ERRORS_OPTION, $errors, false );

        if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
            // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- diagnostica gated su WP_DEBUG: un servizio del form ha rifiutato l'invio; senza chiavi né email.
            error_log( sprintf( '[Olobuild] Form -> %s: %s %s', $service, $code ? 'HTTP ' . (int) $code : 'non raggiunto', $message ) );
        }
    }

    /**
     * Righe «campo=destinazione» (una per riga) → [ campo del form => destinazione ].
     * Il campo passa da sanitize_key come le chiavi dei dati inviati; la destinazione
     * la normalizza chi chiama.
     */
    private static function parse_field_map( $raw ) {
        $map = [];
        if ( ! is_string( $raw ) || $raw === '' ) {
            return $map;
        }
        foreach ( explode( "\n", $raw ) as $line ) {
            $parts = explode( '=', trim( $line ), 2 );
            if ( count( $parts ) !== 2 ) {
                continue;
            }
            $field  = sanitize_key( trim( $parts[0] ) );
            $target = trim( $parts[1] );
            if ( $field !== '' && $target !== '' ) {
                $map[ $field ] = $target;
            }
        }
        return $map;
    }

    /**
     * Nome, cognome e telefono di chi scrive, per i servizi che li vogliono separati
     * (ActiveCampaign, ConvertKit, Brevo). I campi in inglese come prima: «name»
     * diviso al primo spazio vince su first_name/last_name. Se mancano, quelli in
     * italiano: il form predefinito della tile ha «nome» (diviso allo stesso modo,
     * salvo che ci sia anche «cognome»), poi «cognome» e «telefono».
     *
     * @return array{first:string,last:string,phone:string}
     */
    private static function contact_parts( $form_data ) {
        $text  = function ( $key ) use ( $form_data ) {
            $value = $form_data[ $key ] ?? '';
            return is_string( $value ) ? trim( $value ) : '';
        };
        $first = $text( 'first_name' );
        $last  = $text( 'last_name' );
        $full  = $text( 'name' );
        if ( $full === '' && $first === '' && $last === '' ) {
            $cognome = $text( 'cognome' );
            if ( $cognome !== '' ) {
                $first = $text( 'nome' );
                $last  = $cognome;
            } else {
                $full = $text( 'nome' );
            }
        }
        if ( $full !== '' ) {
            $parts = explode( ' ', $full, 2 );
            $first = $parts[0];
            if ( isset( $parts[1] ) ) {
                $last = trim( $parts[1] );
            }
        }
        $phone = $text( 'phone' );
        if ( $phone === '' ) {
            $phone = $text( 'telefono' );
        }
        return [
            'first' => $first,
            'last'  => $last,
            'phone' => $phone,
        ];
    }

    /**
     * Invia il contatto a un modulo HubSpot (Forms API v3, senza chiave).
     *
     * HubSpot scarta l'INTERO invio (400 FIELD_NOT_IN_FORM_DEFINITION) se c'è anche un
     * solo campo che il suo modulo non ha: per questo si mandano solo l'email, come
     * proprietà «email» che ogni modulo HubSpot ha, e i campi elencati nella mappa
     * «campo=proprietà HubSpot». Mai i nomi del form così come sono.
     */
    private function send_to_hubspot( $form_data, $config ) {
        $portal = sanitize_text_field( $config['hubspot_portal_id'] ?? '' );
        $guid   = sanitize_text_field( $config['hubspot_form_guid'] ?? '' );
        if ( $portal === '' || $guid === '' ) {
            return;
        }

        $properties  = [];
        $email_field = sanitize_key( $config['hubspot_email_field'] ?? 'email' ) ?: 'email';
        $email_raw   = $form_data[ $email_field ] ?? '';
        $email       = is_string( $email_raw ) ? sanitize_email( $email_raw ) : '';
        if ( $email !== '' ) {
            $properties['email'] = $email;
        }
        foreach ( self::parse_field_map( $config['hubspot_field_map'] ?? '' ) as $field => $property ) {
            // Nomi interni HubSpot: minuscole, cifre, trattino basso.
            $property = sanitize_key( $property );
            if ( $property === '' || isset( $properties[ $property ] ) || ! isset( $form_data[ $field ] ) ) {
                continue;
            }
            $value = $form_data[ $field ];
            // Caselle multiple: HubSpot vuole le scelte separate da punto e virgola.
            $value = is_array( $value ) ? implode( ';', $value ) : (string) $value;
            if ( $value !== '' ) {
                $properties[ $property ] = $value;
            }
        }
        if ( empty( $properties ) ) {
            return;
        }

        $fields = [];
        foreach ( $properties as $name => $value ) {
            $fields[] = [
                'name'  => (string) $name,
                'value' => $value,
            ];
        }

        // Il contesto porta solo stringhe valorizzate: senza Referer wp_get_referer()
        // è false, e dentro la REST non c'è un post da cui prendere il titolo; l'IP
        // solo se pubblico.
        $context = [];
        $page    = (string) wp_get_referer();
        if ( $page !== '' ) {
            $context['pageUri'] = $page;
        }
        $ip = $this->get_client_ip();
        if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
            $context['ipAddress'] = $ip;
        }
        $body = [ 'fields' => $fields ];
        if ( ! empty( $context ) ) {
            $body['context'] = $context;
        }

        $response = wp_remote_post(
            'https://api.hsforms.com/submissions/v3/integration/submit/' . rawurlencode( $portal ) . '/' . rawurlencode( $guid ),
            [
                'headers' => [ 'Content-Type' => 'application/json' ],
                'body'    => wp_json_encode( $body ),
                'timeout' => 10,
            ]
        );
        self::note_integration_response( 'hubspot', $response, [ $email ] );
    }

    /**
     * Send subscriber to Mailchimp via API v3.
     */
    private function send_to_mailchimp( $form_data, $config ) {
        $api_key = get_option( 'olobuild_mailchimp_api_key', '' );
        $list_id = sanitize_text_field( $config['mailchimp_list_id'] ?? '' );
        if ( empty( $api_key ) || empty( $list_id ) ) {
            return;
        }

        // Extract data center from API key (last part after dash)
        $dc = '';
        if ( str_contains( $api_key, '-' ) ) {
            $dc = substr( $api_key, strpos( $api_key, '-' ) + 1 );
        }
        if ( empty( $dc ) ) {
            // La chiave c'è ma non dice a quale server parlare: in Configurazione «Pronto»
            // non basta a capirlo, lo dice l'errore salvato.
            self::save_integration_error( 'mailchimp', 0, __( 'API key senza il datacenter finale (per esempio -us21).', 'olobuild' ) );
            return;
        }

        // Get email from form data
        // Campo lasciato vuoto nell'inspector = «email», come dice il suo segnaposto.
        $email_field = sanitize_key( $config['mailchimp_email_field'] ?? 'email' ) ?: 'email';
        $email       = sanitize_email( $form_data[ $email_field ] ?? '' );
        if ( empty( $email ) ) {
            return;
        }

        // Parse merge fields mapping (format: field_name=MERGE_TAG per line)
        $merge_fields = [];
        $mapping_raw  = $config['mailchimp_merge_fields'] ?? '';
        if ( $mapping_raw ) {
            $lines = array_filter( array_map( 'trim', explode( "\n", $mapping_raw ) ) );
            foreach ( $lines as $line ) {
                $parts = explode( '=', $line, 2 );
                if ( count( $parts ) === 2 ) {
                    $field_name = sanitize_key( trim( $parts[0] ) );
                    $merge_tag  = strtoupper( trim( $parts[1] ) );
                    if ( isset( $form_data[ $field_name ] ) ) {
                        $val = $form_data[ $field_name ];
                        $merge_fields[ $merge_tag ] = is_array( $val ) ? implode( ', ', $val ) : $val;
                    }
                }
            }
        }

        $body = [
            'email_address' => $email,
            'status_if_new' => 'subscribed',
            'status'        => 'subscribed',
        ];
        if ( ! empty( $merge_fields ) ) {
            $body['merge_fields'] = $merge_fields;
        }

        $url = "https://{$dc}.api.mailchimp.com/3.0/lists/{$list_id}/members/" . md5( strtolower( $email ) );

        $response = wp_remote_request( $url, [
            'method'  => 'PUT',
            'headers' => [
                'Authorization' => 'Basic ' . base64_encode( 'anystring:' . $api_key ),
                'Content-Type'  => 'application/json',
            ],
            'body'    => wp_json_encode( $body ),
            'timeout' => 10,
        ] );
        self::note_integration_response( 'mailchimp', $response, [ $api_key, $email ] );
    }

    /**
     * Send form data to external webhook.
     */
    /** Gli indirizzi dei webhook dei moduli, per riferimento (1.4.1344): nella pagina non compaiono più. */
    const OPT_WEBHOOKS = 'olobuild_form_webhooks';

    /**
     * Il riferimento di un indirizzo webhook: l'indirizzo resta nel database (può contenere una chiave segreta), la
     * configurazione del modulo nella pagina porta solo questo. Scritto quando la tile si disegna, se è nuovo.
     */
    public static function webhook_ref( $url ) {
        $url = esc_url_raw( (string) $url );
        if ( '' === $url ) return '';
        $ref = substr( hash_hmac( 'sha256', $url, wp_salt( 'auth' ) ), 0, 24 );
        $all = get_option( self::OPT_WEBHOOKS, [] );
        $all = is_array( $all ) ? $all : [];
        if ( ( $all[ $ref ] ?? '' ) !== $url ) {
            $all[ $ref ] = $url;
            update_option( self::OPT_WEBHOOKS, $all, false );
        }
        return $ref;
    }

    /** L'indirizzo del webhook di una configurazione: dal riferimento; da webhook_url solo per le pagine firmate prima. */
    private static function webhook_url_for( array $config ) {
        $ref = (string) ( $config['webhook_ref'] ?? '' );
        if ( '' !== $ref ) {
            $all = get_option( self::OPT_WEBHOOKS, [] );
            return is_array( $all ) ? esc_url_raw( (string) ( $all[ $ref ] ?? '' ) ) : '';
        }
        return esc_url_raw( (string) ( $config['webhook_url'] ?? '' ) );
    }

    private function send_webhook( $form_data, $config ) {
        $url    = self::webhook_url_for( (array) $config );
        $method = in_array( $config['webhook_method'] ?? 'POST', [ 'POST', 'PUT' ], true ) ? ( $config['webhook_method'] ?? 'POST' ) : 'POST';

        if ( empty( $url ) ) {
            return;
        }

        $response = wp_remote_request( $url, [
            'method'  => $method,
            'headers' => [
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode( [
                'form_data'  => $form_data,
                'submitted'  => current_time( 'c' ),
                'site'       => get_bloginfo( 'name' ),
                'page'       => wp_get_referer(),
                'ip'         => $this->get_client_ip(),
                // con la casella del consenso accesa l'invio passa solo col consenso (controllato in handle_submit)
                'privacy_consent' => ! empty( $config['privacy_checkbox'] ),
            ] ),
            'timeout' => 10,
        ] );
        // Un webhook può rimandare indietro i dati ricevuti: nel messaggio salvato non
        // resta niente di ciò che ha scritto il visitatore.
        self::note_integration_response( 'webhook', $response, array_filter( $form_data, 'is_string' ) );
    }

    /**
     * Send contact to ActiveCampaign via API v3.
     */
    private function send_to_activecampaign( $form_data, $config ) {
        $api_url = rtrim( get_option( 'olobuild_activecampaign_url', '' ), '/' );
        $api_key = get_option( 'olobuild_activecampaign_key', '' );
        $list_id = sanitize_text_field( $config['activecampaign_list_id'] ?? '' );

        if ( empty( $api_url ) || empty( $api_key ) ) return;

        $email_field = sanitize_key( $config['activecampaign_email_field'] ?? 'email' ) ?: 'email';
        $email = sanitize_email( $form_data[ $email_field ] ?? '' );
        if ( empty( $email ) ) return;

        $contact = [ 'email' => $email ];
        $who     = self::contact_parts( $form_data );
        if ( $who['first'] !== '' ) $contact['firstName'] = $who['first'];
        if ( $who['last'] !== '' )  $contact['lastName']  = $who['last'];
        if ( $who['phone'] !== '' ) $contact['phone']     = $who['phone'];

        // Create/update contact
        $response = wp_remote_post( $api_url . '/api/3/contact/sync', [
            'headers' => [
                'Api-Token'    => $api_key,
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode( [ 'contact' => $contact ] ),
            'timeout' => 10,
        ] );

        // Add to list if list_id provided
        if ( self::note_integration_response( 'activecampaign', $response, [ $api_key, $email ] ) && ! empty( $list_id ) ) {
            $body = json_decode( wp_remote_retrieve_body( $response ), true );
            $contact_id = $body['contact']['id'] ?? null;
            if ( $contact_id ) {
                $list_response = wp_remote_post( $api_url . '/api/3/contactLists', [
                    'headers' => [
                        'Api-Token'    => $api_key,
                        'Content-Type' => 'application/json',
                    ],
                    'body'    => wp_json_encode( [ 'contactList' => [ 'list' => (int) $list_id, 'contact' => (int) $contact_id, 'status' => 1 ] ] ),
                    'timeout' => 10,
                ] );
                self::note_integration_response( 'activecampaign', $list_response, [ $api_key, $email ] );
            }
        }
    }

    /**
     * Send subscriber to ConvertKit via API v3.
     */
    private function send_to_convertkit( $form_data, $config ) {
        $api_key = get_option( 'olobuild_convertkit_key', '' );
        $form_id = sanitize_text_field( $config['convertkit_form_id'] ?? '' );

        if ( empty( $api_key ) || empty( $form_id ) ) return;

        $email_field = sanitize_key( $config['convertkit_email_field'] ?? 'email' ) ?: 'email';
        $email = sanitize_email( $form_data[ $email_field ] ?? '' );
        if ( empty( $email ) ) return;

        $body = [
            'api_key'    => $api_key,
            'email'      => $email,
        ];
        $who = self::contact_parts( $form_data );
        if ( $who['first'] !== '' ) $body['first_name'] = $who['first'];

        $response = wp_remote_post( 'https://api.convertkit.com/v3/forms/' . rawurlencode( $form_id ) . '/subscribe', [
            'headers' => [ 'Content-Type' => 'application/json' ],
            'body'    => wp_json_encode( $body ),
            'timeout' => 10,
        ] );
        self::note_integration_response( 'convertkit', $response, [ $api_key, $email ] );
    }

    /**
     * Send contact to Brevo (Sendinblue) via API v3.
     */
    private function send_to_brevo( $form_data, $config ) {
        $api_key = get_option( 'olobuild_brevo_key', '' );
        $list_id = (int) ( $config['brevo_list_id'] ?? 0 );

        if ( empty( $api_key ) ) return;

        $email_field = sanitize_key( $config['brevo_email_field'] ?? 'email' ) ?: 'email';
        $email = sanitize_email( $form_data[ $email_field ] ?? '' );
        if ( empty( $email ) ) return;

        $body = [ 'email' => $email, 'updateEnabled' => true ];
        $attrs = [];
        $who   = self::contact_parts( $form_data );
        if ( $who['first'] !== '' ) $attrs['FIRSTNAME'] = $who['first'];
        if ( $who['last'] !== '' )  $attrs['LASTNAME']  = $who['last'];
        if ( ! empty( $attrs ) ) $body['attributes'] = $attrs;
        if ( $list_id > 0 ) $body['listIds'] = [ $list_id ];

        $response = wp_remote_post( 'https://api.brevo.com/v3/contacts', [
            'headers' => [
                'api-key'      => $api_key,
                'Content-Type' => 'application/json',
            ],
            'body'    => wp_json_encode( $body ),
            'timeout' => 10,
        ] );
        self::note_integration_response( 'brevo', $response, [ $api_key, $email ] );
    }

    /**
     * Clean up uploaded files older than 30 days.
     * Runs via WP-Cron daily.
     *
     * I file di un invio che c'è ancora nella pagina Invii restano finché l'invio non si elimina (e allora se ne vanno
     * con lui, Olobuild_Form_Submissions::delete_submissions()): prima sparivano dopo 30 giorni anche con l'invio lì,
     * e il link restava rotto (la pagina della prova d'ingresso OLOfounder si valuta a fine mese).
     */
    public static function cleanup_old_uploads() {
        $upload_dir = wp_upload_dir();
        $olo_dir    = $upload_dir['basedir'] . '/olobuild-uploads';

        if ( ! is_dir( $olo_dir ) ) {
            return;
        }
        // Chiude anche le cartelle create dalle versioni di prima, che bloccavano solo i .php
        self::proteggi_cartella( $olo_dir );

        $max_age = 30 * DAY_IN_SECONDS;
        $now     = time();
        $files   = glob( $olo_dir . '/*' );

        if ( ! is_array( $files ) ) {
            return;
        }
        $in_uso = class_exists( 'Olobuild_Form_Submissions' ) ? Olobuild_Form_Submissions::file_in_uso() : [];

        foreach ( $files as $file ) {
            if ( is_file( $file ) ) {
                $basename = basename( $file );
                if ( in_array( $basename, self::FILE_DELLA_CARTELLA, true ) || isset( $in_uso[ $basename ] ) ) {
                    continue;
                }

                if ( ( $now - filemtime( $file ) ) > $max_age ) {
                    wp_delete_file( $file );
                }
            }
        }
    }

    /** I file di servizio della cartella dei file allegati: non si scaricano e non si cancellano. */
    const FILE_DELLA_CARTELLA = [ '.htaccess', 'index.php', 'NGINX-SECURITY.txt' ];

    /**
     * Chiude la cartella dei file allegati ai moduli: nessun accesso diretto, si scaricano solo da scarica_file() con
     * l'accesso da amministratore. Riscrive il .htaccess delle versioni prima della 1.4.700, che bloccava solo i .php:
     * gli altri file restavano pubblici, col loro nome originale.
     *
     * @param string $dir Cartella (uploads/olobuild-uploads).
     */
    public static function proteggi_cartella( $dir ) {
        $firma    = '# Olobuild 1.4.700';
        $htaccess = $dir . '/.htaccess';
        $attuale  = file_exists( $htaccess ) ? (string) file_get_contents( $htaccess ) : '';
        if ( false === strpos( $attuale, $firma ) ) {
            file_put_contents( $htaccess, $firma . " - file allegati ai moduli: si scaricano solo dalla bacheca (pagina Invii), mai con l'indirizzo diretto.\n<IfModule mod_authz_core.c>\n\tRequire all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n\tOrder allow,deny\n\tDeny from all\n</IfModule>\n" );
        }
        if ( ! file_exists( $dir . '/index.php' ) ) {
            file_put_contents( $dir . '/index.php', '<?php // Silence is golden.' );
        }
        // Nginx ignora il .htaccess: la regola va messa nella configurazione del server (i nomi casuali restano)
        $nota  = $dir . '/NGINX-SECURITY.txt';
        $testo = "# Nginx does not use .htaccess. Form attachments are downloaded only from the dashboard: add this rule to your server block.\n# location ^~ /wp-content/uploads/olobuild-uploads/ { deny all; }\n";
        if ( ! file_exists( $nota ) || (string) file_get_contents( $nota ) !== $testo ) {
            file_put_contents( $nota, $testo );
        }
    }

    /**
     * Il nome del file se il valore è l'indirizzo di un file allegato (uploads/olobuild-uploads/…), se no ''.
     *
     * @param mixed $valore Valore di un campo dell'invio.
     * @return string
     */
    public static function nome_file_caricato( $valore ) {
        if ( ! is_string( $valore ) || '' === $valore ) {
            return '';
        }
        $senza = function ( $u ) {
            return (string) preg_replace( '#^https?:#i', '', $u );
        };
        $base  = $senza( wp_upload_dir()['baseurl'] . '/olobuild-uploads/' );
        $url   = $senza( $valore );
        if ( 0 !== strpos( $url, $base ) ) {
            return '';
        }
        $nome = rawurldecode( substr( $url, strlen( $base ) ) );
        return ( '' !== $nome && false === strpos( $nome, '/' ) ) ? $nome : '';
    }

    /**
     * Il link che scarica un file allegato con l'accesso da amministratore (admin-post.php) al posto dell'indirizzo
     * diretto, che la cartella chiusa non serve più. Accetta un valore o un elenco; il resto torna com'è.
     *
     * @param mixed $valore Valore di un campo dell'invio.
     * @return mixed
     */
    public static function link_file( $valore ) {
        if ( is_array( $valore ) ) {
            return array_map( [ __CLASS__, 'link_file' ], $valore );
        }
        $nome = self::nome_file_caricato( $valore );
        if ( '' === $nome ) {
            return $valore;
        }
        return add_query_arg( [ 'action' => 'olobuild_form_file', 'f' => rawurlencode( $nome ) ], admin_url( 'admin-post.php' ) );
    }

    /**
     * Il nome con cui il file si scarica: quello che aveva sul computer di chi l'ha mandato, senza il prefisso casuale.
     *
     * @param string $nome Nome del file nella cartella.
     * @return string
     */
    public static function nome_originale( $nome ) {
        return (string) preg_replace( '/^[a-z0-9]{16}-/', '', (string) $nome );
    }

    /**
     * Il percorso di un file allegato da scaricare, se esiste ed è proprio nella cartella dei moduli; se no ''.
     *
     * @param string $nome Nome del file.
     * @return string
     */
    public static function percorso_scaricabile( $nome ) {
        $nome = sanitize_file_name( (string) $nome );
        if ( '' === $nome || in_array( $nome, self::FILE_DELLA_CARTELLA, true ) ) {
            return '';
        }
        $dir  = wp_upload_dir()['basedir'] . '/olobuild-uploads';
        $path = $dir . '/' . $nome;
        if ( ! is_file( $path ) || realpath( dirname( $path ) ) !== realpath( $dir ) ) {
            return '';
        }
        return $path;
    }

    /**
     * admin-post.php?action=olobuild_form_file&f=<nome>: scarica un file allegato a un modulo. Senza accesso porta al
     * login e poi torna qui; senza i permessi della pagina Invii si ferma. Niente nonce: è una lettura, e lo stesso
     * link sta nelle email, dove un nonce scadrebbe.
     */
    public static function scarica_file() {
        if ( ! is_user_logged_in() ) {
            auth_redirect();
        }
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_die( esc_html__( 'Non hai i permessi per scaricare questo file.', 'olobuild' ), '', [ 'response' => 403 ] );
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- download in sola lettura, protetto da login + manage_options (vedi sopra).
        $nome = isset( $_GET['f'] ) ? sanitize_file_name( wp_unslash( $_GET['f'] ) ) : '';
        $path = self::percorso_scaricabile( $nome );
        if ( '' === $path ) {
            wp_die( esc_html__( 'File non trovato: forse l’invio è stato eliminato.', 'olobuild' ), '', [ 'response' => 404 ] );
        }
        $tipo = wp_check_filetype( $path );
        nocache_headers();
        header( 'Content-Type: ' . ( $tipo['type'] ? $tipo['type'] : 'application/octet-stream' ) );
        header( 'Content-Disposition: attachment; filename="' . str_replace( [ '"', "\r", "\n" ], '', self::nome_originale( $nome ) ) . '"' );
        header( 'Content-Length: ' . filesize( $path ) );
        header( 'X-Content-Type-Options: nosniff' );
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_readfile -- il file allegato va all'amministratore così com'è.
        readfile( $path );
        exit;
    }

    /**
     * L'indirizzo del mittente delle email del modulo: uno del dominio del sito, perché le email partono dal server
     * del sito. Prima il destinatario, se è del dominio (una casella che esiste: c'è chi scarta i mittenti che non
     * esistono), poi l'email dell'amministratore, se è del dominio, se no wordpress@dominio, come fa WordPress.
     *
     * @param string $to          Destinatario.
     * @param string $admin_email Email dell'amministratore.
     * @return string
     */
    private static function mittente( $to, $admin_email ) {
        $host = strtolower( (string) preg_replace( '/^www\./i', '', (string) wp_parse_url( home_url(), PHP_URL_HOST ) ) );
        $del_dominio = function ( $email ) use ( $host ) {
            $at = strrchr( (string) $email, '@' );
            $d  = $at ? strtolower( substr( $at, 1 ) ) : '';
            if ( '' === $d || '' === $host ) {
                return false;
            }
            $finisce = function ( $s, $fine ) {
                return strlen( $s ) > strlen( $fine ) && substr( $s, -strlen( $fine ) ) === $fine;
            };
            return $d === $host || $finisce( $host, '.' . $d ) || $finisce( $d, '.' . $host );
        };
        if ( is_email( $to ) && $del_dominio( $to ) ) {
            return $to;
        }
        if ( is_email( $admin_email ) && $del_dominio( $admin_email ) ) {
            return $admin_email;
        }
        return 'wordpress@' . ( '' !== $host ? $host : 'localhost' );
    }

    /**
     * Export submissions as CSV (REST endpoint).
     */
    public function export_csv( $request ) {
        global $wpdb;
        $table   = $wpdb->prefix . 'olobuild_submissions';
        $form_id = sanitize_text_field( $request->get_param( 'form_id' ) ?? '' );

        if ( $form_id ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella custom del plugin (olo_submissions); $table da $wpdb->prefix; il valore utente $form_id passa da $wpdb->prepare (%s); export on-demand non cacheabile.
            $rows = $wpdb->get_results(
                // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- query su tabella custom del plugin: nome tabella da $wpdb->prefix / colonna whitelist; tutti i valori utente passano da $wpdb->prepare
                $wpdb->prepare( "SELECT * FROM $table WHERE form_id = %s ORDER BY created_at DESC", $form_id ),
                ARRAY_A
            );
        } else {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, PluginCheck.Security.DirectDB.UnescapedDBParameter -- tabella custom del plugin (olo_submissions); $table da $wpdb->prefix; nessun valore utente nella query; export on-demand non cacheabile.
            $rows = $wpdb->get_results( "SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A );
        }

        if ( empty( $rows ) ) {
            return new WP_REST_Response( [
                'success' => false,
                'data'    => [ 'message' => 'Nessuna submission trovata.' ],
            ], 404 );
        }

        // Collect all field keys across all submissions
        $all_keys = [];
        $decoded_rows = [];
        foreach ( $rows as $row ) {
            $fields = json_decode( $row['data'], true );
            if ( ! is_array( $fields ) ) {
                $fields = [];
            }
            $decoded_rows[] = [
                'id'         => $row['id'],
                'form_id'    => $row['form_id'],
                'fields'     => $fields,
                'ip_address' => $row['ip_address'],
                'created_at' => $row['created_at'],
            ];
            foreach ( array_keys( $fields ) as $k ) {
                if ( ! in_array( $k, $all_keys, true ) ) {
                    $all_keys[] = $k;
                }
            }
        }

        // Build CSV
        header( 'Content-Type: text/csv; charset=UTF-8' );
        header( 'Content-Disposition: attachment; filename="submissions-' . ( $form_id ?: 'all' ) . '.csv"' );

        $out = fopen( 'php://output', 'w' );
        // BOM for Excel UTF-8
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- CSV streamed to php://output (download), not a filesystem file
        fwrite( $out, "\xEF\xBB\xBF" );

        // Header row
        $header = array_merge( [ 'ID', 'Form ID' ], array_map( 'ucfirst', $all_keys ), [ 'IP', 'Data' ] );
        fputcsv( $out, $header, ';' );

        // Data rows
        foreach ( $decoded_rows as $dr ) {
            $row_data = [ $dr['id'], $dr['form_id'] ];
            foreach ( $all_keys as $k ) {
                $val = $dr['fields'][ $k ] ?? '';
                if ( is_array( $val ) ) {
                    $val = implode( ', ', $val );
                }
                $row_data[] = $val;
            }
            $row_data[] = $dr['ip_address'];
            $row_data[] = $dr['created_at'];
            // olobuild_csv_safe: i campi arrivano dal form pubblico → anti CSV formula injection.
            fputcsv( $out, array_map( 'olobuild_csv_safe', $row_data ), ';' );
        }

        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose -- closing the php://output CSV stream
        fclose( $out );
        exit;
    }
}
