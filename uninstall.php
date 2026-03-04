<?php
/**
 * Cleanup on plugin uninstall.
 *
 * @package N8N_Chat
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$options = array(
    'n8n_enabled',
    'n8n_webhook_url',
    'n8n_chat_position',
    'n8n_chat_bottom_offset',
    'n8n_chat_side_offset',
    'n8n_icon_type',
    'n8n_icon_default',
    'n8n_icon_custom_image',
    'n8n_icon_width',
    'n8n_icon_height',
    'n8n_icon_background',
    'n8n_icon_color',
    'n8n_icon_border_radius',
    'n8n_window_width',
    'n8n_window_height',
    'n8n_window_background',
    'n8n_window_header_bg',
    'n8n_window_header_text',
    'n8n_window_title',
    'n8n_window_animation',
    'n8n_user_message_bg',
    'n8n_user_message_text',
    'n8n_user_message_radius',
    'n8n_user_alignment',
    'n8n_ai_message_bg',
    'n8n_ai_message_text',
    'n8n_ai_message_radius',
    'n8n_ai_alignment',
    'n8n_button_background',
    'n8n_button_color',
    'n8n_button_hover_bg',
    'n8n_button_text',
    'n8n_button_border_radius',
    'n8n_welcome_enabled',
    'n8n_welcome_text',
    'n8n_welcome_delay',
);

foreach ( $options as $option ) {
    delete_option( $option );
}
