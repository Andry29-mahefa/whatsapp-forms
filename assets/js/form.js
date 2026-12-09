jQuery( function ( $ ) {

    // Ouverture / fermeture du panneau flottant.
    $( '#waf-bubble-button' ).on( 'click', function () {
        $( '#waf-bubble-panel' ).toggleClass( 'waf-hidden' );
    } );

    $( '#waf-panel-close' ).on( 'click', function () {
        $( '#waf-bubble-panel' ).addClass( 'waf-hidden' );
    } );

    // Ferme le panneau si on clique en dehors.
    $( document ).on( 'click', function ( e ) {
        const $widget = $( '#waf-bubble-widget' );
        if ( $widget.length && ! $widget.is( e.target ) && $widget.has( e.target ).length === 0 ) {
            $( '#waf-bubble-panel' ).addClass( 'waf-hidden' );
        }
    } );

    // Traitement générique de la soumission, applicable à chaque formulaire (shortcode et bulle).
    $( '.waf-form' ).on( 'submit', function ( e ) {
        e.preventDefault();

        const $form = $( this );
        const $button = $form.find( 'button[type="submit"]' );
        const $response = $form.find( '.waf-response' );
        const originalLabel = $button.text();

        $button.prop( 'disabled', true ).text( 'Envoi en cours...' );
        $response.removeClass( 'success error' ).text( '' );

        $.ajax( {
            url: wafAjax.ajax_url,
            method: 'POST',
            data: $form.serialize() + '&action=waf_submit_form&nonce=' + wafAjax.nonce,
            success( res ) {
                if ( res.success ) {
                    $response.addClass( 'success' ).text( res.data.message );
                    $form[ 0 ].reset();
                } else {
                    $response.addClass( 'error' ).text( res.data.message || 'Une erreur est survenue.' );
                }
            },
            error() {
                $response.addClass( 'error' ).text( 'Erreur de connexion. Réessayez.' );
            },
            complete() {
                $button.prop( 'disabled', false ).text( originalLabel );
            },
        } );
    } );
} );
