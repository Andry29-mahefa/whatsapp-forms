<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Gère le menu d'admin principal et la page de réglages.
 */
class WAF_Admin_Settings {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    /**
     * Menu principal "WhatsApp Forms" avec, en sous-menu automatique, la liste des formulaires (CPT)
     * et une page "Réglages".
     */
    public function add_menu() {
        add_menu_page(
            __( 'WhatsApp Forms', 'whatsapp-forms' ),
            __( 'WhatsApp Forms', 'whatsapp-forms' ),
            'manage_options',
            'whatsapp-forms-main',
            array( $this, 'render_settings_page' ),
            'dashicons-whatsapp',
            30
        );

        add_submenu_page(
            'whatsapp-forms-main',
            __( 'Réglages', 'whatsapp-forms' ),
            __( 'Réglages', 'whatsapp-forms' ),
            'manage_options',
            'whatsapp-forms-main',
            array( $this, 'render_settings_page' )
        );
    }

    public function register_settings() {
        register_setting( 'waf_settings_group', 'waf_phone_number_id', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_access_token', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_admin_whatsapp_number', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_success_message', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_enable_bubble', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_bubble_title', 'sanitize_text_field' );
        register_setting( 'waf_settings_group', 'waf_bubble_form_id', 'absint' );
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $forms = get_posts(
            array(
                'post_type'      => WAF_Form_CPT::POST_TYPE,
                'post_status'    => array( 'publish', 'draft' ),
                'posts_per_page' => -1,
                'orderby'        => 'date',
                'order'          => 'ASC',
            )
        );
        ?>
        <div class="wrap">
            <h1><?php esc_html_e( 'WhatsApp Forms — Réglages', 'whatsapp-forms' ); ?></h1>

            <h2><?php esc_html_e( 'Vos formulaires', 'whatsapp-forms' ); ?></h2>
            <p><?php esc_html_e( 'Créez autant de formulaires que nécessaire, chacun avec ses propres champs, puis choisissez lequel utiliser où.', 'whatsapp-forms' ); ?></p>

            <?php if ( $forms ) : ?>
                <table class="widefat striped" style="max-width: 720px;">
                    <thead>
                        <tr>
                            <th><?php esc_html_e( 'Formulaire', 'whatsapp-forms' ); ?></th>
                            <th><?php esc_html_e( 'Shortcode', 'whatsapp-forms' ); ?></th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $forms as $form ) : ?>
                            <tr>
                                <td><?php echo esc_html( $form->post_title ); ?></td>
                                <td><code>[whatsapp_form id="<?php echo esc_html( $form->ID ); ?>"]</code></td>
                                <td><a href="<?php echo esc_url( get_edit_post_link( $form->ID ) ); ?>"><?php esc_html_e( 'Modifier les champs', 'whatsapp-forms' ); ?></a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else : ?>
                <p><em><?php esc_html_e( 'Aucun formulaire créé pour le moment — un formulaire par défaut (Nom, Email, Téléphone, Sujet, Message) est utilisé en attendant.', 'whatsapp-forms' ); ?></em></p>
            <?php endif; ?>

            <p>
                <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=' . WAF_Form_CPT::POST_TYPE ) ); ?>" class="button button-primary">
                    <?php esc_html_e( '+ Ajouter un formulaire', 'whatsapp-forms' ); ?>
                </a>
            </p>

            <hr>

            <form method="post" action="options.php">
                <?php settings_fields( 'waf_settings_group' ); ?>

                <h2><?php esc_html_e( 'Connexion WhatsApp Business (Meta Cloud API)', 'whatsapp-forms' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="waf_phone_number_id"><?php esc_html_e( 'Phone Number ID', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <input type="text" id="waf_phone_number_id" name="waf_phone_number_id"
                                   value="<?php echo esc_attr( get_option( 'waf_phone_number_id', '' ) ); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e( 'Disponible dans Meta for Developers > WhatsApp > API Setup.', 'whatsapp-forms' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="waf_access_token"><?php esc_html_e( 'Access Token', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <input type="password" id="waf_access_token" name="waf_access_token"
                                   value="<?php echo esc_attr( get_option( 'waf_access_token', '' ) ); ?>" class="regular-text">
                            <p class="description"><?php esc_html_e( 'Token temporaire (24h) ou permanent (System User).', 'whatsapp-forms' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="waf_admin_whatsapp_number"><?php esc_html_e( 'Numéro WhatsApp admin', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <input type="text" id="waf_admin_whatsapp_number" name="waf_admin_whatsapp_number"
                                   value="<?php echo esc_attr( get_option( 'waf_admin_whatsapp_number', '' ) ); ?>" class="regular-text"
                                   placeholder="2376XXXXXXXX">
                            <p class="description"><?php esc_html_e( 'Format international, sans le "+". Doit être ajouté comme destinataire de test tant que l\'app n\'est pas validée par Meta.', 'whatsapp-forms' ); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="waf_success_message"><?php esc_html_e( 'Message de succès', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <input type="text" id="waf_success_message" name="waf_success_message"
                                   value="<?php echo esc_attr( get_option( 'waf_success_message', __( 'Merci, votre message a bien été envoyé !', 'whatsapp-forms' ) ) ); ?>" class="regular-text">
                        </td>
                    </tr>
                </table>

                <h2><?php esc_html_e( 'Bouton flottant (click to chat)', 'whatsapp-forms' ); ?></h2>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="waf_enable_bubble"><?php esc_html_e( 'Afficher le bouton flottant', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <label>
                                <input type="checkbox" id="waf_enable_bubble" name="waf_enable_bubble" value="1"
                                    <?php checked( get_option( 'waf_enable_bubble', '1' ), '1' ); ?>>
                                <?php esc_html_e( 'Afficher un bouton rond en bas à droite sur tout le site, qui ouvre le formulaire au clic.', 'whatsapp-forms' ); ?>
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="waf_bubble_title"><?php esc_html_e( 'Titre du panneau', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <input type="text" id="waf_bubble_title" name="waf_bubble_title"
                                   value="<?php echo esc_attr( get_option( 'waf_bubble_title', __( 'Discutons sur WhatsApp', 'whatsapp-forms' ) ) ); ?>" class="regular-text">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="waf_bubble_form_id"><?php esc_html_e( 'Formulaire à afficher dans la bulle', 'whatsapp-forms' ); ?></label></th>
                        <td>
                            <select id="waf_bubble_form_id" name="waf_bubble_form_id">
                                <option value="0"><?php esc_html_e( '— Formulaire par défaut —', 'whatsapp-forms' ); ?></option>
                                <?php foreach ( $forms as $form ) : ?>
                                    <option value="<?php echo esc_attr( $form->ID ); ?>" <?php selected( (int) get_option( 'waf_bubble_form_id', 0 ), $form->ID ); ?>>
                                        <?php echo esc_html( $form->post_title ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <p class="description"><?php esc_html_e( 'Choisissez lequel de vos formulaires apparaît quand un visiteur clique sur le bouton flottant.', 'whatsapp-forms' ); ?></p>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}
