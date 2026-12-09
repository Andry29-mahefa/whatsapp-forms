<?php
/**
 * Plugin Name: WhatsApp Forms
 * Description: Ajoute un formulaire de contact dont les soumissions sont envoyées automatiquement sur le WhatsApp de l'administrateur via l'API WhatsApp Business (Meta Cloud API).
 * Version: 1.0.2
 * Author: RAZAKAHARITSIMBA ANDRY MAHEFA
 * Text Domain: whatsapp-forms
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Sécurité : pas d'accès direct au fichier.
}

define( 'WAF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAF_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WAF_VERSION', '1.0.2' );

require_once WAF_PLUGIN_DIR . 'includes/class-whatsapp-api.php';
require_once WAF_PLUGIN_DIR . 'includes/class-form-cpt.php';
require_once WAF_PLUGIN_DIR . 'includes/class-admin-settings.php';
require_once WAF_PLUGIN_DIR . 'includes/class-form-handler.php';

/**
 * Initialisation du plugin.
 */
function waf_init_plugin() {
    new WAF_Form_CPT();
    new WAF_Admin_Settings();
    new WAF_Form_Handler();
}
add_action( 'plugins_loaded', 'waf_init_plugin' );

/**
 * Chargement des assets (CSS/JS) sur tout le site, nécessaire pour le bouton flottant en footer.
 */
function waf_enqueue_assets() {
    wp_enqueue_style( 'waf-form-style', WAF_PLUGIN_URL . 'assets/css/form.css', array(), WAF_VERSION );
    wp_enqueue_script( 'waf-form-script', WAF_PLUGIN_URL . 'assets/js/form.js', array( 'jquery' ), WAF_VERSION, true );
    wp_localize_script(
        'waf-form-script',
        'wafAjax',
        array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'waf_form_nonce' ),
        )
    );
}
add_action( 'wp_enqueue_scripts', 'waf_enqueue_assets' );
