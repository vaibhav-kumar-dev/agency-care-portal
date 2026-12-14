<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Quick on-page checks shown next to each post waiting for approval.
 * Reads Yoast or Rank Math fields when present, otherwise this plugin's own fields.
 */
class Seo_Check {

	public static function focus_keyword( $post_id ) {
		foreach ( array( '_acp_focus_keyword', '_yoast_wpseo_focuskw', 'rank_math_focus_keyword' ) as $key ) {
			$v = trim( (string) get_post_meta( $post_id, $key, true ) );
			if ( '' !== $v ) {
				return strtok( $v, ',' );
			}
		}
		return '';
	}

	public static function meta_description( $post_id ) {
		foreach ( array( '_acp_meta_description', '_yoast_wpseo_metadesc', 'rank_math_description' ) as $key ) {
			$v = trim( (string) get_post_meta( $post_id, $key, true ) );
			if ( '' !== $v ) {
				return $v;
			}
		}
		return '';
	}

	/** Text of the post with a space where each tag was, so headings do not run into paragraphs. */
	public static function plain_text( $html ) {
		$html = preg_replace( '/<(script|style)\b[^>]*>.*?<\/\1>/is', ' ', (string) $html );
		return trim( preg_replace( '/\s+/', ' ', html_entity_decode( preg_replace( '/<[^>]+>/', ' ', $html ), ENT_QUOTES, 'UTF-8' ) ) );
	}

	/** First paragraph as plain text, for previews. */
	public static function intro( $html ) {
		return preg_match( '/<p[^>]*>(.*?)<\/p>/is', (string) $html, $m ) ? self::plain_text( $m[1] ) : self::plain_text( $html );
	}

	public static function run( \WP_Post $post ) {
		$html    = (string) $post->post_content;
		$text    = self::plain_text( $html );
		$words   = $text ? count( preg_split( '/\s+/', $text ) ) : 0;
		$h2      = preg_match_all( '/<h2[\s>]/i', $html );
		$kw      = self::focus_keyword( $post->ID );
		$desc    = self::meta_description( $post->ID );
		$host    = wp_parse_url( home_url(), PHP_URL_HOST );
		$links   = 0;
		$imgs    = 0;
		$no_alt  = 0;
		if ( preg_match_all( '/<a\s[^>]*href=["\']([^"\']+)["\']/i', $html, $m ) ) {
			foreach ( $m[1] as $href ) {
				$h = wp_parse_url( $href, PHP_URL_HOST );
				if ( ! $h || $h === $host ) {
					$links++;
				}
			}
		}
		if ( preg_match_all( '/<img\s[^>]*>/i', $html, $im ) ) {
			foreach ( $im[0] as $tag ) {
				$imgs++;
				if ( ! preg_match( '/alt=["\'][^"\']+["\']/i', $tag ) ) {
					$no_alt++;
				}
			}
		}
		$first_p      = preg_match( '/<p[^>]*>(.*?)<\/p>/is', $html, $pm ) ? wp_strip_all_tags( $pm[1] ) : '';
		$sentences    = max( 1, preg_match_all( '/[.!?](\s|$)/', $text ) );
		$avg_sentence = $words ? round( $words / $sentences ) : 0;
		$kw_in_title  = $kw && false !== stripos( $post->post_title, $kw );
		$kw_in_intro  = $kw && false !== stripos( $first_p, $kw );
		$desc_len     = function_exists( 'mb_strlen' ) ? mb_strlen( $desc ) : strlen( $desc );
		$thumb        = has_post_thumbnail( $post );

		return array(
			array( __( 'Length', 'agency-care-portal' ), $words >= 700, sprintf( /* translators: %d: words */ __( '%d words', 'agency-care-portal' ), $words ) ),
			array( __( 'Keyword in title', 'agency-care-portal' ), $kw_in_title, $kw ? '"' . $kw . '"' : __( 'No focus keyword set', 'agency-care-portal' ) ),
			array( __( 'Keyword in intro', 'agency-care-portal' ), $kw_in_intro, $kw_in_intro ? __( 'Yes', 'agency-care-portal' ) : __( 'Not found', 'agency-care-portal' ) ),
			array( __( 'Meta description', 'agency-care-portal' ), $desc_len >= 110 && $desc_len <= 160, $desc ? sprintf( /* translators: %d: characters */ __( '%d characters', 'agency-care-portal' ), $desc_len ) : __( 'Missing', 'agency-care-portal' ) ),
			array( __( 'Subheadings', 'agency-care-portal' ), $h2 >= 2, sprintf( /* translators: %d: count */ _n( '%d H2 heading', '%d H2 headings', $h2, 'agency-care-portal' ), $h2 ) ),
			array( __( 'Internal links', 'agency-care-portal' ), $links >= 2, sprintf( /* translators: %d: count */ _n( '%d link to this site', '%d links to this site', $links, 'agency-care-portal' ), $links ) ),
			array( __( 'Images and alt text', 'agency-care-portal' ), ( $imgs || $thumb ) && 0 === $no_alt, self::image_note( $imgs, $no_alt, $thumb ) ),
			array( __( 'Sentence length', 'agency-care-portal' ), $avg_sentence <= 20, sprintf( /* translators: %d: words */ __( '%d words on average', 'agency-care-portal' ), $avg_sentence ) ),
		);
	}

	private static function image_note( $imgs, $no_alt, $thumb ) {
		if ( ! $imgs && ! $thumb ) {
			return __( 'No image yet', 'agency-care-portal' );
		}
		if ( $no_alt ) {
			/* translators: 1: images without alt text, 2: images */
			return sprintf( __( '%1$d of %2$d need alt text', 'agency-care-portal' ), $no_alt, $imgs );
		}
		return $thumb && ! $imgs ? __( 'Featured image set', 'agency-care-portal' ) : __( 'All images have alt text', 'agency-care-portal' );
	}

	public static function score( array $checks ) {
		$pass = count( array_filter( wp_list_pluck( $checks, 1 ) ) );
		return array( $pass, count( $checks ) );
	}
}
