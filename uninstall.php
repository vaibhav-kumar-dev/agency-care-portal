<?php
/**
 * Removes the portal's own data when the plugin is deleted from the Plugins screen.
 * Blog posts and users are left alone: they belong to the site, not to the plugin.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$acp_ids = get_posts(
	array(
		'post_type'      => array( 'acp_request', 'acp_log' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $acp_ids as $acp_id ) {
	wp_delete_post( $acp_id, true );
}

delete_option( 'acp_settings' );
delete_option( 'acp_demo' );
delete_metadata( 'user', 0, 'acp_client_view', '', true );
remove_role( 'acp_client' );
