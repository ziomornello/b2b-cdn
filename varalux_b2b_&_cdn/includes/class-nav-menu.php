<?php
/**
 * Varalux Nav Menu
 * Aggiunge automaticamente le voci "Accedi" e "Registrati" in tutti i menu WordPress
 * e mostra un avviso nella pagina dei plugin di aggiornare i permalink.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Nav_Menu {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Aggiungi voci menu per utenti non loggati
        add_filter( 'wp_nav_menu_items', array( $this, 'aggiungi_voci_menu' ), 10, 2 );

        // Avviso permalink nella pagina plugin
        add_action( 'admin_notices', array( $this, 'avviso_permalink' ) );

        // Stili voci menu
        add_action( 'wp_head', array( $this, 'stili_menu' ) );
    }

    /**
     * Aggiunge "Accedi" e "Registrati" al menu di navigazione
     * per gli utenti non autenticati, e "Area personale" + "Esci" per i loggati.
     */
    public function aggiungi_voci_menu( $items, $args ) {
        // Applica solo se il menu è in una posizione specifica o sempre
        // Puoi restringere a una posizione con: if ($args->theme_location !== 'primary') return $items;

        $myaccount_url = function_exists( 'wc_get_page_permalink' )
            ? wc_get_page_permalink( 'myaccount' )
            : wp_login_url();

        if ( is_user_logged_in() ) {
            $user         = wp_get_current_user();
            $display_name = esc_html( $user->display_name );
            $logout_url   = wp_logout_url( home_url() );

            $items .= '<li class="menu-item varalux-menu-item varalux-menu-account">'
                    . '<a href="' . esc_url( $myaccount_url ) . '" class="varalux-nav-account">'
                    . '<span class="varalux-nav-icon">&#128100;</span> ' . $display_name
                    . '</a></li>';
            $items .= '<li class="menu-item varalux-menu-item varalux-menu-logout">'
                    . '<a href="' . esc_url( $logout_url ) . '" class="varalux-nav-logout">'
                    . '<span class="varalux-nav-icon">&#8594;</span> Esci'
                    . '</a></li>';
        } else {
            $register_url = add_query_arg( 'action', 'register', $myaccount_url );

            $items .= '<li class="menu-item varalux-menu-item varalux-menu-login">'
                    . '<a href="' . esc_url( $myaccount_url ) . '" class="varalux-nav-login">'
                    . '<span class="varalux-nav-icon">&#128274;</span> Accedi'
                    . '</a></li>';

            if ( get_option( 'woocommerce_enable_myaccount_registration', 'no' ) === 'yes'
                 || get_option( Varalux_B2B::OPTION_B2B_ENABLED, 'no' ) === 'yes' ) {
                $items .= '<li class="menu-item varalux-menu-item varalux-menu-register">'
                        . '<a href="' . esc_url( $register_url ) . '" class="varalux-nav-register">'
                        . '<span class="varalux-nav-icon">&#43;</span> Registrati'
                        . '</a></li>';
            }
        }

        return $items;
    }

    /**
     * Stili per le voci menu aggiunte
     */
    public function stili_menu() {
        ?>
        <style>
        /* Varalux Nav Menu Items */
        .varalux-menu-item a {
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }
        .varalux-nav-icon {
            font-style: normal;
        }
        .varalux-menu-login > a,
        .varalux-nav-login {
            color: #0073aa !important;
            font-weight: 600 !important;
        }
        .varalux-menu-register > a,
        .varalux-nav-register {
            background: #0073aa;
            color: #fff !important;
            padding: 7px 16px !important;
            border-radius: 8px !important;
            font-weight: 600 !important;
            transition: background 0.2s !important;
        }
        .varalux-menu-register > a:hover,
        .varalux-nav-register:hover {
            background: #005a87 !important;
            color: #fff !important;
        }
        .varalux-menu-account > a,
        .varalux-nav-account {
            color: #059669 !important;
            font-weight: 600 !important;
        }
        .varalux-menu-logout > a,
        .varalux-nav-logout {
            color: #9ca3af !important;
            font-weight: 500 !important;
            font-size: 0.9em !important;
        }
        .varalux-menu-logout > a:hover,
        .varalux-nav-logout:hover {
            color: #ef4444 !important;
        }
        </style>
        <?php
    }

    /**
     * Avviso admin nella pagina Plugin per ricordare di aggiornare i permalink
     */
    public function avviso_permalink() {
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        // Mostra nella pagina Plugin e nella pagina degli ordini (per i rewrite endpoint)
        $schermate_valide = array( 'plugins', 'woocommerce_page_wc-settings' );
        if ( ! in_array( $screen->id, $schermate_valide, true ) ) {
            return;
        }

        // Controlla se l'utente ha già confermato di aver aggiornato i permalink di recente
        $ultima_conferma = get_option( 'varalux_permalink_confirmed', 0 );
        $giorni_passati  = ( time() - intval( $ultima_conferma ) ) / DAY_IN_SECONDS;

        // Se ha confermato negli ultimi 7 giorni, non mostrare
        if ( $ultima_conferma && $giorni_passati < 7 ) {
            return;
        }

        $permalink_url = admin_url( 'options-permalink.php' );
        $dismiss_nonce = wp_create_nonce( 'varalux_permalink_ok' );
        ?>
        <div class="notice notice-warning varalux-permalink-notice" id="varalux-permalink-notice"
             style="display:flex;align-items:flex-start;gap:14px;padding:14px 18px;border-left-color:#f59e0b;border-radius:0 8px 8px 0;">
            <div style="font-size:28px;line-height:1;flex-shrink:0;">&#128279;</div>
            <div style="flex:1;">
                <p style="margin:0 0 8px 0;font-weight:700;font-size:14px;color:#92400e;">
                    Varalux — Ricorda di aggiornare i Permalink!
                </p>
                <p style="margin:0 0 10px 0;font-size:13px;color:#78350f;line-height:1.5;">
                    Dopo aver attivato o aggiornato il plugin Varalux, è necessario <strong>aggiornare i permalink</strong>
                    affinché le pagine personalizzate (es. dashboard cliente, revisione ordini) funzionino correttamente.
                    Basta aprire la pagina Permalink e fare clic su <em>"Salva modifiche"</em> senza cambiare nulla.
                </p>
                <div style="display:flex;gap:10px;flex-wrap:wrap;">
                    <a href="<?php echo esc_url( $permalink_url ); ?>"
                       class="button button-primary"
                       style="background:#f59e0b;border-color:#d97706;color:#fff;font-weight:600;">
                        &#128279; Vai a Impostazioni Permalink
                    </a>
                    <button type="button"
                            class="button button-secondary"
                            id="varalux-permalink-ok-btn"
                            data-nonce="<?php echo esc_attr( $dismiss_nonce ); ?>"
                            style="font-size:12px;">
                        &#10003; Ho già aggiornato i permalink
                    </button>
                </div>
            </div>
            <button type="button" class="notice-dismiss" id="varalux-permalink-dismiss"
                    style="position:relative;top:auto;right:auto;margin-left:auto;flex-shrink:0;">
                <span class="screen-reader-text">Ignora</span>
            </button>
        </div>
        <script>
        (function(){
            var btn     = document.getElementById('varalux-permalink-ok-btn');
            var dismiss = document.getElementById('varalux-permalink-dismiss');
            var notice  = document.getElementById('varalux-permalink-notice');

            function hideNotice() {
                if (notice) notice.style.display = 'none';
            }

            if (btn) {
                btn.addEventListener('click', function(){
                    var fd = new FormData();
                    fd.append('action', 'varalux_permalink_confirmed');
                    fd.append('_wpnonce', btn.getAttribute('data-nonce'));
                    fetch(ajaxurl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(){ hideNotice(); });
                    hideNotice();
                });
            }

            if (dismiss) {
                dismiss.addEventListener('click', hideNotice);
            }
        })();
        </script>
        <?php
    }
}

// AJAX handler per la conferma permalink (registrato globalmente)
add_action( 'wp_ajax_varalux_permalink_confirmed', function() {
    if ( ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_permalink_ok' ) ) {
        wp_send_json_error();
    }
    update_option( 'varalux_permalink_confirmed', time() );
    wp_send_json_success();
} );