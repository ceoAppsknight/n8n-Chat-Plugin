<?php
/**
 * Chat widget HTML template.
 *
 * @package N8N_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$position       = get_option( 'n8n_chat_position', 'right' );
$bottom_offset  = (int) get_option( 'n8n_chat_bottom_offset', 20 );
$side_offset    = (int) get_option( 'n8n_chat_side_offset', 20 );
$icon_type      = get_option( 'n8n_icon_type', 'default' );
$icon_default   = get_option( 'n8n_icon_default', '💬' );
$icon_image     = get_option( 'n8n_icon_custom_image', '' );
$window_title   = get_option( 'n8n_window_title', 'Chat with us' );
$button_text    = get_option( 'n8n_button_text', 'Send' );
$animation      = get_option( 'n8n_window_animation', 'slide' );

// Build inline CSS custom properties from settings.
$css_vars = sprintf(
    '--n8n-icon-width:%dpx;--n8n-icon-height:%dpx;--n8n-icon-bg:%s;--n8n-icon-color:%s;--n8n-icon-radius:%d%%;' .
    '--n8n-window-width:%dpx;--n8n-window-height:%dpx;--n8n-window-bg:%s;--n8n-header-bg:%s;--n8n-header-color:%s;' .
    '--n8n-user-msg-bg:%s;--n8n-user-msg-color:%s;--n8n-user-msg-radius:%s;' .
    '--n8n-ai-msg-bg:%s;--n8n-ai-msg-color:%s;--n8n-ai-msg-radius:%s;' .
    '--n8n-btn-bg:%s;--n8n-send-inactive:%s;--n8n-send-active:%s;',
    (int) get_option( 'n8n_icon_width', 60 ),
    (int) get_option( 'n8n_icon_height', 60 ),
    esc_attr( get_option( 'n8n_icon_background', '#3b82f6' ) ),
    esc_attr( get_option( 'n8n_icon_color', '#ffffff' ) ),
    (int) get_option( 'n8n_icon_border_radius', 50 ),
    (int) get_option( 'n8n_window_width', 380 ),
    (int) get_option( 'n8n_window_height', 520 ),
    esc_attr( get_option( 'n8n_window_background', '#ffffff' ) ),
    esc_attr( get_option( 'n8n_window_header_bg', '#3b82f6' ) ),
    esc_attr( get_option( 'n8n_window_header_text', '#ffffff' ) ),
    esc_attr( get_option( 'n8n_user_message_bg', '#3b82f6' ) ),
    esc_attr( get_option( 'n8n_user_message_text', '#ffffff' ) ),
    esc_attr( get_option( 'n8n_user_message_radius', '18px 18px 4px 18px' ) ),
    esc_attr( get_option( 'n8n_ai_message_bg', '#f3f4f6' ) ),
    esc_attr( get_option( 'n8n_ai_message_text', '#1f2937' ) ),
    esc_attr( get_option( 'n8n_ai_message_radius', '18px 18px 18px 4px' ) ),
    esc_attr( get_option( 'n8n_button_background', '#3b82f6' ) ),
    esc_attr( get_option( 'n8n_button_color', '#9ca3af' ) ),
    esc_attr( get_option( 'n8n_button_hover_bg', '#3b82f6' ) )
);

// Position styles.
$position_style = sprintf( 'bottom:%dpx;', $bottom_offset );
if ( 'left' === $position ) {
    $position_style .= sprintf( 'left:%dpx;', $side_offset );
} else {
    $position_style .= sprintf( 'right:%dpx;', $side_offset );
}

// User/AI alignment data attributes.
$user_align = get_option( 'n8n_user_alignment', 'right' );
$ai_align   = get_option( 'n8n_ai_alignment', 'left' );
?>

<div id="n8n-chat-container"
     style="<?php echo esc_attr( $css_vars ); ?>"
     data-position="<?php echo esc_attr( $position ); ?>"
     data-animation="<?php echo esc_attr( $animation ); ?>"
     data-user-align="<?php echo esc_attr( $user_align ); ?>"
     data-ai-align="<?php echo esc_attr( $ai_align ); ?>">

    <!-- Chat Toggle Button -->
    <button id="n8n-chat-toggle" class="n8n-chat-toggle" style="<?php echo esc_attr( $position_style ); ?>" aria-label="<?php esc_attr_e( 'Open chat', 'n8n-chat' ); ?>" type="button">
        <span class="n8n-chat-icon">
            <?php if ( 'custom' === $icon_type && ! empty( $icon_image ) ) : ?>
                <img src="<?php echo esc_url( $icon_image ); ?>" alt="<?php esc_attr_e( 'Chat', 'n8n-chat' ); ?>" />
            <?php else : ?>
                <?php echo esc_html( $icon_default ); ?>
            <?php endif; ?>
        </span>
    </button>

    <!-- Chat Window -->
    <div id="n8n-chat-window" class="n8n-chat-window n8n-animation-<?php echo esc_attr( $animation ); ?>" style="<?php echo esc_attr( $position_style ); ?>">
        <!-- Header -->
        <div class="n8n-chat-header">
            <div class="n8n-chat-header-left">
                <span class="n8n-chat-avatar">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                </span>
                <div class="n8n-chat-header-info">
                    <span class="n8n-chat-title"><?php echo esc_html( $window_title ); ?></span>
                    <span class="n8n-chat-status">
                        <span class="n8n-chat-status-dot"></span>
                        <?php esc_html_e( 'Online', 'n8n-chat' ); ?>
                    </span>
                </div>
            </div>
            <button class="n8n-chat-close" aria-label="<?php esc_attr_e( 'Close chat', 'n8n-chat' ); ?>" type="button">
                <span class="n8n-chat-close-icon" aria-hidden="true">&times;</span>
            </button>
        </div>

        <!-- Messages Container -->
        <div class="n8n-chat-messages" id="n8n-chat-messages"></div>

        <!-- Input Area -->
        <div class="n8n-chat-input-area">
            <div class="n8n-chat-input-wrap">
                <input type="text"
                       class="n8n-chat-input"
                       id="n8n-chat-input"
                       placeholder="<?php esc_attr_e( 'Type your message...', 'n8n-chat' ); ?>"
                       aria-label="<?php esc_attr_e( 'Type your message', 'n8n-chat' ); ?>" />
                <button class="n8n-chat-send-btn" id="n8n-chat-send" type="button" aria-label="<?php esc_attr_e( 'Send message', 'n8n-chat' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" id="send">
                        <path fill="none" d="M0 0h24v24H0V0z"></path>
                        <path fill="currentColor" d="M3.4 20.4l17.45-7.48c.81-.35.81-1.49 0-1.84L3.4 3.6c-.66-.29-1.39.2-1.39.91L2 9.12c0 .5.37.93.87.99L17 12 2.87 13.88c-.5.07-.87.5-.87 1l.01 4.61c0 .71.73 1.2 1.39.91z"></path>
                    </svg>
                </button>
            </div>
        </div>
    </div>
</div>
