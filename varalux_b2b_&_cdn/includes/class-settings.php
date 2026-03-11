<?php
/**
 * Pagina impostazioni Varalux in WooCommerce.
 * Tab "Varalux" con:
 * - Impostazioni CDN (domini consentiti, log)
 * - Impostazioni B2B (attiva/disattiva, messaggio)
 * - Reset massivo meta CDN
 * - Statistiche prodotti
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Settings {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_settings_tabs_array', array( $this, 'aggiungi_tab' ), 50 );
        add_action( 'woocommerce_settings_tabs_varalux', array( $this, 'mostra_impostazioni' ) );
        add_action( 'woocommerce_update_options_varalux', array( $this, 'salva_impostazioni' ) );
        add_action( 'wp_ajax_varalux_cdn_reset', array( $this, 'ajax_reset_cdn' ) );
        add_action( 'wp_ajax_varalux_reset_all_products', array( $this, 'ajax_reset_prodotti' ) );

        // Script admin per la lista utenti (toggle approvazione B2B)
        add_action( 'admin_footer', array( $this, 'script_admin' ) );
    }

    public function aggiungi_tab( $tabs ) {
        $tabs['varalux'] = 'Varalux';
        return $tabs;
    }

    // =========================================================================
    // PAGINA IMPOSTAZIONI
    // =========================================================================

    public function mostra_impostazioni() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        global $wpdb;
        $conteggio_cdn = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key = %s AND meta_value != ''",
                Varalux_CDN_Images::META_KEY
            )
        );
        $conteggio_prodotti = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'publish'"
        );
        $conteggio_draft = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'product' AND post_status = 'draft'"
        );

        $domini     = get_option( 'varalux_cdn_allowed_domains', '' );
        $log_attivo = get_option( 'varalux_cdn_log_enabled', 'no' );
        $b2b_attivo = get_option( Varalux_B2B::OPTION_B2B_ENABLED, 'no' );
        $b2b_msg    = get_option( Varalux_B2B::OPTION_B2B_MESSAGE, 'Accedi per vedere il prezzo' );
        $show_lp    = get_option( Varalux_B2B::OPTION_SHOW_LAST_PRICE, 'yes' );
        $min_order  = get_option( Varalux_B2B::OPTION_MIN_ORDER, '' );
        ?>
        <div class="wrap">
            <h2>Varalux CDN Images & B2B — Impostazioni</h2>

            <!-- SEZIONE CDN -->
            <h3>Immagini CDN</h3>
            <table class="form-table">
                <tr>
                    <th><label for="varalux_cdn_domains">Domini CDN permessi</label></th>
                    <td>
                        <textarea id="varalux_cdn_domains" name="varalux_cdn_domains"
                                  rows="3" cols="50" class="large-text"
                                  placeholder="cdn1.sharemyimage.com"
                        ><?php echo esc_textarea( $domini ); ?></textarea>
                        <p class="description">Un dominio per riga (senza https://). Solo questi domini saranno accettati durante l'import.</p>
                    </td>
                </tr>
                <tr>
                    <th>Log importazione</th>
                    <td>
                        <label>
                            <input type="checkbox" name="varalux_cdn_log" value="yes"
                                   <?php checked( $log_attivo, 'yes' ); ?> />
                            Attiva log nel debug.log di WordPress
                        </label>
                    </td>
                </tr>
            </table>

            <!-- SEZIONE B2B -->
            <h3>Funzionalita B2B</h3>
            <table class="form-table">
                <tr>
                    <th>Modalita B2B</th>
                    <td>
                        <label>
                            <input type="checkbox" name="varalux_b2b_enabled" value="yes"
                                   <?php checked( $b2b_attivo, 'yes' ); ?> />
                            Nascondi prezzi, pulsante aggiungi al carrello e pannello cartoni/sottoimballo per utenti non approvati
                        </label>
                        <p class="description">
                            Quando attivo, solo gli utenti con lo stato "Approvato" potranno vedere i prezzi e acquistare.
                            Gli amministratori vedono sempre i prezzi.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label for="varalux_b2b_message">Messaggio al posto del prezzo</label></th>
                    <td>
                        <input type="text" id="varalux_b2b_message" name="varalux_b2b_message"
                               value="<?php echo esc_attr( $b2b_msg ); ?>" class="regular-text" />
                        <p class="description">Testo mostrato al posto del prezzo per utenti non approvati</p>
                    </td>
                </tr>
                <tr>
                    <th>Mostra ultimo prezzo</th>
                    <td>
                        <label>
                            <input type="checkbox" name="varalux_b2b_show_last_price" value="yes"
                                   <?php checked( $show_lp, 'yes' ); ?> />
                            Mostra l'ultimo prezzo applicato nella pagina prodotto
                        </label>
                        <p class="description">
                            Per ogni utente che ha gia acquistato il prodotto, mostra l'ultimo prezzo pagato.
                            Disattivabile anche per singolo utente dal profilo.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th><label for="varalux_b2b_min_order">Ordine minimo (&euro;)</label></th>
                    <td>
                        <input type="number" id="varalux_b2b_min_order" name="varalux_b2b_min_order"
                               value="<?php echo esc_attr( $min_order ); ?>" class="small-text"
                               min="0" step="0.01" />
                        <p class="description">Importo minimo dell'ordine. Lascia vuoto per nessun limite.</p>
                    </td>
                </tr>
            </table>

            <!-- SEZIONE CAMPI REGISTRAZIONE -->
            <h3>Campi registrazione B2B</h3>
            <p class="description" style="margin-bottom:10px;">
                Seleziona quali campi mostrare nel modulo di registrazione WooCommerce e se renderli obbligatori.
            </p>
            <table class="widefat" style="max-width:600px;">
                <thead>
                    <tr>
                        <th>Campo</th>
                        <th style="text-align:center;">Non mostrare</th>
                        <th style="text-align:center;">Opzionale</th>
                        <th style="text-align:center;">Obbligatorio</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $campi_disponibili = Varalux_B2B::get_campi_registrazione_disponibili();
                    $campi_config = get_option( Varalux_B2B::OPTION_REG_FIELDS, array() );
                    if ( ! is_array( $campi_config ) ) {
                        $campi_config = array();
                    }
                    foreach ( $campi_disponibili as $campo_key => $label ) :
                        $current = isset( $campi_config[ $campo_key ] ) ? $campi_config[ $campo_key ] : 'disabled';
                    ?>
                    <tr>
                        <td><strong><?php echo esc_html( $label ); ?></strong></td>
                        <td style="text-align:center;">
                            <input type="radio" name="varalux_reg_fields[<?php echo esc_attr( $campo_key ); ?>]"
                                   value="disabled" <?php checked( $current, 'disabled' ); ?> />
                        </td>
                        <td style="text-align:center;">
                            <input type="radio" name="varalux_reg_fields[<?php echo esc_attr( $campo_key ); ?>]"
                                   value="optional" <?php checked( $current, 'optional' ); ?> />
                        </td>
                        <td style="text-align:center;">
                            <input type="radio" name="varalux_reg_fields[<?php echo esc_attr( $campo_key ); ?>]"
                                   value="required" <?php checked( $current, 'required' ); ?> />
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- SEZIONE LISTINI -->
            <h3 style="margin-top:30px;">Listini prezzi</h3>
            <p class="description">
                Puoi assegnare fino a 3 listini per ogni prodotto (nel tab Varalux del prodotto o durante l'import XLSX/CSV).
                I campi "Listino 1", "Listino 2" e "Listino 3" si trovano nel pannello dati di ogni prodotto.
            </p>

            <!-- SEZIONE MENU NAVIGAZIONE -->
            <h3 style="margin-top:30px;">Menu di navigazione</h3>
            <p class="description">
                Il plugin aggiunge automaticamente le voci <strong>Accedi</strong> e <strong>Registrati</strong>
                a tutti i menu di navigazione WordPress per gli utenti non autenticati, e <strong>Area personale</strong> +
                <strong>Esci</strong> per gli utenti loggati.
                Se vuoi gestire le voci manualmente, puoi rimuoverle dal filtro <code>wp_nav_menu_items</code> nel tuo tema.
            </p>

            <?php wp_nonce_field( 'varalux_settings_save', 'varalux_settings_nonce' ); ?>

            <hr>

            <!-- STATISTICHE -->
            <h3>Statistiche</h3>
            <table class="widefat" style="max-width:400px;">
                <tbody>
                    <tr><td>Prodotti pubblicati</td><td><strong><?php echo intval( $conteggio_prodotti ); ?></strong></td></tr>
                    <tr><td>Prodotti in bozza</td><td><strong><?php echo intval( $conteggio_draft ); ?></strong></td></tr>
                    <tr><td>Prodotti con immagine CDN</td><td><strong><?php echo intval( $conteggio_cdn ); ?></strong></td></tr>
                </tbody>
            </table>

            <hr>

            <!-- AZIONI -->
            <h3>Azioni</h3>
            <p>
                <button type="button" id="varalux-reset-cdn-btn" class="button button-secondary" style="color:#a00;">
                    Rimuovi tutti i meta CDN
                </button>
                <span id="varalux-reset-cdn-msg" style="margin-left:10px;"></span>
            </p>
            <p class="description">Rimuove tutti gli URL CDN salvati nei prodotti.</p>

            <p style="margin-top:15px;">
                <button type="button" id="varalux-reset-products-btn" class="button button-secondary" style="color:#a00;">
                    Elimina TUTTI i prodotti importati
                </button>
                <span id="varalux-reset-products-msg" style="margin-left:10px;"></span>
            </p>
            <p class="description">Elimina tutti i prodotti WooCommerce. Attenzione: azione irreversibile!</p>
        </div>

        <script type="text/javascript">
        (function() {
            function bindReset(btnId, msgId, action, conferma) {
                var btn = document.getElementById(btnId);
                var msg = document.getElementById(msgId);
                if (!btn) return;
                btn.addEventListener('click', function() {
                    if (!confirm(conferma)) return;
                    btn.disabled = true;
                    msg.textContent = 'Operazione in corso...';
                    msg.style.color = '#666';
                    var fd = new FormData();
                    fd.append('action', action);
                    fd.append('_wpnonce', '<?php echo wp_create_nonce( 'varalux_reset_action' ); ?>');
                    fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        msg.textContent = data.success ? data.data.message : (data.data || 'Errore');
                        msg.style.color = data.success ? 'green' : 'red';
                        btn.disabled = false;
                    })
                    .catch(function() {
                        msg.textContent = 'Errore di connessione';
                        msg.style.color = 'red';
                        btn.disabled = false;
                    });
                });
            }
            bindReset('varalux-reset-cdn-btn', 'varalux-reset-cdn-msg', 'varalux_cdn_reset',
                       'Confermi la rimozione di tutti gli URL CDN?');
            bindReset('varalux-reset-products-btn', 'varalux-reset-products-msg', 'varalux_reset_all_products',
                       'ATTENZIONE: Tutti i prodotti WooCommerce verranno eliminati. Sei sicuro?');
        })();
        </script>
        <?php
    }

    // =========================================================================
    // SALVATAGGIO IMPOSTAZIONI
    // =========================================================================

    public function salva_impostazioni() {
        if ( ! isset( $_POST['varalux_settings_nonce'] ) ||
             ! wp_verify_nonce( $_POST['varalux_settings_nonce'], 'varalux_settings_save' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }

        // CDN
        $domini = isset( $_POST['varalux_cdn_domains'] )
            ? sanitize_textarea_field( wp_unslash( $_POST['varalux_cdn_domains'] ) ) : '';
        update_option( 'varalux_cdn_allowed_domains', $domini );

        $log = ( ! empty( $_POST['varalux_cdn_log'] ) && $_POST['varalux_cdn_log'] === 'yes' ) ? 'yes' : 'no';
        update_option( 'varalux_cdn_log_enabled', $log );

        // B2B
        $b2b = ( ! empty( $_POST['varalux_b2b_enabled'] ) && $_POST['varalux_b2b_enabled'] === 'yes' ) ? 'yes' : 'no';
        update_option( Varalux_B2B::OPTION_B2B_ENABLED, $b2b );

        $b2b_msg = isset( $_POST['varalux_b2b_message'] )
            ? sanitize_text_field( wp_unslash( $_POST['varalux_b2b_message'] ) ) : '';
        update_option( Varalux_B2B::OPTION_B2B_MESSAGE, $b2b_msg );

        $show_lp = ( ! empty( $_POST['varalux_b2b_show_last_price'] ) && $_POST['varalux_b2b_show_last_price'] === 'yes' ) ? 'yes' : 'no';
        update_option( Varalux_B2B::OPTION_SHOW_LAST_PRICE, $show_lp );

        $min_order = isset( $_POST['varalux_b2b_min_order'] ) ? sanitize_text_field( $_POST['varalux_b2b_min_order'] ) : '';
        update_option( Varalux_B2B::OPTION_MIN_ORDER, $min_order );

        // Campi registrazione B2B
        $reg_fields = array();
        if ( isset( $_POST['varalux_reg_fields'] ) && is_array( $_POST['varalux_reg_fields'] ) ) {
            $campi_validi  = array_keys( Varalux_B2B::get_campi_registrazione_disponibili() );
            $valori_validi = array( 'disabled', 'optional', 'required' );
            foreach ( $_POST['varalux_reg_fields'] as $key => $val ) {
                $key = sanitize_text_field( $key );
                $val = sanitize_text_field( $val );
                if ( in_array( $key, $campi_validi, true ) && in_array( $val, $valori_validi, true ) && $val !== 'disabled' ) {
                    $reg_fields[ $key ] = $val;
                }
            }
        }
        update_option( Varalux_B2B::OPTION_REG_FIELDS, $reg_fields );
    }

    // =========================================================================
    // AJAX — Reset CDN
    // =========================================================================

    public function ajax_reset_cdn() {
        check_ajax_referer( 'varalux_reset_action' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }

        global $wpdb;
        $rimossi = $wpdb->query(
            $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s", Varalux_CDN_Images::META_KEY )
        );
        $wpdb->query(
            $wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key = %s", Varalux_CDN_Images::META_KEY . '_gallery' )
        );

        wp_send_json_success( array(
            'message' => sprintf( 'Rimossi %d meta CDN.', intval( $rimossi ) ),
        ) );
    }

    // =========================================================================
    // AJAX — Elimina tutti i prodotti
    // =========================================================================

    public function ajax_reset_prodotti() {
        check_ajax_referer( 'varalux_reset_action' );
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }

        $products = get_posts( array(
            'post_type'      => 'product',
            'post_status'    => 'any',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        ) );

        $conteggio = 0;
        foreach ( $products as $pid ) {
            wp_delete_post( $pid, true );
            $conteggio++;
        }

        wp_send_json_success( array(
            'message' => sprintf( 'Eliminati %d prodotti.', $conteggio ),
        ) );
    }

    // =========================================================================
    // SCRIPT ADMIN — Toggle approvazione B2B nella lista utenti
    // =========================================================================

    public function script_admin() {
        $screen = get_current_screen();
        if ( ! $screen || $screen->id !== 'users' ) {
            return;
        }
        ?>
        <script type="text/javascript">
        (function() {
            document.addEventListener('click', function(e) {
                var link = e.target.closest('.varalux-toggle-approval');
                if (!link) return;
                e.preventDefault();

                var userId = link.getAttribute('data-user');
                var nonce  = link.getAttribute('data-nonce');
                var azione = link.getAttribute('data-action');

                var fd = new FormData();
                fd.append('action', 'varalux_toggle_approval');
                fd.append('user_id', userId);
                fd.append('azione', azione);
                fd.append('_wpnonce', nonce);

                fetch(ajaxurl, { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function(r) { return r.json(); })
                .then(function(data) {
                    if (data.success) {
                        location.reload();
                    } else {
                        alert(data.data || 'Errore');
                    }
                });
            });
        })();
        </script>
        <?php
    }
}