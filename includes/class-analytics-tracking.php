<?php
/**
 * Olobuild_Analytics_Tracking — GA4, Facebook Pixel, GTM, Microsoft Clarity, Hotjar.
 *
 * Pagina admin + output script con integrazione Cookie Consent.
 * Gli script di tracking vengono bloccati se il Cookie Consent è attivo
 * e l'utente non ha accettato la categoria corrispondente.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Olobuild_Analytics_Tracking {

    const OPT = 'olobuild_analytics';

    public static function get_options() {
        $defaults = [
            // Provider IDs
            'ga_id'              => get_option( 'olobuild_ga_measurement_id', '' ),
            'fb_pixel_id'        => get_option( 'olobuild_fb_pixel_id', '' ),
            'gtm_id'             => get_option( 'olobuild_gtm_container_id', '' ),
            'clarity_id'         => '',
            'hotjar_id'          => '',
            // Features
            'track_buttons'      => true,
            'track_forms'        => true,
            'track_video'        => true,
            'track_scroll'       => true,
            'track_pricing'      => true,
            'track_downloads'    => true,
            'track_outbound'     => true,
            // Settings
            'anonymize_ip'       => true,
            'respect_dnt'        => false,
            'exclude_admins'     => true,
            'scroll_milestones'  => '25,50,75,100',
            'download_extensions'=> 'pdf,zip,doc,docx,xls,xlsx,ppt,pptx,csv',
            // Cookie consent integration
            'consent_required'   => true,
            // Custom scripts
            'head_scripts'       => '',
            'body_scripts'       => '',
            // Categoria di cookie degli script personalizzati: '' = partono sempre (necessari), altrimenti solo col
            // consenso a quella categoria (analytics | marketing | preferences).
            'scripts_categoria'  => '',
        ];

        $saved = get_option( self::OPT, [] );
        if ( ! is_array( $saved ) ) {
            $saved = [];
        }

        return wp_parse_args( $saved, $defaults );
    }

    public static function init() {
        // Admin page
        add_action( 'admin_menu', [ __CLASS__, 'add_menu' ] );
        add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
        add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin' ] );

        // Frontend
        add_action( 'wp_head', [ __CLASS__, 'output_tracking_scripts' ], 1 );
        add_action( 'wp_footer', [ __CLASS__, 'output_event_listeners' ], 99 );

        // GTM body tag
        add_action( 'wp_body_open', [ __CLASS__, 'output_gtm_noscript' ], 1 );
    }

    /* ═══════════════════════════════════════════════════
     * ADMIN
     * ═══════════════════════════════════════════════════ */

    public static function add_menu() {
        /*
         * v1.0.31 la pagina era stata migrata in ?page=olobuilder-settings&tab=analytics.
         * Col restyling a aree torna a esistere: è la destinazione di
         * "Tracking & Analytics" nella sub-nav dell'area Raccolta — pagina
         * DENTRO la shell, non un salto nella console. Nessuna voce di menu
         * (admin_menu_trim su admin_head); la scheda console resta per
         * ricerca/deep-link, la option salvata è la stessa (self::OPT).
         */
        add_submenu_page(
            'olobuild',
            __( 'Tracking & Analytics', 'olobuild' ),
            __( 'Tracking & Analytics', 'olobuild' ),
            'manage_options',
            'olo-analytics',
            [ __CLASS__, 'render_page' ]
        );
    }

    public static function register_settings() {
        register_setting( 'olobuild_analytics_group', self::OPT, [
            'sanitize_callback' => [ __CLASS__, 'sanitize' ],
        ] );
    }

    public static function enqueue_admin( $hook ) {
        if ( ! str_contains( $hook, 'olo-analytics' ) ) {
            return;
        }
        wp_enqueue_style( 'olo-admin', OLOBUILD_URL . 'assets/css/olo-admin.css', [], OLOBUILD_VERSION );
        wp_enqueue_style( 'olo-analytics-admin', OLOBUILD_URL . 'assets/css/analytics-admin.css', [ 'olo-admin' ], OLOBUILD_VERSION );
    }

    public static function sanitize( $input ) {
        $clean = [];

        // IDs (strip HTML, trim)
        $ids = [ 'ga_id', 'fb_pixel_id', 'gtm_id', 'clarity_id', 'hotjar_id' ];
        foreach ( $ids as $k ) {
            $clean[ $k ] = sanitize_text_field( trim( $input[ $k ] ?? '' ) );
        }

        // Booleans
        $bools = [
            'track_buttons', 'track_forms', 'track_video', 'track_scroll',
            'track_pricing', 'track_downloads', 'track_outbound',
            'anonymize_ip', 'respect_dnt', 'exclude_admins', 'consent_required',
        ];
        foreach ( $bools as $k ) {
            $clean[ $k ] = ! empty( $input[ $k ] );
        }

        // Strings
        $clean['scroll_milestones']   = sanitize_text_field( $input['scroll_milestones'] ?? '25,50,75,100' );
        $clean['download_extensions'] = sanitize_text_field( $input['download_extensions'] ?? '' );

        // Custom scripts (allow HTML/JS)
        $clean['head_scripts'] = wp_unslash( $input['head_scripts'] ?? '' );
        $clean['body_scripts'] = wp_unslash( $input['body_scripts'] ?? '' );
        $clean['scripts_categoria'] = in_array( $input['scripts_categoria'] ?? '', [ 'analytics', 'marketing', 'preferences' ], true ) ? $input['scripts_categoria'] : '';

        // Sync legacy options for REST API compatibility
        update_option( 'olobuild_ga_measurement_id', $clean['ga_id'], false );
        update_option( 'olobuild_fb_pixel_id', $clean['fb_pixel_id'], false );
        update_option( 'olobuild_gtm_container_id', $clean['gtm_id'], false );

        return $clean;
    }

    /* ─── Render Page ─── */

    public static function render_page() {
        $opts = self::get_options();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only per routing tab della pagina admin; nessuna modifica di stato; valore sanitizzato con sanitize_key + wp_unslash.
        $tab  = sanitize_key( wp_unslash( $_GET['tab'] ?? 'providers' ) );
        $tabs = [
            'providers' => __( 'Provider', 'olobuild' ),
            'events'    => __( 'Eventi', 'olobuild' ),
            'settings'  => __( 'Impostazioni', 'olobuild' ),
            'scripts'   => __( 'Script personalizzati', 'olobuild' ),
        ];
        $n = self::OPT;

        // Counter providers attivi
        $provider_keys = [ 'ga_id', 'fb_pixel_id', 'gtm_id', 'clarity_id', 'hotjar_id' ];
        $providers_active = 0;
        foreach ( $provider_keys as $k ) if ( ! empty( $opts[ $k ] ) ) $providers_active++;

        // Counter eventi attivi
        $event_keys = [ 'track_buttons', 'track_forms', 'track_video', 'track_scroll', 'track_pricing', 'track_downloads', 'track_outbound' ];
        $events_active = 0;
        foreach ( $event_keys as $k ) if ( ! empty( $opts[ $k ] ) ) $events_active++;

        // Scripts custom
        $scripts_count = 0;
        if ( ! empty( $opts['head_scripts'] ) ) $scripts_count++;
        if ( ! empty( $opts['body_scripts'] ) ) $scripts_count++;

        // Subnav items con counter contestuali
        $subnav = [
            [ 'slug' => 'providers', 'label' => $tabs['providers'], 'href' => admin_url( 'admin.php?page=olo-analytics&tab=providers' ), 'count' => $providers_active ],
            [ 'slug' => 'events',    'label' => $tabs['events'],    'href' => admin_url( 'admin.php?page=olo-analytics&tab=events' ),    'count' => $events_active ],
            [ 'slug' => 'settings',  'label' => $tabs['settings'],  'href' => admin_url( 'admin.php?page=olo-analytics&tab=settings' ) ],
            [ 'slug' => 'scripts',   'label' => $tabs['scripts'],   'href' => admin_url( 'admin.php?page=olo-analytics&tab=scripts' ),   'count' => $scripts_count ],
        ];

        $sub = sprintf(
            /* translators: 1: provider count, 2: events count, 3: scripts count */
            __( '%1$s provider attivi · %2$s eventi tracciati · %3$s blocchi script custom', 'olobuild' ),
            '<b>' . (int) $providers_active . '</b>',
            '<b>' . (int) $events_active . '</b>',
            '<b>' . (int) $scripts_count . '</b>'
        );

        ?>
        <?php Olobuild_Builder::cockpit_shell_open( '<b>' . esc_html__( 'Analytics & Tracking', 'olobuild' ) . '</b>' ); ?>
        <main class="olo-cockpit-main olo-cockpit-legacy olo-analytics-page">
            <?php
            // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by Olobuild_Builder::cockpit_page_head(), which escapes via esc_html()/wp_kses_post() internally.
            echo Olobuild_Builder::cockpit_page_head( [
                'title' => __( 'Analytics & Tracking', 'olobuild' ),
                'sub'   => $sub,
            ] );
            // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
            echo Olobuild_Builder::cockpit_subnav( $subnav, $tab ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by Olobuild_Builder::cockpit_subnav(), which escapes via esc_url()/esc_html() internally.
            ?>

            <form method="post" action="options.php" class="olo-analytics-form" style="margin-top:16px">
                <?php settings_fields( 'olobuild_analytics_group' ); ?>
                <?php self::render_hidden_fields( $opts, $tab ); ?>

                <?php
                switch ( $tab ) {
                    case 'providers': self::render_tab_providers( $opts ); break;
                    case 'events':    self::render_tab_events( $opts ); break;
                    case 'settings':  self::render_tab_settings( $opts ); break;
                    case 'scripts':   self::render_tab_scripts( $opts ); break;
                }
                ?>

                <div class="olo-actions" style="margin-top:24px">
                    <?php
                    // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML built by Olobuild_Builder::cockpit_button(), which escapes all parts internally.
                    echo Olobuild_Builder::cockpit_button( [
                        'label'   => __( 'Salva impostazioni', 'olobuild' ),
                        'variant' => 'pri',
                        'type'    => 'submit',
                        'icon'    => '<path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>',
                    ] );
                    // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped
                    ?>
                </div>
            </form>
        </main>
        <?php Olobuild_Builder::cockpit_shell_close(); ?>
        <?php
    }

    private static function render_hidden_fields( $opts, $current_tab ) {
        $n = self::OPT;
        $tab_fields = [
            'providers' => [ 'ga_id', 'fb_pixel_id', 'gtm_id', 'clarity_id', 'hotjar_id' ],
            'events'    => [ 'track_buttons', 'track_forms', 'track_video', 'track_scroll', 'track_pricing', 'track_downloads', 'track_outbound', 'scroll_milestones', 'download_extensions' ],
            'settings'  => [ 'anonymize_ip', 'respect_dnt', 'exclude_admins', 'consent_required' ],
            'scripts'   => [ 'head_scripts', 'body_scripts' ],
        ];

        foreach ( $tab_fields as $tab_name => $fields ) {
            if ( $tab_name === $current_tab ) {
                continue;
            }
            foreach ( $fields as $field ) {
                $val = $opts[ $field ] ?? '';
                if ( is_bool( $val ) ) {
                    if ( $val ) {
                        echo '<input type="hidden" name="' . esc_attr( $n ) . '[' . esc_attr( $field ) . ']" value="1" />';
                    }
                } else {
                    echo '<input type="hidden" name="' . esc_attr( $n ) . '[' . esc_attr( $field ) . ']" value="' . esc_attr( $val ) . '" />';
                }
            }
        }
    }

    /* ─── Tab: Providers ─── */

    private static function render_tab_providers( $opts ) {
        $n = self::OPT;
        $providers = [
            [
                'key'   => 'ga_id',
                'label' => 'Google Analytics 4',
                'svg'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 20V10"/><path d="M12 20V4"/><path d="M6 20v-6"/></svg>',
                'color' => 'black',
                'placeholder' => 'G-XXXXXXXXXX',
                'desc'  => __( 'Measurement ID di GA4. Lo trovi in Amministrazione &rarr; Flussi di dati.', 'olobuild' ),
            ],
            [
                'key'   => 'gtm_id',
                'label' => 'Google Tag Manager',
                'svg'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><line x1="7" y1="7" x2="7.01" y2="7"/></svg>',
                'color' => 'orange',
                'placeholder' => 'GTM-XXXXXXX',
                'desc'  => __( 'Container ID di GTM. Se usi GTM per gestire GA4, non inserire anche il Measurement ID sopra.', 'olobuild' ),
            ],
            [
                'key'   => 'fb_pixel_id',
                'label' => 'Facebook Pixel',
                'svg'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"/><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"/></svg>',
                'color' => 'warm',
                'placeholder' => '123456789012345',
                'desc'  => __( 'Pixel ID di Meta/Facebook. Lo trovi in Events Manager &rarr; Impostazioni.', 'olobuild' ),
            ],
            [
                'key'   => 'clarity_id',
                'label' => 'Microsoft Clarity',
                'svg'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>',
                'color' => 'light',
                'placeholder' => 'xxxxxxxxxx',
                'desc'  => __( 'Project ID di Clarity. Heatmap e session recording gratuiti.', 'olobuild' ),
            ],
            [
                'key'   => 'hotjar_id',
                'label' => 'Hotjar',
                'svg'   => '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 0 1 0 20 10 10 0 0 1 0-20z"/><path d="M12 6v6l4 2"/></svg>',
                'color' => 'black',
                'placeholder' => '1234567',
                'desc'  => __( 'Site ID di Hotjar. Lo trovi in Settings &rarr; Sites & Organizations.', 'olobuild' ),
            ],
        ];

        foreach ( $providers as $p ) : ?>
        <div class="olo-card">
            <div class="olo-card-head">
                <div class="olo-card-icon <?php echo esc_attr( $p['color'] ); ?>"><?php echo $p['svg']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG markup from the hardcoded $providers map above. ?></div>
                <div style="flex:1">
                    <h3><?php echo esc_html( $p['label'] ); ?></h3>
                    <p><?php echo $p['desc']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- translated description from the hardcoded $providers map above; contains HTML entities (&rarr;) that esc_html() would double-encode. ?></p>
                </div>
                <?php if ( ! empty( $opts[ $p['key'] ] ) ) : ?>
                    <span class="olo-badge green"><?php esc_html_e( 'Attivo', 'olobuild' ); ?></span>
                <?php else : ?>
                    <span class="olo-badge gray"><?php esc_html_e( 'Non configurato', 'olobuild' ); ?></span>
                <?php endif; ?>
            </div>
            <div class="olo-card-body">
                <div class="olo-field-row" style="border-bottom:none;padding:0">
                    <div class="olo-field-info">
                        <label><?php esc_html_e( 'ID', 'olobuild' ); ?></label>
                        <span class="olo-field-hint"><?php echo esc_html( $p['placeholder'] ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap">
                        <input type="text" name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $p['key'] ); ?>]"
                               value="<?php echo esc_attr( $opts[ $p['key'] ] ); ?>"
                               placeholder="<?php echo esc_attr( $p['placeholder'] ); ?>"
                               class="olo-field-input" />
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach;
    }

    /* ─── Tab: Events ─── */

    private static function render_tab_events( $opts ) {
        $n = self::OPT;
        $events = [
            [ 'key' => 'track_buttons',   'label' => __( 'Click sui pulsanti', 'olobuild' ),           'desc' => 'olo_button_click — elementi con data-olo-track="button"' ],
            [ 'key' => 'track_forms',     'label' => __( 'Invio form', 'olobuild' ),                   'desc' => 'olo_form_submit — form con data-olo-track="form"' ],
            [ 'key' => 'track_video',     'label' => __( 'Riproduzione video', 'olobuild' ),           'desc' => 'olo_video_play — evento "play" su tag <video>' ],
            [ 'key' => 'track_scroll',    'label' => __( 'Profondità di scroll', 'olobuild' ),         'desc' => 'olo_scroll_depth — milestone configurabili' ],
            [ 'key' => 'track_pricing',   'label' => __( 'Click su pricing CTA', 'olobuild' ),        'desc' => 'olo_pricing_click — elementi con data-olo-track="pricing"' ],
            [ 'key' => 'track_downloads', 'label' => __( 'Download file', 'olobuild' ),               'desc' => 'olo_file_download — click su link con estensioni configurate' ],
            [ 'key' => 'track_outbound',  'label' => __( 'Link esterni', 'olobuild' ),                'desc' => 'olo_outbound_click — click su link verso domini diversi' ],
        ];
        ?>
        <div class="olo-card">
            <div class="olo-card-head">
                <div class="olo-card-icon orange">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                </div>
                <div>
                    <h3><?php esc_html_e( 'Auto-tracking eventi', 'olobuild' ); ?></h3>
                    <p><?php esc_html_e( 'Scegli quali eventi tracciare automaticamente. Vengono inviati a tutti i provider configurati.', 'olobuild' ); ?></p>
                </div>
            </div>
            <div class="olo-card-body">
                <?php foreach ( $events as $ev ) : ?>
                <div class="olo-field-row">
                    <div class="olo-field-info">
                        <label><?php echo esc_html( $ev['label'] ); ?></label>
                        <span class="olo-field-hint"><code><?php echo esc_html( $ev['desc'] ); ?></code></span>
                    </div>
                    <div class="olo-field-input-wrap">
                        <label class="olo-toggle">
                            <input type="checkbox" name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $ev['key'] ); ?>]" value="1" <?php checked( $opts[ $ev['key'] ] ); ?> />
                            <span class="olo-toggle-slider"></span>
                        </label>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="olo-card">
            <div class="olo-card-head">
                <div class="olo-card-icon light">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                </div>
                <div>
                    <h3><?php esc_html_e( 'Parametri eventi', 'olobuild' ); ?></h3>
                    <p><?php esc_html_e( 'Configura i dettagli degli eventi di scroll e download.', 'olobuild' ); ?></p>
                </div>
            </div>
            <div class="olo-card-body">
                <div class="olo-field-row">
                    <div class="olo-field-info">
                        <label><?php esc_html_e( 'Milestone scroll (%)', 'olobuild' ); ?></label>
                        <span class="olo-field-hint"><?php esc_html_e( 'Percentuali di scroll a cui inviare un evento (separate da virgola).', 'olobuild' ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap">
                        <input type="text" name="<?php echo esc_attr( $n ); ?>[scroll_milestones]" value="<?php echo esc_attr( $opts['scroll_milestones'] ); ?>" class="olo-field-input" placeholder="25,50,75,100" />
                    </div>
                </div>
                <div class="olo-field-row">
                    <div class="olo-field-info">
                        <label><?php esc_html_e( 'Estensioni download', 'olobuild' ); ?></label>
                        <span class="olo-field-hint"><?php esc_html_e( 'Estensioni file da tracciare come download (separate da virgola).', 'olobuild' ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap">
                        <input type="text" name="<?php echo esc_attr( $n ); ?>[download_extensions]" value="<?php echo esc_attr( $opts['download_extensions'] ); ?>" class="olo-field-input" placeholder="pdf,zip,doc" />
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /* ─── Tab: Settings ─── */

    private static function render_tab_settings( $opts ) {
        $n = self::OPT;
        $settings = [
            [
                'key'   => 'consent_required',
                'label' => __( 'Richiedi consenso cookie', 'olobuild' ),
                'desc'  => __( 'Blocca gli script di tracking finché l\'utente non accetta i cookie analitici/marketing dal banner Cookie Consent. Richiesto per GDPR.', 'olobuild' ),
            ],
            [
                'key'   => 'anonymize_ip',
                'label' => __( 'Anonimizza IP', 'olobuild' ),
                'desc'  => __( 'GA4 anonimizza l\'IP di default, ma questa opzione aggiunge il parametro esplicito per conformità.', 'olobuild' ),
            ],
            [
                'key'   => 'respect_dnt',
                'label' => __( 'Rispetta Do Not Track', 'olobuild' ),
                'desc'  => __( 'Non caricare gli script se il browser invia l\'header Do Not Track.', 'olobuild' ),
            ],
            [
                'key'   => 'exclude_admins',
                'label' => __( 'Escludi amministratori', 'olobuild' ),
                'desc'  => __( 'Non tracciare le visite degli utenti con ruolo Amministratore.', 'olobuild' ),
            ],
        ];
        ?>
        <div class="olo-card">
            <div class="olo-card-head">
                <div class="olo-card-icon black">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <div>
                    <h3><?php esc_html_e( 'Privacy e conformità', 'olobuild' ); ?></h3>
                    <p><?php esc_html_e( 'Opzioni di privacy, GDPR e gestione del consenso.', 'olobuild' ); ?></p>
                </div>
            </div>
            <div class="olo-card-body">
                <?php foreach ( $settings as $s ) : ?>
                <div class="olo-field-row">
                    <div class="olo-field-info">
                        <label><?php echo esc_html( $s['label'] ); ?></label>
                        <span class="olo-field-hint"><?php echo esc_html( $s['desc'] ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap">
                        <label class="olo-toggle">
                            <input type="checkbox" name="<?php echo esc_attr( $n ); ?>[<?php echo esc_attr( $s['key'] ); ?>]" value="1" <?php checked( $opts[ $s['key'] ] ); ?> />
                            <span class="olo-toggle-slider"></span>
                        </label>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /* ─── Tab: Custom Scripts ─── */

    private static function render_tab_scripts( $opts ) {
        $n = self::OPT;
        ?>
        <div class="olo-card">
            <div class="olo-card-head">
                <div class="olo-card-icon orange">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg>
                </div>
                <div>
                    <h3><?php esc_html_e( 'Script personalizzati', 'olobuild' ); ?></h3>
                    <p><?php esc_html_e( 'Inserisci script di tracking aggiuntivi. Verranno bloccati dal consenso cookie se abilitato.', 'olobuild' ); ?></p>
                </div>
            </div>
            <div class="olo-card-body">
                <div class="olo-field-row olo-field-row-stack">
                    <div class="olo-field-info">
                        <label><?php esc_html_e( 'Script nel <head>', 'olobuild' ); ?></label>
                        <span class="olo-field-hint"><?php esc_html_e( 'Inseriti prima della chiusura di </head>. Utile per snippet di tracking non supportati nativamente.', 'olobuild' ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap" style="width:100%">
                        <textarea name="<?php echo esc_attr( $n ); ?>[head_scripts]" rows="6" class="olo-field-input wide olo-field-code" placeholder="&lt;script&gt;...&lt;/script&gt;"><?php echo esc_textarea( $opts['head_scripts'] ); ?></textarea>
                    </div>
                </div>
                <div class="olo-field-row olo-field-row-stack">
                    <div class="olo-field-info">
                        <label><?php esc_html_e( 'Script nel <body>', 'olobuild' ); ?></label>
                        <span class="olo-field-hint"><?php esc_html_e( 'Inseriti prima della chiusura di </body>.', 'olobuild' ); ?></span>
                    </div>
                    <div class="olo-field-input-wrap" style="width:100%">
                        <textarea name="<?php echo esc_attr( $n ); ?>[body_scripts]" rows="6" class="olo-field-input wide olo-field-code" placeholder="&lt;script&gt;...&lt;/script&gt;"><?php echo esc_textarea( $opts['body_scripts'] ); ?></textarea>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /* ═══════════════════════════════════════════════════
     * FRONTEND OUTPUT
     * ═══════════════════════════════════════════════════ */

    /**
     * Should we skip tracking for this request?
     */
    private static function should_skip() {
        if ( is_admin() ) {
            return true;
        }

        $opts = self::get_options();

        // Exclude admins
        if ( ! empty( $opts['exclude_admins'] ) ) {
            if ( current_user_can( 'manage_options' ) ) {
                return true;
            }
        }

        // Respect DNT
        if ( ! empty( $opts['respect_dnt'] ) ) {
            if ( isset( $_SERVER['HTTP_DNT'] ) ) {
                // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- lettura read-only header browser su richiesta frontend pubblica per disattivare il tracking; nessuna modifica di stato.
                $dnt = sanitize_text_field( wp_unslash( $_SERVER['HTTP_DNT'] ) );
                if ( $dnt === '1' ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Check if consent is required and if the user has given it.
     * Returns the script type to use: 'text/javascript' or 'text/plain'.
     */
    private static function get_script_type( $category = 'analytics', $servizio = '' ) {
        $opts = self::get_options();

        if ( empty( $opts['consent_required'] ) ) {
            return 'text/javascript';
        }

        // Check if cookie consent system is active
        if ( ! class_exists( 'Olobuild_Cookie_Consent' ) ) {
            return 'text/javascript';
        }

        $cc_opts = Olobuild_Cookie_Consent::get_options();
        if ( empty( $cc_opts['enabled'] ) ) {
            return 'text/javascript';
        }

        // Check the consent cookie
        if ( isset( $_COOKIE['olo_cc'] ) ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Missing -- lettura read-only del cookie di consenso su richiesta frontend pubblica (spesso servita da cache); nessuna API nonce disponibile, non è elaborazione di form; valore sanitizzato e validato via json_decode/json_last_error.
            $consent = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['olo_cc'] ) ), true );
            if ( json_last_error() !== JSON_ERROR_NONE ) { $consent = []; }
            if ( is_array( $consent ) ) {
                // Il servizio accettato da solo nella finestra delle preferenze vale più della sua categoria.
                if ( '' !== $servizio && isset( $consent['_s'] ) && is_array( $consent['_s'] ) && array_key_exists( $servizio, $consent['_s'] ) ) {
                    return ! empty( $consent['_s'][ $servizio ] ) ? 'text/javascript' : 'text/plain';
                }
                if ( ! empty( $consent[ $category ] ) ) {
                    return 'text/javascript';
                }
            }
        }

        // No consent: block scripts
        return 'text/plain';
    }

    /** Gli attributi che il banner legge per attivare uno script bloccato: categoria e servizio. */
    private static function attr_consenso( $type, $category, $servizio = '' ) {
        if ( 'text/plain' !== $type ) {
            return '';
        }
        return ' data-cookiecategory="' . esc_attr( $category ) . '"' . ( '' !== $servizio ? ' data-cookieservice="' . esc_attr( $servizio ) . '"' : '' );
    }

    /**
     * Gli script personalizzati con la loro categoria: senza consenso i tag <script> diventano text/plain col
     * data-cookiecategory, e il banner li attiva quando il visitatore accetta. Altri tag (meta, link) restano.
     */
    private static function script_propri( $html ) {
        $opts = self::get_options();
        $cat  = (string) $opts['scripts_categoria'];
        if ( ! in_array( $cat, [ 'analytics', 'marketing', 'preferences' ], true ) || '' === trim( (string) $html ) ) {
            return (string) $html;
        }
        if ( 'text/plain' !== self::get_script_type( $cat ) ) {
            return (string) $html;
        }
        return preg_replace_callback( '#<script\b([^>]*)>#i', function ( $m ) use ( $cat ) {
            $attr = $m[1];
            // Solo gli script eseguibili: JSON-LD, modelli e simili restano come sono.
            if ( preg_match( '#\btype\s*=\s*["\']?([^"\'\s>]+)#i', $attr, $t ) && ! in_array( strtolower( $t[1] ), [ 'text/javascript', 'application/javascript', 'module' ], true ) ) {
                return $m[0];
            }
            $attr = preg_replace( '#\stype\s*=\s*(["\']).*?\1#i', '', $attr );
            return '<script type="text/plain" data-cookiecategory="' . esc_attr( $cat ) . '"' . $attr . '>';
        }, (string) $html );
    }

    /**
     * Output tracking provider scripts in <head>.
     * NOTA: NO && negli script inline — solo if annidati.
     */
    public static function output_tracking_scripts() {
        if ( self::should_skip() ) {
            return;
        }

        $opts = self::get_options();

        // Hardening: the IDs are printed inside <script> snippets below, so restrict them
        // upstream to the strict charset real GA4/GTM/Pixel/Clarity/Hotjar IDs use.
        // No-op for every valid ID (e.g. G-XXXXXXXXXX, GTM-XXXXXXX, numeric pixel ids).
        $ga_id  = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $opts['ga_id'] );
        $fb_id  = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $opts['fb_pixel_id'] );
        $gtm_id = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $opts['gtm_id'] );
        $clar   = preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $opts['clarity_id'] );
        $hj_id  = $opts['hotjar_id']; // intval()'d at output below.

        // Ogni tracker col suo servizio (Olobuild_Cookie_Consent::SERVIZI_NOTI): il visitatore può accettarlo da solo.
        $analytics_type = self::get_script_type( 'analytics' );
        $marketing_type = self::get_script_type( 'marketing', 'meta' );
        $ga_type        = self::get_script_type( 'analytics', 'google-analytics' );
        $clar_type      = self::get_script_type( 'analytics', 'clarity' );
        $hj_type        = self::get_script_type( 'analytics', 'hotjar' );

        $ga_cat   = self::attr_consenso( $analytics_type, 'analytics' );
        $mkt_cat  = self::attr_consenso( $marketing_type, 'marketing', 'meta' );
        $ga4_cat  = self::attr_consenso( $ga_type, 'analytics', 'google-analytics' );
        $clar_cat = self::attr_consenso( $clar_type, 'analytics', 'clarity' );
        $hj_cat   = self::attr_consenso( $hj_type, 'analytics', 'hotjar' );

        // phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed provider snippet templates below: the only dynamic values are tracking IDs hard-restricted to [A-Za-z0-9_-] above (and additionally esc_attr()/esc_js()/intval()'d), plus fixed type/data-cookiecategory literals.
        // Google Analytics 4
        if ( ! empty( $ga_id ) ) {
            $ga_esc = esc_attr( $ga_id );
            echo '<script type="' . $ga_type . '"' . $ga4_cat . ' async src="https://www.googletagmanager.com/gtag/js?id=' . $ga_esc . '"></script>' . "\n";
            echo '<script type="' . $ga_type . '"' . $ga4_cat . '>' . "\n";
            echo 'window.dataLayer=window.dataLayer||[];' . "\n";
            echo 'function gtag(){dataLayer.push(arguments);}' . "\n";
            echo 'gtag("js",new Date());' . "\n";
            $config_params = '';
            if ( ! empty( $opts['anonymize_ip'] ) ) {
                $config_params = ',{anonymize_ip:true}';
            }
            echo 'gtag("config","' . $ga_esc . '"' . $config_params . ');' . "\n";
            echo '</script>' . "\n";
        }

        // Google Tag Manager
        if ( ! empty( $gtm_id ) ) {
            $gtm_esc = esc_attr( $gtm_id );
            echo '<script type="' . $analytics_type . '"' . $ga_cat . '>' . "\n";
            echo "(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':" . "\n";
            echo "new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0]," . "\n";
            echo "j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=" . "\n";
            echo "'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);" . "\n";
            echo "})(window,document,'script','dataLayer','" . $gtm_esc . "');" . "\n";
            echo '</script>' . "\n";
        }

        // Facebook Pixel
        if ( ! empty( $fb_id ) ) {
            $fb_esc = esc_attr( $fb_id );
            echo '<script type="' . $marketing_type . '"' . $mkt_cat . '>' . "\n";
            echo '!function(f,b,e,v,n,t,s){' . "\n";
            echo 'if(f.fbq)return;n=f.fbq=function(){n.callMethod?' . "\n";
            echo 'n.callMethod.apply(n,arguments):n.queue.push(arguments)};' . "\n";
            echo 'if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version="2.0";' . "\n";
            echo 'n.queue=[];t=b.createElement(e);t.async=!0;' . "\n";
            echo 't.src=v;s=b.getElementsByTagName(e)[0];' . "\n";
            echo 's.parentNode.insertBefore(t,s)}(window,document,"script",' . "\n";
            echo '"https://connect.facebook.net/en_US/fbevents.js");' . "\n";
            echo 'fbq("init","' . $fb_esc . '");' . "\n";
            echo 'fbq("track","PageView");' . "\n";
            echo '</script>' . "\n";
            if ( $marketing_type === 'text/javascript' ) {
                echo '<noscript><img height="1" width="1" style="display:none" src="https://www.facebook.com/tr?id=' . $fb_esc . '&ev=PageView&noscript=1"/></noscript>' . "\n";
            }
        }

        // Microsoft Clarity
        if ( ! empty( $clar ) ) {
            $clar_esc = esc_js( $clar );
            echo '<script type="' . $clar_type . '"' . $clar_cat . '>' . "\n";
            echo "(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};" . "\n";
            echo "t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;" . "\n";
            echo "y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);" . "\n";
            echo "})(window,document,'clarity','script','" . $clar_esc . "');" . "\n";
            echo '</script>' . "\n";
        }

        // Hotjar
        if ( ! empty( $hj_id ) ) {
            $hj_esc = intval( $hj_id );
            echo '<script type="' . $hj_type . '"' . $hj_cat . '>' . "\n";
            echo "(function(h,o,t,j,a,r){h.hj=h.hj||function(){(h.hj.q=h.hj.q||[]).push(arguments)};" . "\n";
            echo "h._hjSettings={hjid:" . $hj_esc . ",hjsv:6};a=o.getElementsByTagName('head')[0];" . "\n";
            echo "r=o.createElement('script');r.async=1;r.src=t+h._hjSettings.hjid+j;" . "\n";
            echo "a.appendChild(r)})(window,document,'https://static.hotjar.com/c/hotjar-','.js?sv=6');" . "\n";
            echo '</script>' . "\n";
        }
        // phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped

        // Custom head scripts
        if ( ! empty( $opts['head_scripts'] ) ) {
            echo self::script_propri( $opts['head_scripts'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentionally raw output: admin-saved custom tracking snippet (script tags must not be escaped).
        }
    }

    /**
     * GTM noscript fallback in <body>.
     */
    public static function output_gtm_noscript() {
        if ( self::should_skip() ) {
            return;
        }
        $opts   = self::get_options();
        $gtm_id = $opts['gtm_id'];
        if ( empty( $gtm_id ) ) {
            return;
        }
        // Senza consenso niente iframe di Tag Manager: il noscript partirebbe anche senza JavaScript.
        if ( 'text/plain' === self::get_script_type( 'analytics' ) ) {
            return;
        }
        echo '<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=' . esc_attr( $gtm_id ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
    }

    /**
     * Output event listener script in footer.
     * NOTA: NO && — solo if annidati.
     */
    public static function output_event_listeners() {
        if ( self::should_skip() ) {
            return;
        }

        $opts = self::get_options();

        // Check if at least one provider is configured
        $has_provider = ! empty( $opts['ga_id'] ) || ! empty( $opts['fb_pixel_id'] ) || ! empty( $opts['gtm_id'] ) || ! empty( $opts['clarity_id'] ) || ! empty( $opts['hotjar_id'] );
        if ( ! $has_provider ) {
            // Custom body scripts only
            if ( ! empty( $opts['body_scripts'] ) ) {
                echo self::script_propri( $opts['body_scripts'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentionally raw output: admin-saved custom tracking snippet (script tags must not be escaped).
            }
            return;
        }

        // Check if any tracking events are enabled
        $has_events = $opts['track_buttons'] || $opts['track_forms'] || $opts['track_video'] || $opts['track_scroll'] || $opts['track_pricing'] || $opts['track_downloads'] || $opts['track_outbound'];

        if ( ! $has_events ) {
            if ( ! empty( $opts['body_scripts'] ) ) {
                echo self::script_propri( $opts['body_scripts'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentionally raw output: admin-saved custom tracking snippet (script tags must not be escaped).
            }
            return;
        }

        $milestones = array_map( 'intval', array_filter( explode( ',', $opts['scroll_milestones'] ) ) );
        $extensions = array_map( 'trim', array_filter( explode( ',', $opts['download_extensions'] ) ) );

        $script_type = self::get_script_type( 'analytics' );
        $sc_attr     = $script_type === 'text/plain' ? ' data-cookiecategory="analytics"' : '';

        ?>
<script type="<?php echo $script_type; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $script_type and $sc_attr are fixed internal literals set above. ?>"<?php echo $sc_attr; ?>>
(function(){
    "use strict";

    function oloTrack(eventName, params) {
        params = params || {};
        if (typeof gtag === "function") {
            gtag("event", eventName, params);
        }
        if (typeof fbq === "function") {
            fbq("trackCustom", eventName, params);
        }
        if (window.dataLayer) {
            var obj = {event: eventName};
            for (var k in params) {
                if (params.hasOwnProperty(k)) {
                    obj[k] = params[k];
                }
            }
            window.dataLayer.push(obj);
        }
    }

<?php if ( $opts['track_buttons'] ) : ?>
    document.addEventListener("click", function(e) {
        var btn = e.target.closest("[data-olo-track='button']");
        if (btn) {
            var label = btn.getAttribute("data-olo-track-label") || btn.textContent.trim().substring(0, 50);
            oloTrack("olo_button_click", {button_label: label});
        }
    });
<?php endif; ?>

<?php if ( $opts['track_forms'] ) : ?>
    document.addEventListener("submit", function(e) {
        var form = e.target.closest("[data-olo-track='form']");
        if (form) {
            var formName = form.getAttribute("data-olo-track-label") || form.getAttribute("name") || "unknown";
            oloTrack("olo_form_submit", {form_name: formName});
        }
    });
<?php endif; ?>

<?php if ( $opts['track_video'] ) : ?>
    document.addEventListener("play", function(e) {
        if (e.target.tagName === "VIDEO") {
            var videoSrc = e.target.currentSrc || "";
            oloTrack("olo_video_play", {video_src: videoSrc.substring(0, 200)});
        }
    }, true);
<?php endif; ?>

<?php if ( $opts['track_scroll'] ) : ?>
    var scrollMilestones = {};
    var milestoneValues = <?php echo wp_json_encode( $milestones ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline JSON in <script> built by wp_json_encode() from intval()'d milestones. ?>;

    function checkScrollDepth() {
        var scrollTop = window.pageYOffset || document.documentElement.scrollTop;
        var docHeight = Math.max(document.body.scrollHeight, document.documentElement.scrollHeight) - window.innerHeight;
        if (docHeight <= 0) return;
        var percent = Math.round((scrollTop / docHeight) * 100);
        for (var i = 0; i < milestoneValues.length; i++) {
            var ms = milestoneValues[i];
            if (percent >= ms) {
                if (!scrollMilestones[ms]) {
                    scrollMilestones[ms] = true;
                    oloTrack("olo_scroll_depth", {depth: ms});
                }
            }
        }
    }

    var scrollTimer = null;
    window.addEventListener("scroll", function() {
        if (scrollTimer) return;
        scrollTimer = setTimeout(function() {
            scrollTimer = null;
            checkScrollDepth();
        }, 250);
    }, {passive: true});
<?php endif; ?>

<?php if ( $opts['track_pricing'] ) : ?>
    document.addEventListener("click", function(e) {
        var cta = e.target.closest("[data-olo-track='pricing']");
        if (cta) {
            var label = cta.getAttribute("data-olo-track-label") || cta.textContent.trim().substring(0, 50);
            oloTrack("olo_pricing_click", {pricing_label: label});
        }
    });
<?php endif; ?>

<?php if ( $opts['track_downloads'] ) : ?>
    var dlExts = <?php echo wp_json_encode( $extensions ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- inline JSON in <script> built by wp_json_encode(). ?>;
    document.addEventListener("click", function(e) {
        var a = e.target.closest("a[href]");
        if (!a) return;
        var href = a.getAttribute("href") || "";
        for (var i = 0; i < dlExts.length; i++) {
            if (href.toLowerCase().indexOf("." + dlExts[i]) !== -1) {
                oloTrack("olo_file_download", {file_url: href.substring(0, 200), file_type: dlExts[i]});
                break;
            }
        }
    });
<?php endif; ?>

<?php if ( $opts['track_outbound'] ) : ?>
    document.addEventListener("click", function(e) {
        var a = e.target.closest("a[href]");
        if (!a) return;
        var href = a.getAttribute("href") || "";
        if (href.indexOf("http") === 0) {
            if (href.indexOf(location.hostname) === -1) {
                oloTrack("olo_outbound_click", {outbound_url: href.substring(0, 200)});
            }
        }
    });
<?php endif; ?>

    /* Generic tracked elements */
    document.addEventListener("click", function(e) {
        var el = e.target.closest("[data-olo-track]");
        if (el) {
            var trackType = el.getAttribute("data-olo-track");
            if (trackType === "button") return;
            if (trackType === "form") return;
            if (trackType === "pricing") return;
            var label = el.getAttribute("data-olo-track-label") || el.textContent.trim().substring(0, 50);
            oloTrack("olo_track_" + trackType, {label: label});
        }
    });

})();
</script>
        <?php

        // Custom body scripts
        if ( ! empty( $opts['body_scripts'] ) ) {
            echo self::script_propri( $opts['body_scripts'] ) . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- intentionally raw output: admin-saved custom tracking snippet (script tags must not be escaped).
        }
    }
}
