<?php
/**
 * Cancellando il plugin dal pannello si cancellano anche le sue impostazioni.
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
delete_option( 'staipa_barra_amministrazione' );
delete_option( 'staipa_barra_amministrazione_rilevate' );
