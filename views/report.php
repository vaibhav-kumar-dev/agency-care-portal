<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

$s       = Settings::all();
$current = current_time( 'Y-m' );
// phpcs:ignore WordPress.Security.NonceVerification -- read-only month switch.
$month = isset( $_GET['month'] ) && preg_match( '/^\d{4}-\d{2}$/', sanitize_text_field( wp_unslash( $_GET['month'] ) ) ) ? sanitize_text_field( wp_unslash( $_GET['month'] ) ) : $current;
if ( $month > $current ) {
	$month = $current;
}
$start    = new \DateTimeImmutable( $month . '-01 12:00', wp_timezone() );
$logs     = array_reverse( Data::logs( $month ) );
$used     = array_sum( wp_list_pluck( $logs, 'minutes' ) );
$by_cat   = Data::by_category( $logs );
$cats     = Data::categories();
$closed   = Data::requests_done_in( $month );
$posts    = Data::posts_published_in( $month );
$show_kpi = $month === $s['kpi_month'] && ( $s['kpis'] || $s['top_queries'] );
$months   = array();
for ( $i = 0; $i < 6; $i++ ) {
	$m                             = ( new \DateTimeImmutable( $current . '-01 12:00', wp_timezone() ) )->modify( "-{$i} months" );
	$months[ $m->format( 'Y-m' ) ] = wp_date( 'F Y', $m->getTimestamp() );
}

/** Percentage change, with "better" decided by the metric's direction. */
$change = function ( $now, $before, $lower_is_better ) {
	$now    = (float) str_replace( ',', '', $now );
	$before = (float) str_replace( ',', '', $before );
	if ( ! $before ) {
		return array( '', '' );
	}
	$pct    = ( $now - $before ) / $before * 100;
	$better = $lower_is_better ? $pct < 0 : $pct > 0;
	return array( ( $pct > 0 ? '+' : '' ) . number_format_i18n( $pct, 0 ) . '%', abs( $pct ) < 0.5 ? 'flat' : ( $better ? 'better' : 'worse' ) );
};
?>
<div class="acp-report-tools">
	<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>">
		<input type="hidden" name="page" value="acp-report">
		<label for="acp-month"><?php esc_html_e( 'Month', 'agency-care-portal' ); ?></label>
		<select id="acp-month" name="month" data-acp-autosubmit>
			<?php foreach ( $months as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $key, $month ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<noscript><button class="button"><?php esc_html_e( 'Show', 'agency-care-portal' ); ?></button></noscript>
	</form>
	<button type="button" class="button button-primary" data-acp-print><?php esc_html_e( 'Print or save as PDF', 'agency-care-portal' ); ?></button>
</div>

<article class="acp-report">
	<header class="acp-report-head">
		<div class="acp-brand">
			<span class="acp-mark" aria-hidden="true"><?php echo esc_html( mb_substr( $s['agency_name'], 0, 1 ) ); ?></span>
			<span class="acp-agency"><?php echo esc_html( $s['agency_name'] ); ?></span>
		</div>
		<h2>
			<?php
			/* translators: %s: month and year */
			printf( esc_html__( 'Care report for %s', 'agency-care-portal' ), esc_html( wp_date( 'F Y', $start->getTimestamp() ) ) );
			?>
		</h2>
		<p class="acp-report-for">
			<?php
			/* translators: 1: client, 2: plan */
			printf( esc_html__( 'Prepared for %1$s, %2$s', 'agency-care-portal' ), esc_html( $s['client_name'] ), esc_html( $s['plan_name'] ) );
			?>
		</p>
	</header>

	<dl class="acp-stats">
		<div>
			<dt><?php esc_html_e( 'Hours used', 'agency-care-portal' ); ?></dt>
			<dd><?php echo esc_html( Data::num( $used / 60 ) ); ?> <small><?php /* translators: %s: plan hours */ printf( esc_html__( 'of %s', 'agency-care-portal' ), esc_html( Data::num( $s['plan_hours'] ) ) ); ?></small></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Tasks completed', 'agency-care-portal' ); ?></dt>
			<dd><?php echo count( $logs ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Requests closed', 'agency-care-portal' ); ?></dt>
			<dd><?php echo count( $closed ); ?></dd>
		</div>
		<div>
			<dt><?php esc_html_e( 'Posts published', 'agency-care-portal' ); ?></dt>
			<dd><?php echo count( $posts ); ?></dd>
		</div>
	</dl>

	<section class="acp-rsec">
		<h3><?php esc_html_e( 'Where the time went', 'agency-care-portal' ); ?></h3>
		<?php Admin::meter( $by_cat, $s['plan_hours'], false ); ?>
		<?php if ( $used ) : ?>
		<table class="acp-table">
			<thead><tr><th scope="col"><?php esc_html_e( 'Type of work', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Hours', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Share', 'agency-care-portal' ); ?></th></tr></thead>
			<tbody>
				<?php
				foreach ( $by_cat as $key => $min ) :
					if ( ! $min ) {
						continue;
					}
					?>
					<tr>
						<th scope="row"><span class="acp-swatch" data-cat="<?php echo esc_attr( $key ); ?>"></span><?php echo esc_html( $cats[ $key ] ); ?></th>
						<td class="num"><?php echo esc_html( Data::num( $min / 60 ) ); ?></td>
						<td class="num"><?php echo esc_html( $used ? round( $min / $used * 100 ) . '%' : '' ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php endif; ?>
	</section>

	<?php if ( $show_kpi && $s['kpis'] ) : ?>
		<section class="acp-rsec">
			<h3><?php esc_html_e( 'Results', 'agency-care-portal' ); ?></h3>
			<table class="acp-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Measure', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'This month', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Last month', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Change', 'agency-care-portal' ); ?></th></tr></thead>
				<tbody>
					<?php
					foreach ( $s['kpis'] as $k ) :
						list( $pct, $dir ) = $change( $k[1], $k[2], isset( $k[3] ) && 'lower' === strtolower( $k[3] ) );
						?>
						<tr>
							<th scope="row"><?php echo esc_html( $k[0] ); ?></th>
							<td class="num"><?php echo esc_html( is_numeric( $k[1] ) && (float) $k[1] >= 1000 ? number_format_i18n( (float) $k[1] ) : $k[1] ); ?></td>
							<td class="num"><?php echo esc_html( is_numeric( $k[2] ) && (float) $k[2] >= 1000 ? number_format_i18n( (float) $k[2] ) : $k[2] ); ?></td>
							<td class="num"><span class="acp-delta is-<?php echo esc_attr( $dir ); ?>"><?php echo esc_html( $pct ); ?> <?php echo 'better' === $dir ? esc_html__( 'better', 'agency-care-portal' ) : ( 'worse' === $dir ? esc_html__( 'worse', 'agency-care-portal' ) : '' ); ?></span></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>

	<?php if ( $show_kpi && $s['top_queries'] ) : ?>
		<section class="acp-rsec">
			<h3><?php esc_html_e( 'Searches that brought visitors', 'agency-care-portal' ); ?></h3>
			<table class="acp-table">
				<thead><tr><th scope="col"><?php esc_html_e( 'Search term', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Clicks', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Average position', 'agency-care-portal' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $s['top_queries'] as $q ) : ?>
						<tr><th scope="row"><?php echo esc_html( $q[0] ); ?></th><td class="num"><?php echo esc_html( $q[1] ); ?></td><td class="num"><?php echo esc_html( $q[2] ); ?></td></tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</section>
	<?php endif; ?>

	<section class="acp-rsec">
		<h3><?php esc_html_e( 'Work log', 'agency-care-portal' ); ?></h3>
		<?php if ( ! $logs ) : ?>
			<p class="acp-muted"><?php esc_html_e( 'No work logged for this month.', 'agency-care-portal' ); ?></p>
		<?php else : ?>
			<table class="acp-table is-log">
				<thead><tr><th scope="col"><?php esc_html_e( 'Date', 'agency-care-portal' ); ?></th><th scope="col"><?php esc_html_e( 'Task', 'agency-care-portal' ); ?></th><th scope="col"><?php esc_html_e( 'Type', 'agency-care-portal' ); ?></th><th scope="col" class="num"><?php esc_html_e( 'Time', 'agency-care-portal' ); ?></th></tr></thead>
				<tbody>
					<?php foreach ( $logs as $l ) : ?>
						<tr>
							<td class="nowrap"><?php echo esc_html( wp_date( 'j M', Data::ts( $l['date'] . ' 12:00:00' ) ) ); ?></td>
							<td><?php echo esc_html( $l['title'] ); ?></td>
							<td class="nowrap"><?php echo esc_html( isset( $cats[ $l['category'] ] ) ? $cats[ $l['category'] ] : $l['category'] ); ?></td>
							<td class="num nowrap"><?php echo esc_html( Data::duration( $l['minutes'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot><tr><th scope="row" colspan="3"><?php esc_html_e( 'Total', 'agency-care-portal' ); ?></th><td class="num nowrap"><?php echo esc_html( Data::duration( $used ) ); ?></td></tr></tfoot>
			</table>
		<?php endif; ?>
	</section>

	<?php if ( $posts || $closed ) : ?>
		<section class="acp-rsec acp-two">
			<?php if ( $posts ) : ?>
				<div>
					<h3><?php esc_html_e( 'Published', 'agency-care-portal' ); ?></h3>
					<ul class="acp-plain">
						<?php foreach ( $posts as $p ) : ?>
							<li><a href="<?php echo esc_url( get_permalink( $p ) ); ?>"><?php echo esc_html( get_the_title( $p ) ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
			<?php if ( $closed ) : ?>
				<div>
					<h3><?php esc_html_e( 'Requests completed', 'agency-care-portal' ); ?></h3>
					<ul class="acp-plain">
						<?php foreach ( $closed as $r ) : ?>
							<li><?php echo esc_html( $r['title'] ); ?></li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endif; ?>
		</section>
	<?php endif; ?>

	<?php if ( $month === $current && $s['next_month'] ) : ?>
		<section class="acp-rsec">
			<h3><?php esc_html_e( 'Plan for next month', 'agency-care-portal' ); ?></h3>
			<ul class="acp-plain">
				<?php foreach ( array_filter( array_map( 'trim', explode( "\n", $s['next_month'] ) ) ) as $line ) : ?>
					<li><?php echo esc_html( $line ); ?></li>
				<?php endforeach; ?>
			</ul>
		</section>
	<?php endif; ?>

	<footer class="acp-report-foot">
		<?php
		/* translators: 1: agency, 2: date */
		printf( esc_html__( 'Prepared by %1$s on %2$s.', 'agency-care-portal' ), esc_html( $s['agency_name'] ), esc_html( wp_date( 'j F Y' ) ) );
		if ( $s['agency_url'] ) {
			echo ' ' . esc_html( preg_replace( '#^https?://#', '', untrailingslashit( $s['agency_url'] ) ) );
		}
		?>
	</footer>
</article>
