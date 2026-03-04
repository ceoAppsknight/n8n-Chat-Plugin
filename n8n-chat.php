<?php
/**
 * Plugin Name: N8N Chat Webhook
 * Description: A fully customizable WordPress plugin that integrates n8n webhooks as an interactive chat widget on any WordPress site.
 * Version: 1.0.0
 * Author: Syed Asad
 * License: GPL v3 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: n8n-chat
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'N8N_CHAT_VERSION', '1.0.0' );
define( 'N8N_CHAT_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'N8N_CHAT_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'N8N_CHAT_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

// Include required files.
require_once N8N_CHAT_PLUGIN_DIR . 'includes/class-n8n-chat-admin.php';
require_once N8N_CHAT_PLUGIN_DIR . 'includes/class-n8n-chat-ajax.php';

/**
 * Main plugin class.
 */
final class N8N_Chat {

    private static $instance = null;

    public static function instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init_hooks();
    }

    private function init_hooks() {
        // Admin.
        if ( is_admin() ) {
            new N8N_Chat_Admin();
        }

        // AJAX handler (both logged-in and logged-out users).
        new N8N_Chat_Ajax();

        // Frontend.
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
        add_action( 'wp_footer', array( $this, 'render_chat_widget' ) );

        // Plugin activation defaults.
        register_activation_hook( __FILE__, array( $this, 'activate' ) );
    }

    public function enqueue_frontend_assets() {
        if ( ! get_option( 'n8n_enabled', '1' ) ) {
            return;
        }

        wp_enqueue_style(
            'n8n-chat',
            N8N_CHAT_PLUGIN_URL . 'assets/css/n8n-chat.css',
            array(),
            N8N_CHAT_VERSION
        );

        wp_enqueue_script(
            'n8n-chat',
            N8N_CHAT_PLUGIN_URL . 'assets/js/n8n-chat.js',
            array(),
            N8N_CHAT_VERSION,
            true
        );

        wp_localize_script( 'n8n-chat', 'n8nChat', $this->get_chat_settings() );
    }

    private function get_chat_settings() {
        return array(
            'ajaxUrl'          => admin_url( 'admin-ajax.php' ),
            'nonce'            => wp_create_nonce( 'n8n_chat_nonce' ),
            'welcomeEnabled'   => (bool) get_option( 'n8n_welcome_enabled', '1' ),
            'welcomeText'      => sanitize_textarea_field( get_option( 'n8n_welcome_text', 'Hello! How can I help you today?' ) ),
            'welcomeDelay'     => (int) get_option( 'n8n_welcome_delay', 500 ),
            'windowAnimation'  => sanitize_text_field( get_option( 'n8n_window_animation', 'slide' ) ),
        );
    }

    public function render_chat_widget() {
        if ( ! get_option( 'n8n_enabled', '1' ) ) {
            return;
        }

        include N8N_CHAT_PLUGIN_DIR . 'templates/chat-widget.php';
    }

    public function activate() {
        $defaults = array(
            'n8n_enabled'              => '1',
            'n8n_webhook_url'          => '',
            'n8n_chat_position'        => 'right',
            'n8n_chat_bottom_offset'   => 20,
            'n8n_chat_side_offset'     => 20,
            'n8n_icon_type'            => 'default',
            'n8n_icon_default'         => '💬',
            'n8n_icon_custom_image'    => '',
            'n8n_icon_width'           => 60,
            'n8n_icon_height'          => 60,
            'n8n_icon_background'      => '#3b82f6',
            'n8n_icon_color'           => '#ffffff',
            'n8n_icon_border_radius'   => 50,
            'n8n_window_width'         => 350,
            'n8n_window_height'        => 500,
            'n8n_window_background'    => '#ffffff',
            'n8n_window_header_bg'     => '#3b82f6',
            'n8n_window_header_text'   => '#ffffff',
            'n8n_window_title'         => 'Chat with us',
            'n8n_window_animation'     => 'slide',
            'n8n_user_message_bg'      => '#3b82f6',
            'n8n_user_message_text'    => '#ffffff',
            'n8n_user_message_radius'  => '18px 18px 4px 18px',
            'n8n_user_alignment'       => 'right',
            'n8n_ai_message_bg'        => '#f3f4f6',
            'n8n_ai_message_text'      => '#1f2937',
            'n8n_ai_message_radius'    => '18px 18px 18px 4px',
            'n8n_ai_alignment'         => 'left',
            'n8n_button_background'    => '#3b82f6',
            'n8n_button_color'         => '#9ca3af',
            'n8n_button_hover_bg'      => '#3b82f6',
            'n8n_button_text'          => 'Send',
            'n8n_welcome_enabled'      => '1',
            'n8n_welcome_text'         => 'Hello! How can I help you today?',
            'n8n_welcome_delay'        => 500,
        );

        foreach ( $defaults as $key => $value ) {
            if ( false === get_option( $key ) ) {
                add_option( $key, $value );
            }
        }
    }
}

// Initialize plugin.
N8N_Chat::instance();
