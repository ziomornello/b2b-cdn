<?php
/**
 * Plugin Name: Varalux CDN Images for WooCommerce
 * Description: Importazione prodotti da XLSX/CSV con immagini CDN, campi personalizzati (cartoni, sottoimballo, fornitore) e funzionalita B2B
 * Version: 2.11.0
 * Author: Varalux
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * License: GPLv2 or later
 * Text Domain: varalux-cdn-images
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'VARALUX_CDN_VERSION', '2.11.0' );
define( 'VARALUX_CDN_PATH', plugin_dir_path( __FILE__ ) );
define( 'VARALUX_CDN_URL', plugin_dir_url( __FILE__ ) );

require_once VARALUX_CDN_PATH . 'includes/class-cdn-images.php';
require_once VARALUX_CDN_PATH . 'includes/class-custom-fields.php';
require_once VARALUX_CDN_PATH . 'includes/class-importer.php';
require_once VARALUX_CDN_PATH . 'includes/class-b2b.php';
require_once VARALUX_CDN_PATH . 'includes/class-imballo.php';
require_once VARALUX_CDN_PATH . 'includes/class-settings.php';
require_once VARALUX_CDN_PATH . 'includes/class-gutenberg-block.php';
require_once VARALUX_CDN_PATH . 'includes/class-customer-dashboard.php';
require_once VARALUX_CDN_PATH . 'includes/class-agent.php';
require_once VARALUX_CDN_PATH . 'includes/class-order-review.php';
require_once VARALUX_CDN_PATH . 'includes/class-nav-menu.php';

add_action( 'plugins_loaded', function() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', function() {
            echo '<div class="notice notice-error"><p>';
            echo '<strong>Varalux CDN Images:</strong> Questo plugin richiede WooCommerce 7.0+ per funzionare.';
            echo '</p></div>';
        } );
        return;
    }

    Varalux_CDN_Images::get_instance();
    Varalux_Custom_Fields::get_instance();
    Varalux_Importer::get_instance();
    Varalux_B2B::get_instance();
    Varalux_Imballo::get_instance();
    Varalux_Settings::get_instance();
    Varalux_Gutenberg_Block::get_instance();
    Varalux_Customer_Dashboard::get_instance();
    Varalux_Agent::get_instance();
    Varalux_Order_Review::get_instance();
    Varalux_Nav_Menu::get_instance();
} );