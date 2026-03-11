<?php
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Varalux_CDN_Images {

    const META_KEY = '_varalux_cdn_image';

    private static $instance = null;

    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_filter( 'woocommerce_product_importer_parsed_data', array( $this, 'intercetta_import_csv' ), 10, 1 );
        add_action( 'woocommerce_product_import_inserted_product_object', array( $this, 'salva_meta_cdn_dopo_import' ), 10, 2 );

        add_filter( 'post_thumbnail_html', array( $this, 'sostituisci_thumbnail_html' ), 10, 5 );
        add_filter( 'woocommerce_product_get_image', array( $this, 'sostituisci_immagine_prodotto' ), 10, 5 );
        add_filter( 'woocommerce_placeholder_img_src', array( $this, 'sostituisci_placeholder_src' ), 10, 1 );

        add_filter( 'woocommerce_cart_item_thumbnail', array( $this, 'sostituisci_immagine_carrello' ), 10, 3 );
        add_filter( 'woocommerce_order_item_thumbnail', array( $this, 'sostituisci_immagine_ordine' ), 10, 2 );

        add_filter( 'woocommerce_rest_prepare_product_object', array( $this, 'sostituisci_immagine_rest' ), 10, 3 );
        add_action( 'woocommerce_store_api_cart_item_response', array( $this, 'sostituisci_immagine_store_api' ), 10, 2 );

        add_filter( 'manage_product_posts_columns', array( $this, 'aggiungi_colonna_cdn' ) );
        add_action( 'manage_product_posts_custom_column', array( $this, 'mostra_colonna_cdn' ), 10, 2 );

        add_action( 'add_meta_boxes', array( $this, 'aggiungi_meta_box_cdn' ) );
        add_action( 'woocommerce_process_product_meta', array( $this, 'salva_meta_box_cdn' ) );
    }

    public function intercetta_import_csv( $data ) {
        if ( empty( $data['raw_image_id'] ) && empty( $data['images'] ) ) {
            return $data;
        }

        $domini_consentiti = $this->get_domini_consentiti();
        $cdn_urls = array();
        $immagini_locali = array();

        $immagini = array();
        if ( ! empty( $data['images'] ) && is_array( $data['images'] ) ) {
            $immagini = $data['images'];
        } elseif ( ! empty( $data['raw_image_id'] ) ) {
            $immagini = is_array( $data['raw_image_id'] ) ? $data['raw_image_id'] : array( $data['raw_image_id'] );
        }

        foreach ( $immagini as $url ) {
            if ( ! is_string( $url ) ) {
                $immagini_locali[] = $url;
                continue;
            }
            $url_pulito = trim( $url );
            if ( $this->url_appartiene_a_cdn( $url_pulito, $domini_consentiti ) ) {
                $cdn_urls[] = esc_url( $url_pulito );
            } else {
                $immagini_locali[] = $url_pulito;
            }
        }

        if ( ! empty( $cdn_urls ) ) {
            if ( ! isset( $data['meta_data'] ) ) {
                $data['meta_data'] = array();
            }
            $data['meta_data'][] = array(
                'key'   => self::META_KEY,
                'value' => $cdn_urls[0],
            );
            $data['images'] = $immagini_locali;
            if ( empty( $immagini_locali ) ) {
                $data['raw_image_id'] = '';
            }
        }

        return $data;
    }

    public function salva_meta_cdn_dopo_import( $product, $data ) {
        if ( empty( $data['meta_data'] ) ) {
            return;
        }
        foreach ( $data['meta_data'] as $meta ) {
            if ( $meta['key'] === self::META_KEY ) {
                update_post_meta( $product->get_id(), self::META_KEY, esc_url( $meta['value'] ) );
            }
        }
    }

    public function sostituisci_thumbnail_html( $html, $post_id, $post_thumbnail_id, $size, $attr ) {
        if ( get_post_type( $post_id ) !== 'product' ) {
            return $html;
        }
        $cdn_url = $this->get_cdn_url_validato( $post_id );
        if ( ! $cdn_url ) {
            return $html;
        }
        return $this->genera_img_html( $cdn_url, $size, $post_id, $attr );
    }

    public function sostituisci_immagine_prodotto( $image, $product, $size, $attr, $placeholder ) {
        $cdn_url = $this->get_cdn_url_validato( $product->get_id() );
        if ( ! $cdn_url ) {
            return $image;
        }
        return $this->genera_img_html( $cdn_url, $size, $product->get_id(), $attr );
    }

    public function sostituisci_placeholder_src( $src ) {
        global $product;
        if ( ! $product || ! is_a( $product, 'WC_Product' ) || $product->get_image_id() ) {
            return $src;
        }
        $cdn_url = $this->get_cdn_url_validato( $product->get_id() );
        return $cdn_url ? $cdn_url : $src;
    }

    public function sostituisci_immagine_carrello( $image, $cart_item, $cart_item_key ) {
        $product_id = $cart_item['product_id'];
        $cdn_url = $this->get_cdn_url_validato( $product_id );
        if ( ! $cdn_url ) {
            return $image;
        }
        return $this->genera_img_html( $cdn_url, 'woocommerce_thumbnail', $product_id );
    }

    public function sostituisci_immagine_ordine( $image, $item ) {
        $product_id = $item->get_product_id();
        if ( ! $product_id ) {
            return $image;
        }
        $cdn_url = $this->get_cdn_url_validato( $product_id );
        if ( ! $cdn_url ) {
            return $image;
        }
        return $this->genera_img_html( $cdn_url, 'woocommerce_thumbnail', $product_id );
    }

    public function sostituisci_immagine_rest( $response, $product, $request ) {
        $cdn_url = $this->get_cdn_url_validato( $product->get_id() );
        if ( ! $cdn_url ) {
            return $response;
        }
        $data = $response->get_data();
        if ( isset( $data['images'] ) ) {
            $cdn_image = array(
                'id'  => 0,
                'src' => $cdn_url,
                'name' => get_the_title( $product->get_id() ),
                'alt'  => get_the_title( $product->get_id() ),
            );
            if ( empty( $data['images'] ) ) {
                $data['images'] = array( $cdn_image );
            } else {
                $data['images'][0] = array_merge( $data['images'][0], $cdn_image );
            }
            $response->set_data( $data );
        }
        return $response;
    }

    public function sostituisci_immagine_store_api( $item_data, $cart_item ) {
        $product_id = $cart_item['product_id'];
        $cdn_url = $this->get_cdn_url_validato( $product_id );
        if ( ! $cdn_url ) {
            return $item_data;
        }
        if ( isset( $item_data['images'] ) && is_array( $item_data['images'] ) ) {
            $titolo = get_the_title( $product_id );
            $cdn_image = array(
                'id'        => 0,
                'src'       => $cdn_url,
                'thumbnail' => $cdn_url,
                'srcset'    => '',
                'sizes'     => '',
                'name'      => $titolo,
                'alt'       => $titolo,
            );
            if ( empty( $item_data['images'] ) ) {
                $item_data['images'] = array( $cdn_image );
            } else {
                $item_data['images'][0] = array_merge( $item_data['images'][0], $cdn_image );
            }
        }
        return $item_data;
    }

    public function aggiungi_colonna_cdn( $columns ) {
        $nuove = array();
        foreach ( $columns as $key => $label ) {
            $nuove[ $key ] = $label;
            if ( $key === 'thumb' ) {
                $nuove['varalux_cdn'] = 'CDN';
            }
        }
        return $nuove;
    }

    public function mostra_colonna_cdn( $column, $post_id ) {
        if ( $column !== 'varalux_cdn' ) {
            return;
        }
        $cdn_url = get_post_meta( $post_id, self::META_KEY, true );
        if ( $cdn_url ) {
            echo '<img src="' . esc_url( $cdn_url ) . '" style="width:40px;height:40px;object-fit:cover;border-radius:4px;" />';
        } else {
            echo '<span style="color:#999;">&mdash;</span>';
        }
    }

    public function aggiungi_meta_box_cdn() {
        add_meta_box( 'varalux_cdn_box', 'Immagine CDN', array( $this, 'mostra_meta_box_cdn' ), 'product', 'side' );
    }

    public function mostra_meta_box_cdn( $post ) {
        $cdn_url = get_post_meta( $post->ID, self::META_KEY, true );
        wp_nonce_field( 'varalux_cdn_save', 'varalux_cdn_nonce' );
        ?>
        <p>
            <label for="varalux_cdn_url"><strong>URL CDN:</strong></label><br>
            <input type="url" id="varalux_cdn_url" name="varalux_cdn_url"
                   value="<?php echo esc_attr( $cdn_url ); ?>" style="width:100%;" />
        </p>
        <?php if ( $cdn_url ) : ?>
            <p><img src="<?php echo esc_url( $cdn_url ); ?>" style="max-width:100%;border-radius:4px;" /></p>
        <?php endif; ?>
        <?php
    }

    public function salva_meta_box_cdn( $post_id ) {
        if ( ! isset( $_POST['varalux_cdn_nonce'] ) || ! wp_verify_nonce( $_POST['varalux_cdn_nonce'], 'varalux_cdn_save' ) ) {
            return;
        }
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            return;
        }
        $url = isset( $_POST['varalux_cdn_url'] ) ? sanitize_text_field( wp_unslash( $_POST['varalux_cdn_url'] ) ) : '';
        if ( empty( $url ) ) {
            delete_post_meta( $post_id, self::META_KEY );
        } else {
            update_post_meta( $post_id, self::META_KEY, esc_url( $url ) );
        }
    }

    private function get_domini_consentiti() {
        $opzione = get_option( 'varalux_cdn_allowed_domains', '' );
        if ( empty( $opzione ) ) {
            return array();
        }
        $domini = array();
        foreach ( explode( "\n", $opzione ) as $riga ) {
            $d = strtolower( trim( $riga ) );
            if ( ! empty( $d ) ) {
                $domini[] = $d;
            }
        }
        return $domini;
    }

    private function url_appartiene_a_cdn( $url, $domini ) {
        $parsed = wp_parse_url( $url );
        if ( ! $parsed || empty( $parsed['host'] ) ) {
            return false;
        }
        if ( empty( $domini ) ) {
            $site_host = wp_parse_url( home_url(), PHP_URL_HOST );
            return strtolower( $parsed['host'] ) !== strtolower( $site_host );
        }
        $host = strtolower( $parsed['host'] );
        foreach ( $domini as $dominio ) {
            if ( $host === $dominio || substr( $host, -( strlen( $dominio ) + 1 ) ) === '.' . $dominio ) {
                return true;
            }
        }
        return false;
    }

    public function get_cdn_url_validato( $product_id ) {
        $cdn_url = get_post_meta( $product_id, self::META_KEY, true );
        if ( empty( $cdn_url ) ) {
            return false;
        }
        $url_pulito = esc_url( $cdn_url );
        return ! empty( $url_pulito ) ? $url_pulito : false;
    }

    private function genera_img_html( $url, $size, $post_id, $attr = array() ) {
        $titolo = get_the_title( $post_id );
        $dim = $this->ottieni_dimensioni( $size );
        $classi = 'attachment-' . esc_attr( $size ) . ' size-' . esc_attr( $size ) . ' varalux-cdn-image';
        if ( ! empty( $attr['class'] ) ) {
            $classi .= ' ' . esc_attr( $attr['class'] );
        }
        return sprintf(
            '<img src="%s" alt="%s" class="%s" width="%d" height="%d" loading="lazy" decoding="async" />',
            esc_url( $url ), esc_attr( $titolo ), $classi, intval( $dim[0] ), intval( $dim[1] )
        );
    }

    private function ottieni_dimensioni( $size ) {
        $map = array(
            'thumbnail' => array( 150, 150 ), 'medium' => array( 300, 300 ),
            'large' => array( 1024, 1024 ), 'woocommerce_thumbnail' => array( 300, 300 ),
            'woocommerce_single' => array( 600, 600 ), 'shop_catalog' => array( 300, 300 ),
            'shop_single' => array( 600, 600 ), 'woocommerce_gallery_thumbnail' => array( 100, 100 ),
            'woocommerce_cart' => array( 70, 70 ),
        );
        if ( is_string( $size ) && isset( $map[ $size ] ) ) {
            return $map[ $size ];
        }
        if ( is_array( $size ) && count( $size ) >= 2 ) {
            return array( $size[0], $size[1] );
        }
        return array( 300, 300 );
    }
}