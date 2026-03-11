<?php
/**
 * Varalux - Pagina admin "Revisione Ordini"
 * Permette di modificare i prezzi unitari con precisione al centesimo
 * e aggiornare i totali dell'ordine WooCommerce.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Order_Review {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'admin_menu', array( $this, 'aggiungi_pagina_menu' ) );
        add_action( 'wp_ajax_varalux_salva_prezzi_revisione', array( $this, 'ajax_salva_prezzi' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function aggiungi_pagina_menu() {
        add_submenu_page(
            'woocommerce',
            'Revisione Ordini — Varalux',
            'Revisione Ordini',
            'manage_woocommerce',
            'varalux-order-review',
            array( $this, 'render_pagina' )
        );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'varalux-order-review' ) === false ) {
            return;
        }
        // Nessun asset esterno necessario — tutto inline
    }

    public function render_pagina() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( 'Accesso negato.' );
        }

        $order_id   = isset( $_GET['order_id'] ) ? intval( $_GET['order_id'] ) : 0;
        $saved_ok   = isset( $_GET['saved'] ) && $_GET['saved'] === '1';
        $orders_url = admin_url( 'edit.php?post_type=shop_order' );

        // Recupera lista ordini recenti per il selettore
        $ordini_recenti = wc_get_orders( array(
            'limit'   => 50,
            'orderby' => 'date',
            'order'   => 'DESC',
            'status'  => array( 'on-hold', 'processing', 'pending' ),
        ) );

        $order = $order_id ? wc_get_order( $order_id ) : null;

        $this->render_stili();
        ?>
        <div class="wrap varalux-review-wrap">
            <div class="varalux-review-header">
                <div class="varalux-review-header-left">
                    <h1 class="varalux-review-title">
                        <span class="varalux-review-title-icon">&#9999;</span>
                        Revisione Ordini
                    </h1>
                    <p class="varalux-review-subtitle">Modifica i prezzi unitari con precisione al centesimo</p>
                </div>
                <a href="<?php echo esc_url( $orders_url ); ?>" class="varalux-btn varalux-btn-ghost">
                    &larr; Torna agli ordini
                </a>
            </div>

            <?php if ( $saved_ok ) : ?>
            <div class="varalux-notice varalux-notice-success">
                <span class="varalux-notice-icon">&#10003;</span>
                <strong>Prezzi aggiornati con successo!</strong> I totali dell'ordine sono stati ricalcolati.
            </div>
            <?php endif; ?>

            <!-- SELETTORE ORDINE -->
            <div class="varalux-card varalux-order-selector-card">
                <div class="varalux-card-header">
                    <h2 class="varalux-card-title">Seleziona un ordine da revisionare</h2>
                </div>
                <div class="varalux-card-body">
                    <form method="get" action="" class="varalux-selector-form">
                        <input type="hidden" name="page" value="varalux-order-review" />
                        <div class="varalux-selector-row">
                            <div class="varalux-form-group">
                                <label class="varalux-label">Ordine dalla lista recente</label>
                                <select name="order_id" class="varalux-select" id="varalux-order-select">
                                    <option value="">— Scegli un ordine —</option>
                                    <?php foreach ( $ordini_recenti as $o ) : ?>
                                    <option value="<?php echo intval( $o->get_id() ); ?>"
                                        <?php selected( $order_id, $o->get_id() ); ?>>
                                        #<?php echo esc_html( $o->get_order_number() ); ?>
                                        — <?php echo esc_html( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ); ?>
                                        (<?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?>)
                                        — <?php echo esc_html( $o->get_formatted_order_total() ); ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="varalux-form-group varalux-form-group-id">
                                <label class="varalux-label">Oppure inserisci ID ordine</label>
                                <input type="number" name="order_id" class="varalux-input" id="varalux-order-id-input"
                                       placeholder="Es. 1234" min="1"
                                       value="<?php echo $order_id ? intval( $order_id ) : ''; ?>" />
                            </div>
                            <div class="varalux-form-group varalux-form-group-btn">
                                <label class="varalux-label">&nbsp;</label>
                                <button type="submit" class="varalux-btn varalux-btn-primary">
                                    Carica ordine
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>

            <?php if ( $order_id && ! $order ) : ?>
            <div class="varalux-notice varalux-notice-error">
                <span class="varalux-notice-icon">&#9888;</span>
                Ordine #<?php echo intval( $order_id ); ?> non trovato.
            </div>
            <?php endif; ?>

            <?php if ( $order ) : ?>
            <?php $this->render_form_ordine( $order ); ?>
            <?php endif; ?>
        </div>
        <?php
        $this->render_script();
    }

    private function render_form_ordine( $order ) {
        $order_id     = $order->get_id();
        $items        = $order->get_items();
        $nonce        = wp_create_nonce( 'varalux_revisione_' . $order_id );
        $note_ordine  = $order->get_meta( '_varalux_note_ordine', true );
        $order_status = wc_get_order_status_name( $order->get_status() );
        $order_date   = $order->get_date_created() ? $order->get_date_created()->date_i18n( 'd/m/Y H:i' ) : '';

        $status_color_map = array(
            'on-hold'    => '#f59e0b',
            'processing' => '#3b82f6',
            'completed'  => '#10b981',
            'cancelled'  => '#ef4444',
            'pending'    => '#6b7280',
        );
        $status_bg_map = array(
            'on-hold'    => '#fef3c7',
            'processing' => '#dbeafe',
            'completed'  => '#d1fae5',
            'cancelled'  => '#fee2e2',
            'pending'    => '#f3f4f6',
        );
        $status_raw = $order->get_status();
        $status_clr = isset( $status_color_map[ $status_raw ] ) ? $status_color_map[ $status_raw ] : '#6b7280';
        $status_bg  = isset( $status_bg_map[ $status_raw ] ) ? $status_bg_map[ $status_raw ] : '#f3f4f6';
        ?>

        <!-- INFO ORDINE -->
        <div class="varalux-card varalux-order-info-card">
            <div class="varalux-card-header">
                <h2 class="varalux-card-title">
                    Ordine #<?php echo esc_html( $order->get_order_number() ); ?>
                </h2>
                <span class="varalux-status-badge"
                      style="background:<?php echo esc_attr( $status_bg ); ?>;color:<?php echo esc_attr( $status_clr ); ?>;">
                    <?php echo esc_html( $order_status ); ?>
                </span>
            </div>
            <div class="varalux-card-body">
                <div class="varalux-info-grid">
                    <div class="varalux-info-item">
                        <span class="varalux-info-label">Cliente</span>
                        <span class="varalux-info-value">
                            <?php echo esc_html( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ); ?>
                            <?php if ( $order->get_billing_company() ) : ?>
                            <br><small><?php echo esc_html( $order->get_billing_company() ); ?></small>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="varalux-info-item">
                        <span class="varalux-info-label">Email</span>
                        <span class="varalux-info-value"><?php echo esc_html( $order->get_billing_email() ); ?></span>
                    </div>
                    <div class="varalux-info-item">
                        <span class="varalux-info-label">Data ordine</span>
                        <span class="varalux-info-value"><?php echo esc_html( $order_date ); ?></span>
                    </div>
                    <div class="varalux-info-item">
                        <span class="varalux-info-label">Totale attuale</span>
                        <span class="varalux-info-value varalux-total-highlight"><?php echo $order->get_formatted_order_total(); ?></span>
                    </div>
                </div>

                <?php if ( ! empty( $note_ordine ) ) : ?>
                <div class="varalux-note-box varalux-note-box-blue">
                    <div class="varalux-note-label">&#128221; NOTE DEL CLIENTE</div>
                    <div class="varalux-note-text"><?php echo nl2br( esc_html( $note_ordine ) ); ?></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- FORM MODIFICA PREZZI -->
        <div class="varalux-card varalux-prices-card">
            <div class="varalux-card-header">
                <h2 class="varalux-card-title">Modifica prezzi unitari</h2>
                <div class="varalux-card-header-hint">
                    &#128161; Inserisci il prezzo unitario preciso — i totali vengono calcolati automaticamente
                </div>
            </div>
            <div class="varalux-card-body">
                <div class="varalux-prices-table-wrap">
                    <table class="varalux-prices-table" id="varalux-prices-table">
                        <thead>
                            <tr>
                                <th class="col-product">Prodotto</th>
                                <th class="col-note">Note articolo</th>
                                <th class="col-qty">Qty</th>
                                <th class="col-orig">Prezzo orig.</th>
                                <th class="col-price">Prezzo unitario (€)</th>
                                <th class="col-total">Totale riga</th>
                                <th class="col-diff">Variazione</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ( $items as $item_id => $item ) :
                            $product          = $item->get_product();
                            $qty              = $item->get_quantity();
                            $total_attuale    = $item->get_total();
                            $prezzo_attuale   = $qty > 0 ? $total_attuale / $qty : 0;
                            $prezzo_originale = $item->get_meta( '_varalux_prezzo_originale', true );
                            $nota_item        = $item->get_meta( 'NOTE', true );

                            if ( empty( $prezzo_originale ) ) {
                                $prezzo_originale = $prezzo_attuale;
                            }

                            $subtot_orig = floatval( $prezzo_originale ) * $qty;
                            $diff        = $prezzo_attuale - floatval( $prezzo_originale );
                            $diff_class  = $diff < -0.001 ? 'diff-negative' : ( $diff > 0.001 ? 'diff-positive' : 'diff-zero' );
                            ?>
                            <tr class="varalux-item-row" data-item-id="<?php echo intval( $item_id ); ?>" data-qty="<?php echo intval( $qty ); ?>">
                                <td class="col-product">
                                    <div class="varalux-product-name"><?php echo esc_html( $item->get_name() ); ?></div>
                                    <?php if ( $product && $product->get_sku() ) : ?>
                                    <div class="varalux-product-sku">SKU: <?php echo esc_html( $product->get_sku() ); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="col-note">
                                    <?php if ( ! empty( $nota_item ) ) : ?>
                                    <span class="varalux-item-note"><?php echo esc_html( $nota_item ); ?></span>
                                    <?php else : ?>
                                    <span class="varalux-item-note-empty">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="col-qty">
                                    <span class="varalux-qty-badge"><?php echo intval( $qty ); ?></span>
                                </td>
                                <td class="col-orig">
                                    <span class="varalux-orig-price">€<?php echo number_format( floatval( $prezzo_originale ), 2, ',', '.' ); ?></span>
                                </td>
                                <td class="col-price">
                                    <div class="varalux-price-input-wrap">
                                        <span class="varalux-currency-symbol">€</span>
                                        <input
                                            type="number"
                                            class="varalux-price-input"
                                            name="prezzi[<?php echo intval( $item_id ); ?>]"
                                            value="<?php echo number_format( $prezzo_attuale, 4, '.', '' ); ?>"
                                            min="0"
                                            step="0.0001"
                                            data-item-id="<?php echo intval( $item_id ); ?>"
                                            data-qty="<?php echo intval( $qty ); ?>"
                                            data-orig="<?php echo number_format( floatval( $prezzo_originale ), 4, '.', '' ); ?>"
                                        />
                                    </div>
                                </td>
                                <td class="col-total">
                                    <span class="varalux-row-total" id="row-total-<?php echo intval( $item_id ); ?>">
                                        €<?php echo number_format( $total_attuale, 2, ',', '.' ); ?>
                                    </span>
                                </td>
                                <td class="col-diff">
                                    <span class="varalux-diff <?php echo esc_attr( $diff_class ); ?>" id="row-diff-<?php echo intval( $item_id ); ?>">
                                        <?php
                                        if ( abs( $diff ) < 0.001 ) {
                                            echo '—';
                                        } else {
                                            echo ( $diff > 0 ? '+' : '' ) . '€' . number_format( $diff, 2, ',', '.' );
                                        }
                                        ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr class="varalux-totals-row">
                                <td colspan="5" class="varalux-totals-label">Nuovo totale ordine</td>
                                <td class="col-total">
                                    <span class="varalux-grand-total" id="varalux-grand-total">
                                        €<?php echo number_format( array_sum( array_map( function( $item ) {
                                            return $item->get_total();
                                        }, iterator_to_array( $order->get_items() ) ) ), 2, ',', '.' ); ?>
                                    </span>
                                </td>
                                <td class="col-diff">
                                    <span class="varalux-total-diff" id="varalux-total-diff">—</span>
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <!-- NOTA ADMIN -->
                <div class="varalux-admin-note-section">
                    <label class="varalux-label" for="varalux-admin-note-revisione">
                        &#128221; Nota interna (facoltativa — visibile solo agli admin)
                    </label>
                    <textarea
                        id="varalux-admin-note-revisione"
                        class="varalux-textarea"
                        rows="3"
                        placeholder="Aggiungi una nota interna riguardo le modifiche ai prezzi..."
                    ></textarea>
                </div>

                <!-- AZIONI -->
                <div class="varalux-actions-bar">
                    <div class="varalux-actions-left">
                        <button type="button" id="varalux-reset-prices-btn" class="varalux-btn varalux-btn-ghost">
                            &#8635; Ripristina prezzi originali
                        </button>
                    </div>
                    <div class="varalux-actions-right">
                        <a href="<?php echo esc_url( admin_url( 'admin.php?page=varalux-order-review' ) ); ?>"
                           class="varalux-btn varalux-btn-secondary">
                            Annulla
                        </a>
                        <button type="button"
                                id="varalux-save-prices-btn"
                                class="varalux-btn varalux-btn-success"
                                data-order="<?php echo intval( $order_id ); ?>"
                                data-nonce="<?php echo esc_attr( $nonce ); ?>">
                            &#10003; Salva prezzi aggiornati
                        </button>
                    </div>
                </div>

                <!-- FEEDBACK -->
                <div id="varalux-save-feedback" class="varalux-feedback" style="display:none;"></div>
            </div>
        </div>

        <!-- RIEPILOGO VARIAZIONI -->
        <div class="varalux-card varalux-summary-card" id="varalux-summary-card" style="display:none;">
            <div class="varalux-card-header">
                <h2 class="varalux-card-title">Riepilogo variazioni di prezzo</h2>
            </div>
            <div class="varalux-card-body" id="varalux-summary-body">
            </div>
        </div>
        <?php
    }

    private function render_stili() {
        ?>
        <style>
        /* =========================================================
           VARALUX - Revisione Ordini — Stili Admin
        ========================================================= */
        .varalux-review-wrap {
            max-width: 1200px;
            margin: 20px auto;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, sans-serif;
        }

        /* Header pagina */
        .varalux-review-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            margin-bottom: 24px;
            padding-bottom: 20px;
            border-bottom: 2px solid #0073aa;
        }
        .varalux-review-title {
            font-size: 26px;
            font-weight: 800;
            color: #1f2937;
            margin: 0 0 4px 0;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .varalux-review-title-icon {
            font-size: 28px;
        }
        .varalux-review-subtitle {
            font-size: 14px;
            color: #6b7280;
            margin: 0;
        }

        /* Notices */
        .varalux-notice {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 14px;
            font-weight: 500;
        }
        .varalux-notice-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .varalux-notice-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }
        .varalux-notice-icon {
            font-size: 18px;
            flex-shrink: 0;
        }

        /* Card */
        .varalux-card {
            background: #fff;
            border: 1px solid #e5e7eb;
            border-radius: 14px;
            margin-bottom: 24px;
            overflow: hidden;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }
        .varalux-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 24px;
            border-bottom: 1px solid #f3f4f6;
            background: #f9fafb;
            flex-wrap: wrap;
            gap: 8px;
        }
        .varalux-card-title {
            font-size: 17px;
            font-weight: 700;
            color: #1f2937;
            margin: 0;
        }
        .varalux-card-header-hint {
            font-size: 13px;
            color: #6b7280;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 6px;
            padding: 5px 12px;
        }
        .varalux-card-body {
            padding: 24px;
        }

        /* Selettore ordine */
        .varalux-selector-form {}
        .varalux-selector-row {
            display: flex;
            gap: 16px;
            align-items: flex-end;
            flex-wrap: wrap;
        }
        .varalux-form-group {
            display: flex;
            flex-direction: column;
            gap: 6px;
            flex: 1;
            min-width: 200px;
        }
        .varalux-form-group-id {
            flex: 0 0 160px;
            min-width: 140px;
        }
        .varalux-form-group-btn {
            flex: 0 0 auto;
        }
        .varalux-label {
            font-size: 13px;
            font-weight: 600;
            color: #374151;
        }
        .varalux-select,
        .varalux-input {
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            color: #1f2937;
            transition: border-color 0.2s, box-shadow 0.2s;
            width: 100%;
            box-sizing: border-box;
        }
        .varalux-select:focus,
        .varalux-input:focus {
            border-color: #0073aa;
            box-shadow: 0 0 0 3px rgba(0,115,170,0.12);
            outline: none;
            background: #fff;
        }

        /* Bottoni */
        .varalux-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 10px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: none;
            transition: background 0.2s, transform 0.1s, box-shadow 0.2s;
            white-space: nowrap;
        }
        .varalux-btn:hover {
            transform: translateY(-1px);
        }
        .varalux-btn:active {
            transform: translateY(0);
        }
        .varalux-btn-primary {
            background: #0073aa;
            color: #fff;
        }
        .varalux-btn-primary:hover {
            background: #005a87;
            color: #fff;
            box-shadow: 0 4px 12px rgba(0,115,170,0.3);
        }
        .varalux-btn-success {
            background: #059669;
            color: #fff;
            padding: 12px 28px;
            font-size: 15px;
        }
        .varalux-btn-success:hover {
            background: #047857;
            color: #fff;
            box-shadow: 0 4px 12px rgba(5,150,105,0.3);
        }
        .varalux-btn-success:disabled {
            background: #9ca3af;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .varalux-btn-secondary {
            background: #f3f4f6;
            color: #374151;
        }
        .varalux-btn-secondary:hover {
            background: #e5e7eb;
            color: #1f2937;
        }
        .varalux-btn-ghost {
            background: transparent;
            color: #6b7280;
            border: 1px solid #d1d5db;
        }
        .varalux-btn-ghost:hover {
            background: #f9fafb;
            color: #374151;
        }

        /* Info ordine */
        .varalux-status-badge {
            display: inline-block;
            padding: 5px 14px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .varalux-info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 16px;
            margin-bottom: 20px;
        }
        .varalux-info-item {
            display: flex;
            flex-direction: column;
            gap: 4px;
        }
        .varalux-info-label {
            font-size: 11px;
            font-weight: 700;
            color: #9ca3af;
            text-transform: uppercase;
            letter-spacing: 0.6px;
        }
        .varalux-info-value {
            font-size: 14px;
            color: #1f2937;
            font-weight: 500;
        }
        .varalux-info-value small {
            font-size: 12px;
            color: #6b7280;
        }
        .varalux-total-highlight {
            font-size: 18px;
            font-weight: 800;
            color: #0073aa;
        }

        /* Note box */
        .varalux-note-box {
            border-radius: 8px;
            padding: 14px 16px;
            margin-top: 16px;
        }
        .varalux-note-box-blue {
            background: #eff6ff;
            border-left: 4px solid #3b82f6;
        }
        .varalux-note-box-yellow {
            background: #fffbeb;
            border-left: 4px solid #f59e0b;
        }
        .varalux-note-label {
            font-size: 11px;
            font-weight: 700;
            color: #1e40af;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 6px;
        }
        .varalux-note-text {
            font-size: 13px;
            color: #1e3a5f;
            line-height: 1.6;
        }

        /* Tabella prezzi */
        .varalux-prices-table-wrap {
            overflow-x: auto;
            margin-bottom: 24px;
            border-radius: 10px;
            border: 1px solid #e5e7eb;
        }
        .varalux-prices-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
        }
        .varalux-prices-table thead tr {
            background: #f8fafc;
            border-bottom: 2px solid #e5e7eb;
        }
        .varalux-prices-table thead th {
            padding: 14px 16px;
            font-size: 12px;
            font-weight: 700;
            color: #6b7280;
            text-align: left;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }
        .varalux-prices-table thead th.col-qty,
        .varalux-prices-table thead th.col-orig,
        .varalux-prices-table thead th.col-price,
        .varalux-prices-table thead th.col-total,
        .varalux-prices-table thead th.col-diff {
            text-align: right;
        }
        .varalux-prices-table tbody tr {
            border-bottom: 1px solid #f3f4f6;
            transition: background 0.15s;
        }
        .varalux-prices-table tbody tr:hover {
            background: #f8fafc;
        }
        .varalux-prices-table tbody tr:last-child {
            border-bottom: none;
        }
        .varalux-prices-table tbody td {
            padding: 14px 16px;
            vertical-align: middle;
        }
        .varalux-prices-table tfoot tr {
            border-top: 2px solid #0073aa;
            background: #f0f9ff;
        }
        .varalux-prices-table tfoot td {
            padding: 16px;
            font-weight: 700;
        }
        .varalux-totals-label {
            font-size: 15px;
            color: #1f2937;
        }
        .varalux-prices-table tfoot td.col-total,
        .varalux-prices-table tfoot td.col-diff {
            text-align: right;
        }

        /* Colonne */
        .col-product { min-width: 200px; }
        .col-note { min-width: 140px; }
        .col-qty { width: 60px; text-align: right; }
        .col-orig { width: 110px; text-align: right; }
        .col-price { width: 160px; text-align: right; }
        .col-total { width: 120px; text-align: right; }
        .col-diff { width: 110px; text-align: right; }

        /* Contenuto celle */
        .varalux-product-name {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 3px;
        }
        .varalux-product-sku {
            font-size: 11px;
            color: #9ca3af;
        }
        .varalux-item-note {
            font-size: 12px;
            color: #6b7280;
            font-style: italic;
        }
        .varalux-item-note-empty {
            color: #d1d5db;
        }
        .varalux-qty-badge {
            display: inline-block;
            background: #f3f4f6;
            color: #374151;
            font-weight: 700;
            font-size: 14px;
            padding: 3px 10px;
            border-radius: 6px;
        }
        .varalux-orig-price {
            color: #9ca3af;
            font-size: 13px;
            text-decoration: line-through;
        }

        /* Input prezzo */
        .varalux-price-input-wrap {
            display: flex;
            align-items: center;
            gap: 4px;
            justify-content: flex-end;
        }
        .varalux-currency-symbol {
            font-size: 14px;
            color: #6b7280;
            font-weight: 600;
        }
        .varalux-price-input {
            width: 120px;
            padding: 9px 12px;
            font-size: 15px;
            font-weight: 700;
            border: 2px solid #bfdbfe;
            border-radius: 8px;
            text-align: right;
            background: #eff6ff;
            color: #1e40af;
            transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
            -moz-appearance: textfield;
        }
        .varalux-price-input::-webkit-outer-spin-button,
        .varalux-price-input::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        .varalux-price-input:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59,130,246,0.2);
            outline: none;
            background: #fff;
        }
        .varalux-price-input.modified {
            border-color: #f59e0b;
            background: #fffbeb;
            color: #92400e;
        }

        /* Totali riga */
        .varalux-row-total {
            font-size: 15px;
            font-weight: 700;
            color: #1f2937;
        }
        .varalux-grand-total {
            font-size: 18px;
            font-weight: 800;
            color: #0073aa;
        }

        /* Diff */
        .varalux-diff {
            font-size: 13px;
            font-weight: 600;
        }
        .diff-zero { color: #9ca3af; }
        .diff-negative { color: #059669; }
        .diff-positive { color: #ef4444; }
        .varalux-total-diff {
            font-size: 15px;
            font-weight: 700;
        }

        /* Nota admin */
        .varalux-admin-note-section {
            margin-bottom: 24px;
        }
        .varalux-textarea {
            width: 100%;
            padding: 12px 14px;
            font-size: 13px;
            border: 1px solid #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            color: #374151;
            resize: vertical;
            transition: border-color 0.2s, box-shadow 0.2s;
            box-sizing: border-box;
            margin-top: 6px;
        }
        .varalux-textarea:focus {
            border-color: #0073aa;
            box-shadow: 0 0 0 3px rgba(0,115,170,0.1);
            outline: none;
            background: #fff;
        }

        /* Barra azioni */
        .varalux-actions-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            flex-wrap: wrap;
            gap: 12px;
        }
        .varalux-actions-left,
        .varalux-actions-right {
            display: flex;
            gap: 10px;
            align-items: center;
        }

        /* Feedback */
        .varalux-feedback {
            margin-top: 16px;
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 500;
        }
        .varalux-feedback-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #6ee7b7;
        }
        .varalux-feedback-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fca5a5;
        }

        /* Summary card */
        .varalux-summary-card {}
        .varalux-summary-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .varalux-summary-table td {
            padding: 10px 14px;
            border-bottom: 1px solid #f3f4f6;
        }
        .varalux-summary-table tr:last-child td {
            border-bottom: none;
        }
        .varalux-summary-table .summary-label {
            color: #6b7280;
            width: 50%;
        }
        .varalux-summary-table .summary-value {
            font-weight: 600;
            color: #1f2937;
            text-align: right;
        }
        .summary-saving .summary-value {
            color: #059669;
        }

        /* Responsive */
        @media (max-width: 900px) {
            .varalux-review-header {
                flex-direction: column;
                gap: 16px;
            }
            .varalux-selector-row {
                flex-direction: column;
            }
            .varalux-form-group-id {
                flex: 1;
            }
            .varalux-actions-bar {
                flex-direction: column;
                align-items: stretch;
            }
            .varalux-actions-left,
            .varalux-actions-right {
                width: 100%;
                justify-content: stretch;
            }
            .varalux-btn {
                flex: 1;
                justify-content: center;
            }
            .varalux-price-input {
                width: 100px;
            }
        }
        @media (max-width: 600px) {
            .varalux-card-body {
                padding: 16px;
            }
            .col-note { display: none; }
        }
        </style>
        <?php
    }

    private function render_script() {
        ?>
        <script>
        (function(){
            'use strict';

            // Sync select & input id ordine
            var sel = document.getElementById('varalux-order-select');
            var inp = document.getElementById('varalux-order-id-input');
            if (sel && inp) {
                sel.addEventListener('change', function(){
                    if (this.value) {
                        inp.value = '';
                        this.form.submit();
                    }
                });
                inp.addEventListener('change', function(){
                    if (this.value) {
                        sel.value = '';
                    }
                });
            }

            // Calcolo live totali
            var inputs = document.querySelectorAll('.varalux-price-input');
            var origTotale = 0;

            // Calcola totale originale
            inputs.forEach(function(input){
                var qty  = parseFloat(input.getAttribute('data-qty')) || 1;
                var orig = parseFloat(input.getAttribute('data-orig')) || 0;
                origTotale += qty * orig;
            });

            function aggiornaTotali() {
                var newTotale = 0;
                inputs.forEach(function(input){
                    var qty   = parseFloat(input.getAttribute('data-qty')) || 1;
                    var price = parseFloat(input.value.replace(',', '.')) || 0;
                    var orig  = parseFloat(input.getAttribute('data-orig')) || 0;
                    var rowTotal = qty * price;
                    newTotale += rowTotal;

                    // Aggiorna totale riga
                    var itemId    = input.getAttribute('data-item-id');
                    var rowTotalEl = document.getElementById('row-total-' + itemId);
                    var rowDiffEl  = document.getElementById('row-diff-' + itemId);

                    if (rowTotalEl) {
                        rowTotalEl.textContent = '€' + rowTotal.toFixed(2).replace('.', ',');
                    }

                    // Diff rispetto all'originale
                    if (rowDiffEl) {
                        var diff = price - orig;
                        rowDiffEl.className = 'varalux-diff';
                        if (Math.abs(diff) < 0.001) {
                            rowDiffEl.textContent = '—';
                            rowDiffEl.classList.add('diff-zero');
                        } else if (diff < 0) {
                            rowDiffEl.textContent = (diff >= 0 ? '+' : '') + '€' + diff.toFixed(2).replace('.', ',');
                            rowDiffEl.classList.add('diff-negative');
                        } else {
                            rowDiffEl.textContent = '+€' + diff.toFixed(2).replace('.', ',');
                            rowDiffEl.classList.add('diff-positive');
                        }
                    }

                    // Indica modifica
                    if (Math.abs(price - orig) > 0.001) {
                        input.classList.add('modified');
                    } else {
                        input.classList.remove('modified');
                    }
                });

                // Grand total
                var grandTotalEl = document.getElementById('varalux-grand-total');
                var totalDiffEl  = document.getElementById('varalux-total-diff');
                if (grandTotalEl) {
                    grandTotalEl.textContent = '€' + newTotale.toFixed(2).replace('.', ',');
                }
                if (totalDiffEl) {
                    var totalDiff = newTotale - origTotale;
                    totalDiffEl.className = 'varalux-total-diff';
                    if (Math.abs(totalDiff) < 0.01) {
                        totalDiffEl.textContent = '—';
                        totalDiffEl.style.color = '#9ca3af';
                    } else if (totalDiff < 0) {
                        totalDiffEl.textContent = '€' + totalDiff.toFixed(2).replace('.', ',');
                        totalDiffEl.style.color = '#059669';
                    } else {
                        totalDiffEl.textContent = '+€' + totalDiff.toFixed(2).replace('.', ',');
                        totalDiffEl.style.color = '#ef4444';
                    }
                }

                // Aggiorna summary card
                aggiornaSummary(newTotale, origTotale);
            }

            function aggiornaSummary(newTotale, origTotale) {
                var card = document.getElementById('varalux-summary-card');
                var body = document.getElementById('varalux-summary-body');
                if (!card || !body) return;

                var haModifiche = false;
                inputs.forEach(function(input){
                    var price = parseFloat(input.value.replace(',','.')) || 0;
                    var orig  = parseFloat(input.getAttribute('data-orig')) || 0;
                    if (Math.abs(price - orig) > 0.001) haModifiche = true;
                });

                if (!haModifiche) {
                    card.style.display = 'none';
                    return;
                }

                card.style.display = 'block';
                var saving = origTotale - newTotale;
                var html = '<table class="varalux-summary-table">';
                html += '<tr><td class="summary-label">Totale originale</td><td class="summary-value">€' + origTotale.toFixed(2).replace('.',',') + '</td></tr>';
                html += '<tr><td class="summary-label">Nuovo totale</td><td class="summary-value">€' + newTotale.toFixed(2).replace('.',',') + '</td></tr>';

                if (Math.abs(saving) > 0.01) {
                    var savClass = saving > 0 ? 'summary-saving' : '';
                    var savLabel = saving > 0 ? 'Risparmio cliente' : 'Aumento totale';
                    var savSign  = saving > 0 ? '-' : '+';
                    html += '<tr class="' + savClass + '"><td class="summary-label">' + savLabel + '</td>'
                         + '<td class="summary-value">' + savSign + '€' + Math.abs(saving).toFixed(2).replace('.',',') + '</td></tr>';
                }
                html += '</table>';
                body.innerHTML = html;
            }

            inputs.forEach(function(input){
                input.addEventListener('input', aggiornaTotali);
                input.addEventListener('change', aggiornaTotali);
            });

            // Inizializza
            aggiornaTotali();

            // Ripristina prezzi originali
            var resetBtn = document.getElementById('varalux-reset-prices-btn');
            if (resetBtn) {
                resetBtn.addEventListener('click', function(){
                    if (!confirm('Ripristinare tutti i prezzi ai valori originali?')) return;
                    inputs.forEach(function(input){
                        var orig = parseFloat(input.getAttribute('data-orig')) || 0;
                        input.value = orig.toFixed(4);
                    });
                    aggiornaTotali();
                });
            }

            // Salva prezzi
            var saveBtn  = document.getElementById('varalux-save-prices-btn');
            var feedback = document.getElementById('varalux-save-feedback');

            if (saveBtn) {
                saveBtn.addEventListener('click', function(){
                    var orderId = saveBtn.getAttribute('data-order');
                    var nonce   = saveBtn.getAttribute('data-nonce');
                    var nota    = document.getElementById('varalux-admin-note-revisione');
                    var notaVal = nota ? nota.value : '';

                    // Raccoglie prezzi
                    var prezzi = {};
                    inputs.forEach(function(input){
                        var itemId = input.getAttribute('data-item-id');
                        prezzi[itemId] = input.value;
                    });

                    saveBtn.disabled = true;
                    saveBtn.textContent = 'Salvataggio...';

                    var fd = new FormData();
                    fd.append('action', 'varalux_salva_prezzi_revisione');
                    fd.append('order_id', orderId);
                    fd.append('_wpnonce', nonce);
                    fd.append('nota_admin', notaVal);
                    fd.append('prezzi', JSON.stringify(prezzi));

                    fetch(ajaxurl, {method:'POST', body:fd, credentials:'same-origin'})
                    .then(function(r){ return r.json(); })
                    .then(function(data){
                        feedback.style.display = 'block';
                        if (data.success) {
                            feedback.className = 'varalux-feedback varalux-feedback-success';
                            feedback.innerHTML = '&#10003; ' + (data.data ? data.data.message : 'Prezzi salvati con successo!');
                            // Aggiorna data-orig con i nuovi valori
                            inputs.forEach(function(input){
                                input.setAttribute('data-orig', parseFloat(input.value).toFixed(4));
                                input.classList.remove('modified');
                            });
                            aggiornaTotali();
                        } else {
                            feedback.className = 'varalux-feedback varalux-feedback-error';
                            feedback.innerHTML = '&#9888; ' + (data.data || 'Errore durante il salvataggio.');
                        }
                        saveBtn.disabled = false;
                        saveBtn.textContent = '✓ Salva prezzi aggiornati';
                        feedback.scrollIntoView({behavior:'smooth', block:'nearest'});
                    })
                    .catch(function(){
                        feedback.style.display = 'block';
                        feedback.className = 'varalux-feedback varalux-feedback-error';
                        feedback.innerHTML = '&#9888; Errore di connessione. Riprova.';
                        saveBtn.disabled = false;
                        saveBtn.textContent = '✓ Salva prezzi aggiornati';
                    });
                });
            }
        })();
        </script>
        <?php
    }

    /**
     * AJAX — Salva i prezzi unitari modificati sull'ordine WooCommerce
     */
    public function ajax_salva_prezzi() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error( 'Permessi insufficienti.' );
        }

        $order_id = isset( $_POST['order_id'] ) ? intval( $_POST['order_id'] ) : 0;
        if ( ! $order_id || ! wp_verify_nonce( $_POST['_wpnonce'], 'varalux_revisione_' . $order_id ) ) {
            wp_send_json_error( 'Nonce non valido.' );
        }

        $order = wc_get_order( $order_id );
        if ( ! $order ) {
            wp_send_json_error( 'Ordine non trovato.' );
        }

        $prezzi_json = isset( $_POST['prezzi'] ) ? wp_unslash( $_POST['prezzi'] ) : '{}';
        $prezzi      = json_decode( $prezzi_json, true );

        if ( ! is_array( $prezzi ) ) {
            wp_send_json_error( 'Dati prezzi non validi.' );
        }

        $nota_admin = isset( $_POST['nota_admin'] ) ? sanitize_textarea_field( wp_unslash( $_POST['nota_admin'] ) ) : '';

        $items          = $order->get_items();
        $nuovo_subtotal = 0;

        foreach ( $items as $item_id => $item ) {
            if ( ! isset( $prezzi[ (string) $item_id ] ) ) {
                continue;
            }

            $nuovo_prezzo_unitario = round( floatval( str_replace( ',', '.', $prezzi[ (string) $item_id ] ) ), 4 );
            if ( $nuovo_prezzo_unitario < 0 ) {
                $nuovo_prezzo_unitario = 0;
            }

            $qty         = $item->get_quantity();
            $nuovo_total = round( $nuovo_prezzo_unitario * $qty, 4 );

            // Aggiorna subtotal e total del line item
            $item->set_subtotal( $nuovo_total );
            $item->set_total( $nuovo_total );
            $item->save();

            $nuovo_subtotal += $nuovo_total;
        }

        // Ricalcola i totali dell'ordine
        $order->calculate_totals();
        $order->save();

        // Aggiungi nota admin sull'ordine
        $nota_log = 'Prezzi aggiornati tramite Varalux Revisione Ordini.';
        if ( ! empty( $nota_admin ) ) {
            $nota_log .= ' Nota: ' . $nota_admin;
        }
        $order->add_order_note( $nota_log );

        wp_send_json_success( array(
            'message'    => 'Prezzi aggiornati! Nuovo totale ordine: ' . strip_tags( $order->get_formatted_order_total() ),
            'new_total'  => $order->get_total(),
        ) );
    }
}