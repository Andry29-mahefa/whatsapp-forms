<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gère l'envoi de messages via l'API WhatsApp Business Cloud (Meta).
 */
class WAF_WhatsApp_API {

    private $phone_number_id;
    private $access_token;
    private $admin_number;

    public function __construct() {
        $this->phone_number_id = get_option( 'waf_phone_number_id', '' );
        $this->access_token    = get_option( 'waf_access_token', '' );
        $this->admin_number    = get_option( 'waf_admin_whatsapp_number', '' );
    }

    /**
     * Envoie un message texte à l'admin via l'API Cloud de Meta.
     *
     * @param string $message Le contenu du message à envoyer.
     * @return array|WP_Error Réponse de l'API ou erreur.
     */
    public function send_message( $message ) {
        if ( empty( $this->phone_number_id ) || empty( $this->access_token ) || empty( $this->admin_number ) ) {
            return new WP_Error( 'waf_missing_config', __( 'Configuration WhatsApp incomplète. Vérifiez les réglages du plugin.', 'whatsapp-forms' ) );
        }

        $url = "https://graph.facebook.com/v20.0/{$this->phone_number_id}/messages";

        $body = array(
            'messaging_product' => 'whatsapp',
            'to'                => $this->admin_number,
            'type'              => 'text',
            'text'              => array(
                'preview_url' => false,
                'body'        => $message,
            ),
        );

        $response = wp_remote_post(
            $url,
            array(
                'headers' => array(
                    'Authorization' => 'Bearer ' . $this->access_token,
                    'Content-Type'  => 'application/json',
                ),
                'body'    => wp_json_encode( $body ),
                'timeout' => 15,
            )
        );

        if ( is_wp_error( $response ) ) {
            return $response;
        }

        $code = wp_remote_retrieve_response_code( $response );
        $data = json_decode( wp_remote_retrieve_body( $response ), true );

        if ( $code < 200 || $code >= 300 ) {
            $error_message = isset( $data['error']['message'] ) ? $data['error']['message'] : __( 'Erreur inconnue de l\'API WhatsApp.', 'whatsapp-forms' );
            return new WP_Error( 'waf_api_error', $error_message, $data );
        }

        return $data;
    }
}
