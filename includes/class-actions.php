<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Form handlers. Every action checks a nonce and a capability, cleans its input,
 * then redirects back with a short notice code (post/redirect/get).
 */
class Actions {

	public static function init() {
		$viewer = array( 'new_request', 'approve_estimate', 'decline_estimate', 'approve_post', 'request_changes' );
		$agency = array( 'send_estimate', 'log_time', 'complete_request', 'save_settings', 'load_demo', 'toggle_view' );
		foreach ( array_merge( $viewer, $agency ) as $action ) {
			add_action( 'admin_post_acp_' . $action, array( __CLASS__, 'handle_' . $action ) );
		}
	}

	private static function guard( $action, $agency_only = false ) {
		check_admin_referer( 'acp_' . $action );
		$ok = $agency_only ? Roles::is_agency() : Roles::can_view();
		if ( ! $ok ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'agency-care-portal' ), 403 );
		}
	}

	private static function back( $notice, $page = null ) {
		$url = $page ? admin_url( 'admin.php?page=' . $page ) : wp_get_referer();
		if ( ! $url ) {
			$url = admin_url( 'admin.php?page=acp-overview' );
		}
		$url = remove_query_arg( array( 'acp_notice' ), $url );
		wp_safe_redirect( add_query_arg( 'acp_notice', $notice, $url ) );
		exit;
	}

	private static function request_id() {
		$id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		if ( ! $id || Data::REQUEST !== get_post_type( $id ) ) {
			wp_die( esc_html__( 'Request not found.', 'agency-care-portal' ), 404 );
		}
		return $id;
	}

	// ----- requests -----

	public static function handle_new_request() {
		self::guard( 'new_request' );
		$title = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		if ( '' === $title ) {
			self::back( 'missing_title' );
		}
		$id = wp_insert_post(
			array(
				'post_type'    => Data::REQUEST,
				'post_status'  => 'publish',
				'post_title'   => $title,
				'post_content' => isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( $_POST['details'] ) ) : '',
				'post_author'  => get_current_user_id(),
			)
		);
		$priority = isset( $_POST['priority'] ) ? sanitize_key( $_POST['priority'] ) : 'normal';
		update_post_meta( $id, '_acp_status', 'new' );
		update_post_meta( $id, '_acp_priority', in_array( $priority, array( 'low', 'normal', 'urgent' ), true ) ? $priority : 'normal' );
		do_action( 'acp_request_created', $id );
		self::back( 'request_created', 'acp-requests' );
	}

	public static function handle_send_estimate() {
		self::guard( 'send_estimate', true );
		$id    = self::request_id();
		$hours = isset( $_POST['hours'] ) ? round( (float) $_POST['hours'], 2 ) : 0;
		if ( $hours <= 0 ) {
			self::back( 'missing_hours' );
		}
		update_post_meta( $id, '_acp_estimate_hours', $hours );
		update_post_meta( $id, '_acp_estimate_note', isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '' );
		update_post_meta( $id, '_acp_status', 'estimated' );
		do_action( 'acp_estimate_sent', $id, $hours );
		self::back( 'estimate_sent' );
	}

	public static function handle_approve_estimate() {
		self::guard( 'approve_estimate' );
		$id = self::request_id();
		update_post_meta( $id, '_acp_status', 'approved' );
		update_post_meta( $id, '_acp_approved_by', get_current_user_id() );
		update_post_meta( $id, '_acp_approved_at', current_time( 'mysql' ) );
		do_action( 'acp_estimate_approved', $id );
		self::back( 'estimate_approved' );
	}

	public static function handle_decline_estimate() {
		self::guard( 'decline_estimate' );
		$id = self::request_id();
		update_post_meta( $id, '_acp_status', 'declined' );
		self::back( 'estimate_declined' );
	}

	public static function handle_complete_request() {
		self::guard( 'complete_request', true );
		$id = self::request_id();
		update_post_meta( $id, '_acp_status', 'done' );
		update_post_meta( $id, '_acp_done_at', current_time( 'mysql' ) );
		self::back( 'request_done' );
	}

	// ----- time -----

	public static function handle_log_time() {
		self::guard( 'log_time', true );
		$title   = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$minutes = isset( $_POST['minutes'] ) ? absint( $_POST['minutes'] ) : 0;
		$cat     = isset( $_POST['category'] ) ? sanitize_key( $_POST['category'] ) : 'support';
		$date    = isset( $_POST['date'] ) ? sanitize_text_field( wp_unslash( $_POST['date'] ) ) : current_time( 'Y-m-d' );
		$req     = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
		if ( '' === $title || $minutes < 1 ) {
			self::back( 'missing_time' );
		}
		if ( ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $date ) ) {
			$date = current_time( 'Y-m-d' );
		}
		$id = wp_insert_post( array( 'post_type' => Data::LOG, 'post_status' => 'publish', 'post_title' => $title ) );
		update_post_meta( $id, '_acp_minutes', $minutes );
		update_post_meta( $id, '_acp_category', array_key_exists( $cat, Data::categories() ) ? $cat : 'support' );
		update_post_meta( $id, '_acp_date', $date );
		if ( $req && Data::REQUEST === get_post_type( $req ) ) {
			update_post_meta( $id, '_acp_request_id', $req );
			if ( 'approved' === get_post_meta( $req, '_acp_status', true ) ) {
				update_post_meta( $req, '_acp_status', 'in_progress' );
			}
		}
		self::back( 'time_logged' );
	}

	// ----- content approvals -----

	private static function pending_post() {
		$id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification -- checked in guard().
		$p  = $id ? get_post( $id ) : null;
		if ( ! $p || 'post' !== $p->post_type || 'pending' !== $p->post_status ) {
			self::back( 'post_missing' );
		}
		return $p;
	}

	/** Next Tuesday at 09:00 site time, the agency's usual publishing slot. */
	public static function next_slot() {
		$tz   = wp_timezone();
		$next = new \DateTime( 'next tuesday 09:00', $tz );
		return $next->format( 'Y-m-d H:i:s' );
	}

	public static function handle_approve_post() {
		self::guard( 'approve_post' );
		$p    = self::pending_post();
		$when = isset( $_POST['when'] ) ? sanitize_key( $_POST['when'] ) : 'slot';
		$args = array( 'ID' => $p->ID );
		if ( 'now' === $when ) {
			$args['post_status'] = 'publish';
		} else {
			$date                  = self::next_slot();
			$args['post_status']   = 'future';
			$args['post_date']     = $date;
			$args['post_date_gmt'] = get_gmt_from_date( $date );
			$args['edit_date']     = true;
		}
		wp_update_post( $args );
		update_post_meta( $p->ID, '_acp_approved_by', get_current_user_id() );
		update_post_meta( $p->ID, '_acp_approved_at', current_time( 'mysql' ) );
		delete_post_meta( $p->ID, '_acp_change_note' );
		self::back( 'now' === $when ? 'post_published' : 'post_scheduled' );
	}

	public static function handle_request_changes() {
		self::guard( 'request_changes' );
		$p    = self::pending_post();
		$note = isset( $_POST['note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['note'] ) ) : '';
		if ( '' === $note ) {
			self::back( 'missing_note' );
		}
		wp_update_post( array( 'ID' => $p->ID, 'post_status' => 'draft' ) );
		update_post_meta( $p->ID, '_acp_change_note', $note );
		update_post_meta( $p->ID, '_acp_change_requested_at', current_time( 'mysql' ) );
		do_action( 'acp_changes_requested', $p->ID, $note );
		self::back( 'changes_requested' );
	}

	// ----- settings -----

	public static function handle_save_settings() {
		self::guard( 'save_settings', true );
		$in  = wp_unslash( $_POST );
		$out = array(
			'agency_name'   => sanitize_text_field( isset( $in['agency_name'] ) ? $in['agency_name'] : '' ),
			'agency_url'    => esc_url_raw( isset( $in['agency_url'] ) ? $in['agency_url'] : '' ),
			'brand_color'   => sanitize_hex_color( isset( $in['brand_color'] ) ? $in['brand_color'] : '' ) ?: '#3d2c8d',
			'client_name'   => sanitize_text_field( isset( $in['client_name'] ) ? $in['client_name'] : '' ),
			'plan_name'     => sanitize_text_field( isset( $in['plan_name'] ) ? $in['plan_name'] : '' ),
			'plan_hours'    => max( 1, (float) ( isset( $in['plan_hours'] ) ? $in['plan_hours'] : 10 ) ),
			'hourly_rate'   => max( 0, (float) ( isset( $in['hourly_rate'] ) ? $in['hourly_rate'] : 0 ) ),
			'currency'      => mb_substr( sanitize_text_field( isset( $in['currency'] ) ? $in['currency'] : '$' ), 0, 4 ),
			'contact_email' => sanitize_email( isset( $in['contact_email'] ) ? $in['contact_email'] : '' ),
			'next_month'    => sanitize_textarea_field( isset( $in['next_month'] ) ? $in['next_month'] : '' ),
			'kpis'          => self::parse_rows( isset( $in['kpis'] ) ? $in['kpis'] : '', 3 ),
			'top_queries'   => self::parse_rows( isset( $in['top_queries'] ) ? $in['top_queries'] : '', 3 ),
			'kpi_month'     => current_time( 'Y-m' ),
			'notify'        => empty( $in['notify'] ) ? 0 : 1,
		);
		Settings::update( $out );
		self::back( 'settings_saved' );
	}

	/** Lets the agency see the portal exactly as the client does. */
	public static function handle_toggle_view() {
		check_admin_referer( 'acp_toggle_view' );
		if ( ! current_user_can( Roles::MANAGE ) ) {
			wp_die( esc_html__( 'You do not have permission to do that.', 'agency-care-portal' ), 403 );
		}
		$uid = get_current_user_id();
		if ( get_user_meta( $uid, 'acp_client_view', true ) ) {
			delete_user_meta( $uid, 'acp_client_view' );
		} else {
			update_user_meta( $uid, 'acp_client_view', 1 );
		}
		$back = wp_get_referer();
		wp_safe_redirect( $back ? remove_query_arg( 'acp_notice', $back ) : admin_url( 'admin.php?page=acp-overview' ) );
		exit;
	}

	/** "Label | this month | last month [| lower]" lines into rows. */
	private static function parse_rows( $text, $cols ) {
		$rows = array();
		foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
			$parts = array_map( 'trim', explode( '|', $line ) );
			if ( count( $parts ) < $cols || '' === $parts[0] ) {
				continue;
			}
			$rows[] = array_map( 'sanitize_text_field', $parts );
		}
		return array_slice( $rows, 0, 12 );
	}

	public static function handle_load_demo() {
		self::guard( 'load_demo', true );
		Demo::seed( true );
		self::back( 'demo_loaded', 'acp-overview' );
	}
}
