<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Gutenberg_Block {

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action( 'init', array( $this, 'registra_blocco' ) );
        add_action( 'init', array( $this, 'registra_blocco_b2b_popup' ) );
        add_action( 'init', array( $this, 'registra_blocco_auth' ) );
        add_action( 'enqueue_block_editor_assets', array( $this, 'editor_assets' ) );
    }

    public function registra_blocco() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        register_block_type( 'varalux/imballo-panel', array(
            'render_callback' => array( $this, 'render_blocco' ),
            'attributes'      => array(
                'bgColor' => array(
                    'type'    => 'string',
                    'default' => '#f9fafb',
                ),
                'borderColor' => array(
                    'type'    => 'string',
                    'default' => '#e5e7eb',
                ),
                'accentColor' => array(
                    'type'    => 'string',
                    'default' => '#0073aa',
                ),
                'borderRadius' => array(
                    'type'    => 'number',
                    'default' => 12,
                ),
                'padding' => array(
                    'type'    => 'number',
                    'default' => 20,
                ),
                'fontSize' => array(
                    'type'    => 'number',
                    'default' => 15,
                ),
                'btnSize' => array(
                    'type'    => 'number',
                    'default' => 44,
                ),
                'iconSize' => array(
                    'type'    => 'number',
                    'default' => 42,
                ),
                'alignment' => array(
                    'type'    => 'string',
                    'default' => 'left',
                ),
                'maxWidth' => array(
                    'type'    => 'number',
                    'default' => 0,
                ),
            ),
        ) );
    }

    public function render_blocco( $attributes ) {
        if ( ! is_product() ) {
            return '';
        }

        global $product;
        if ( ! $product ) {
            return '';
        }

        $pid              = $product->get_id();
        $imballo          = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_IMBALLO, true ) );
        $sottoimballo     = intval( get_post_meta( $pid, Varalux_Custom_Fields::META_SOTTOIMBALLO, true ) );

        $mostra_cartoni = Varalux_Custom_Fields::prodotto_mostra_cartoni( $pid );
        $mostra_sotto   = Varalux_Custom_Fields::prodotto_mostra_sottoimballo( $pid );

        if ( ! $mostra_cartoni && ! $mostra_sotto ) {
            return '';
        }

        $bg      = esc_attr( $attributes['bgColor'] );
        $border  = esc_attr( $attributes['borderColor'] );
        $accent  = esc_attr( $attributes['accentColor'] );
        $radius  = intval( $attributes['borderRadius'] );
        $pad     = intval( $attributes['padding'] );
        $fsize   = intval( $attributes['fontSize'] );
        $bsize   = intval( $attributes['btnSize'] );
        $isize   = intval( $attributes['iconSize'] );
        $align   = esc_attr( $attributes['alignment'] );
        $maxW    = intval( $attributes['maxWidth'] );

        $margin_style = '';
        if ( $align === 'center' ) {
            $margin_style = 'margin-left:auto;margin-right:auto;';
        } elseif ( $align === 'right' ) {
            $margin_style = 'margin-left:auto;margin-right:0;';
        }

        $max_w_style = $maxW > 0 ? 'max-width:' . $maxW . 'px;' : '';

        $panel_style = sprintf(
            'background:%s;border:1px solid %s;border-radius:%dpx;padding:%dpx;%s%s',
            $bg, $border, $radius, $pad, $max_w_style, $margin_style
        );

        $html = '<div class="varalux-qty-panel varalux-block-panel" style="' . $panel_style . '">';

        if ( $mostra_cartoni ) {
            $html .= $this->render_riga( 'Imballo', $imballo . ' pezzi per imballo', $imballo, $pid, $accent, $fsize, $bsize, $isize, $border, 'box' );
        }
        if ( $mostra_sotto ) {
            $html .= $this->render_riga( 'Sottoimballo', $sottoimballo . ' pezzi per sottoimballo', $sottoimballo, $pid, $accent, $fsize, $bsize, $isize, $border, 'pack' );
        }

        $html .= '<div style="display:flex;align-items:center;justify-content:space-between;margin-top:' . $pad . 'px;padding-top:' . $pad . 'px;border-top:2px solid ' . $accent . ';">';
        $html .= '<span style="font-size:' . $fsize . 'px;font-weight:600;color:#374151;">Totale pezzi:</span>';
        $html .= '<span class="varalux-qty-total-value" style="font-size:' . ( $fsize + 7 ) . 'px;font-weight:800;color:' . $accent . ';">0</span>';
        $html .= '</div>';
        $html .= '</div>';

        return $html;
    }

    private function render_riga( $titolo, $dettaglio, $step, $pid, $accent, $fsize, $bsize, $isize, $border, $icon_type ) {
        $icon_svg = $icon_type === 'box'
            ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>'
            : '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 12V8H6a2 2 0 0 1-2-2c0-1.1.9-2 2-2h12v4"/><path d="M4 6v12c0 1.1.9 2 2 2h14v-4"/><path d="M18 12a2 2 0 0 0-2 2c0 1.1.9 2 2 2h4v-4h-4z"/></svg>';

        $html = '<div style="display:flex;align-items:center;justify-content:space-between;padding:14px 0;border-bottom:1px solid ' . esc_attr( $border ) . ';">';
        $html .= '<div style="display:flex;align-items:center;gap:12px;flex:1;">';
        $html .= '<span style="display:flex;align-items:center;justify-content:center;width:' . $isize . 'px;height:' . $isize . 'px;background:' . esc_attr( $accent ) . ';color:#fff;border-radius:10px;flex-shrink:0;">' . $icon_svg . '</span>';
        $html .= '<div style="display:flex;flex-direction:column;gap:2px;">';
        $html .= '<strong style="font-size:' . $fsize . 'px;color:#1f2937;">' . esc_html( $titolo ) . '</strong>';
        $html .= '<span style="font-size:' . ( $fsize - 2 ) . 'px;color:#6b7280;">' . esc_html( $dettaglio ) . '</span>';
        $html .= '</div></div>';
        $html .= '<div style="display:flex;align-items:center;background:#fff;border:1px solid #d1d5db;border-radius:10px;overflow:hidden;">';
        $html .= '<button type="button" class="varalux-qty-btn varalux-qty-minus" data-step="' . intval( $step ) . '" data-product="' . intval( $pid ) . '" style="width:' . $bsize . 'px;height:' . $bsize . 'px;border:none;background:#fff;font-size:20px;font-weight:600;color:#374151;cursor:pointer;display:flex;align-items:center;justify-content:center;">-</button>';
        $html .= '<span class="varalux-qty-count" data-step="' . intval( $step ) . '" style="min-width:48px;text-align:center;font-size:16px;font-weight:700;color:#1f2937;border-left:1px solid #e5e7eb;border-right:1px solid #e5e7eb;padding:10px 4px;">0</span>';
        $html .= '<button type="button" class="varalux-qty-btn varalux-qty-plus" data-step="' . intval( $step ) . '" data-product="' . intval( $pid ) . '" style="width:' . $bsize . 'px;height:' . $bsize . 'px;border:none;background:#fff;font-size:20px;font-weight:600;color:#374151;cursor:pointer;display:flex;align-items:center;justify-content:center;">+</button>';
        $html .= '</div></div>';

        return $html;
    }

    public function registra_blocco_b2b_popup() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }
        register_block_type( 'varalux/b2b-popup', array(
            'render_callback' => array( $this, 'render_blocco_popup' ),
            'attributes'      => array(
                'bgColor' => array( 'type' => 'string', 'default' => '#fff' ),
                'accentColor' => array( 'type' => 'string', 'default' => '#0073aa' ),
                'iconBgColor' => array( 'type' => 'string', 'default' => '#e0f2fe' ),
                'iconColor' => array( 'type' => 'string', 'default' => '#0073aa' ),
                'textColor' => array( 'type' => 'string', 'default' => '#1f2937' ),
                'subtextColor' => array( 'type' => 'string', 'default' => '#6b7280' ),
                'btnPrimaryBg' => array( 'type' => 'string', 'default' => '#0073aa' ),
                'btnSecondaryBg' => array( 'type' => 'string', 'default' => '#f3f4f6' ),
                'borderRadius' => array( 'type' => 'number', 'default' => 16 ),
                'padding' => array( 'type' => 'number', 'default' => 32 ),
                'iconSize' => array( 'type' => 'number', 'default' => 56 ),
                'titleFontSize' => array( 'type' => 'number', 'default' => 20 ),
                'maxWidth' => array( 'type' => 'number', 'default' => 420 ),
            ),
        ) );
    }

    public function render_blocco_popup( $attributes ) {
        if ( is_admin() || is_user_logged_in() ) {
            return '';
        }
        $b2b = Varalux_B2B::get_instance();
        if ( $b2b->utente_puo_vedere_prezzi() ) {
            return '';
        }
        $a = $attributes;
        update_option( '_varalux_popup_block_attrs', $a );
        return '';
    }

    public function registra_blocco_auth() {
        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }
        register_block_type( 'varalux/auth-forms', array(
            'render_callback' => array( $this, 'render_blocco_auth' ),
            'attributes'      => array(
                'tabActiveColor' => array( 'type' => 'string', 'default' => '#0073aa' ),
                'tabInactiveColor' => array( 'type' => 'string', 'default' => '#6b7280' ),
                'cardBg' => array( 'type' => 'string', 'default' => '#fff' ),
                'cardBorder' => array( 'type' => 'string', 'default' => '#e5e7eb' ),
                'inputBg' => array( 'type' => 'string', 'default' => '#f9fafb' ),
                'inputBorder' => array( 'type' => 'string', 'default' => '#d1d5db' ),
                'btnColor' => array( 'type' => 'string', 'default' => '#0073aa' ),
                'borderRadius' => array( 'type' => 'number', 'default' => 12 ),
                'padding' => array( 'type' => 'number', 'default' => 28 ),
                'maxWidth' => array( 'type' => 'number', 'default' => 580 ),
                'fontSize' => array( 'type' => 'number', 'default' => 14 ),
            ),
        ) );
    }

    public function render_blocco_auth( $attributes ) {
        if ( is_admin() || is_user_logged_in() ) {
            return '';
        }
        $a = $attributes;
        update_option( '_varalux_auth_block_attrs', $a );
        return '';
    }

    public function editor_assets() {
        $screen = get_current_screen();
        if ( ! $screen ) {
            return;
        }

        wp_enqueue_script(
            'varalux-imballo-block',
            VARALUX_CDN_URL . 'assets/js/imballo-block.js',
            array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
            VARALUX_CDN_VERSION,
            true
        );
    }
}