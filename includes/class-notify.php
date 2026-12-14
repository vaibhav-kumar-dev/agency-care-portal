<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Short plain-text emails at the four moments that need a reply.
 * Turned off in Settings with one checkbox.
 */
class Notify {

	public static function init() {
		add_action( 'acp_request_created', array( __CLASS__, 'request_created' ) );
		add_action( 'acp_estimate_sent', array( __CLASS__, 'estimate_sent' ), 10, 2 );
		add_action( 'acp_estimate_approved', array( __CLASS__, 'estimate_approved' ) );
		add_action( 'acp_changes_requested', array( __CLASS__, 'changes_requested' ), 10, 2 );
	}

	private static function on() {
		return (bool) Settings::get( 'notify' ) && ! defined( 'ACP_DEMO' );
	}

	private static function agency_email() {
		$e = Settings::get( 'contact_email' );
		return is_email( $e ) ? $e : get_option( 'admin_email' );
	}

	private static function client_emails() {
		$users = get_users( array( 'role' => 'acp_client', 'fields' => array( 'user_email' ) ) );
		return array_filter( wp_list_pluck( $users, 'user_email' ), 'is_email' );
	}

	private static function send( $to, $subject, $lines ) {
		if ( ! self::on() || empty( $to ) ) {
			return;
		}
		$lines[] = '';
		/* translators: %s: agency name */
		$lines[] = sprintf( __( 'Sent by the care plan portal for %s', 'agency-care-portal' ), Settings::get( 'client_name' ) );
		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}

	public static function request_created( $id ) {
		/* translators: %s: request title */
		self::send( self::agency_email(), sprintf( __( 'New request: %s', 'agency-care-portal' ), get_the_title( $id ) ), array(
			get_post_field( 'post_content', $id ),
			'',
			__( 'Send an estimate here:', 'agency-care-portal' ) . ' ' . admin_url( 'admin.php?page=acp-requests' ),
		) );
	}

	public static function estimate_sent( $id, $hours ) {
		/* translators: %s: request title */
		self::send( self::client_emails(), sprintf( __( 'Estimate ready: %s', 'agency-care-portal' ), get_the_title( $id ) ), array(
			/* translators: %s: hours */
			sprintf( __( 'Estimated time: %s hours.', 'agency-care-portal' ), Data::num( $hours, 2 ) ),
			get_post_meta( $id, '_acp_estimate_note', true ),
			'',
			__( 'Approve it or say "not now" here:', 'agency-care-portal' ) . ' ' . admin_url( 'admin.php?page=acp-requests' ),
		) );
	}

	public static function estimate_approved( $id ) {
		/* translators: %s: request title */
		self::send( self::agency_email(), sprintf( __( 'Estimate approved: %s', 'agency-care-portal' ), get_the_title( $id ) ), array(
			__( 'The client approved this estimate. Work can start.', 'agency-care-portal' ),
			admin_url( 'admin.php?page=acp-requests' ),
		) );
	}

	public static function changes_requested( $post_id, $note ) {
		/* translators: %s: post title */
		self::send( self::agency_email(), sprintf( __( 'Changes requested: %s', 'agency-care-portal' ), get_the_title( $post_id ) ), array(
			$note,
			'',
			get_edit_post_link( $post_id, 'raw' ),
		) );
	}
}
