<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_B2B {

    const USER_META_APPROVED       = '_varalux_b2b_approved';
    const USER_META_LISTINO        = '_varalux_b2b_listino';
    const USER_META_HIDE_LASTPRICE = '_varalux_hide_last_price';
    const OPTION_B2B_ENABLED       = 'varalux_b2b_enabled';
    const OPTION_B2B_MESSAGE       = 'varalux_b2b_message';
    const OPTION_REG_FIELDS        = 'varalux_b2b_registration_fields';
    const OPTION_QUOTE_MODE        = 'varalux_b2b_quote_mode';
    const OPTION_MIN_ORDER         = 'varalux_b2b_min_order';
    const OPTION_SHOW_LAST_PRICE   = 'varalux_b2b_show_last_price';
    const ORDER_META_LAST_PRICE    = '_varalux_last_price';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_get_price_html', array( $this, 'filtra_prezzo_html' ), 100, 2 );
        add_filter( 'woocommerce_is_purchasable', array( $this, 'filtra_acquistabile' ), 100, 2 );

        add_action( 'wp', array( $this, 'rimuovi_add_to_cart_se_non_approvato' ) );
        add_action( 'woocommerce_before_shop_loop_item', array( $this, 'nascondi_bottone_loop' ) );
        add_action( 'wp_head', array( $this, 'stili_b2b' ) );

        add_action( 'woocommerce_register_form', array( $this, 'campi_registrazione' ) );
        add_action( 'woocommerce_created_customer', array( $this, 'salva_campi_registrazione' ) );
        add_filter( 'woocommerce_registration_errors', array( $this, 'valida_campi_registrazione' ), 10, 3 );

        add_action( 'wp_head', array( $this, 'stili_login_registrazione' ) );
        add_action( 'wp_footer', array( $this, 'script_tab_login_registrazione' ) );

        add_action( 'init', array( $this, 'abilita_registrazione_woocommerce' ) );

        add_filter( 'manage_users_columns', array( $this, 'aggiungi_colonna_utenti' ) );
        add_filter( 'manage_users_custom_column', array( $this, 'mostra_colonna_utenti' ), 10, 3 );
        add_action( 'show_user_profile', array( $this, 'mostra_campo_approvazione' ) );
        add_action( 'edit_user_profile', array( $this, 'mostra_campo_approvazione' ) );
        add_action( 'personal_options_update', array( $this, 'salva_campo_approvazione' ) );
        add_action( 'edit_user_profile_update', array( $this, 'salva_campo_approvazione' ) );
        add_action( 'wp_ajax_varalux_toggle_approval', array( $this, 'ajax_toggle_approvazione' ) );

        add_filter( 'woocommerce_add_cart_item_data', array( $this, 'aggiungi_nota_a_carrello' ), 10, 3 );
        add_filter( 'woocommerce_get_item_data', array( $this, 'mostra_nota_carrello' ), 10, 2 );
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'salva_nota_ordine' ), 10, 4 );

        add_action( 'woocommerce_after_cart_item_name', array( $this, 'campo_nota_carrello' ), 10, 2 );
        add_action( 'wp_ajax_varalux_update_cart_note', array( $this, 'ajax_update_cart_note' ) );
        add_action( 'wp_ajax_nopriv_varalux_update_cart_note', array( $this, 'ajax_update_cart_note' ) );
        add_action( 'wp_footer', array( $this, 'script_note_carrello' ) );
        add_action( 'woocommerce_before_order_notes', array( $this, 'note_articoli_checkout' ) );
        add_filter( 'woocommerce_checkout_fields', array( $this, 'aggiungi_campo_note_ordine' ) );
        add_action( 'woocommerce_checkout_update_order_meta', array( $this, 'salva_note_ordine' ) );

        add_action( 'woocommerce_checkout_order_processed', array( $this, 'salva_prezzi_ordine' ), 10, 3 );
        add_action( 'woocommerce_thankyou', array( $this, 'imposta_ordine_sospeso_cod' ), 10, 1 );

        add_action( 'add_meta_boxes', array( $this, 'aggiungi_metabox_riepilogo_ordine' ) );
        add_action( 'wp_ajax_varalux_invia_riepilogo_ordine', array( $this, 'ajax_invia_riepilogo_ordine' ) );
    }

    public function abilita_registrazione_woocommerce() {
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return;
        }
        if ( get_option( 'woocommerce_enable_myaccount_registration' ) !== 'yes' ) {
            update_option( 'woocommerce_enable_myaccount_registration', 'yes' );
        }
        if ( get_option( 'woocommerce_registration_generate_username' ) !== 'yes' ) {
            update_option( 'woocommerce_registration_generate_username', 'yes' );
        }
        if ( get_option( 'woocommerce_registration_generate_password' ) !== 'no' ) {
            update_option( 'woocommerce_registration_generate_password', 'no' );
        }
    }

    public function utente_puo_vedere_prezzi() {
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return true;
        }
        if ( ! is_user_logged_in() ) {
            return false;
        }
        if ( current_user_can( 'manage_woocommerce' ) ) {
            return true;
        }
        $user_id = get_current_user_id();
        return get_user_meta( $user_id, self::USER_META_APPROVED, true ) === 'yes';
    }

    public function filtra_prezzo_html( $price_html, $product ) {
        if ( is_admin() ) {
            return $price_html;
        }
        if ( $this->utente_puo_vedere_prezzi() ) {
            return $price_html;
        }
        if ( ! is_user_logged_in() ) {
            return '';
        }
        return '<span class="varalux-b2b-pending-badge">In attesa di approvazione</span>';
    }

    public function filtra_acquistabile( $purchasable, $product ) {
        if ( is_admin() ) {
            return $purchasable;
        }
        if ( ! $this->utente_puo_vedere_prezzi() ) {
            return false;
        }
        return $purchasable;
    }

    public function rimuovi_add_to_cart_se_non_approvato() {
        if ( is_admin() || $this->utente_puo_vedere_prezzi() ) {
            return;
        }
        remove_action( 'woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30 );
        remove_action( 'woocommerce_simple_add_to_cart', 'woocommerce_simple_add_to_cart', 30 );
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
    }

    public function nascondi_bottone_loop() {
        if ( $this->utente_puo_vedere_prezzi() ) {
            return;
        }
        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );
    }

    public function stili_b2b() {
        if ( is_admin() || $this->utente_puo_vedere_prezzi() ) {
            return;
        }
        $myaccount_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '#';
        $login_url     = $myaccount_url;
        $register_url  = add_query_arg( 'action', 'register', $myaccount_url );
        $is_logged     = is_user_logged_in();
        ?>
        <style>
        .single-product form.cart,
        .single-product .cart,
        .single-product .single_add_to_cart_button,
        .varalux-qty-panel,
        .varalux-note-field {
            display: none !important;
        }
        .woocommerce ul.products li.product .button.add_to_cart_button,
        .woocommerce ul.products li.product .ajax_add_to_cart {
            display: none !important;
        }
        .varalux-b2b-pending-badge {
            display: inline-block;
            padding: 4px 10px;
            background: #fef3c7;
            color: #92400e;
            font-size: 11px;
            font-weight: 600;
            border-radius: 4px;
            margin-top: 4px;
        }
        .varalux-popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            animation: varaluxFadeIn 0.3s ease;
        }
        @keyframes varaluxFadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        @keyframes varaluxSlideUp {
            from { transform: translateY(30px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .varalux-popup-box {
            background: #fff;
            border-radius: 16px;
            max-width: 420px;
            width: 100%;
            padding: 32px 28px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.2);
            text-align: center;
            animation: varaluxSlideUp 0.3s ease;
            position: relative;
        }
        .varalux-popup-close {
            position: absolute;
            top: 12px;
            right: 16px;
            font-size: 24px;
            color: #9ca3af;
            cursor: pointer;
            background: none;
            border: none;
            line-height: 1;
            padding: 4px;
        }
        .varalux-popup-close:hover {
            color: #374151;
        }
        .varalux-popup-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 16px auto;
            background: #e0f2fe;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .varalux-popup-icon svg {
            width: 28px;
            height: 28px;
            color: #0073aa;
        }
        .varalux-popup-box h3 {
            font-size: 20px;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 8px 0;
        }
        .varalux-popup-box p {
            font-size: 14px;
            color: #6b7280;
            line-height: 1.6;
            margin: 0 0 24px 0;
        }
        .varalux-popup-btns {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .varalux-popup-btn {
            display: block;
            width: 100%;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            text-decoration: none;
            text-align: center;
            transition: background 0.2s, transform 0.1s;
            box-sizing: border-box;
            cursor: pointer;
            border: none;
        }
        .varalux-popup-btn:hover {
            transform: translateY(-1px);
        }
        .varalux-popup-btn-primary {
            background: #0073aa;
            color: #fff;
        }
        .varalux-popup-btn-primary:hover {
            background: #005a87;
            color: #fff;
        }
        .varalux-popup-btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        .varalux-popup-btn-secondary:hover {
            background: #e5e7eb;
            color: #374151;
        }
        .varalux-popup-btn-ghost {
            background: transparent;
            color: #6b7280;
            font-size: 13px;
            font-weight: 500;
            padding: 8px;
        }
        .varalux-popup-btn-ghost:hover {
            color: #374151;
            background: transparent;
        }
        @media (max-width: 480px) {
            .varalux-popup-box {
                padding: 24px 20px;
                border-radius: 12px;
            }
            .varalux-popup-box h3 {
                font-size: 18px;
            }
        }
        </style>
        <?php if ( ! $is_logged ) : ?>
        <div class="varalux-popup-overlay" id="varalux-b2b-popup">
            <div class="varalux-popup-box">
                <button type="button" class="varalux-popup-close" id="varalux-popup-close">&times;</button>
                <div class="varalux-popup-icon">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                </div>
                <h3>Area riservata</h3>
                <p>Per visualizzare i prezzi e acquistare i prodotti devi registrarti ed essere approvato da varalux.it</p>
                <div class="varalux-popup-btns">
                    <a href="<?php echo esc_url( $login_url ); ?>" class="varalux-popup-btn varalux-popup-btn-primary">Accedi</a>
                    <a href="<?php echo esc_url( $register_url ); ?>" class="varalux-popup-btn varalux-popup-btn-secondary">Registrati</a>
                    <button type="button" class="varalux-popup-btn varalux-popup-btn-ghost" id="varalux-popup-continue">Continua senza prezzi</button>
                </div>
            </div>
        </div>
        <script>
        (function(){
            var popup = document.getElementById('varalux-b2b-popup');
            var closeBtn = document.getElementById('varalux-popup-close');
            var continueBtn = document.getElementById('varalux-popup-continue');
            if (!popup) return;
            var dismissed = sessionStorage.getItem('varalux_popup_dismissed');
            if (dismissed === '1') {
                popup.style.display = 'none';
            }
            function dismiss() {
                popup.style.display = 'none';
                sessionStorage.setItem('varalux_popup_dismissed', '1');
            }
            // Solo il pulsante chiudi e "Continua senza prezzi" chiudono il popup
            if (closeBtn) closeBtn.addEventListener('click', dismiss);
            if (continueBtn) continueBtn.addEventListener('click', dismiss);
            // Click sullo sfondo chiude il popup
            popup.addEventListener('click', function(e) {
                if (e.target === popup) dismiss();
            });
            // I link Accedi e Registrati NON chiudono il popup (navigano normalmente)
        })();
        </script>
        <?php endif; ?>
        <?php
    }

    public function stili_login_registrazione() {
        if ( ! is_account_page() || is_user_logged_in() ) {
            return;
        }
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return;
        }
        ?>
        <style>
        .woocommerce-account .woocommerce {
            max-width: 580px;
            margin: 0 auto;
            padding: 0 16px;
        }
        .u-columns.col2-set {
            display: block !important;
        }
        .u-columns.col2-set .u-column1,
        .u-columns.col2-set .u-column2,
        .u-columns .col-1,
        .u-columns .col-2 {
            width: 100% !important;
            max-width: 100% !important;
            float: none !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .varalux-auth-tabs {
            display: flex;
            gap: 0;
            margin-bottom: 0;
            border-bottom: 2px solid #e5e7eb;
        }
        .varalux-auth-tab {
            flex: 1;
            padding: 14px 20px;
            font-size: 15px;
            font-weight: 600;
            text-align: center;
            cursor: pointer;
            background: transparent;
            border: none;
            color: #6b7280;
            transition: color 0.2s, border-color 0.2s;
            border-bottom: 3px solid transparent;
            margin-bottom: -2px;
        }
        .varalux-auth-tab:hover {
            color: #374151;
        }
        .varalux-auth-tab.active {
            color: #0073aa;
            border-bottom-color: #0073aa;
        }
        .varalux-auth-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-top: none;
            border-radius: 0 0 12px 12px;
            padding: 28px 24px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06);
        }
        .varalux-auth-header {
            text-align: center;
            margin-bottom: 24px;
        }
        .varalux-auth-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 6px 0;
        }
        .varalux-auth-header p {
            font-size: 14px;
            color: #6b7280;
            margin: 0;
        }
        .varalux-auth-hidden {
            display: none !important;
        }
        .woocommerce form.login,
        .woocommerce form.register,
        .woocommerce form.woocommerce-form-login,
        .woocommerce form.woocommerce-form-register {
            border: none !important;
            padding: 0 !important;
            margin: 0 !important;
            box-shadow: none !important;
            max-width: 100% !important;
            background: transparent !important;
            border-radius: 0 !important;
        }
        .woocommerce form .form-row label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }
        .woocommerce form .form-row input.input-text,
        .woocommerce form .form-row input[type="email"],
        .woocommerce form .form-row input[type="text"],
        .woocommerce form .form-row input[type="password"] {
            width: 100%;
            padding: 11px 14px;
            font-size: 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
        }
        .woocommerce form .form-row input:focus {
            border-color: #0073aa;
            box-shadow: 0 0 0 3px rgba(0,115,170,0.1);
            outline: none;
            background: #fff;
        }
        .woocommerce form .woocommerce-button,
        .woocommerce form button[type="submit"],
        .woocommerce form input[type="submit"] {
            width: 100%;
            padding: 12px 20px;
            background: #0073aa;
            color: #fff;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: background 0.2s;
            margin-top: 8px;
        }
        .woocommerce form .woocommerce-button:hover,
        .woocommerce form button[type="submit"]:hover {
            background: #005a87;
        }
        .woocommerce form .lost_password {
            text-align: center;
            margin-top: 12px;
        }
        .woocommerce form .lost_password a {
            color: #0073aa;
            font-size: 13px;
        }
        .woocommerce-privacy-policy-text {
            font-size: 12px;
            color: #9ca3af;
            text-align: center;
        }
        @media (max-width: 600px) {
            .woocommerce-account .woocommerce {
                padding: 0 12px;
            }
            .varalux-auth-card {
                padding: 20px 16px;
            }
            .varalux-auth-tab {
                padding: 12px 14px;
                font-size: 14px;
            }
        }
        </style>
        <?php
    }

    public function script_tab_login_registrazione() {
        if ( ! is_account_page() || is_user_logged_in() ) {
            return;
        }
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return;
        }
        $action       = isset( $_GET['action'] ) ? sanitize_text_field( $_GET['action'] ) : '';
        $show_register = ( $action === 'register' ) ? 'true' : 'false';
        ?>
        <script>
        (function(){
            var container = document.querySelector('.u-columns.col2-set, .woocommerce-account .woocommerce');
            if (!container) return;
            var loginCol = container.querySelector('.u-column1, .col-1');
            var regCol = container.querySelector('.u-column2, .col-2');
            if (!loginCol || !regCol) return;
            var parent = loginCol.parentElement;
            var tabs = document.createElement('div');
            tabs.className = 'varalux-auth-tabs';
            tabs.innerHTML = '<button type="button" class="varalux-auth-tab" data-tab="login">Accedi</button>' +
                             '<button type="button" class="varalux-auth-tab" data-tab="register">Registrati</button>';
            var card = document.createElement('div');
            card.className = 'varalux-auth-card';
            parent.insertBefore(tabs, loginCol);
            parent.insertBefore(card, loginCol);
            card.appendChild(loginCol);
            card.appendChild(regCol);
            var showRegister = <?php echo $show_register; ?>;
            function switchTab(tab) {
                var btns = tabs.querySelectorAll('.varalux-auth-tab');
                btns.forEach(function(b) { b.classList.remove('active'); });
                tabs.querySelector('[data-tab="'+tab+'"]').classList.add('active');
                if (tab === 'login') {
                    loginCol.classList.remove('varalux-auth-hidden');
                    regCol.classList.add('varalux-auth-hidden');
                } else {
                    loginCol.classList.add('varalux-auth-hidden');
                    regCol.classList.remove('varalux-auth-hidden');
                }
            }
            switchTab(showRegister ? 'register' : 'login');
            tabs.addEventListener('click', function(e) {
                var btn = e.target.closest('.varalux-auth-tab');
                if (btn) switchTab(btn.getAttribute('data-tab'));
            });
        })();
        </script>
        <?php
    }

    public static function get_campi_registrazione_disponibili() {
        return array(
            'billing_first_name' => 'Nome',
            'billing_last_name'  => 'Cognome',
            'billing_company'    => 'Ragione sociale',
            'billing_vat'        => 'Partita IVA',
            'billing_cf'         => 'Codice Fiscale',
            'billing_pec'        => 'PEC',
            'billing_sdi'        => 'Codice SDI',
            'billing_phone'      => 'Telefono',
            'billing_address_1'  => 'Indirizzo',
            'billing_city'       => 'Citta',
            'billing_postcode'   => 'CAP',
            'billing_state'      => 'Provincia',
        );
    }

    public function campi_registrazione() {
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return;
        }
        $campi_disponibili = self::get_campi_registrazione_disponibili();
        $campi_config = get_option( self::OPTION_REG_FIELDS, array() );

        echo '<style>
        .woocommerce-account .woocommerce form.woocommerce-form-register,
        .woocommerce form.register {
            max-width: 540px;
            margin: 0 auto;
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 32px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.08);
        }
        .varalux-reg-section {
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 1px solid #f3f4f6;
        }
        .varalux-reg-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        .varalux-reg-title {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
            margin: 0 0 16px 0;
            padding-bottom: 8px;
            border-bottom: 2px solid #0073aa;
            display: inline-block;
        }
        .varalux-reg-row {
            margin-bottom: 14px;
        }
        .varalux-reg-row label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 5px;
        }
        .varalux-reg-row input {
            width: 100%;
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
        }
        .varalux-reg-row input:focus {
            border-color: #0073aa;
            box-shadow: 0 0 0 3px rgba(0,115,170,0.12);
            outline: none;
            background: #fff;
        }
        .varalux-reg-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }
        .varalux-reg-grid .varalux-reg-row-full {
            grid-column: 1 / -1;
        }
        .varalux-reg-password-strength {
            height: 4px;
            border-radius: 2px;
            margin-top: 6px;
            background: #e5e7eb;
            overflow: hidden;
        }
        .varalux-reg-password-bar {
            height: 100%;
            width: 0;
            border-radius: 2px;
            transition: width 0.3s, background 0.3s;
        }
        @media (max-width: 600px) {
            .woocommerce-account .woocommerce form.woocommerce-form-register,
            .woocommerce form.register {
                padding: 20px 16px;
                border-radius: 8px;
            }
            .varalux-reg-grid {
                grid-template-columns: 1fr;
            }
        }
        </style>';

        echo '<div class="varalux-reg-section">';
        echo '<h4 class="varalux-reg-title">Password</h4>';
        echo '<div class="varalux-reg-row">';
        echo '<label for="varalux_reg_password">Password <span class="required">*</span></label>';
        echo '<input type="password" name="password" id="varalux_reg_password" autocomplete="new-password" required />';
        echo '<div class="varalux-reg-password-strength"><div class="varalux-reg-password-bar" id="varalux-pw-bar"></div></div>';
        echo '</div>';
        echo '<div class="varalux-reg-row">';
        echo '<label for="varalux_reg_password2">Conferma Password <span class="required">*</span></label>';
        echo '<input type="password" name="varalux_password_confirm" id="varalux_reg_password2" autocomplete="new-password" required />';
        echo '</div>';
        echo '</div>';

        echo '<script>
        (function(){
            var pw = document.getElementById("varalux_reg_password");
            var bar = document.getElementById("varalux-pw-bar");
            if (!pw || !bar) return;
            pw.addEventListener("input", function(){
                var v = pw.value;
                var s = 0;
                if (v.length >= 6) s++;
                if (v.length >= 8) s++;
                if (/[A-Z]/.test(v)) s++;
                if (/[0-9]/.test(v)) s++;
                if (/[^A-Za-z0-9]/.test(v)) s++;
                var w = [0, 20, 40, 60, 80, 100][s];
                var c = ["#ef4444","#ef4444","#f59e0b","#f59e0b","#22c55e","#22c55e"][s];
                bar.style.width = w + "%";
                bar.style.background = c;
            });
        })();
        </script>';

        if ( empty( $campi_config ) || ! is_array( $campi_config ) ) {
            return;
        }

        echo '<div class="varalux-reg-section">';
        echo '<h4 class="varalux-reg-title">Dati aziendali</h4>';
        echo '<div class="varalux-reg-grid">';
        foreach ( $campi_config as $campo_key => $obbligatorio ) {
            if ( ! isset( $campi_disponibili[ $campo_key ] ) ) {
                continue;
            }
            $label      = $campi_disponibili[ $campo_key ];
            $required   = ( $obbligatorio === 'required' );
            $req_html   = $required ? ' <span class="required">*</span>' : '';
            $req_attr   = $required ? ' required' : '';
            $value      = isset( $_POST[ $campo_key ] ) ? esc_attr( wp_unslash( $_POST[ $campo_key ] ) ) : '';
            $full_class = in_array( $campo_key, array( 'billing_address_1', 'billing_company' ), true ) ? ' varalux-reg-row-full' : '';
            echo '<div class="varalux-reg-row' . $full_class . '">';
            echo '<label for="' . esc_attr( $campo_key ) . '">' . esc_html( $label ) . $req_html . '</label>';
            echo '<input type="text" name="' . esc_attr( $campo_key ) . '" id="' . esc_attr( $campo_key ) . '" value="' . $value . '"' . $req_attr . ' />';
            echo '</div>';
        }
        echo '</div>';
        echo '</div>';
    }

    public function valida_campi_registrazione( $errors, $username, $email ) {
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return $errors;
        }

        $password         = isset( $_POST['password'] ) ? $_POST['password'] : '';
        $password_confirm = isset( $_POST['varalux_password_confirm'] ) ? $_POST['varalux_password_confirm'] : '';
        if ( empty( $password ) || strlen( $password ) < 6 ) {
            $errors->add( 'password_error', 'La <strong>password</strong> deve essere di almeno 6 caratteri.' );
        }
        if ( $password !== $password_confirm ) {
            $errors->add( 'password_match_error', 'Le <strong>password</strong> non coincidono.' );
        }

        $campi_disponibili = self::get_campi_registrazione_disponibili();
        $campi_config      = get_option( self::OPTION_REG_FIELDS, array() );
        if ( empty( $campi_config ) || ! is_array( $campi_config ) ) {
            return $errors;
        }
        foreach ( $campi_config as $campo_key => $obbligatorio ) {
            if ( $obbligatorio !== 'required' || ! isset( $campi_disponibili[ $campo_key ] ) ) {
                continue;
            }
            $val = isset( $_POST[ $campo_key ] ) ? trim( wp_unslash( $_POST[ $campo_key ] ) ) : '';
            if ( empty( $val ) ) {
                $errors->add( $campo_key . '_error', '<strong>' . esc_html( $campi_disponibili[ $campo_key ] ) . '</strong> e un campo obbligatorio.' );
            }
        }
        return $errors;
    }

    public function salva_campi_registrazione( $customer_id ) {
        $campi_disponibili = self::get_campi_registrazione_disponibili();
        $campi_config      = get_option( self::OPTION_REG_FIELDS, array() );
        if ( empty( $campi_config ) || ! is_array( $campi_config ) ) {
            return;
        }
        foreach ( $campi_config as $campo_key => $obbligatorio ) {
            if ( ! isset( $campi_disponibili[ $campo_key ] ) ) {
                continue;
            }
            if ( isset( $_POST[ $campo_key ] ) ) {
                update_user_meta( $customer_id, $campo_key, sanitize_text_field( wp_unslash( $_POST[ $campo_key ] ) ) );
            }
        }
    }

    public function aggiungi_nota_a_carrello( $cart_item_data, $product_id, $variation_id ) {
        if ( isset( $_POST['varalux_nota_articolo'] ) && ! empty( $_POST['varalux_nota_articolo'] ) ) {
            $cart_item_data['varalux_nota'] = sanitize_textarea_field( wp_unslash( $_POST['varalux_nota_articolo'] ) );
        }
        return $cart_item_data;
    }

    public function mostra_nota_carrello( $item_data, $cart_item ) {
        if ( isset( $cart_item['varalux_nota'] ) && ! empty( $cart_item['varalux_nota'] ) ) {
            $item_data[] = array(
                'key'   => 'NOTE',
                'value' => esc_html( $cart_item['varalux_nota'] ),
            );
        }
        return $item_data;
    }

    public function salva_nota_ordine( $item, $cart_item_key, $values, $order ) {
        if ( isset( $values['varalux_nota'] ) && ! empty( $values['varalux_nota'] ) ) {
            $item->add_meta_data( 'NOTE', $values['varalux_nota'] );
        }
    }

    public function campo_nota_carrello( $cart_item, $cart_item_key ) {
        if ( is_checkout() ) {
            return;
        }
        $nota = isset( $cart_item['varalux_nota'] ) ? $cart_item['varalux_nota'] : '';
        echo '<div class="varalux-cart-note" style="margin-top:6px;clear:both;">';
        echo '<input type="text" class="varalux-cart-note-input" data-cart-key="' . esc_attr( $cart_item_key ) . '" value="' . esc_attr( $nota ) . '" placeholder="Aggiungi nota..." style="width:100%;max-width:300px;padding:6px 10px;font-size:12px;border:1px solid #d1d5db;border-radius:6px;color:#374151;background:#fff;" />';
        echo '</div>';
    }

    public function ajax_update_cart_note() {
        $cart_key = isset( $_POST['cart_key'] ) ? sanitize_text_field( $_POST['cart_key'] ) : '';
        $nota     = isset( $_POST['nota'] ) ? sanitize_textarea_field( wp_unslash( $_POST['nota'] ) ) : '';

        if ( empty( $cart_key ) ) {
            wp_send_json_error();
        }

        $cart = WC()->cart->get_cart();
        if ( isset( $cart[ $cart_key ] ) ) {
            WC()->cart->cart_contents[ $cart_key ]['varalux_nota'] = $nota;
            WC()->cart->set_session();
            wp_send_json_success();
        }
        wp_send_json_error();
    }

    public function script_note_carrello() {
        if ( ! function_exists( 'is_cart' ) ) {
            return;
        }
        if ( ! is_cart() && ! is_checkout() ) {
            return;
        }
        $ajax_url = admin_url( 'admin-ajax.php' );
        ?>
        <script>
        (function(){
            var timer = {};
            document.querySelectorAll('.varalux-cart-note-input').forEach(function(input){
                input.addEventListener('input', function(){
                    var key = this.getAttribute('data-cart-key');
                    var val = this.value;
                    clearTimeout(timer[key]);
                    timer[key] = setTimeout(function(){
                        var fd = new FormData();
                        fd.append('action','varalux_update_cart_note');
                        fd.append('cart_key', key);
                        fd.append('nota', val);
                        fetch('<?php echo esc_js( $ajax_url ); ?>', {method:'POST',body:fd});
                    }, 600);
                });
            });
        })();
        </script>
        <?php
    }

    public function note_articoli_checkout( $checkout ) {
        $cart = WC()->cart->get_cart();
        if ( empty( $cart ) ) {
            return;
        }
        $ajax_url = admin_url( 'admin-ajax.php' );
        echo '<div class="varalux-checkout-notes" style="margin-bottom:20px;">';
        echo '<h3 style="font-size:15px;font-weight:600;color:#1f2937;margin-bottom:12px;">Note per articolo</h3>';
        foreach ( $cart as $cart_item_key => $cart_item ) {
            $product = wc_get_product( $cart_item['product_id'] );
            if ( ! $product ) {
                continue;
            }
            $nota = isset( $cart_item['varalux_nota'] ) ? $cart_item['varalux_nota'] : '';
            $nome = $product->get_name();
            $qty  = $cart_item['quantity'];
            echo '<div style="margin-bottom:10px;padding:10px 14px;background:#f9fafb;border:1px solid #e5e7eb;border-radius:8px;">';
            echo '<label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:4px;">' . esc_html( $nome ) . ' (x' . intval( $qty ) . ')</label>';
            echo '<input type="text" class="varalux-cart-note-input" data-cart-key="' . esc_attr( $cart_item_key ) . '" value="' . esc_attr( $nota ) . '" placeholder="Aggiungi nota per questo articolo..." style="width:100%;padding:6px 10px;font-size:12px;border:1px solid #d1d5db;border-radius:6px;color:#374151;background:#fff;" />';
            echo '</div>';
        }
        echo '</div>';
    }

    public function aggiungi_campo_note_ordine( $fields ) {
        $fields['order']['varalux_note_ordine'] = array(
            'type'        => 'textarea',
            'label'       => 'Note generali per l\'ordine',
            'placeholder' => 'Inserisci eventuali note o richieste per questo ordine...',
            'required'    => false,
            'class'       => array( 'form-row-wide' ),
            'priority'    => 10,
        );
        return $fields;
    }

    public function salva_note_ordine( $order_id ) {
        if ( ! empty( $_POST['varalux_note_ordine'] ) ) {
            $note  = sanitize_textarea_field( wp_unslash( $_POST['varalux_note_ordine'] ) );
            $order = wc_get_order( $order_id );
            if ( $order ) {
                $order->update_meta_data( '_varalux_note_ordine', $note );
                $order->save();
            }
        }
    }

    public function imposta_ordine_sospeso_cod( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            return;
        }
        if ( $order->get_payment_method() === 'cod' && $order->get_status() !== 'on-hold' ) {
            $order->update_status( 'on-hold', 'Ordine con pagamento alla consegna - in attesa di revisione prezzi.' );
        }
    }

    public function salva_prezzi_ordine( $order_id, $posted_data, $order ) {
        if ( ! is_user_logged_in() ) {
            return;
        }
        $user_id = get_current_user_id();
        foreach ( $order->get_items() as $item ) {
            $product_id = $item->get_product_id();
            $price      = $item->get_total() / max( 1, $item->get_quantity() );
            update_user_meta( $user_id, '_varalux_last_price_' . $product_id, number_format( $price, 2, '.', '' ) );
            $item->update_meta_data( '_varalux_prezzo_originale', $price );
            $item->update_meta_data( '_varalux_qty_originale', $item->get_quantity() );
            $item->save();
        }
    }

    public static function get_ultimo_prezzo_utente( $product_id, $user_id = 0 ) {
        if ( get_option( self::OPTION_SHOW_LAST_PRICE, 'yes' ) !== 'yes' ) {
            return false;
        }
        if ( ! $user_id ) {
            $user_id = get_current_user_id();
        }
        if ( ! $user_id ) {
            return false;
        }
        $hide = get_user_meta( $user_id, self::USER_META_HIDE_LASTPRICE, true );
        if ( $hide === 'yes' ) {
            return false;
        }
        $price = get_user_meta( $user_id, '_varalux_last_price_' . $product_id, true );
        if ( ! empty( $price ) && is_numeric( $price ) ) {
            return floatval( $price );
        }
        return false;
    }

    public function aggiungi_colonna_utenti( $columns ) {
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return $columns;
        }
        $columns['varalux_approved'] = 'B2B';
        return $columns;
    }

    public function mostra_colonna_utenti( $val, $column_name, $user_id ) {
        if ( $column_name !== 'varalux_approved' ) {
            return $val;
        }
        $approvato = get_user_meta( $user_id, self::USER_META_APPROVED, true );
        $nonce     = wp_create_nonce( 'varalux_toggle_' . $user_id );
        if ( $approvato === 'yes' ) {
            return '<span style="color:green;font-weight:bold;">Approvato</span> '
                 . '<a href="#" class="varalux-toggle-approval" data-user="' . intval( $user_id ) . '" '
                 . 'data-nonce="' . $nonce . '" data-action="disapprova" '
                 . 'style="color:#a00;font-size:12px;">[revoca]</a>';
        }
        return '<span style="color:#a00;">Non approvato</span> '
             . '<a href="#" class="varalux-toggle-approval" data-user="' . intval( $user_id ) . '" '
             . 'data-nonce="' . $nonce . '" data-action="approva" '
             . 'style="color:green;font-size:12px;">[approva]</a>';
    }

    public function mostra_campo_approvazione( $user ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        if ( get_option( self::OPTION_B2B_ENABLED, 'no' ) !== 'yes' ) {
            return;
        }
        $approvato         = get_user_meta( $user->ID, self::USER_META_APPROVED, true );
        $listino           = get_user_meta( $user->ID, self::USER_META_LISTINO, true );
        $hide_lp           = get_user_meta( $user->ID, self::USER_META_HIDE_LASTPRICE, true );
        $campi_disponibili = self::get_campi_registrazione_disponibili();
        ?>
        <h3>Varalux B2B</h3>
        <table class="form-table">
            <tr>
                <th><label for="varalux_b2b_approved">Utente approvato B2B</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="varalux_b2b_approved" id="varalux_b2b_approved"
                               value="yes" <?php checked( $approvato, 'yes' ); ?> />
                        L'utente puo vedere i prezzi e acquistare prodotti
                    </label>
                </td>
            </tr>
            <tr>
                <th><label for="varalux_b2b_listino">Listino assegnato</label></th>
                <td>
                    <select name="varalux_b2b_listino" id="varalux_b2b_listino">
                        <option value="" <?php selected( $listino, '' ); ?>>Prezzo base</option>
                        <option value="1" <?php selected( $listino, '1' ); ?>>Listino 1</option>
                        <option value="2" <?php selected( $listino, '2' ); ?>>Listino 2</option>
                        <option value="3" <?php selected( $listino, '3' ); ?>>Listino 3</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="varalux_hide_last_price">Nascondi ultimo prezzo</label></th>
                <td>
                    <label>
                        <input type="checkbox" name="varalux_hide_last_price" id="varalux_hide_last_price"
                               value="yes" <?php checked( $hide_lp, 'yes' ); ?> />
                        Non mostrare l'ultimo prezzo applicato a questo utente
                    </label>
                </td>
            </tr>
            <?php foreach ( $campi_disponibili as $campo_key => $label ) :
                $valore = get_user_meta( $user->ID, $campo_key, true );
                if ( ! empty( $valore ) ) : ?>
            <tr>
                <th><?php echo esc_html( $label ); ?></th>
                <td><?php echo esc_html( $valore ); ?></td>
            </tr>
                <?php endif;
            endforeach; ?>
        </table>
        <?php
    }

    public function salva_campo_approvazione( $user_id ) {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $val = ! empty( $_POST['varalux_b2b_approved'] ) ? 'yes' : 'no';
        update_user_meta( $user_id, self::USER_META_APPROVED, $val );

        $listino = isset( $_POST['varalux_b2b_listino'] ) ? sanitize_text_field( $_POST['varalux_b2b_listino'] ) : '';
        update_user_meta( $user_id, self::USER_META_LISTINO, $listino );

        $hide_lp = ! empty( $_POST['varalux_hide_last_price'] ) ? 'yes' : 'no';
        update_user_meta( $user_id, self::USER_META_HIDE_LASTPRICE, $hide_lp );
    }

    public function ajax_toggle_approvazione() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }
        $user_id = isset( $_POST['user_id'] ) ? intval( $_POST['user_id'] ) : 0;
        $azione  = isset( $_POST['azione'] ) ? sanitize_text_field( $_POST['azione'] ) : '';
        if ( ! $user_id || ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_toggle_' . $user_id ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }
        $nuovo_stato = ( $azione === 'approva' ) ? 'yes' : 'no';
        update_user_meta( $user_id, self::USER_META_APPROVED, $nuovo_stato );
        wp_send_json_success( array(
            'stato'   => $nuovo_stato,
            'message' => ( $nuovo_stato === 'yes' ) ? 'Utente approvato' : 'Approvazione revocata',
        ) );
    }

    public function aggiungi_metabox_riepilogo_ordine() {
        add_meta_box(
            'varalux_order_summary',
            'Varalux - Riepilogo ordine e sconti',
            array( $this, 'mostra_metabox_riepilogo_ordine' ),
            'shop_order',
            'side',
            'high'
        );
        add_meta_box(
            'varalux_order_summary',
            'Varalux - Riepilogo ordine e sconti',
            array( $this, 'mostra_metabox_riepilogo_ordine' ),
            'woocommerce_page_wc-orders',
            'side',
            'high'
        );
    }

    public function mostra_metabox_riepilogo_ordine( $post_or_order ) {
        $order = $post_or_order instanceof WP_Post ? wc_get_order( $post_or_order->ID ) : $post_or_order;
        if ( ! $order ) {
            return;
        }
        $order_id         = $order->get_id();
        $items            = $order->get_items();
        $totale_originale = 0;
        $totale_attuale   = 0;
        $ha_modifiche     = false;

        $note_ordine = $order->get_meta( '_varalux_note_ordine', true );
        if ( ! empty( $note_ordine ) ) {
            echo '<div style="background:#fffbeb;border-left:4px solid #f59e0b;padding:10px 12px;margin-bottom:12px;border-radius:0 6px 6px 0;">';
            echo '<p style="margin:0 0 4px 0;font-size:12px;font-weight:600;color:#92400e;">NOTE ORDINE CLIENTE:</p>';
            echo '<p style="margin:0;font-size:12px;color:#78350f;line-height:1.5;">' . nl2br( esc_html( $note_ordine ) ) . '</p>';
            echo '</div>';
        }

        echo '<div style="margin-bottom:12px;">';
        echo '<p style="font-size:13px;color:#6b7280;margin-bottom:8px;">Confronto prezzi e quantità originali vs attuali:</p>';
        echo '<table style="width:100%;font-size:12px;border-collapse:collapse;">';
        echo '<thead><tr style="border-bottom:1px solid #e5e7eb;"><th style="text-align:left;padding:4px 0;">Prodotto</th><th style="text-align:right;padding:4px 0;">Orig.</th><th style="text-align:right;padding:4px 0;">Attuale</th></tr></thead>';
        echo '<tbody>';

        foreach ( $items as $item ) {
            $product_name     = $item->get_name();
            $qty_originale    = $item->get_meta( '_varalux_qty_originale', true );
            $prezzo_originale = $item->get_meta( '_varalux_prezzo_originale', true );
            $qty_attuale      = $item->get_quantity();
            $prezzo_attuale   = $item->get_total() / max( 1, $qty_attuale );

            if ( empty( $qty_originale ) ) {
                $qty_originale = $qty_attuale;
            }
            if ( empty( $prezzo_originale ) ) {
                $prezzo_originale = $prezzo_attuale;
            }

            $subtot_orig  = $qty_originale * $prezzo_originale;
            $subtot_att   = $qty_attuale * $prezzo_attuale;
            $totale_originale += $subtot_orig;
            $totale_attuale   += $subtot_att;

            if ( abs( $subtot_orig - $subtot_att ) > 0.01 ) {
                $ha_modifiche = true;
            }

            $color_orig = '';
            $color_att  = '';
            if ( $subtot_att < $subtot_orig ) {
                $color_att = 'color:#059669;font-weight:600;';
            }

            echo '<tr style="border-bottom:1px solid #f3f4f6;">';
            echo '<td style="padding:6px 0;">' . esc_html( wp_trim_words( $product_name, 3 ) ) . '<br><span style="font-size:11px;color:#9ca3af;">Qty: ' . intval( $qty_originale ) . ' → ' . intval( $qty_attuale ) . '</span></td>';
            echo '<td style="text-align:right;padding:6px 0;' . $color_orig . '">' . wc_price( $subtot_orig ) . '</td>';
            echo '<td style="text-align:right;padding:6px 0;' . $color_att . '">' . wc_price( $subtot_att ) . '</td>';
            echo '</tr>';
        }

        $sconto_totale = $totale_originale - $totale_attuale;
        $color_totale  = '';
        if ( $sconto_totale > 0.01 ) {
            $color_totale = 'background:#dcfce7;color:#059669;';
        }

        echo '<tr style="font-weight:700;border-top:2px solid #0073aa;' . $color_totale . '">';
        echo '<td style="padding:8px 0;">Totale</td>';
        echo '<td style="text-align:right;padding:8px 0;">' . wc_price( $totale_originale ) . '</td>';
        echo '<td style="text-align:right;padding:8px 0;">' . wc_price( $totale_attuale ) . '</td>';
        echo '</tr>';

        if ( $sconto_totale > 0.01 ) {
            echo '<tr style="background:#f0f9ff;color:#1e40af;font-weight:600;">';
            echo '<td colspan="2" style="padding:6px 0;">Sconto applicato</td>';
            echo '<td style="text-align:right;padding:6px 0;">-' . wc_price( $sconto_totale ) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';

        // Link alla pagina revisione ordini
        $review_url = admin_url( 'admin.php?page=varalux-order-review&order_id=' . $order_id );
        echo '<a href="' . esc_url( $review_url ) . '" class="button button-primary" style="width:100%;text-align:center;margin-bottom:8px;display:block;box-sizing:border-box;">&#9999; Modifica prezzi unitari</a>';

        if ( $ha_modifiche || $sconto_totale > 0.01 ) {
            $nonce = wp_create_nonce( 'varalux_send_summary_' . $order_id );
            echo '<button type="button" class="button" id="varalux-send-summary-btn" data-order="' . intval( $order_id ) . '" data-nonce="' . esc_attr( $nonce ) . '" style="width:100%;margin-top:4px;">Invia riepilogo al cliente</button>';
            echo '<p id="varalux-send-summary-msg" style="font-size:12px;margin-top:6px;"></p>';
            echo '<div style="margin-top:10px;">';
            echo '<label for="varalux-admin-note" style="display:block;font-size:12px;font-weight:600;margin-bottom:4px;">Nota aggiuntiva per il cliente:</label>';
            echo '<textarea id="varalux-admin-note" rows="3" style="width:100%;font-size:12px;border:1px solid #d1d5db;border-radius:4px;padding:6px;"></textarea>';
            echo '</div>';
            ?>
            <script>
            (function(){
                var btn = document.getElementById('varalux-send-summary-btn');
                var msg = document.getElementById('varalux-send-summary-msg');
                var noteField = document.getElementById('varalux-admin-note');
                if (!btn) return;
                btn.addEventListener('click', function(){
                    btn.disabled = true;
                    msg.textContent = 'Invio in corso...';
                    msg.style.color = '#666';
                    var fd = new FormData();
                    fd.append('action', 'varalux_invia_riepilogo_ordine');
                    fd.append('order_id', btn.getAttribute('data-order'));
                    fd.append('_wpnonce', btn.getAttribute('data-nonce'));
                    fd.append('admin_note', noteField.value);
                    fetch(ajaxurl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){return r.json();})
                    .then(function(data){
                        msg.textContent = data.success ? data.data.message : (data.data || 'Errore');
                        msg.style.color = data.success ? 'green' : 'red';
                        btn.disabled = false;
                    })
                    .catch(function(){
                        msg.textContent = 'Errore di connessione';
                        msg.style.color = 'red';
                        btn.disabled = false;
                    });
                });
            })();
            </script>
            <?php
        } else {
            echo '<p style="font-size:12px;color:#6b7280;font-style:italic;">Nessuna modifica rilevata rispetto all\'ordine originale.</p>';
        }
    }

    public function ajax_invia_riepilogo_ordine() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }
        $order_id = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
        if ( ! $order_id || ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_send_summary_' . $order_id ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }

        $admin_note = isset( $_POST['admin_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['admin_note'] ) ) : '';
        $order      = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( 'Ordine non trovato.' );
        }

        $sent = $this->invia_email_riepilogo( $order, $admin_note );
        if ( $sent ) {
            $order->add_order_note( 'Email di riepilogo con sconti inviata al cliente.' );
            wp_send_json_success( array( 'message' => 'Email inviata con successo!' ) );
        } else {
            wp_send_json_error( 'Errore durante l\'invio dell\'email.' );
        }
    }

    private function invia_email_riepilogo( $order, $admin_note = '' ) {
        $to = $order->get_billing_email();
        if ( empty( $to ) ) {
            return false;
        }

        $order_id      = $order->get_id();
        $order_number  = $order->get_order_number();
        $items         = $order->get_items();
        $customer_name = $order->get_billing_first_name();

        $subject = 'Riepilogo ordine #' . $order_number . ' - Varalux';

        $totale_originale = 0;
        $totale_attuale   = 0;
        $righe_prodotti   = '';
        $note_ordine      = $order->get_meta( '_varalux_note_ordine', true );

        foreach ( $items as $item ) {
            $product_name     = $item->get_name();
            $qty_originale    = $item->get_meta( '_varalux_qty_originale', true );
            $prezzo_originale = $item->get_meta( '_varalux_prezzo_originale', true );
            $qty_attuale      = $item->get_quantity();
            $prezzo_attuale   = $item->get_total() / max( 1, $qty_attuale );
            $nota             = $item->get_meta( 'NOTE', true );

            if ( empty( $qty_originale ) ) {
                $qty_originale = $qty_attuale;
            }
            if ( empty( $prezzo_originale ) ) {
                $prezzo_originale = $prezzo_attuale;
            }

            $subtot_orig = $qty_originale * $prezzo_originale;
            $subtot_att  = $qty_attuale * $prezzo_attuale;
            $totale_originale += $subtot_orig;
            $totale_attuale   += $subtot_att;

            $sconto_riga = $subtot_orig - $subtot_att;
            $bg_color    = $sconto_riga > 0.01 ? '#dcfce7' : '#fff';

            $righe_prodotti .= '<tr style="border-bottom:1px solid #e5e7eb;background:' . $bg_color . ';">';
            $righe_prodotti .= '<td style="padding:12px 8px;font-size:14px;color:#1f2937;">' . esc_html( $product_name );
            if ( ! empty( $nota ) ) {
                $righe_prodotti .= '<br><span style="font-size:12px;color:#6b7280;font-style:italic;">Nota: ' . esc_html( $nota ) . '</span>';
            }
            $righe_prodotti .= '</td>';
            $righe_prodotti .= '<td style="padding:12px 8px;text-align:center;font-size:14px;color:#374151;">' . intval( $qty_attuale ) . '</td>';
            $righe_prodotti .= '<td style="padding:12px 8px;text-align:right;font-size:14px;color:#374151;">' . wc_price( $prezzo_attuale ) . '</td>';
            $righe_prodotti .= '<td style="padding:12px 8px;text-align:right;font-size:14px;font-weight:600;color:#059669;">' . wc_price( $subtot_att ) . '</td>';
            $righe_prodotti .= '</tr>';

            if ( $sconto_riga > 0.01 ) {
                $righe_prodotti .= '<tr style="background:#f0f9ff;"><td colspan="4" style="padding:6px 8px;font-size:12px;color:#1e40af;text-align:right;"><strong>Sconto applicato: -' . wc_price( $sconto_riga ) . '</strong></td></tr>';
            }
        }

        $sconto_totale = $totale_originale - $totale_attuale;

        $message = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
        </head>
        <body style="margin:0;padding:0;font-family:Arial,sans-serif;background:#f9fafb;">
            <div style="max-width:600px;margin:20px auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 6px rgba(0,0,0,0.1);">
                <div style="background:#0073aa;color:#fff;padding:24px;text-align:center;">
                    <h1 style="margin:0;font-size:24px;">Riepilogo Ordine</h1>
                    <p style="margin:8px 0 0 0;font-size:16px;">Ordine #' . esc_html( $order_number ) . '</p>
                </div>
                <div style="padding:24px;">
                    <p style="font-size:15px;color:#1f2937;margin:0 0 16px 0;">Gentile ' . esc_html( $customer_name ) . ',</p>
                    <p style="font-size:14px;color:#374151;line-height:1.6;margin:0 0 20px 0;">
                        Grazie per il tuo ordine! Abbiamo revisionato le quantita e applicato gli sconti riservati.
                        Di seguito il riepilogo dettagliato:
                    </p>';

        if ( ! empty( $note_ordine ) ) {
            $message .= '<div style="background:#e0f2fe;border-left:4px solid #0284c7;padding:12px 16px;margin-bottom:20px;border-radius:0 8px 8px 0;">
                <p style="margin:0 0 4px 0;font-size:12px;font-weight:600;color:#075985;">LE TUE NOTE:</p>
                <p style="margin:0;font-size:13px;color:#0c4a6e;line-height:1.5;">' . nl2br( esc_html( $note_ordine ) ) . '</p>
            </div>';
        }

        if ( ! empty( $admin_note ) ) {
            $message .= '<div style="background:#fffbeb;border-left:4px solid #f59e0b;padding:12px 16px;margin-bottom:20px;border-radius:0 8px 8px 0;">
                <p style="margin:0 0 4px 0;font-size:12px;font-weight:600;color:#92400e;">NOTA DA VARALUX:</p>
                <p style="margin:0;font-size:13px;color:#92400e;line-height:1.5;">' . nl2br( esc_html( $admin_note ) ) . '</p>
            </div>';
        }

        $message .= '
                    <table style="width:100%;border-collapse:collapse;margin-bottom:20px;">
                        <thead>
                            <tr style="background:#f3f4f6;border-bottom:2px solid #0073aa;">
                                <th style="padding:10px 8px;text-align:left;font-size:13px;color:#374151;">Prodotto</th>
                                <th style="padding:10px 8px;text-align:center;font-size:13px;color:#374151;">Qty</th>
                                <th style="padding:10px 8px;text-align:right;font-size:13px;color:#374151;">Prezzo</th>
                                <th style="padding:10px 8px;text-align:right;font-size:13px;color:#374151;">Totale</th>
                            </tr>
                        </thead>
                        <tbody>
                            ' . $righe_prodotti . '
                        </tbody>
                    </table>

                    <div style="background:#f9fafb;border-radius:8px;padding:16px;margin-bottom:20px;">
                        <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:14px;color:#6b7280;">
                            <span>Subtotale:</span>
                            <span>' . wc_price( $totale_attuale ) . '</span>
                        </div>';

        if ( $sconto_totale > 0.01 ) {
            $message .= '
                        <div style="display:flex;justify-content:space-between;padding:6px 0;font-size:15px;color:#059669;font-weight:600;">
                            <span>Sconto totale applicato:</span>
                            <span>-' . wc_price( $sconto_totale ) . '</span>
                        </div>';
        }

        $message .= '
                        <div style="display:flex;justify-content:space-between;padding:12px 0 0 0;font-size:18px;font-weight:700;color:#0073aa;border-top:2px solid #0073aa;margin-top:8px;">
                            <span>Totale ordine:</span>
                            <span>' . wc_price( $order->get_total() ) . '</span>
                        </div>
                    </div>

                    <p style="font-size:13px;color:#6b7280;line-height:1.6;margin:0;">
                        Il pagamento sara effettuato alla consegna. Riceverai una conferma di spedizione appena il tuo ordine sara in viaggio.
                    </p>
                </div>
                <div style="background:#f3f4f6;padding:16px;text-align:center;">
                    <p style="margin:0;font-size:12px;color:#9ca3af;">Grazie per aver scelto Varalux</p>
                </div>
            </div>
        </body>
        </html>';

        $headers = array( 'Content-Type: text/html; charset=UTF-8' );
        return wp_mail( $to, $subject, $message, $headers );
    }
}