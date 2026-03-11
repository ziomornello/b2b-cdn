<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Customer_Dashboard {

    const ORDER_META_CONFIRMED = '_varalux_customer_confirmed';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_account_menu_items', array( $this, 'menu_items' ), 10, 1 );
        add_action( 'woocommerce_account_varalux-ordini_endpoint', array( $this, 'render_dashboard' ) );
        add_action( 'init', array( $this, 'registra_endpoint' ) );
        add_action( 'wp_ajax_varalux_conferma_ordine', array( $this, 'ajax_conferma_ordine' ) );
        add_action( 'wp_head', array( $this, 'stili_dashboard' ) );

        add_action( 'woocommerce_admin_order_data_after_billing_address', array( $this, 'mostra_stato_conferma_admin' ), 10, 1 );
    }

    public function registra_endpoint() {
        add_rewrite_endpoint( 'varalux-ordini', EP_PAGES );
    }

    public function menu_items( $items ) {
        $new_items = array();
        foreach ( $items as $key => $label ) {
            $new_items[ $key ] = $label;
            if ( $key === 'orders' ) {
                $new_items['varalux-ordini'] = 'I Miei Ordini';
            }
        }
        return $new_items;
    }

    public function stili_dashboard() {
        if ( ! is_account_page() ) {
            return;
        }
        ?>
        <style>
        .varalux-dashboard {
            max-width: 100%;
        }
        .varalux-dashboard-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 16px;
            border-bottom: 2px solid #0073aa;
        }
        .varalux-dashboard-header h2 {
            font-size: 22px;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        .varalux-order-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 16px;
            transition: box-shadow 0.2s;
        }
        .varalux-order-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .varalux-order-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 14px;
            flex-wrap: wrap;
            gap: 10px;
        }
        .varalux-order-number {
            font-size: 16px;
            font-weight: 700;
            color: #0073aa;
        }
        .varalux-order-date {
            font-size: 13px;
            color: #6b7280;
        }
        .varalux-order-status {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .varalux-status-on-hold { background: #fef3c7; color: #92400e; }
        .varalux-status-processing { background: #dbeafe; color: #1e40af; }
        .varalux-status-completed { background: #dcfce7; color: #166534; }
        .varalux-status-cancelled { background: #fee2e2; color: #991b1b; }
        .varalux-status-pending { background: #f3f4f6; color: #374151; }

        .varalux-order-items {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .varalux-order-items th {
            font-size: 12px;
            font-weight: 600;
            color: #6b7280;
            text-align: left;
            padding: 6px 8px;
            border-bottom: 1px solid #e5e7eb;
        }
        .varalux-order-items td {
            font-size: 13px;
            color: #374151;
            padding: 8px;
            border-bottom: 1px solid #f3f4f6;
        }
        .varalux-order-items .text-right {
            text-align: right;
        }
        .varalux-order-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 12px;
            border-top: 1px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 10px;
        }
        .varalux-order-total {
            font-size: 16px;
            font-weight: 700;
            color: #1f2937;
        }
        .varalux-btn-confirm {
            display: inline-block;
            padding: 10px 24px;
            background: #059669;
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s, transform 0.1s;
        }
        .varalux-btn-confirm:hover {
            background: #047857;
            transform: translateY(-1px);
        }
        .varalux-btn-confirm:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
        }
        .varalux-confirmed-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 8px 16px;
            background: #dcfce7;
            color: #166534;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
        }
        .varalux-order-note {
            background: #f0f9ff;
            border-left: 3px solid #0284c7;
            padding: 8px 12px;
            margin-bottom: 14px;
            border-radius: 0 6px 6px 0;
            font-size: 13px;
            color: #0c4a6e;
        }
        @media (max-width: 600px) {
            .varalux-order-card {
                padding: 14px;
            }
            .varalux-order-top {
                flex-direction: column;
                gap: 6px;
            }
            .varalux-order-items th,
            .varalux-order-items td {
                font-size: 12px;
                padding: 6px 4px;
            }
            .varalux-order-footer {
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .varalux-btn-confirm {
                width: 100%;
                text-align: center;
            }
        }
        </style>
        <?php
    }

    public function render_dashboard() {
        $user_id = get_current_user_id();
        if ( ! $user_id ) {
            echo '<p>Devi effettuare il login.</p>';
            return;
        }

        $orders = wc_get_orders( array(
            'customer_id' => $user_id,
            'limit'       => 20,
            'orderby'     => 'date',
            'order'       => 'DESC',
        ) );

        echo '<div class="varalux-dashboard">';
        echo '<div class="varalux-dashboard-header">';
        echo '<h2>I Miei Ordini</h2>';
        echo '</div>';

        if ( empty( $orders ) ) {
            echo '<p style="color:#6b7280;font-size:14px;">Non hai ancora effettuato ordini.</p>';
            echo '</div>';
            return;
        }

        $ajax_url = admin_url( 'admin-ajax.php' );

        foreach ( $orders as $order ) {
            $order_id = $order->get_id();
            $order_number = $order->get_order_number();
            $status = $order->get_status();
            $date = $order->get_date_created();
            $confirmed = $order->get_meta( self::ORDER_META_CONFIRMED, true );
            $note_ordine = $order->get_meta( '_varalux_note_ordine', true );

            $status_labels = array(
                'on-hold'    => 'In attesa',
                'processing' => 'In lavorazione',
                'completed'  => 'Completato',
                'cancelled'  => 'Annullato',
                'pending'    => 'In sospeso',
            );
            $status_label = isset( $status_labels[ $status ] ) ? $status_labels[ $status ] : ucfirst( $status );
            $status_class = 'varalux-status-' . sanitize_html_class( $status );

            echo '<div class="varalux-order-card">';
            echo '<div class="varalux-order-top">';
            echo '<div>';
            echo '<span class="varalux-order-number">Ordine #' . esc_html( $order_number ) . '</span>';
            echo '<br><span class="varalux-order-date">' . ( $date ? $date->date_i18n( 'd/m/Y H:i' ) : '' ) . '</span>';
            echo '</div>';
            echo '<span class="varalux-order-status ' . $status_class . '">' . esc_html( $status_label ) . '</span>';
            echo '</div>';

            if ( ! empty( $note_ordine ) ) {
                echo '<div class="varalux-order-note">' . nl2br( esc_html( $note_ordine ) ) . '</div>';
            }

            echo '<table class="varalux-order-items">';
            echo '<thead><tr><th>Prodotto</th><th class="text-right">Qty</th><th class="text-right">Prezzo</th><th class="text-right">Totale</th></tr></thead>';
            echo '<tbody>';
            foreach ( $order->get_items() as $item ) {
                $qty = $item->get_quantity();
                $total = $item->get_total();
                $unit = $qty > 0 ? $total / $qty : 0;
                $nota_item = $item->get_meta( 'NOTE', true );
                echo '<tr>';
                echo '<td>' . esc_html( $item->get_name() );
                if ( ! empty( $nota_item ) ) {
                    echo '<br><small style="color:#6b7280;font-style:italic;">Nota: ' . esc_html( $nota_item ) . '</small>';
                }
                echo '</td>';
                echo '<td class="text-right">' . intval( $qty ) . '</td>';
                echo '<td class="text-right">' . wc_price( $unit ) . '</td>';
                echo '<td class="text-right">' . wc_price( $total ) . '</td>';
                echo '</tr>';
            }
            echo '</tbody>';
            echo '</table>';

            echo '<div class="varalux-order-footer">';
            echo '<span class="varalux-order-total">Totale: ' . $order->get_formatted_order_total() . '</span>';

            if ( $confirmed === 'yes' ) {
                echo '<span class="varalux-confirmed-badge">&#10003; Confermato</span>';
            } elseif ( in_array( $status, array( 'on-hold', 'processing', 'pending' ), true ) ) {
                $nonce = wp_create_nonce( 'varalux_confirm_' . $order_id );
                echo '<button type="button" class="varalux-btn-confirm" data-order="' . intval( $order_id ) . '" data-nonce="' . esc_attr( $nonce ) . '">Conferma Ordine</button>';
            }

            echo '</div>';
            echo '</div>';
        }

        echo '</div>';
        ?>
        <script>
        (function(){
            var ajaxUrl = '<?php echo esc_js( $ajax_url ); ?>';
            document.querySelectorAll('.varalux-btn-confirm').forEach(function(btn){
                btn.addEventListener('click', function(){
                    if (!confirm('Confermi che questo ordine va bene?')) return;
                    btn.disabled = true;
                    btn.textContent = 'Invio...';
                    var fd = new FormData();
                    fd.append('action', 'varalux_conferma_ordine');
                    fd.append('order_id', btn.getAttribute('data-order'));
                    fd.append('_wpnonce', btn.getAttribute('data-nonce'));
                    fetch(ajaxUrl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(data){
                        if (data.success) {
                            btn.outerHTML = '<span class="varalux-confirmed-badge">&#10003; Confermato</span>';
                        } else {
                            btn.disabled = false;
                            btn.textContent = 'Conferma Ordine';
                            alert(data.data || 'Errore');
                        }
                    })
                    .catch(function(){
                        btn.disabled = false;
                        btn.textContent = 'Conferma Ordine';
                    });
                });
            });
        })();
        </script>
        <?php
    }

    public function ajax_conferma_ordine() {
        $order_id = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
        if ( ! $order_id || ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_confirm_' . $order_id ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( 'Ordine non trovato.' );
        }

        $user_id = get_current_user_id();
        if ( intval( $order->get_customer_id() ) !== $user_id ) {
            wp_send_json_error( 'Non autorizzato.' );
        }

        $order->update_meta_data( self::ORDER_META_CONFIRMED, 'yes' );
        $order->update_meta_data( '_varalux_confirmed_date', current_time( 'mysql' ) );
        $order->save();
        $order->add_order_note( 'Il cliente ha confermato l\'ordine.' );

        wp_send_json_success( array( 'message' => 'Ordine confermato!' ) );
    }

    public function mostra_stato_conferma_admin( $order ) {
        $confirmed = $order->get_meta( self::ORDER_META_CONFIRMED, true );
        $confirmed_date = $order->get_meta( '_varalux_confirmed_date', true );

        if ( $confirmed === 'yes' ) {
            echo '<p style="margin-top:12px;padding:8px 12px;background:#dcfce7;border-radius:6px;color:#166534;font-weight:600;font-size:13px;">';
            echo '&#10003; Cliente ha confermato l\'ordine';
            if ( $confirmed_date ) {
                echo '<br><small style="font-weight:400;color:#15803d;">' . esc_html( $confirmed_date ) . '</small>';
            }
            echo '</p>';
        } else {
            echo '<p style="margin-top:12px;padding:8px 12px;background:#fef3c7;border-radius:6px;color:#92400e;font-size:13px;">';
            echo 'In attesa di conferma dal cliente';
            echo '</p>';
        }
    }
}