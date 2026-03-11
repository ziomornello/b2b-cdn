<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_Custom_Fields {

    const META_INDICE        = '_varalux_indice';
    const META_FORNITORE     = '_varalux_fornitore';
    const META_COD_BARRE     = '_varalux_cod_barre';
    const META_IMBALLO       = '_varalux_imballo';
    const META_SOTTOIMBALLO  = '_varalux_sottoimballo';
    const META_ECOMMERCE     = '_varalux_ecommerce';
    const META_MODALITA_QTY  = '_varalux_modalita_qty';
    const META_NASCONDI_CARTONI       = '_varalux_nascondi_cartoni';
    const META_ABILITA_SOTTOIMBALLO   = '_varalux_abilita_sottoimballo';
    const META_LISTINO_1     = '_varalux_listino_1';
    const META_LISTINO_2     = '_varalux_listino_2';
    const META_LISTINO_3     = '_varalux_listino_3';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_product_data_tabs', array( $this, 'aggiungi_tab_varalux' ) );
        add_action( 'woocommerce_product_data_panels', array( $this, 'mostra_pannello_varalux' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'salva_campi_varalux' ) );
        add_filter( 'manage_product_posts_columns', array( $this, 'aggiungi_colonne_admin' ) );
        add_action( 'manage_product_posts_custom_column', array( $this, 'mostra_colonne_admin' ), 10, 2 );
        add_filter( 'manage_edit-product_sortable_columns', array( $this, 'colonne_ordinabili' ) );
        add_action( 'pre_get_posts', array( $this, 'ordina_per_indice' ) );
        add_action( 'woocommerce_product_query', array( $this, 'ordina_catalogo_per_indice' ) );
        add_action( 'woocommerce_product_meta_end', array( $this, 'mostra_campi_frontend' ) );
    }

    public function aggiungi_tab_varalux( $tabs ) {
        $tabs['varalux_fields'] = array(
            'label'    => 'Varalux',
            'target'   => 'varalux_product_data',
            'class'    => array(),
            'priority' => 80,
        );
        return $tabs;
    }

    public function mostra_pannello_varalux() {
        global $post;
        $product_id = $post->ID;
        $nascondi_cartoni = get_post_meta( $product_id, self::META_NASCONDI_CARTONI, true );
        $abilita_sotto    = get_post_meta( $product_id, self::META_ABILITA_SOTTOIMBALLO, true );
        ?>
        <div id="varalux_product_data" class="panel woocommerce_options_panel">
            <div class="options_group">
                <h4 style="padding-left:12px;">Dati Varalux</h4>
                <?php
                woocommerce_wp_text_input( array(
                    'id'          => self::META_INDICE,
                    'label'       => 'Indice (ordinamento)',
                    'desc_tip'    => true,
                    'description' => 'Numero indice per ordinamento catalogo',
                    'type'        => 'text',
                ) );
                woocommerce_wp_text_input( array(
                    'id'    => self::META_FORNITORE,
                    'label' => 'Fornitore',
                ) );
                woocommerce_wp_text_input( array(
                    'id'    => self::META_COD_BARRE,
                    'label' => 'Codice a barre',
                ) );
                woocommerce_wp_text_input( array(
                    'id'          => self::META_IMBALLO,
                    'label'       => 'Imballo (pezzi per imballo)',
                    'type'        => 'number',
                    'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
                ) );
                woocommerce_wp_text_input( array(
                    'id'          => self::META_SOTTOIMBALLO,
                    'label'       => 'Sottoimballo (pezzi)',
                    'type'        => 'number',
                    'custom_attributes' => array( 'min' => '0', 'step' => '1' ),
                ) );
                ?>
            </div>
            <div class="options_group">
                <h4 style="padding-left:12px;">Pulsanti imballo</h4>
                <?php
                woocommerce_wp_checkbox( array(
                    'id'          => self::META_NASCONDI_CARTONI,
                    'label'       => 'Nascondi "Aggiungi per Imballo"',
                    'description' => 'Spunta per nascondere il pulsante imballo su questo prodotto (attivo di default)',
                    'value'       => $nascondi_cartoni ? $nascondi_cartoni : 'no',
                ) );
                woocommerce_wp_checkbox( array(
                    'id'          => self::META_ABILITA_SOTTOIMBALLO,
                    'label'       => 'Abilita "Aggiungi per Sottoimballo"',
                    'description' => 'Spunta per abilitare il pulsante sottoimballo su questo prodotto (disattivato di default)',
                    'value'       => $abilita_sotto ? $abilita_sotto : 'no',
                ) );
                ?>
            </div>
            <div class="options_group">
                <h4 style="padding-left:12px;">Listini prezzi</h4>
                <?php
                woocommerce_wp_text_input( array(
                    'id'          => self::META_LISTINO_1,
                    'label'       => 'Listino 1',
                    'type'        => 'text',
                    'data_type'   => 'price',
                    'desc_tip'    => true,
                    'description' => 'Prezzo listino 1',
                ) );
                woocommerce_wp_text_input( array(
                    'id'          => self::META_LISTINO_2,
                    'label'       => 'Listino 2',
                    'type'        => 'text',
                    'data_type'   => 'price',
                    'desc_tip'    => true,
                    'description' => 'Prezzo listino 2',
                ) );
                woocommerce_wp_text_input( array(
                    'id'          => self::META_LISTINO_3,
                    'label'       => 'Listino 3',
                    'type'        => 'text',
                    'data_type'   => 'price',
                    'desc_tip'    => true,
                    'description' => 'Prezzo listino 3',
                ) );
                ?>
            </div>
            <div class="options_group">
                <?php
                woocommerce_wp_select( array(
                    'id'      => self::META_MODALITA_QTY,
                    'label'   => 'Modalita acquisto quantita',
                    'options' => array(
                        'singolo'      => 'Singolo pezzo (nessun vincolo)',
                        'imballo'      => 'Solo per cartoni',
                        'sottoimballo' => 'Solo per sottoimballo',
                        'entrambi'     => 'Cartoni e sottoimballo',
                    ),
                    'desc_tip'    => true,
                    'description' => 'Definisce come il cliente puo aggiungere quantita al carrello',
                ) );
                woocommerce_wp_select( array(
                    'id'      => self::META_ECOMMERCE,
                    'label'   => 'Visibile in e-commerce',
                    'options' => array(
                        'si' => 'Si',
                        'no' => 'No',
                    ),
                ) );
                ?>
            </div>
        </div>
        <?php
    }

    public function salva_campi_varalux( $post_id ) {
        $campi = array(
            self::META_INDICE,
            self::META_FORNITORE,
            self::META_COD_BARRE,
            self::META_IMBALLO,
            self::META_SOTTOIMBALLO,
            self::META_MODALITA_QTY,
            self::META_ECOMMERCE,
            self::META_LISTINO_1,
            self::META_LISTINO_2,
            self::META_LISTINO_3,
        );
        foreach ( $campi as $campo ) {
            if ( isset( $_POST[ $campo ] ) ) {
                update_post_meta( $post_id, $campo, sanitize_text_field( wp_unslash( $_POST[ $campo ] ) ) );
            }
        }
        $nascondi_cartoni = isset( $_POST[ self::META_NASCONDI_CARTONI ] ) ? 'yes' : 'no';
        update_post_meta( $post_id, self::META_NASCONDI_CARTONI, $nascondi_cartoni );

        $abilita_sotto = isset( $_POST[ self::META_ABILITA_SOTTOIMBALLO ] ) ? 'yes' : 'no';
        update_post_meta( $post_id, self::META_ABILITA_SOTTOIMBALLO, $abilita_sotto );
    }

    public function aggiungi_colonne_admin( $columns ) {
        $nuove = array();
        foreach ( $columns as $key => $label ) {
            if ( $key === 'sku' ) {
                $nuove['varalux_indice'] = 'Indice';
            }
            $nuove[ $key ] = $label;
            if ( $key === 'sku' ) {
                $nuove['varalux_imballo'] = 'Imb.';
                $nuove['varalux_sotto']   = 'Sotto.';
            }
        }
        return $nuove;
    }

    public function mostra_colonne_admin( $column, $post_id ) {
        switch ( $column ) {
            case 'varalux_indice':
                $val = get_post_meta( $post_id, self::META_INDICE, true );
                echo $val ? esc_html( $val ) : '<span style="color:#999;">&mdash;</span>';
                break;
            case 'varalux_imballo':
                $val = get_post_meta( $post_id, self::META_IMBALLO, true );
                echo $val ? esc_html( $val ) : '<span style="color:#999;">&mdash;</span>';
                break;
            case 'varalux_sotto':
                $val = get_post_meta( $post_id, self::META_SOTTOIMBALLO, true );
                echo ( $val && intval( $val ) > 0 ) ? esc_html( $val ) : '<span style="color:#999;">&mdash;</span>';
                break;
        }
    }

    public function colonne_ordinabili( $columns ) {
        $columns['varalux_indice'] = 'varalux_indice';
        return $columns;
    }

    public function ordina_per_indice( $query ) {
        if ( ! is_admin() || ! $query->is_main_query() ) {
            return;
        }
        if ( $query->get( 'orderby' ) === 'varalux_indice' ) {
            $query->set( 'meta_key', self::META_INDICE );
            $query->set( 'orderby', 'meta_value_num' );
        }
    }

    public function ordina_catalogo_per_indice( $query ) {
        if ( is_admin() ) {
            return;
        }
        $orderby = $query->get( 'orderby' );
        if ( empty( $orderby ) || $orderby === 'menu_order title' || $orderby === 'menu_order' ) {
            $query->set( 'meta_key', self::META_INDICE );
            $query->set( 'orderby', 'meta_value_num' );
            $query->set( 'order', 'ASC' );
        }
    }

    public function mostra_campi_frontend() {
        global $product;
        if ( ! $product ) {
            return;
        }
        $pid = $product->get_id();

        $fornitore = get_post_meta( $pid, self::META_FORNITORE, true );
        $cod_barre = get_post_meta( $pid, self::META_COD_BARRE, true );

        if ( $fornitore ) {
            echo '<span class="varalux-meta"><strong>Fornitore:</strong> ' . esc_html( $fornitore ) . '</span><br>';
        }
        if ( $cod_barre ) {
            echo '<span class="varalux-meta"><strong>Cod. a barre:</strong> ' . esc_html( $cod_barre ) . '</span><br>';
        }
    }

    public static function prodotto_mostra_cartoni( $product_id ) {
        $imballo = intval( get_post_meta( $product_id, self::META_IMBALLO, true ) );
        if ( $imballo <= 0 ) {
            return false;
        }
        $nascondi = get_post_meta( $product_id, self::META_NASCONDI_CARTONI, true );
        return $nascondi !== 'yes';
    }

    public static function prodotto_mostra_sottoimballo( $product_id ) {
        $sotto = intval( get_post_meta( $product_id, self::META_SOTTOIMBALLO, true ) );
        if ( $sotto <= 0 ) {
            return false;
        }
        $abilita = get_post_meta( $product_id, self::META_ABILITA_SOTTOIMBALLO, true );
        return $abilita === 'yes';
    }
}