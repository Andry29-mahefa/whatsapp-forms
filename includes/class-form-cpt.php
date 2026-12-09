<?php

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Enregistre le CPT "Formulaires WhatsApp" et gère la configuration des champs
 * (le webmaster choisit, pour chaque formulaire, quels champs afficher et leurs options).
 */
class WAF_Form_CPT {

    const POST_TYPE = 'waf_form';

    /**
     * Liste des champs disponibles et leurs réglages par défaut.
     */
    public static function default_fields() {
        return array(
            'name'    => array(
                'label'   => __( 'Nom', 'whatsapp-forms' ),
                'type'    => 'text',
                'enabled' => true,
            ),
            'email'   => array(
                'label'   => __( 'Email', 'whatsapp-forms' ),
                'type'    => 'email',
                'enabled' => true,
            ),
            'phone'   => array(
                'label'   => __( 'Téléphone', 'whatsapp-forms' ),
                'type'    => 'text',
                'enabled' => true,
            ),
            'select'  => array(
                'label'   => __( 'Sujet', 'whatsapp-forms' ),
                'type'    => 'select',
                'enabled' => true,
                'options' => __( 'Demande de devis, Support technique, Information générale, Autre', 'whatsapp-forms' ),
            ),
            'message' => array(
                'label'   => __( 'Message', 'whatsapp-forms' ),
                'type'    => 'textarea',
                'enabled' => true,
            ),
        );
    }

    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'save_post_' . self::POST_TYPE, array( $this, 'save_meta_box' ) );
    }

    public function register_post_type() {
        register_post_type(
            self::POST_TYPE,
            array(
                'labels'       => array(
                    'name'          => __( 'Formulaires WhatsApp', 'whatsapp-forms' ),
                    'singular_name' => __( 'Formulaire WhatsApp', 'whatsapp-forms' ),
                    'add_new_item'  => __( 'Ajouter un formulaire', 'whatsapp-forms' ),
                    'edit_item'     => __( 'Modifier le formulaire', 'whatsapp-forms' ),
                ),
                'public'       => false,
                'show_ui'      => true,
                'show_in_menu' => 'whatsapp-forms-main',
                'supports'     => array( 'title' ),
            )
        );
    }

    public function add_meta_box() {
        add_meta_box(
            'waf_form_fields',
            __( 'Champs à afficher dans ce formulaire', 'whatsapp-forms' ),
            array( $this, 'render_meta_box' ),
            self::POST_TYPE,
            'normal',
            'high'
        );
    }

    /**
     * Récupère la config des champs pour un formulaire donné, fusionnée avec les valeurs par défaut.
     */
    public static function get_fields( $post_id ) {
        $saved   = get_post_meta( $post_id, '_waf_fields', true );
        $default = self::default_fields();

        if ( ! is_array( $saved ) ) {
            return $default;
        }

        foreach ( $default as $key => $field ) {
            if ( isset( $saved[ $key ] ) ) {
                $default[ $key ]['enabled'] = ! empty( $saved[ $key ]['enabled'] );
                if ( isset( $saved[ $key ]['label'] ) && '' !== $saved[ $key ]['label'] ) {
                    $default[ $key ]['label'] = $saved[ $key ]['label'];
                }
                if ( 'select' === $field['type'] && isset( $saved[ $key ]['options'] ) ) {
                    $default[ $key ]['options'] = $saved[ $key ]['options'];
                }
            } else {
                $default[ $key ]['enabled'] = false;
            }
        }

        return $default;
    }

    public function render_meta_box( $post ) {
        wp_nonce_field( 'waf_save_form_fields', 'waf_form_fields_nonce' );
        $fields = self::get_fields( $post->ID );
        ?>
        <table class="widefat" style="max-width: 720px;">
            <thead>
                <tr>
                    <th style="width: 60px;"><?php esc_html_e( 'Afficher', 'whatsapp-forms' ); ?></th>
                    <th><?php esc_html_e( 'Champ', 'whatsapp-forms' ); ?></th>
                    <th><?php esc_html_e( 'Libellé affiché', 'whatsapp-forms' ); ?></th>
                    <th><?php esc_html_e( 'Options (liste déroulante uniquement)', 'whatsapp-forms' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $fields as $key => $field ) : ?>
                    <tr>
                        <td>
                            <input type="checkbox" name="waf_fields[<?php echo esc_attr( $key ); ?>][enabled]" value="1"
                                <?php checked( ! empty( $field['enabled'] ) ); ?>>
                        </td>
                        <td><?php echo esc_html( ucfirst( $key ) ); ?> <span style="color:#999;">(<?php echo esc_html( $field['type'] ); ?>)</span></td>
                        <td>
                            <input type="text" style="width:100%;" name="waf_fields[<?php echo esc_attr( $key ); ?>][label]"
                                   value="<?php echo esc_attr( $field['label'] ); ?>">
                        </td>
                        <td>
                            <?php if ( 'select' === $field['type'] ) : ?>
                                <input type="text" style="width:100%;" name="waf_fields[<?php echo esc_attr( $key ); ?>][options]"
                                       value="<?php echo esc_attr( isset( $field['options'] ) ? $field['options'] : '' ); ?>"
                                       placeholder="<?php esc_attr_e( 'Option 1, Option 2, Option 3', 'whatsapp-forms' ); ?>">
                            <?php else : ?>
                                &mdash;
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="description" style="margin-top: 10px;">
            <?php esc_html_e( 'Une fois enregistré, utilisez ce shortcode pour insérer ce formulaire précis dans une page :', 'whatsapp-forms' ); ?>
            <code>[whatsapp_form id="<?php echo esc_html( $post->ID ); ?>"]</code>
        </p>
        <?php
    }

    public function save_meta_box( $post_id ) {
        if ( ! isset( $_POST['waf_form_fields_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['waf_form_fields_nonce'] ) ), 'waf_save_form_fields' ) ) {
            return;
        }
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        $submitted = isset( $_POST['waf_fields'] ) ? wp_unslash( $_POST['waf_fields'] ) : array(); // phpcs:ignore
        $clean     = array();

        foreach ( self::default_fields() as $key => $default_field ) {
            $clean[ $key ] = array(
                'enabled' => isset( $submitted[ $key ]['enabled'] ),
                'label'   => isset( $submitted[ $key ]['label'] ) ? sanitize_text_field( $submitted[ $key ]['label'] ) : $default_field['label'],
            );
            if ( 'select' === $default_field['type'] ) {
                $clean[ $key ]['options'] = isset( $submitted[ $key ]['options'] ) ? sanitize_text_field( $submitted[ $key ]['options'] ) : $default_field['options'];
            }
        }

        update_post_meta( $post_id, '_waf_fields', $clean );
    }
}
