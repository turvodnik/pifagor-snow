<?php
/* Pifagor Snow: removal leaves nothing behind. The plugin stores one option, `pfsnow`. */
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( is_multisite() ) {
	foreach ( get_sites( array( 'fields' => 'ids', 'number' => 0 ) ) as $pfsnow_site ) {
		switch_to_blog( $pfsnow_site );
		delete_option( 'pfsnow' );
		restore_current_blog();
	}
} else {
	delete_option( 'pfsnow' );
}
