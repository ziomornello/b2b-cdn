<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Imballo {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_quantity_input_args', array( $this, 'modifica_args_quantita' ), 10, 2 );
        add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'valida_quantita_carrello' ), 10, 3 );
        add_filter( 'woocommerce_update_cart_validation', array( $this, 'valida_aggiornamento_carrello' ), 10, 4 );
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'mostra_pannello_imballo' ) );
        add_action( 'woocommerce_before_add_to_cart_button', array( $this, 'campo_nota_singolo' ), 15 );
        add_action( 'wp_head', array( $this, 'stili_imballo' ) );
        add_action( 'wp_footer', array( $this, 'script_imballo_frontend' ) );
        add_filter( 'woocommerce_get_item_data', array( $this, 'mostra_info_imballo_carrello' ), 10, 2 );

        add_action( 'woocommerce_after_shop_loop_item', array( $this, 'mostra_pannello_loop' ), 8 );
        add_action( 'wp_ajax_varalux_loop_update_cart', array( $this, 'ajax_loop_update_cart' ) );
        add_action( 'wp_ajax_nopriv_varalux_loop_update_cart', array( $this, 'ajax_loop_update_cart' ) );
    }

    public function modifica_args_quantita( $args, $product ) {
        $pid = $product->get_id();
        $imballo = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true ) );
        $mostra  = Varalux_Custom_Fields::prodotto_mostra_cartoni( $pid );

        if ( $mostra && $imballo > 0 ) {
            $args['min_value']   = $imballo;
            $args['step']        = $imballo;
            $args['input_value'] = $imballo;
        }

        return $args;
    }

    public function valida_quantita_carrello( $passed, $product_id, $quantity ) {
        return $this->controlla_quantita_valida( $passed, $product_id, $quantity );
    }

    public function valida_aggiornamento_carrello( $passed, $cart_item_key, $values, $quantity ) {
        $product_id = $values['product_id'];
        return $this->controlla_quantita_valida( $passed, $product_id, $quantity );
    }

    private function controlla_quantita_valida( $passed, $product_id, $quantity ) {
        $mostra_imballo = Varalux_Custom_Fields::prodotto_mostra_cartoni( $product_id );
        $mostra_sotto   = Varalux_Custom_Fields::prodotto_mostra_sottoimballo( $product_id );

        if ( ! $mostra_imballo && ! $mostra_sotto ) {
            return $passed;
        }

        $imballo      = intval( get_post_meta( $product_id, Varalux_Custom_Fields::META_IMBALLO, true ) );
        $sottoimballo = intval( get_post_meta( $product_id, Varalux_Custom_Fields::META_SOTTOIMBALLO, true ) );
        $qty          = intval( $quantity );

        if ( $qty <= 0 ) {
            return false;
        }

        if ( $mostra_sotto && $sottoimballo > 0 ) {
            if ( $qty % $sottoimballo !== 0 ) {
                return false;
            }
        } elseif ( $mostra_imballo && $imballo > 0 ) {
            if ( $qty % $imballo !== 0 ) {
                return false;
            }
        }

        return $passed;
    }

    public function mostra_pannello_imballo() {
        global $product;
        if ( ! $product ) {
            return;
        }

        $pid          = $product->get_id();
        $imballo      = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true ) );
        $sottoimballo = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_SOTTOIMBALLO, true ) );

        $mostra_cartoni = Varalux_Custom_Fields::prodotto_mostra_cartoni( $pid );
        $mostra_sotto   = Varalux_Custom_Fields::prodotto_mostra_sottoimballo( $pid );

        if ( ! $mostra_cartoni && ! $mostra_sotto ) {
            return;
        }

        $prezzo = floatval( $product->get_price() );
        $last_price = Varalux_B2B::get_ultimo_prezzo_utente( $pid );
        $currency = get_woocommerce_currency_symbol();

        echo '<div class="varalux-qty-panel" data-price="' . esc_attr( $prezzo ) . '" data-currency="' . esc_attr( $currency ) . '">';

        if ( $last_price !== false ) {
            echo '<div class="varalux-last-price">';
            echo '<span>Ultimo prezzo applicato: <strong>' . wp_kses_post( wc_price( $last_price ) ) . '</strong></span>';
            echo '</div>';
        }

        if ( $mostra_cartoni ) {
            echo '<div class="varalux-qty-row">';
            echo '<div class="varalux-qty-label">';
            echo '<div class="varalux-qty-text">';
            echo '<strong>Imballo</strong>';
            echo '<span class="varalux-qty-detail">' . intval( $imballo ) . ' pezzi per imballo</span>';
            echo '</div>';
            echo '</div>';
            echo '<div class="varalux-qty-right">';
            echo '<div class="varalux-qty-controls">';
            echo '<button type="button" class="varalux-qty-btn varalux-qty-minus" data-step="' . intval( $imballo ) . '">-</button>';
            echo '<span class="varalux-qty-count" data-step="' . intval( $imballo ) . '">0</span>';
            echo '<button type="button" class="varalux-qty-btn varalux-qty-plus" data-step="' . intval( $imballo ) . '">+</button>';
            echo '</div>';
            echo '<span class="varalux-qty-row-price" data-step="' . intval( $imballo ) . '"></span>';
            echo '</div>';
            echo '</div>';
        }

        if ( $mostra_sotto ) {
            echo '<div class="varalux-qty-row">';
            echo '<div class="varalux-qty-label">';
            echo '<div class="varalux-qty-text">';
            echo '<strong>Sottoimballo</strong>';
            echo '<span class="varalux-qty-detail">' . intval( $sottoimballo ) . ' pezzi per sottoimballo</span>';
            echo '</div>';
            echo '</div>';
            echo '<div class="varalux-qty-right">';
            echo '<div class="varalux-qty-controls">';
            echo '<button type="button" class="varalux-qty-btn varalux-qty-minus" data-step="' . intval( $sottoimballo ) . '">-</button>';
            echo '<span class="varalux-qty-count" data-step="' . intval( $sottoimballo ) . '">0</span>';
            echo '<button type="button" class="varalux-qty-btn varalux-qty-plus" data-step="' . intval( $sottoimballo ) . '">+</button>';
            echo '</div>';
            echo '<span class="varalux-qty-row-price" data-step="' . intval( $sottoimballo ) . '"></span>';
            echo '</div>';
            echo '</div>';
        }

        echo '<div class="varalux-qty-total">';
        echo '<div class="varalux-qty-total-left">';
        echo '<span class="varalux-qty-total-label">Totale pezzi:</span>';
        echo '<span class="varalux-qty-total-value">0</span>';
        echo '</div>';
        echo '<span class="varalux-qty-total-price"></span>';
        echo '</div>';

        echo '</div>';
    }

    public function campo_nota_singolo() {
        $b2b = Varalux_B2B::get_instance();
        if ( ! $b2b->utente_puo_vedere_prezzi() ) {
            return;
        }
        echo '<div class="varalux-note-field" style="margin:12px 0 8px 0;">';
        echo '<label for="varalux_nota_articolo" style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:6px;">Nota per questo articolo</label>';
        echo '<textarea name="varalux_nota_articolo" id="varalux_nota_articolo" rows="2" placeholder="Inserisci una nota opzionale..." style="width:100%;border:1px solid #d1d5db;border-radius:8px;padding:10px 12px;font-size:13px;resize:vertical;"></textarea>';
        echo '</div>';
    }

    public function mostra_pannello_loop() {
        global $product;
        if ( ! $product ) {
            return;
        }

        $b2b = Varalux_B2B::get_instance();
        if ( ! $b2b->utente_puo_vedere_prezzi() ) {
            return;
        }

        $pid     = $product->get_id();
        $imballo = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true ) );

        $mostra_cartoni = Varalux_Custom_Fields::prodotto_mostra_cartoni( $pid );

        if ( ! $mostra_cartoni || $imballo <= 0 ) {
            return;
        }

        $nonce  = wp_create_nonce( 'varalux_loop_cart' );
        $prezzo = floatval( $product->get_price() );
        $currency = get_woocommerce_currency_symbol();

        remove_action( 'woocommerce_after_shop_loop_item', 'woocommerce_template_loop_add_to_cart', 10 );

        echo '<div class="varalux-loop-panel" data-product="' . intval( $pid ) . '" data-step="' . intval( $imballo ) . '" data-nonce="' . esc_attr( $nonce ) . '" data-price="' . esc_attr( $prezzo ) . '" data-currency="' . esc_attr( $currency ) . '">';
        echo '<div class="varalux-loop-row">';
        echo '<div class="varalux-loop-controls">';
        echo '<button type="button" class="varalux-loop-btn varalux-loop-minus">-</button>';
        echo '<span class="varalux-loop-count">0</span>';
        echo '<button type="button" class="varalux-loop-btn varalux-loop-plus">+</button>';
        echo '</div>';
        echo '<span class="varalux-loop-label">x' . intval( $imballo ) . ' pz</span>';
        echo '<span class="varalux-loop-status"></span>';
        echo '</div>';
        echo '<div class="varalux-loop-price-row">';
        echo '<span class="varalux-loop-line-price"></span>';
        echo '</div>';
        echo '</div>';
    }

    public function ajax_loop_update_cart() {
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'varalux_loop_cart' ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }
        $product_id = intval( $_POST['product_id'] );
        $quantity   = intval( $_POST['quantity'] );

        if ( $product_id <= 0 ) {
            wp_send_json_error( 'Dati non validi.' );
        }

        $cart = WC()->cart->get_cart();
        $found_key = false;
        foreach ( $cart as $key => $item ) {
            if ( $item['product_id'] === $product_id ) {
                $found_key = $key;
                break;
            }
        }

        if ( $quantity <= 0 ) {
            if ( $found_key ) {
                WC()->cart->remove_cart_item( $found_key );
            }
        } else {
            if ( $found_key ) {
                WC()->cart->set_quantity( $found_key, $quantity );
            } else {
                WC()->cart->add_to_cart( $product_id, $quantity );
            }
        }

        $count = WC()->cart->get_cart_contents_count();
        wp_send_json_success( array( 'cart_count' => $count ) );
    }

    public function stili_imballo() {
        if ( ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() && ! is_cart() ) {
            return;
        }
        ?>
        <style>
        .varalux-qty-panel {
            background: #f9fafb;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin: 20px auto 16px auto;
            max-width: 500px;
            width: 100%;
            box-sizing: border-box;
            clear: both;
        }
        .varalux-last-price {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 8px;
            padding: 10px 14px;
            margin-bottom: 16px;
            font-size: 13px;
            color: #1e40af;
        }
        .varalux-qty-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e5e7eb;
        }
        .varalux-qty-row:last-of-type {
            border-bottom: none;
        }
        .varalux-qty-label {
            display: flex;
            align-items: center;
            gap: 10px;
            flex: 1;
        }
        .varalux-qty-text {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .varalux-qty-text strong {
            font-size: 14px;
            color: #1f2937;
        }
        .varalux-qty-detail {
            font-size: 12px;
            color: #6b7280;
        }
        .varalux-qty-right {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }
        .varalux-qty-row-price {
            font-size: 13px;
            font-weight: 700;
            color: #1f2937;
            min-width: 65px;
            text-align: right;
        }
        .varalux-qty-controls {
            display: flex;
            align-items: center;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            overflow: hidden;
        }
        .varalux-qty-btn {
            width: 38px;
            height: 38px;
            border: none;
            background: #fff;
            font-size: 18px;
            font-weight: 600;
            color: #374151;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.12s, color 0.12s;
            padding: 0;
            line-height: 1;
        }
        .varalux-qty-btn:hover {
            background: #0073aa;
            color: #fff;
        }
        .varalux-qty-count {
            min-width: 42px;
            text-align: center;
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            padding: 8px 2px;
        }
        .varalux-qty-total {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 2px solid #0073aa;
        }
        .varalux-qty-total-left {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .varalux-qty-total-label {
            font-size: 14px;
            font-weight: 600;
            color: #374151;
        }
        .varalux-qty-total-value {
            font-size: 20px;
            font-weight: 800;
            color: #0073aa;
        }
        .varalux-qty-total-price {
            font-size: 16px;
            font-weight: 800;
            color: #059669;
        }
        .single-product .varalux-qty-panel ~ .quantity,
        .single-product form.cart .quantity {
            position: absolute !important;
            opacity: 0 !important;
            width: 0 !important;
            height: 0 !important;
            overflow: hidden !important;
            pointer-events: none !important;
        }
        .varalux-note-field {
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }

        .woocommerce ul.products li.product .price {
            margin-bottom: 10px !important;
        }
        .varalux-loop-panel {
            padding: 4px 0 2px 0;
            margin-top: 8px;
            width: 100%;
            box-sizing: border-box;
        }
        .varalux-loop-row {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .varalux-loop-controls {
            display: flex;
            align-items: center;
            background: #fff;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            overflow: hidden;
        }
        .varalux-loop-btn {
            width: 26px;
            height: 26px;
            border: none;
            background: #fff;
            font-size: 14px;
            font-weight: 700;
            color: #374151;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            line-height: 1;
            transition: background 0.12s, color 0.12s;
        }
        .varalux-loop-btn:hover {
            background: #0073aa;
            color: #fff;
        }
        .varalux-loop-count {
            min-width: 26px;
            text-align: center;
            font-size: 12px;
            font-weight: 700;
            color: #1f2937;
            border-left: 1px solid #e5e7eb;
            border-right: 1px solid #e5e7eb;
            padding: 3px 2px;
        }
        .varalux-loop-label {
            font-size: 10px;
            color: #6b7280;
            white-space: nowrap;
        }
        .varalux-loop-price-row {
            min-height: 18px;
        }
        .varalux-loop-line-price {
            font-size: 13px;
            font-weight: 700;
            color: #059669;
            display: block;
            text-align: right;
        }
        .varalux-loop-status {
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
            flex-shrink: 0;
        }
        .varalux-loop-status.varalux-ok {
            color: #059669;
        }
        .varalux-loop-status.varalux-loading {
            color: #6b7280;
        }
        .woocommerce ul.products li.product .varalux-loop-panel ~ .button.add_to_cart_button,
        .woocommerce ul.products li.product .varalux-loop-panel ~ .ajax_add_to_cart,
        .woocommerce ul.products li.product .varalux-loop-panel ~ a.added_to_cart {
            display: none !important;
        }

        @media (max-width: 768px) {
            .varalux-qty-panel {
                padding: 14px;
                margin: 14px auto 12px auto;
            }
            .varalux-qty-row {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
                padding: 14px 0;
            }
            .varalux-qty-right {
                align-self: stretch;
                justify-content: space-between;
            }
            .varalux-qty-btn {
                width: 48px;
                height: 48px;
                font-size: 22px;
            }
            .varalux-qty-count {
                min-width: 56px;
                font-size: 18px;
                padding: 12px 4px;
            }
            .varalux-qty-row-price {
                font-size: 15px;
                min-width: 80px;
            }
            .varalux-qty-total-value {
                font-size: 22px;
            }
            .varalux-qty-total-price {
                font-size: 18px;
            }

            .varalux-loop-panel {
                padding: 8px 0 4px 0;
                margin-top: 10px;
            }
            .varalux-loop-row {
                gap: 10px;
                flex-wrap: wrap;
                justify-content: flex-start;
            }
            .varalux-loop-btn {
                width: 40px;
                height: 40px;
                font-size: 20px;
            }
            .varalux-loop-count {
                min-width: 44px;
                font-size: 16px;
                padding: 8px 4px;
            }
            .varalux-loop-label {
                font-size: 12px;
            }
            .varalux-loop-line-price {
                font-size: 15px;
                text-align: left;
                margin-top: 4px;
            }

            .woocommerce ul.products li.product {
                padding-bottom: 20px !important;
                margin-bottom: 10px !important;
                border-bottom: 1px solid #e5e7eb !important;
            }
            .woocommerce ul.products li.product .price {
                font-size: 15px !important;
                margin-bottom: 8px !important;
                display: block !important;
                clear: both !important;
            }
        }
        </style>
        <?php
    }

    public function mostra_info_imballo_carrello( $item_data, $cart_item ) {
        $pid = $cart_item['product_id'];
        $imballo      = get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true );
        $sottoimballo = get_post_meta( $pid, Varalux_Custom_Fields::META_SOTTOIMBALLO, true );

        if ( $imballo && intval( $imballo ) > 0 ) {
            $qty = $cart_item['quantity'];
            $n_imballi = floor( $qty / intval( $imballo ) );
            $resto = $qty % intval( $imballo );
            if ( $n_imballi > 0 ) {
                $item_data[] = array(
                    'key'   => 'Imballo',
                    'value' => $n_imballi . ' x ' . intval( $imballo ) . ' pz',
                );
            }
            if ( $resto > 0 && $sottoimballo && intval( $sottoimballo ) > 0 ) {
                $n_sotto = floor( $resto / intval( $sottoimballo ) );
                if ( $n_sotto > 0 ) {
                    $item_data[] = array(
                        'key'   => 'Sottoimballo',
                        'value' => $n_sotto . ' x ' . intval( $sottoimballo ) . ' pz',
                    );
                }
            }
        }

        return $item_data;
    }

    public function script_imballo_frontend() {
        if ( ! is_product() && ! is_shop() && ! is_product_category() && ! is_product_tag() && ! is_cart() ) {
            return;
        }
        $ajax_url = admin_url( 'admin-ajax.php' );
        ?>
        <script type="text/javascript">
        (function() {
            var panel = document.querySelector('.varalux-qty-panel');
            if (panel) {
                var unitPrice = parseFloat(panel.getAttribute('data-price')) || 0;
                var currency = panel.getAttribute('data-currency') || '';

                function formatPrice(val) {
                    return currency + ' ' + val.toFixed(2).replace('.', ',');
                }

                function updateTotal() {
                    var counts = panel.querySelectorAll('.varalux-qty-count');
                    var total = 0;
                    counts.forEach(function(c) {
                        total += parseInt(c.textContent, 10) || 0;
                    });
                    var totalEl = panel.querySelector('.varalux-qty-total-value');
                    if (totalEl) totalEl.textContent = total;

                    var totalPriceEl = panel.querySelector('.varalux-qty-total-price');
                    if (totalPriceEl) {
                        totalPriceEl.textContent = total > 0 ? formatPrice(total * unitPrice) : '';
                    }

                    panel.querySelectorAll('.varalux-qty-row').forEach(function(row) {
                        var countEl = row.querySelector('.varalux-qty-count');
                        var priceEl = row.querySelector('.varalux-qty-row-price');
                        if (countEl && priceEl) {
                            var rowQty = parseInt(countEl.textContent, 10) || 0;
                            priceEl.textContent = rowQty > 0 ? formatPrice(rowQty * unitPrice) : '';
                        }
                    });

                    var form = panel.closest('form');
                    if (!form) form = document;
                    var input = form.querySelector('input.qty, input[name="quantity"]');
                    if (input) {
                        var minVal = parseInt(input.getAttribute('min'), 10) || 1;
                        input.value = total > 0 ? total : minVal;
                        input.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                }

                panel.addEventListener('click', function(e) {
                    var btn = e.target.closest('.varalux-qty-btn');
                    if (!btn) return;
                    e.preventDefault();

                    var step = parseInt(btn.getAttribute('data-step'), 10);
                    if (isNaN(step) || step <= 0) return;

                    var row = btn.closest('.varalux-qty-controls');
                    var countEl = row.querySelector('.varalux-qty-count');
                    var current = parseInt(countEl.textContent, 10) || 0;

                    if (btn.classList.contains('varalux-qty-plus')) {
                        countEl.textContent = current + step;
                    } else if (btn.classList.contains('varalux-qty-minus')) {
                        var newVal = current - step;
                        countEl.textContent = newVal >= 0 ? newVal : 0;
                    }

                    updateTotal();
                });

                updateTotal();
            }

            var ajaxUrl = '<?php echo esc_js( $ajax_url ); ?>';
            var loopTimers = {};

            document.querySelectorAll('.varalux-loop-panel').forEach(function(lp) {
                var pid = lp.getAttribute('data-product');
                var step = parseInt(lp.getAttribute('data-step'), 10) || 1;
                var nonce = lp.getAttribute('data-nonce');
                var unitPrice = parseFloat(lp.getAttribute('data-price')) || 0;
                var cur = lp.getAttribute('data-currency') || '';
                var countEl = lp.querySelector('.varalux-loop-count');
                var statusEl = lp.querySelector('.varalux-loop-status');
                var linePriceEl = lp.querySelector('.varalux-loop-line-price');

                function updateLinePrice() {
                    var qty = parseInt(countEl.textContent, 10) || 0;
                    if (linePriceEl) {
                        linePriceEl.textContent = qty > 0 ? (cur + ' ' + (qty * unitPrice).toFixed(2).replace('.', ',')) : '';
                    }
                }

                function sendUpdate() {
                    var qty = parseInt(countEl.textContent, 10) || 0;
                    statusEl.textContent = '...';
                    statusEl.className = 'varalux-loop-status varalux-loading';

                    var fd = new FormData();
                    fd.append('action', 'varalux_loop_update_cart');
                    fd.append('product_id', pid);
                    fd.append('quantity', qty);
                    fd.append('nonce', nonce);

                    fetch(ajaxUrl, { method: 'POST', body: fd })
                        .then(function(r) { return r.json(); })
                        .then(function(res) {
                            if (res.success) {
                                if (qty > 0) {
                                    statusEl.innerHTML = '&#10003;';
                                    statusEl.className = 'varalux-loop-status varalux-ok';
                                } else {
                                    statusEl.textContent = '';
                                    statusEl.className = 'varalux-loop-status';
                                }
                                var cc = document.querySelector('.cart-contents .count, .cart-count, .site-header-cart .count');
                                if (cc) cc.textContent = res.data.cart_count;
                            } else {
                                statusEl.textContent = '';
                                statusEl.className = 'varalux-loop-status';
                            }
                        })
                        .catch(function() {
                            statusEl.textContent = '';
                            statusEl.className = 'varalux-loop-status';
                        });
                }

                lp.addEventListener('click', function(e) {
                    var btn = e.target.closest('.varalux-loop-btn');
                    if (!btn) return;
                    e.preventDefault();
                    e.stopPropagation();

                    var current = parseInt(countEl.textContent, 10) || 0;
                    if (btn.classList.contains('varalux-loop-plus')) {
                        countEl.textContent = current + step;
                    } else {
                        countEl.textContent = Math.max(0, current - step);
                    }

                    updateLinePrice();
                    clearTimeout(loopTimers[pid]);
                    loopTimers[pid] = setTimeout(sendUpdate, 500);
                });
            });
        })();
        </script>
        <?php
    }
}