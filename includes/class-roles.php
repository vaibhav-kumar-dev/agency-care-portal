<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Two capabilities: clients can view the portal, approve estimates and content;
 * only the agency (administrators) can log time, send estimates and change settings.
 */
class Roles {
	const VIEW   = 'acp_view_portal';
	const MANAGE = 'acp_manage_portal';

	public static function activate() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( self::VIEW );
			$admin->add_cap( self::MANAGE );
		}
		$editor = get_role( 'editor' );
		$caps   = $editor ? $editor->capabilities : array( 'read' => true );
		add_role( 'acp_client', __( 'Client (care plan)', 'agency-care-portal' ), array_merge( $caps, array( self::VIEW => true ) ) );
	}

	public static function deactivate() {
		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->remove_cap( self::VIEW );
			$admin->remove_cap( self::MANAGE );
		}
		remove_role( 'acp_client' );
	}

	public static function can_view() {
		return current_user_can( self::VIEW ) || current_user_can( self::MANAGE );
	}

	/** Agency controls are hidden while an admin uses "See it as your client". */
	public static function is_agency() {
		return current_user_can( self::MANAGE ) && ! self::client_view();
	}

	public static function client_view() {
		return (bool) get_user_meta( get_current_user_id(), 'acp_client_view', true );
	}
}
