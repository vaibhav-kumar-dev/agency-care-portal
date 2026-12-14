<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Post types and read helpers. Requests and work logs are private post types,
 * so they are stored, backed up and exported like any other WordPress content.
 */
class Data {
	const REQUEST = 'acp_request';
	const LOG     = 'acp_log';

	public static function statuses() {
		return array(
			'new'         => __( 'New', 'agency-care-portal' ),
			'estimated'   => __( 'Estimate sent', 'agency-care-portal' ),
			'approved'    => __( 'Approved', 'agency-care-portal' ),
			'in_progress' => __( 'In progress', 'agency-care-portal' ),
			'done'        => __( 'Done', 'agency-care-portal' ),
			'declined'    => __( 'Not going ahead', 'agency-care-portal' ),
		);
	}

	public static function categories() {
		return array(
			'seo'         => __( 'SEO', 'agency-care-portal' ),
			'content'     => __( 'Content', 'agency-care-portal' ),
			'maintenance' => __( 'Maintenance', 'agency-care-portal' ),
			'design'      => __( 'Design', 'agency-care-portal' ),
			'support'     => __( 'Support', 'agency-care-portal' ),
		);
	}

	public static function register() {
		$common = array(
			'public'              => false,
			'show_ui'             => false,
			'show_in_rest'        => false,
			'exclude_from_search' => true,
			'capability_type'     => 'post',
			'map_meta_cap'        => true,
		);
		register_post_type( self::REQUEST, $common + array( 'label' => __( 'Client requests', 'agency-care-portal' ), 'supports' => array( 'title', 'editor', 'author' ) ) );
		register_post_type( self::LOG, $common + array( 'label' => __( 'Work log', 'agency-care-portal' ), 'supports' => array( 'title' ) ) );
	}

	/** Work log entries for a month (Y-m), newest first. */
	public static function logs( $month = null ) {
		$month = $month ? $month : current_time( 'Y-m' );
		$posts = get_posts(
			array(
				'post_type'      => self::LOG,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'meta_key'       => '_acp_date',
				'orderby'        => 'meta_value',
				'order'          => 'DESC',
				'meta_query'     => array( array( 'key' => '_acp_date', 'value' => $month, 'compare' => 'LIKE' ) ),
			)
		);
		return array_map(
			function ( $p ) {
				return array(
					'id'         => $p->ID,
					'title'      => $p->post_title,
					'minutes'    => (int) get_post_meta( $p->ID, '_acp_minutes', true ),
					'category'   => get_post_meta( $p->ID, '_acp_category', true ),
					'date'       => get_post_meta( $p->ID, '_acp_date', true ),
					'request_id' => (int) get_post_meta( $p->ID, '_acp_request_id', true ),
				);
			},
			$posts
		);
	}

	public static function minutes_used( $month = null ) {
		return array_sum( wp_list_pluck( self::logs( $month ), 'minutes' ) );
	}

	public static function requests( $statuses = null ) {
		$posts = get_posts( array( 'post_type' => self::REQUEST, 'post_status' => 'publish', 'posts_per_page' => 100, 'orderby' => 'date', 'order' => 'DESC' ) );
		$out   = array();
		foreach ( $posts as $p ) {
			$status = get_post_meta( $p->ID, '_acp_status', true );
			if ( $statuses && ! in_array( $status, (array) $statuses, true ) ) {
				continue;
			}
			$logged = 0;
			foreach ( get_posts( array( 'post_type' => self::LOG, 'posts_per_page' => 50, 'meta_key' => '_acp_request_id', 'meta_value' => $p->ID, 'fields' => 'ids' ) ) as $log_id ) {
				$logged += (int) get_post_meta( $log_id, '_acp_minutes', true );
			}
			$out[] = array(
				'id'          => $p->ID,
				'title'       => $p->post_title,
				'details'     => $p->post_content,
				'date'        => $p->post_date,
				'author'      => get_the_author_meta( 'display_name', $p->post_author ),
				'status'      => $status ? $status : 'new',
				'priority'    => get_post_meta( $p->ID, '_acp_priority', true ),
				'estimate'    => (float) get_post_meta( $p->ID, '_acp_estimate_hours', true ),
				'est_note'    => get_post_meta( $p->ID, '_acp_estimate_note', true ),
				'approved_at' => get_post_meta( $p->ID, '_acp_approved_at', true ),
				'logged'      => $logged,
			);
		}
		return $out;
	}

	/** Posts waiting for the client's OK (WordPress "Pending Review"). */
	public static function pending_posts() {
		return get_posts( array( 'post_type' => 'post', 'post_status' => 'pending', 'posts_per_page' => 20, 'orderby' => 'date', 'order' => 'ASC' ) );
	}

	/** Minutes per category for a set of log entries, in the fixed category order. */
	public static function by_category( array $logs ) {
		$out = array_fill_keys( array_keys( self::categories() ), 0 );
		foreach ( $logs as $l ) {
			$key         = isset( $out[ $l['category'] ] ) ? $l['category'] : 'support';
			$out[ $key ] += $l['minutes'];
		}
		return $out;
	}

	/** "45 min", "2 h", "1 h 30 min". */
	public static function duration( $minutes ) {
		$minutes = (int) $minutes;
		$h       = intdiv( $minutes, 60 );
		$m       = $minutes % 60;
		if ( ! $h ) {
			/* translators: %d: minutes */
			return sprintf( __( '%d min', 'agency-care-portal' ), $m );
		}
		if ( ! $m ) {
			/* translators: %d: hours */
			return sprintf( __( '%d h', 'agency-care-portal' ), $h );
		}
		/* translators: 1: hours, 2: minutes */
		return sprintf( __( '%1$d h %2$d min', 'agency-care-portal' ), $h, $m );
	}

	/** Up to $decimals decimals, without trailing zeros: 9.3, 12, 0.25. */
	public static function num( $hours, $decimals = 1 ) {
		$hours = round( (float) $hours, $decimals );
		$shown = 0;
		while ( $shown < $decimals && round( $hours, $shown ) != $hours ) {
			$shown++;
		}
		return number_format_i18n( $hours, $shown );
	}

	/** Requests closed (marked done) in a month. */
	public static function requests_done_in( $month ) {
		return array_values(
			array_filter(
				self::requests( 'done' ),
				function ( $r ) use ( $month ) {
					return 0 === strpos( (string) get_post_meta( $r['id'], '_acp_done_at', true ), $month );
				}
			)
		);
	}

	/** Posts published in a month. */
	public static function posts_published_in( $month ) {
		list( $y, $m ) = array_map( 'intval', explode( '-', $month ) );
		return get_posts(
			array(
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 50,
				'date_query'     => array( array( 'year' => $y, 'month' => $m ) ),
			)
		);
	}

	/** Timestamp for a local "Y-m-d H:i:s" string, read in the site's time zone. */
	public static function ts( $local ) {
		try {
			return ( new \DateTimeImmutable( (string) $local, wp_timezone() ) )->getTimestamp();
		} catch ( \Exception $e ) {
			return time();
		}
	}

	public static function hours( $minutes ) {
		$h = round( $minutes / 60, 1 );
		/* translators: %s: number of hours */
		return sprintf( _n( '%s hour', '%s hours', $h, 'agency-care-portal' ), number_format_i18n( $h, ( floor( $h ) == $h ) ? 0 : 1 ) );
	}
}
