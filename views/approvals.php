<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

$posts = Data::pending_posts();
$slot  = Data::ts( Actions::next_slot() );
$sent  = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => 'draft',
		'posts_per_page' => 5,
		'meta_key'       => '_acp_change_requested_at',
		'orderby'        => 'meta_value',
		'order'          => 'DESC',
	)
);
$done  = get_posts(
	array(
		'post_type'      => 'post',
		'post_status'    => array( 'publish', 'future' ),
		'posts_per_page' => 5,
		'meta_key'       => '_acp_approved_at',
		'orderby'        => 'meta_value',
		'order'          => 'DESC',
	)
);
?>
<div class="acp-cols is-wide-left">
	<div class="acp-approvals">
		<?php if ( ! $posts ) : ?>
			<div class="acp-empty">
				<h2><?php esc_html_e( 'No posts waiting for you', 'agency-care-portal' ); ?></h2>
				<p><?php esc_html_e( 'When your writer finishes a post and sets it to Pending Review, it shows up here with a quick quality check.', 'agency-care-portal' ); ?></p>
			</div>
		<?php endif; ?>

		<?php
		foreach ( $posts as $p ) :
			$checks               = Seo_Check::run( $p );
			list( $pass, $total ) = Seo_Check::score( $checks );
			$text                 = Seo_Check::plain_text( $p->post_content );
			$words                = count( preg_split( '/\s+/', $text ) );
			$kw                   = Seo_Check::focus_keyword( $p->ID );
			?>
			<article class="acp-post" id="post-<?php echo esc_attr( $p->ID ); ?>">
				<header>
					<p class="acp-req-meta">
						<?php
						/* translators: 1: writer, 2: date, 3: minutes to read */
						printf( esc_html__( 'By %1$s, sent %2$s, %3$d min read', 'agency-care-portal' ), esc_html( get_the_author_meta( 'display_name', $p->post_author ) ), esc_html( wp_date( 'j M', Data::ts( $p->post_date ) ) ), max( 1, (int) round( $words / 220 ) ) );
						?>
					</p>
					<h2><?php echo esc_html( get_the_title( $p ) ); ?></h2>
				</header>
				<p class="acp-excerpt"><?php echo esc_html( wp_trim_words( Seo_Check::intro( $p->post_content ), 42 ) ); ?></p>
				<p><a class="acp-link" href="<?php echo esc_url( get_preview_post_link( $p ) ); ?>" target="_blank" rel="noopener"><?php esc_html_e( 'Read the full post', 'agency-care-portal' ); ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'agency-care-portal' ); ?></span></a></p>

				<div class="acp-checks">
					<div class="acp-checks-head">
						<h3><?php esc_html_e( 'Quality check', 'agency-care-portal' ); ?></h3>
						<span class="acp-score<?php echo $pass === $total ? ' is-full' : ( $pass < $total / 2 ? ' is-low' : '' ); ?>">
							<?php
							/* translators: 1: passed, 2: total */
							printf( esc_html__( '%1$d of %2$d pass', 'agency-care-portal' ), (int) $pass, (int) $total );
							?>
						</span>
					</div>
					<ul>
						<?php foreach ( $checks as $c ) : ?>
							<li class="<?php echo $c[1] ? 'is-pass' : 'is-fail'; ?>">
								<span class="acp-icon" aria-hidden="true"><?php echo $c[1] ? '&#10003;' : '!'; ?></span>
								<span class="acp-check-name"><?php echo esc_html( $c[0] ); ?></span>
								<span class="acp-check-val"><?php echo esc_html( $c[2] ); ?></span>
								<span class="screen-reader-text"><?php echo $c[1] ? esc_html__( 'passes', 'agency-care-portal' ) : esc_html__( 'needs work', 'agency-care-portal' ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>

				<div class="acp-actions">
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="acp_approve_post">
						<input type="hidden" name="post_id" value="<?php echo esc_attr( $p->ID ); ?>">
						<input type="hidden" name="when" value="slot">
						<?php wp_nonce_field( 'acp_approve_post' ); ?>
						<button class="button button-primary">
							<?php
							/* translators: %s: date and time */
							printf( esc_html__( 'Approve for %s', 'agency-care-portal' ), esc_html( wp_date( 'D j M, H:i', $slot ) ) );
							?>
						</button>
					</form>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="acp_approve_post">
						<input type="hidden" name="post_id" value="<?php echo esc_attr( $p->ID ); ?>">
						<input type="hidden" name="when" value="now">
						<?php wp_nonce_field( 'acp_approve_post' ); ?>
						<button class="button"><?php esc_html_e( 'Publish now', 'agency-care-portal' ); ?></button>
					</form>
					<details class="acp-changes">
						<summary class="button"><?php esc_html_e( 'Request changes', 'agency-care-portal' ); ?></summary>
						<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-form">
							<input type="hidden" name="action" value="acp_request_changes">
							<input type="hidden" name="post_id" value="<?php echo esc_attr( $p->ID ); ?>">
							<?php wp_nonce_field( 'acp_request_changes' ); ?>
							<label><?php esc_html_e( 'What should change?', 'agency-care-portal' ); ?>
								<textarea name="note" rows="3" required></textarea>
							</label>
							<button class="button button-primary"><?php esc_html_e( 'Send back to writer', 'agency-care-portal' ); ?></button>
						</form>
					</details>
				</div>
			</article>
		<?php endforeach; ?>
	</div>

	<aside class="acp-side">
		<section class="acp-panel" aria-labelledby="acp-sent-h">
			<h2 id="acp-sent-h"><?php esc_html_e( 'Sent back for changes', 'agency-care-portal' ); ?></h2>
			<?php if ( ! $sent ) : ?>
				<p class="acp-muted"><?php esc_html_e( 'None right now.', 'agency-care-portal' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $sent as $p ) : ?>
				<div class="acp-history">
					<p class="acp-history-title"><?php echo esc_html( get_the_title( $p ) ); ?></p>
					<blockquote><?php echo esc_html( get_post_meta( $p->ID, '_acp_change_note', true ) ); ?></blockquote>
					<p class="acp-muted">
						<?php
						/* translators: %s: date */
						printf( esc_html__( 'Sent back on %s', 'agency-care-portal' ), esc_html( wp_date( 'j M', Data::ts( get_post_meta( $p->ID, '_acp_change_requested_at', true ) ) ) ) );
						?>
					</p>
				</div>
			<?php endforeach; ?>
		</section>
		<section class="acp-panel" aria-labelledby="acp-done-h">
			<h2 id="acp-done-h"><?php esc_html_e( 'Approved recently', 'agency-care-portal' ); ?></h2>
			<?php if ( ! $done ) : ?>
				<p class="acp-muted"><?php esc_html_e( 'Posts you approve are listed here.', 'agency-care-portal' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $done as $p ) : ?>
				<div class="acp-history">
					<p class="acp-history-title"><?php echo esc_html( get_the_title( $p ) ); ?></p>
					<p class="acp-muted">
						<?php
						if ( 'future' === $p->post_status ) {
							/* translators: %s: date */
							printf( esc_html__( 'Scheduled for %s', 'agency-care-portal' ), esc_html( wp_date( 'D j M, H:i', Data::ts( $p->post_date ) ) ) );
						} else {
							/* translators: %s: date */
							printf( esc_html__( 'Published %s', 'agency-care-portal' ), esc_html( wp_date( 'j M', Data::ts( $p->post_date ) ) ) );
						}
						?>
					</p>
				</div>
			<?php endforeach; ?>
		</section>
	</aside>
</div>
