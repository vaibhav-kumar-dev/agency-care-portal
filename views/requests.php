<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

$s      = Settings::all();
$agency = Roles::is_agency();
$all    = Data::requests();
$rate   = (float) $s['hourly_rate'];
$groups = array(
	'waiting' => array( $agency ? __( 'Estimate sent, waiting for the client', 'agency-care-portal' ) : __( 'Waiting for your OK', 'agency-care-portal' ), array( 'estimated' ) ),
	'new'     => array( $agency ? __( 'New, needs an estimate', 'agency-care-portal' ) : __( 'Sent, estimate coming', 'agency-care-portal' ), array( 'new' ) ),
	'active'  => array( __( 'In progress', 'agency-care-portal' ), array( 'approved', 'in_progress' ) ),
	'closed'  => array( __( 'Done and closed', 'agency-care-portal' ), array( 'done', 'declined' ) ),
);
$priority = array(
	'urgent' => __( 'Urgent', 'agency-care-portal' ),
	'normal' => '',
	'low'    => __( 'Can wait', 'agency-care-portal' ),
);
?>
<div class="acp-cols is-wide-left">
	<div class="acp-requests">
		<?php
		foreach ( $groups as $gkey => $g ) :
			$items = array_values(
				array_filter(
					$all,
					function ( $r ) use ( $g ) {
						return in_array( $r['status'], $g[1], true );
					}
				)
			);
			if ( ! $items ) {
				continue;
			}
			?>
			<section class="acp-group" aria-labelledby="acp-g-<?php echo esc_attr( $gkey ); ?>">
				<h2 id="acp-g-<?php echo esc_attr( $gkey ); ?>"><?php echo esc_html( $g[0] ); ?> <span class="acp-count"><?php echo count( $items ); ?></span></h2>
				<?php foreach ( $items as $r ) : ?>
					<article class="acp-request is-<?php echo esc_attr( $r['status'] ); ?>" id="request-<?php echo esc_attr( $r['id'] ); ?>">
						<header>
							<h3><?php echo esc_html( $r['title'] ); ?></h3>
							<?php Admin::status_badge( $r['status'] ); ?>
						</header>
						<p class="acp-req-meta">
							<?php
							/* translators: 1: person, 2: date */
							printf( esc_html__( 'Asked by %1$s on %2$s', 'agency-care-portal' ), esc_html( $r['author'] ), esc_html( wp_date( 'j M', Data::ts( $r['date'] ) ) ) );
							if ( ! empty( $priority[ $r['priority'] ] ) ) {
								echo ' <span class="acp-prio is-' . esc_attr( $r['priority'] ) . '">' . esc_html( $priority[ $r['priority'] ] ) . '</span>';
							}
							?>
						</p>
						<?php if ( $r['details'] ) : ?>
							<p class="acp-req-details"><?php echo esc_html( $r['details'] ); ?></p>
						<?php endif; ?>

						<?php if ( $r['estimate'] && 'new' !== $r['status'] ) : ?>
							<div class="acp-estimate">
								<p class="acp-est-num">
									<strong>
										<?php
										/* translators: %s: hours */
										printf( esc_html( _n( '%s hour', '%s hours', $r['estimate'], 'agency-care-portal' ) ), esc_html( Data::num( $r['estimate'], 2 ) ) );
										?>
									</strong>
									<?php if ( $rate > 0 ) : ?>
										<span>
											<?php
											/* translators: %s: price */
											printf( esc_html__( 'about %s if billed outside your plan', 'agency-care-portal' ), esc_html( $s['currency'] . number_format_i18n( $r['estimate'] * $rate ) ) );
											?>
										</span>
									<?php endif; ?>
								</p>
								<?php if ( $r['est_note'] ) : ?>
									<p class="acp-est-note"><?php echo esc_html( $r['est_note'] ); ?></p>
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<?php if ( in_array( $r['status'], array( 'approved', 'in_progress', 'done' ), true ) && $r['estimate'] ) : ?>
							<?php Admin::progress( $r['logged'], $r['estimate'] ); ?>
						<?php endif; ?>

						<?php if ( 'estimated' === $r['status'] ) : ?>
							<div class="acp-actions">
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="acp_approve_estimate">
									<input type="hidden" name="request_id" value="<?php echo esc_attr( $r['id'] ); ?>">
									<?php wp_nonce_field( 'acp_approve_estimate' ); ?>
									<button class="button button-primary"><?php esc_html_e( 'Approve estimate', 'agency-care-portal' ); ?></button>
								</form>
								<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
									<input type="hidden" name="action" value="acp_decline_estimate">
									<input type="hidden" name="request_id" value="<?php echo esc_attr( $r['id'] ); ?>">
									<?php wp_nonce_field( 'acp_decline_estimate' ); ?>
									<button class="button"><?php esc_html_e( 'Not now', 'agency-care-portal' ); ?></button>
								</form>
							</div>
						<?php elseif ( 'new' === $r['status'] && $agency ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-form acp-est-form">
								<input type="hidden" name="action" value="acp_send_estimate">
								<input type="hidden" name="request_id" value="<?php echo esc_attr( $r['id'] ); ?>">
								<?php wp_nonce_field( 'acp_send_estimate' ); ?>
								<div class="acp-row">
									<label class="is-narrow"><?php esc_html_e( 'Hours', 'agency-care-portal' ); ?>
										<input type="number" name="hours" min="0.25" step="0.25" required>
									</label>
									<label><?php esc_html_e( 'What is included', 'agency-care-portal' ); ?>
										<input type="text" name="note" maxlength="400" placeholder="<?php esc_attr_e( 'Update the footer and contact page, then clear the cache', 'agency-care-portal' ); ?>">
									</label>
								</div>
								<button class="button button-primary"><?php esc_html_e( 'Send estimate', 'agency-care-portal' ); ?></button>
							</form>
						<?php elseif ( in_array( $r['status'], array( 'approved', 'in_progress' ), true ) && $agency ) : ?>
							<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-actions">
								<input type="hidden" name="action" value="acp_complete_request">
								<input type="hidden" name="request_id" value="<?php echo esc_attr( $r['id'] ); ?>">
								<?php wp_nonce_field( 'acp_complete_request' ); ?>
								<button class="button"><?php esc_html_e( 'Mark as done', 'agency-care-portal' ); ?></button>
							</form>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</section>
		<?php endforeach; ?>
		<?php if ( ! $all ) : ?>
			<p class="acp-muted"><?php esc_html_e( 'No requests yet. Use the form to ask for your first change.', 'agency-care-portal' ); ?></p>
		<?php endif; ?>
	</div>

	<aside class="acp-side">
		<section class="acp-panel" id="acp-new" aria-labelledby="acp-new-h">
			<h2 id="acp-new-h"><?php esc_html_e( 'Ask for something', 'agency-care-portal' ); ?></h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-form">
				<input type="hidden" name="action" value="acp_new_request">
				<?php wp_nonce_field( 'acp_new_request' ); ?>
				<label><?php esc_html_e( 'What do you need?', 'agency-care-portal' ); ?>
					<input type="text" name="title" required maxlength="140" placeholder="<?php esc_attr_e( 'Add our new opening hours', 'agency-care-portal' ); ?>">
				</label>
				<label><?php esc_html_e( 'Details', 'agency-care-portal' ); ?>
					<textarea name="details" rows="4" placeholder="<?php esc_attr_e( 'Which page, what should change, any deadline', 'agency-care-portal' ); ?>"></textarea>
				</label>
				<fieldset class="acp-radios">
					<legend><?php esc_html_e( 'How soon?', 'agency-care-portal' ); ?></legend>
					<label><input type="radio" name="priority" value="urgent"> <?php esc_html_e( 'Urgent', 'agency-care-portal' ); ?></label>
					<label><input type="radio" name="priority" value="normal" checked> <?php esc_html_e( 'This month', 'agency-care-portal' ); ?></label>
					<label><input type="radio" name="priority" value="low"> <?php esc_html_e( 'Can wait', 'agency-care-portal' ); ?></label>
				</fieldset>
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Send request', 'agency-care-portal' ); ?></button>
				<p class="acp-hint"><?php esc_html_e( 'Your agency replies with a written estimate. Work starts only after you approve it.', 'agency-care-portal' ); ?></p>
			</form>
		</section>
	</aside>
</div>
