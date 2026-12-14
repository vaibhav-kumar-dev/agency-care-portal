<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Agency branding and care plan settings, stored in one option.
 */
class Settings {
	const OPTION = 'acp_settings';

	public static function defaults() {
		return array(
			'agency_name'   => 'Your Agency',
			'agency_url'    => '',
			'brand_color'   => '#3d2c8d',
			'client_name'   => get_bloginfo( 'name' ),
			'plan_name'     => 'Care plan',
			'plan_hours'    => 10,
			'hourly_rate'   => 60,
			'currency'      => '$',
			'contact_email' => get_option( 'admin_email' ),
			'kpis'          => array(),
			'top_queries'   => array(),
			'next_month'    => '',
			'kpi_month'     => '',
			'notify'        => 1,
		);
	}

	public static function all() {
		$saved = get_option( self::OPTION, array() );
		return wp_parse_args( is_array( $saved ) ? $saved : array(), self::defaults() );
	}

	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	public static function update( array $values ) {
		update_option( self::OPTION, array_merge( self::all(), $values ), false );
	}

	/** Text colour that stays readable on the brand colour (WCAG relative luminance). */
	public static function on_brand() {
		$hex = ltrim( self::brand(), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$lin = array();
		foreach ( str_split( $hex, 2 ) as $c ) {
			$v     = hexdec( $c ) / 255;
			$lin[] = $v <= 0.03928 ? $v / 12.92 : pow( ( $v + 0.055 ) / 1.055, 2.4 );
		}
		$l = 0.2126 * $lin[0] + 0.7152 * $lin[1] + 0.0722 * $lin[2];
		// Contrast with white vs. with near-black; pick the higher.
		return ( 1.05 / ( $l + 0.05 ) ) >= ( ( $l + 0.05 ) / 0.0613 ) ? '#ffffff' : '#1d2327';
	}

	/** Brand colour, guaranteed to be a valid hex value. */
	public static function brand() {
		$c = sanitize_hex_color( self::get( 'brand_color' ) );
		return $c ? $c : '#3d2c8d';
	}
}
