<?php
/**
 * AJAX handler for webhook communication.
 *
 * @package N8N_Chat
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class N8N_Chat_Ajax {

    public function __construct() {
        add_action( 'wp_ajax_n8n_chat_send_message', array( $this, 'handle_send_message' ) );
        add_action( 'wp_ajax_nopriv_n8n_chat_send_message', array( $this, 'handle_send_message' ) );
    }

    public function handle_send_message() {
        // Verify nonce.
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'n8n_chat_nonce' ) ) {
            wp_send_json_error( array( 'message' => __( 'Security check failed.', 'n8n-chat' ) ) );
        }

        // Get and validate message.
        $message = isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
        if ( empty( $message ) ) {
            wp_send_json_error( array( 'message' => __( 'Message cannot be empty.', 'n8n-chat' ) ) );
        }

        // Get webhook URL.
        $webhook_url = get_option( 'n8n_webhook_url', '' );
        if ( empty( $webhook_url ) ) {
            wp_send_json_error( array( 'message' => __( 'Chat is not configured. Please set up the webhook URL.', 'n8n-chat' ) ) );
        }

        // Get or generate session ID (n8n expects 'sessionId').
        // Validate UUID format to prevent session hijacking via arbitrary IDs.
        $session_id = isset( $_POST['session_id'] ) ? sanitize_text_field( wp_unslash( $_POST['session_id'] ) ) : '';
        if ( empty( $session_id ) || ! preg_match( '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $session_id ) ) {
            $session_id = wp_generate_uuid4();
        }

        // Build request body in n8n Chat Trigger format.
        $body = array(
            'action'    => 'sendMessage',
            'sessionId' => $session_id,
            'chatInput' => $message,
        );

        // Send request to n8n webhook.
        $response = wp_remote_post( $webhook_url, array(
            'timeout'   => 60,
            'sslverify' => true,
            'headers'   => array(
                'Content-Type' => 'application/json',
                'Accept'       => 'application/json, text/plain, */*',
            ),
            'body'      => wp_json_encode( $body ),
        ) );

        // Handle connection errors.
        if ( is_wp_error( $response ) ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( 'N8N Chat webhook error: ' . $response->get_error_message() );
            }
            wp_send_json_error( array(
                'message' => __( 'Unable to connect to chat service. Please try again later.', 'n8n-chat' ),
            ) );
        }

        $status_code   = wp_remote_retrieve_response_code( $response );
        $response_body = wp_remote_retrieve_body( $response );
        $ai_message    = $this->extract_message( $response_body );

        // Non-2xx responses are always errors.
        if ( $status_code < 200 || $status_code >= 300 ) {
            if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
                error_log( sprintf( 'N8N Chat webhook HTTP %d: %s', $status_code, substr( $response_body, 0, 500 ) ) );
            }
            $error_msg = ! empty( $ai_message )
                ? sanitize_text_field( $ai_message )
                : __( 'Chat service is temporarily unavailable. Please try again later.', 'n8n-chat' );
            wp_send_json_error( array( 'message' => $error_msg ) );
        }

        $new_nonce = wp_create_nonce( 'n8n_chat_nonce' );

        // 2xx with extracted message.
        if ( ! empty( $ai_message ) ) {
            wp_send_json_success( array(
                'message'    => $ai_message,
                'session_id' => $session_id,
                'nonce'      => $new_nonce,
            ) );
        }

        // Fallback: return sanitized body.
        wp_send_json_success( array(
            'message'    => ! empty( $response_body ) ? sanitize_textarea_field( $response_body ) : __( 'No response received.', 'n8n-chat' ),
            'session_id' => $session_id,
            'nonce'      => $new_nonce,
        ) );
    }

    /**
     * Extract a message string from various n8n response formats.
     *
     * n8n webhooks can return data in many shapes:
     *   "plain string"
     *   {"message": "..."}
     *   {"text": "..."}
     *   {"response": "..."}
     *   {"output": "..."}
     *   [{"message": "..."}]
     *   [{"output": "..."}]
     *   {"data": {"message": "..."}}
     *   {"data": "..."}
     */
    private function extract_message( $body ) {
        if ( empty( $body ) ) {
            return '';
        }

        $data = json_decode( $body, true );

        // Not valid JSON — treat as plain text.
        if ( null === $data ) {
            $trimmed = trim( $body );
            return ( '' !== $trimmed ) ? $trimmed : '';
        }

        // JSON string value.
        if ( is_string( $data ) ) {
            return $data;
        }

        // JSON array — unwrap first element.
        if ( is_array( $data ) && isset( $data[0] ) && ! isset( $data['message'] ) ) {
            $data = $data[0];
        }

        if ( ! is_array( $data ) ) {
            return (string) $data;
        }

        // Try common keys (in priority order).
        $keys = array( 'message', 'text', 'response', 'output', 'reply', 'answer', 'content', 'result' );
        foreach ( $keys as $key ) {
            if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
                return $data[ $key ];
            }
        }

        // Try nested under "data".
        if ( isset( $data['data'] ) ) {
            if ( is_string( $data['data'] ) ) {
                return $data['data'];
            }
            if ( is_array( $data['data'] ) ) {
                foreach ( $keys as $key ) {
                    if ( isset( $data['data'][ $key ] ) && is_string( $data['data'][ $key ] ) ) {
                        return $data['data'][ $key ];
                    }
                }
            }
        }

        // Last resort: re-encode as JSON string so user sees something.
        return '';
    }
}
