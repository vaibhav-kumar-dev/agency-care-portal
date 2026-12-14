<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

$s        = Settings::all();
$month    = current_time( 'Y-m' );
$logs     = Data::logs( $month );
$used     = array_sum( wp_list_pluck( $logs, 'minutes' ) );
$plan_min = max( 0.25, (float) $s['plan_hours'] ) * 60;
$waiting  = Data::requests( 'estimated' );
$posts    = Data::pending_posts();
$active   = Data::requests( array( 'approved', 'in_progress' ) );
$agency   = Roles::is_agency();
$cats     = Data::categories();
$left     = $plan_min - $used;
$reset    = new \DateTimeImmutable( 'first day of next month', wp_timezone() );
$last     = ( new \DateTimeImmutable( 'first day of last month', wp_timezone() ) )->format( 'Y-m' );
$last_used = Data::minutes_used( $last );

// Group the log by day for the timeline.
$days = array();
foreach ( $logs as $l ) {
	$days[ $l['date'] ][] = $l;
}

if ( ! $logs && ! $waiting && ! $posts && $agency && ! get_option( 'acp_demo' ) ) :
	?>
	<div class="acp-empty">
		<h2><?php esc_html_e( 'Nothing logged yet this month', 'agency-care-portal' ); ?></h2>
		<p><?php esc_html_e( 'Log your first task with the form on this page, or load sample data to see how a busy month looks to your client.', 'agency-care-portal' ); ?></p>
		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="acp_load_demo">
			<?php wp_nonce_field( 'acp_load_demo' ); ?>
			<button class="button"><?php esc_html_e( 'Load sample data', 'agency-care-portal' ); ?></button>
		</form>
	</div>
<?php endif; ?>

<div class="acp-top">
	<section class="acp-hours" aria-labelledby="acp-hours-h">
		<h2 id="acp-hours-h" class="screen-reader-text"><?php esc_html_e( 'Hours this month', 'agency-care-portal' ); ?></h2>
		<p class="acp-big">
			<span class="acp-big-num"><?php echo esc_html( Data::num( $used / 60 ) ); ?></span>
			<span class="acp-big-label">
				<?php
				/* translators: 1: plan hours, 2: month name */
				printf( esc_html__( 'of %1$s hours used in %2$s', 'agency-care-portal' ), esc_html( Data::num( $plan_min / 60 ) ), esc_html( wp_date( 'F' ) ) );
				?>
			</span>
		</p>
		<p class="acp-left">
			<?php
			if ( $left >= 0 ) {
				/* translators: 1: hours left, 2: reset date */
				printf( esc_html__( '%1$s hours left. Your hours reset on %2$s.', 'agency-care-portal' ), esc_html( Data::num( $left / 60 ) ), esc_html( wp_date( 'j F', $reset->getTimestamp() ) ) );
			} else {
				/* translators: %s: hours over plan */
				printf( esc_html__( '%s hours over the plan this month. Extra time is billed only for work you approved.', 'agency-care-portal' ), esc_html( Data::num( -$left / 60 ) ) );
			}
			?>
		</p>
		<?php Admin::meter( Data::by_category( $logs ), $s['plan_hours'] ); ?>
		<dl class="acp-hours-foot">
			<div>
				<dt><?php esc_html_e( 'Tasks done', 'agency-care-portal' ); ?></dt>
				<dd><?php echo count( $logs ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Last month', 'agency-care-portal' ); ?></dt>
				<dd><?php echo esc_html( Data::num( $last_used / 60 ) ); ?> h</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Requests in progress', 'agency-care-portal' ); ?></dt>
				<dd><?php echo count( $active ); ?></dd>
			</div>
		</dl>
	</section>

	<section class="acp-todo" aria-labelledby="acp-todo-h">
		<h2 id="acp-todo-h"><?php $agency ? esc_html_e( 'Waiting for the client', 'agency-care-portal' ) : esc_html_e( 'Needs your OK', 'agency-care-portal' ); ?></h2>
		<?php if ( ! $waiting && ! $posts ) : ?>
			<p class="acp-muted"><?php $agency ? esc_html_e( 'Nothing is waiting for the client right now.', 'agency-care-portal' ) : esc_html_e( 'Nothing is waiting for you right now.', 'agency-care-portal' ); ?></p>
		<?php else : ?>
			<ul class="acp-todo-list">
				<?php foreach ( $waiting as $r ) : ?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=acp-requests#request-' . $r['id'] ) ); ?>">
							<span class="acp-kind"><?php esc_html_e( 'Estimate', 'agency-care-portal' ); ?></span>
							<span class="acp-todo-title"><?php echo esc_html( $r['title'] ); ?></span>
							<span class="acp-todo-meta"><?php echo esc_html( Data::num( $r['estimate'], 2 ) ); ?> h</span>
						</a>
					</li>
				<?php endforeach; ?>
				<?php
				foreach ( $posts as $p ) :
					list( $pass, $total ) = Seo_Check::score( Seo_Check::run( $p ) );
					?>
					<li>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=acp-approvals#post-' . $p->ID ) ); ?>">
							<span class="acp-kind is-post"><?php esc_html_e( 'Blog post', 'agency-care-portal' ); ?></span>
							<span class="acp-todo-title"><?php echo esc_html( get_the_title( $p ) ); ?></span>
							<span class="acp-todo-meta">
								<?php
								/* translators: 1: checks passed, 2: total checks */
								printf( esc_html__( '%1$d of %2$d checks', 'agency-care-portal' ), (int) $pass, (int) $total );
								?>
							</span>
						</a>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php endif; ?>
	</section>
</div>

<div class="acp-cols">
	<section class="acp-panel" aria-labelledby="acp-log-h">
		<div class="acp-panel-head">
			<h2 id="acp-log-h"><?php esc_html_e( 'Work done this month', 'agency-care-portal' ); ?></h2>
			<span class="acp-muted">
				<?php
				/* translators: %d: number of tasks */
				printf( esc_html( _n( '%d task', '%d tasks', count( $logs ), 'agency-care-portal' ) ), count( $logs ) );
				?>
			</span>
		</div>
		<?php if ( ! $days ) : ?>
			<p class="acp-muted"><?php esc_html_e( 'Tasks show up here as your agency logs them.', 'agency-care-portal' ); ?></p>
		<?php else : ?>
			<ol class="acp-log">
				<?php foreach ( $days as $date => $items ) : ?>
					<li class="acp-log-day">
						<time datetime="<?php echo esc_attr( $date ); ?>"><?php echo esc_html( wp_date( 'D j M', Data::ts( $date . ' 12:00:00' ) ) ); ?></time>
						<ul>
							<?php foreach ( $items as $l ) : ?>
								<li>
									<span class="acp-log-title"><?php echo esc_html( $l['title'] ); ?></span>
									<span class="acp-cat"><span class="acp-swatch" data-cat="<?php echo esc_attr( $l['category'] ); ?>"></span><?php echo esc_html( isset( $cats[ $l['category'] ] ) ? $cats[ $l['category'] ] : $l['category'] ); ?></span>
									<span class="acp-log-time"><?php echo esc_html( Data::duration( $l['minutes'] ) ); ?></span>
								</li>
							<?php endforeach; ?>
						</ul>
					</li>
				<?php endforeach; ?>
			</ol>
		<?php endif; ?>
	</section>

	<div class="acp-side">
		<section class="acp-panel" aria-labelledby="acp-active-h">
			<h2 id="acp-active-h"><?php esc_html_e( 'In progress', 'agency-care-portal' ); ?></h2>
			<?php if ( ! $active ) : ?>
				<p class="acp-muted"><?php esc_html_e( 'No approved requests in progress.', 'agency-care-portal' ); ?></p>
			<?php endif; ?>
			<?php foreach ( $active as $r ) : ?>
				<div class="acp-active">
					<a href="<?php echo esc_url( admin_url( 'admin.php?page=acp-requests#request-' . $r['id'] ) ); ?>"><?php echo esc_html( $r['title'] ); ?></a>
					<?php Admin::progress( $r['logged'], $r['estimate'] ); ?>
				</div>
			<?php endforeach; ?>
		</section>

		<?php if ( $agency ) : ?>
			<section class="acp-panel acp-logform" aria-labelledby="acp-logform-h">
				<h2 id="acp-logform-h"><?php esc_html_e( 'Log time', 'agency-care-portal' ); ?></h2>
				<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-form">
					<input type="hidden" name="action" value="acp_log_time">
					<?php wp_nonce_field( 'acp_log_time' ); ?>
					<label><?php esc_html_e( 'What was done', 'agency-care-portal' ); ?>
						<input type="text" name="title" required maxlength="160" placeholder="<?php esc_attr_e( 'Updated plugins and tested the forms', 'agency-care-portal' ); ?>">
					</label>
					<div class="acp-row">
						<label><?php esc_html_e( 'Minutes', 'agency-care-portal' ); ?>
							<input type="number" name="minutes" min="5" step="5" value="30" required>
						</label>
						<label><?php esc_html_e( 'Date', 'agency-care-portal' ); ?>
							<input type="date" name="date" value="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>" max="<?php echo esc_attr( current_time( 'Y-m-d' ) ); ?>">
						</label>
					</div>
					<label><?php esc_html_e( 'Type of work', 'agency-care-portal' ); ?>
						<select name="category">
							<?php foreach ( $cats as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php if ( $active ) : ?>
						<label><?php esc_html_e( 'Part of a request', 'agency-care-portal' ); ?>
							<select name="request_id">
								<option value="0"><?php esc_html_e( 'No, regular plan work', 'agency-care-portal' ); ?></option>
								<?php foreach ( $active as $r ) : ?>
									<option value="<?php echo esc_attr( $r['id'] ); ?>"><?php echo esc_html( $r['title'] ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
					<?php endif; ?>
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Log time', 'agency-care-portal' ); ?></button>
				</form>
			</section>
		<?php else : ?>
			<section class="acp-panel acp-ask" aria-labelledby="acp-ask-h">
				<h2 id="acp-ask-h"><?php esc_html_e( 'Need something changed?', 'agency-care-portal' ); ?></h2>
				<p><?php esc_html_e( 'Send a request. You get a written estimate before any work starts, and nothing is billed until you approve it.', 'agency-care-portal' ); ?></p>
				<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=acp-requests#acp-new' ) ); ?>"><?php esc_html_e( 'Send a request', 'agency-care-portal' ); ?></a>
			</section>
		<?php endif; ?>
	</div>
</div>
