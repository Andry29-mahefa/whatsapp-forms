<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gère l'affichage des formulaires (shortcode + bouton flottant) et leur traitement (AJAX).
 * Les champs affichés dépendent de la configuration choisie par l'admin pour chaque formulaire (CPT waf_form).
 */
class WAF_Form_Handler {

    public function __construct() {
        add_shortcode( 'whatsapp_form', array( $this, 'render_form_shortcode' ) );
        add_action( 'wp_ajax_waf_submit_form', array( $this, 'handle_submission' ) );
        add_action( 'wp_ajax_nopriv_waf_submit_form', array( $this, 'handle_submission' ) );
        add_action( 'wp_footer', array( $this, 'render_floating_widget' ) );
    }

    /**
     * Résout l'ID du formulaire à utiliser : celui demandé explicitement, sinon le premier formulaire publié.
     */
    private function resolve_form_id( $requested_id = 0 ) {
        if ( $requested_id && 'publish' === get_post_status( $requested_id ) ) {
            return (int) $requested_id;
        }

        $forms = get_posts(
            array(
                'post_type'      => WAF_Form_CPT::POST_TYPE,
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'orderby'        => 'date',
                'order'          => 'ASC',
                'fields'         => 'ids',
            )
        );

        return ! empty( $forms ) ? (int) $forms[0] : 0;
    }

    /**
     * Affiche les champs HTML d'un formulaire selon sa configuration.
     */
    private function render_form_fields( $form_id, $id_prefix ) {
        $fields = $form_id ? WAF_Form_CPT::get_fields( $form_id ) : WAF_Form_CPT::default_fields();
        ?>
        <form id="<?php echo esc_attr( $id_prefix ); ?>-whatsapp-form" class="waf-form">
            <input type="hidden" name="waf_form_id" value="<?php echo esc_attr( $form_id ); ?>">
            <p class="waf-hp" aria-hidden="true">
                <label for="<?php echo esc_attr( $id_prefix ); ?>_website"><?php esc_html_e( 'Ne pas remplir ce champ', 'whatsapp-forms' ); ?></label>
                <input type="text" id="<?php echo esc_attr( $id_prefix ); ?>_website" name="waf_website" tabindex="-1" autocomplete="off">
            </p>
            <?php foreach ( $fields as $key => $field ) : ?>
                <?php if ( empty( $field['enabled'] ) ) : continue; endif; ?>
                <p class="waf-field">
                    <label for="<?php echo esc_attr( $id_prefix . '_' . $key ); ?>"><?php echo esc_html( $field['label'] ); ?></label>
                    <?php if ( 'textarea' === $field['type'] ) : ?>
                        <textarea id="<?php echo esc_attr( $id_prefix . '_' . $key ); ?>" name="waf_<?php echo esc_attr( $key ); ?>" rows="4" required></textarea>
                    <?php elseif ( 'select' === $field['type'] ) : ?>
                        <select id="<?php echo esc_attr( $id_prefix . '_' . $key ); ?>" name="waf_<?php echo esc_attr( $key ); ?>">
                            <?php
                            $options = array_filter( array_map( 'trim', explode( ',', isset( $field['options'] ) ? $field['options'] : '' ) ) );
                            foreach ( $options as $option ) :
                                ?>
                                <option value="<?php echo esc_attr( $option ); ?>"><?php echo esc_html( $option ); ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php else : ?>
                        <input type="<?php echo esc_attr( $field['type'] ); ?>" id="<?php echo esc_attr( $id_prefix . '_' . $key ); ?>" name="waf_<?php echo esc_attr( $key ); ?>" required>
                    <?php endif; ?>
                </p>
            <?php endforeach; ?>
            <p class="waf-field">
                <button type="submit"><?php esc_html_e( 'Envoyer', 'whatsapp-forms' ); ?></button>
            </p>
            <p class="waf-response" aria-live="polite"></p>
        </form>
        <?php
    }

    /**
     * Shortcode [whatsapp_form id="123"] : formulaire inséré directement dans une page/article.
     */
    public function render_form_shortcode( $atts ) {
        $atts    = shortcode_atts( array( 'id' => 0 ), $atts );
        $form_id = $this->resolve_form_id( (int) $atts['id'] );

        ob_start();
        echo '<div class="waf-inline-wrapper">';
        $this->render_form_fields( $form_id, 'waf' );
        echo '</div>';
        return ob_get_clean();
    }

    /**
     * Bouton rond flottant + panneau contenant le formulaire choisi par l'admin, injecté en footer sur tout le site.
     */
    public function render_floating_widget() {
        if ( '1' !== get_option( 'waf_enable_bubble', '1' ) ) {
            return;
        }

        $configured_id = (int) get_option( 'waf_bubble_form_id', 0 );
        $form_id       = $this->resolve_form_id( $configured_id );
        $title         = get_option( 'waf_bubble_title', __( 'Discutons sur WhatsApp', 'whatsapp-forms' ) );
        ?>
        <div id="waf-bubble-widget">
            <div id="waf-bubble-panel" class="waf-hidden">
                <div class="waf-panel-header">
                    <span><?php echo esc_html( $title ); ?></span>
                    <button type="button" id="waf-panel-close" aria-label="<?php esc_attr_e( 'Fermer', 'whatsapp-forms' ); ?>">&times;</button>
                </div>
                <div class="waf-panel-body">
                    <?php $this->render_form_fields( $form_id, 'waf_bubble' ); ?>
                </div>
            </div>
            <button type="button" id="waf-bubble-button" aria-label="<?php esc_attr_e( 'Ouvrir le formulaire WhatsApp', 'whatsapp-forms' ); ?>">
                <svg viewBox="0 0 32 32" width="28" height="28" fill="#fff" aria-hidden="true">
                    <path d="M16.001 3C9.373 3 4 8.373 4 15c0 2.386.702 4.607 1.912 6.472L4 29l7.72-1.877A11.94 11.94 0 0 0 16.001 27C22.628 27 28 21.627 28 15S22.628 3 16.001 3zm0 21.818c-1.905 0-3.68-.55-5.178-1.5l-.372-.223-3.833.932.99-3.727-.243-.384A9.77 9.77 0 0 1 6.18 15c0-5.415 4.406-9.818 9.821-9.818S25.82 9.585 25.82 15 21.417 24.818 16.001 24.818zm5.386-7.35c-.295-.148-1.745-.86-2.016-.958-.27-.099-.467-.148-.664.148-.196.295-.762.958-.934 1.155-.172.196-.344.221-.639.074-.295-.148-1.246-.459-2.373-1.464-.877-.782-1.47-1.748-1.642-2.043-.172-.295-.018-.454.13-.601.134-.133.295-.344.442-.516.148-.172.196-.295.295-.492.098-.196.049-.369-.025-.516-.074-.148-.664-1.6-.91-2.192-.24-.577-.484-.499-.664-.508l-.565-.01c-.196 0-.516.074-.787.369-.27.295-1.032 1.009-1.032 2.462s1.057 2.856 1.204 3.053c.148.196 2.08 3.176 5.04 4.454.704.304 1.253.486 1.681.622.706.225 1.348.193 1.856.117.566-.084 1.745-.713 1.991-1.402.246-.688.246-1.278.172-1.402-.074-.123-.27-.196-.565-.344z"/>
                </svg>
            </button>
        </div>
        <?php
    }

    /**
     * Traite la soumission AJAX : valide les données selon la config du formulaire soumis, puis envoie sur WhatsApp.
     */
    public function handle_submission() {
        check_ajax_referer( 'waf_form_nonce', 'nonce' );

                // Anti-spam 1 : champ piège rempli = robot, on répond "succès" sans rien envoyer.
        if ( ! empty( $_POST['waf_website'] ) ) {
            wp_send_json_success( array( 'message' => get_option( 'waf_success_message', __( 'Merci, votre message a bien été envoyé !', 'whatsapp-forms' ) ) ) );
        }

        // Anti-spam 2 : 5 envois maximum par heure et par adresse IP.
        $ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $key   = 'waf_rl_' . md5( $ip );
        $count = (int) get_transient( $key );

        if ( $count >= 5 ) {
            wp_send_json_error( array( 'message' => __( 'Trop de demandes. Réessayez dans une heure.', 'whatsapp-forms' ) ) );
        }
        set_transient( $key, $count + 1, HOUR_IN_SECONDS );

        $form_id = isset( $_POST['waf_form_id'] ) ? (int) $_POST['waf_form_id'] : 0;
        $fields  = $form_id ? WAF_Form_CPT::get_fields( $form_id ) : WAF_Form_CPT::default_fields();

        $lines = array();

        foreach ( $fields as $key => $field ) {
            if ( empty( $field['enabled'] ) ) {
                continue;
            }
            $post_key = 'waf_' . $key;
            $raw      = isset( $_POST[ $post_key ] ) ? wp_unslash( $_POST[ $post_key ] ) : '';

            if ( 'message' === $key ) {
                $value = sanitize_textarea_field( $raw );
            } elseif ( 'email' === $key ) {
                $value = sanitize_email( $raw );
            } else {
                $value = sanitize_text_field( $raw );
            }

            if ( '' === $value && 'select' !== $field['type'] ) {
                wp_send_json_error( array( 'message' => __( 'Merci de remplir tous les champs.', 'whatsapp-forms' ) ) );
            }

            $lines[] = $field['label'] . ' : ' . $value;
        }

        $formatted_message = "📩 Nouveau message via le site\n\n" . implode( "\n", $lines );

        $api    = new WAF_WhatsApp_API();
        $result = $api->send_message( $formatted_message );

        if ( is_wp_error( $result ) ) {
            wp_send_json_error( array( 'message' => $result->get_error_message() ) );
        }

        $success_message = get_option( 'waf_success_message', __( 'Merci, votre message a bien été envoyé !', 'whatsapp-forms' ) );
        wp_send_json_success( array( 'message' => $success_message ) );
    }
}
