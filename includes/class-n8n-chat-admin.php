<?php
/**
 * Admin settings page.
 *
 * @package N8N_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class N8N_Chat_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
    }

    public function enqueue_admin_assets( $hook ) {
        if ( 'settings_page_n8n-chat' !== $hook ) {
            return;
        }
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );
        wp_enqueue_media();
        wp_add_inline_script( 'wp-color-picker', '
            jQuery(document).ready(function($){
                $(".n8n-color-picker").wpColorPicker();
                $(".n8n-upload-btn").on("click", function(e){
                    e.preventDefault();
                    var btn = $(this);
                    var input = btn.prev("input");
                    var frame = wp.media({ title: "Select Icon Image", multiple: false, library: { type: "image" } });
                    frame.on("select", function(){
                        var attachment = frame.state().get("selection").first().toJSON();
                        input.val(attachment.url);
                    });
                    frame.open();
                });
            });
        ' );
    }

    public function add_admin_menu() {
        add_options_page(
            __( 'N8N Chat Settings', 'n8n-chat' ),
            __( 'N8N Chat', 'n8n-chat' ),
            'manage_options',
            'n8n-chat',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        // --- General Settings ---
        add_settings_section( 'n8n_general', __( 'General Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_webhook_url', __( 'Webhook URL', 'n8n-chat' ), 'url', 'n8n_general', '' );
        $this->add_field( 'n8n_enabled', __( 'Enable Chat Widget', 'n8n-chat' ), 'checkbox', 'n8n_general', true );
        $this->add_field( 'n8n_chat_position', __( 'Chat Position', 'n8n-chat' ), 'select', 'n8n_general', 'right', array( 'left' => 'Left', 'right' => 'Right' ) );
        $this->add_field( 'n8n_chat_bottom_offset', __( 'Bottom Offset (px)', 'n8n-chat' ), 'number', 'n8n_general', 20 );
        $this->add_field( 'n8n_chat_side_offset', __( 'Side Offset (px)', 'n8n-chat' ), 'number', 'n8n_general', 20 );

        // --- Chat Icon Settings ---
        add_settings_section( 'n8n_icon', __( 'Chat Icon Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_icon_type', __( 'Icon Type', 'n8n-chat' ), 'select', 'n8n_icon', 'default', array( 'default' => 'Default Emoji', 'custom' => 'Custom Image' ) );
        $this->add_field( 'n8n_icon_default', __( 'Default Emoji', 'n8n-chat' ), 'text', 'n8n_icon', '💬' );
        $this->add_field( 'n8n_icon_custom_image', __( 'Custom Image URL', 'n8n-chat' ), 'image', 'n8n_icon', '' );
        $this->add_field( 'n8n_icon_width', __( 'Icon Width (px)', 'n8n-chat' ), 'number', 'n8n_icon', 60 );
        $this->add_field( 'n8n_icon_height', __( 'Icon Height (px)', 'n8n-chat' ), 'number', 'n8n_icon', 60 );
        $this->add_field( 'n8n_icon_background', __( 'Icon Background', 'n8n-chat' ), 'color', 'n8n_icon', '#3b82f6' );
        $this->add_field( 'n8n_icon_color', __( 'Icon Color', 'n8n-chat' ), 'color', 'n8n_icon', '#ffffff' );
        $this->add_field( 'n8n_icon_border_radius', __( 'Border Radius (%)', 'n8n-chat' ), 'number', 'n8n_icon', 50 );

        // --- Chat Window Settings ---
        add_settings_section( 'n8n_window', __( 'Chat Window Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_window_width', __( 'Window Width (px)', 'n8n-chat' ), 'number', 'n8n_window', 350 );
        $this->add_field( 'n8n_window_height', __( 'Window Height (px)', 'n8n-chat' ), 'number', 'n8n_window', 500 );
        $this->add_field( 'n8n_window_background', __( 'Window Background', 'n8n-chat' ), 'color', 'n8n_window', '#ffffff' );
        $this->add_field( 'n8n_window_header_bg', __( 'Header Background', 'n8n-chat' ), 'color', 'n8n_window', '#3b82f6' );
        $this->add_field( 'n8n_window_header_text', __( 'Header Text Color', 'n8n-chat' ), 'color', 'n8n_window', '#ffffff' );
        $this->add_field( 'n8n_window_title', __( 'Window Title', 'n8n-chat' ), 'text', 'n8n_window', 'Chat with us' );
        $this->add_field( 'n8n_window_animation', __( 'Open Animation', 'n8n-chat' ), 'select', 'n8n_window', 'slide', array( 'fade' => 'Fade', 'slide' => 'Slide', 'scale' => 'Scale' ) );

        // --- User Message Settings ---
        add_settings_section( 'n8n_user_msg', __( 'User Message Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_user_message_bg', __( 'Message Background', 'n8n-chat' ), 'color', 'n8n_user_msg', '#3b82f6' );
        $this->add_field( 'n8n_user_message_text', __( 'Message Text Color', 'n8n-chat' ), 'color', 'n8n_user_msg', '#ffffff' );
        $this->add_field( 'n8n_user_message_radius', __( 'Border Radius', 'n8n-chat' ), 'text', 'n8n_user_msg', '18px 18px 4px 18px' );
        $this->add_field( 'n8n_user_alignment', __( 'Alignment', 'n8n-chat' ), 'select', 'n8n_user_msg', 'right', array( 'left' => 'Left', 'right' => 'Right' ) );

        // --- AI Message Settings ---
        add_settings_section( 'n8n_ai_msg', __( 'AI Message Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_ai_message_bg', __( 'Message Background', 'n8n-chat' ), 'color', 'n8n_ai_msg', '#f3f4f6' );
        $this->add_field( 'n8n_ai_message_text', __( 'Message Text Color', 'n8n-chat' ), 'color', 'n8n_ai_msg', '#1f2937' );
        $this->add_field( 'n8n_ai_message_radius', __( 'Border Radius', 'n8n-chat' ), 'text', 'n8n_ai_msg', '18px 18px 18px 4px' );
        $this->add_field( 'n8n_ai_alignment', __( 'Alignment', 'n8n-chat' ), 'select', 'n8n_ai_msg', 'left', array( 'left' => 'Left', 'right' => 'Right' ) );

        // --- Button Settings ---
        add_settings_section( 'n8n_button', __( 'Send Button Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_button_background', __( 'Accent Color', 'n8n-chat' ), 'color', 'n8n_button', '#3b82f6' );
        $this->add_field( 'n8n_button_color', __( 'Send Icon Inactive Color', 'n8n-chat' ), 'color', 'n8n_button', '#9ca3af' );
        $this->add_field( 'n8n_button_hover_bg', __( 'Send Icon Active Color', 'n8n-chat' ), 'color', 'n8n_button', '#3b82f6' );
        $this->add_field( 'n8n_button_text', __( 'Button Label', 'n8n-chat' ), 'text', 'n8n_button', 'Send' );

        // --- Welcome Message Settings ---
        add_settings_section( 'n8n_welcome', __( 'Welcome Message Settings', 'n8n-chat' ), null, 'n8n-chat' );

        $this->add_field( 'n8n_welcome_enabled', __( 'Enable Welcome Message', 'n8n-chat' ), 'checkbox', 'n8n_welcome', true );
        $this->add_field( 'n8n_welcome_text', __( 'Welcome Message', 'n8n-chat' ), 'textarea', 'n8n_welcome', 'Hello! How can I help you today?' );
        $this->add_field( 'n8n_welcome_delay', __( 'Display Delay (ms)', 'n8n-chat' ), 'number', 'n8n_welcome', 500 );
    }

    private function add_field( $id, $title, $type, $section, $default, $options = array() ) {
        register_setting( 'n8n_chat_settings', $id, array( 'sanitize_callback' => $this->get_sanitize_callback( $type ) ) );

        add_settings_field(
            $id,
            $title,
            array( $this, 'render_field' ),
            'n8n-chat',
            $section,
            array(
                'id'      => $id,
                'type'    => $type,
                'default' => $default,
                'options' => $options,
            )
        );
    }

    private function get_sanitize_callback( $type ) {
        switch ( $type ) {
            case 'url':
                return 'esc_url_raw';
            case 'number':
                return 'absint';
            case 'color':
                return array( $this, 'sanitize_color' );
            case 'checkbox':
                return array( $this, 'sanitize_checkbox' );
            case 'textarea':
                return 'sanitize_textarea_field';
            default:
                return 'sanitize_text_field';
        }
    }

    public function sanitize_color( $value ) {
        $value = sanitize_text_field( $value );
        if ( preg_match( '/^#([a-fA-F0-9]{3}){1,2}$/', $value ) ) {
            return $value;
        }
        return '';
    }

    public function sanitize_checkbox( $value ) {
        return $value ? '1' : '';
    }

    public function render_field( $args ) {
        $id      = $args['id'];
        $type    = $args['type'];
        $default = $args['default'];
        $options = $args['options'];
        $value   = get_option( $id, $default );

        switch ( $type ) {
            case 'text':
            case 'url':
                printf(
                    '<input type="%s" id="%s" name="%s" value="%s" class="regular-text" />',
                    esc_attr( $type ),
                    esc_attr( $id ),
                    esc_attr( $id ),
                    esc_attr( $value )
                );
                break;

            case 'number':
                printf(
                    '<input type="number" id="%s" name="%s" value="%s" class="small-text" />',
                    esc_attr( $id ),
                    esc_attr( $id ),
                    esc_attr( $value )
                );
                break;

            case 'color':
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" class="n8n-color-picker" />',
                    esc_attr( $id ),
                    esc_attr( $id ),
                    esc_attr( $value )
                );
                break;

            case 'checkbox':
                printf(
                    '<input type="checkbox" id="%s" name="%s" value="1" %s />',
                    esc_attr( $id ),
                    esc_attr( $id ),
                    checked( $value, '1', false )
                );
                break;

            case 'select':
                printf( '<select id="%s" name="%s">', esc_attr( $id ), esc_attr( $id ) );
                foreach ( $options as $key => $label ) {
                    printf(
                        '<option value="%s" %s>%s</option>',
                        esc_attr( $key ),
                        selected( $value, $key, false ),
                        esc_html( $label )
                    );
                }
                echo '</select>';
                break;

            case 'textarea':
                printf(
                    '<textarea id="%s" name="%s" rows="4" class="large-text">%s</textarea>',
                    esc_attr( $id ),
                    esc_attr( $id ),
                    esc_textarea( $value )
                );
                break;

            case 'image':
                printf(
                    '<input type="text" id="%s" name="%s" value="%s" class="regular-text" />',
                    esc_attr( $id ),
                    esc_attr( $id ),
                    esc_attr( $value )
                );
                echo ' <button type="button" class="button n8n-upload-btn">' . esc_html__( 'Upload Image', 'n8n-chat' ) . '</button>';
                break;
        }
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }
        ?>
        <div class="wrap">
            <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
            <form action="options.php" method="post">
                <?php
                settings_fields( 'n8n_chat_settings' );
                do_settings_sections( 'n8n-chat' );
                submit_button();
                ?>
            </form>
        </div>
        <?php
    }
}
