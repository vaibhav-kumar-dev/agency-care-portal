<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

$s    = Settings::all();
$rows = function ( $list ) {
	return implode( "\n", array_map( function ( $r ) { return implode( ' | ', $r ); }, (array) $list ) );
};
?>
<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="acp-settings acp-form">
	<input type="hidden" name="action" value="acp_save_settings">
	<?php wp_nonce_field( 'acp_save_settings' ); ?>

	<section class="acp-panel">
		<h2><?php esc_html_e( 'Your agency', 'agency-care-portal' ); ?></h2>
		<p class="acp-hint"><?php esc_html_e( 'The client sees your name and colour on every page of the portal and on the monthly report.', 'agency-care-portal' ); ?></p>
		<div class="acp-row">
			<label><?php esc_html_e( 'Agency name', 'agency-care-portal' ); ?><input type="text" name="agency_name" value="<?php echo esc_attr( $s['agency_name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Website', 'agency-care-portal' ); ?><input type="url" name="agency_url" value="<?php echo esc_attr( $s['agency_url'] ); ?>" placeholder="https://"></label>
		</div>
		<div class="acp-row">
			<label><?php esc_html_e( 'Email for requests and approvals', 'agency-care-portal' ); ?><input type="email" name="contact_email" value="<?php echo esc_attr( $s['contact_email'] ); ?>"></label>
			<label class="is-narrow"><?php esc_html_e( 'Brand colour', 'agency-care-portal' ); ?><input type="color" name="brand_color" value="<?php echo esc_attr( Settings::brand() ); ?>"></label>
		</div>
		<label class="acp-check"><input type="checkbox" name="notify" value="1" <?php checked( $s['notify'] ); ?>> <?php esc_html_e( 'Send an email when a request, an estimate or a content decision needs a reply', 'agency-care-portal' ); ?></label>
	</section>

	<section class="acp-panel">
		<h2><?php esc_html_e( 'Client and plan', 'agency-care-portal' ); ?></h2>
		<div class="acp-row">
			<label><?php esc_html_e( 'Client name', 'agency-care-portal' ); ?><input type="text" name="client_name" value="<?php echo esc_attr( $s['client_name'] ); ?>" required></label>
			<label><?php esc_html_e( 'Plan name', 'agency-care-portal' ); ?><input type="text" name="plan_name" value="<?php echo esc_attr( $s['plan_name'] ); ?>" required></label>
		</div>
		<div class="acp-row">
			<label class="is-narrow"><?php esc_html_e( 'Hours a month', 'agency-care-portal' ); ?><input type="number" name="plan_hours" min="1" step="0.5" value="<?php echo esc_attr( $s['plan_hours'] ); ?>"></label>
			<label class="is-narrow"><?php esc_html_e( 'Hourly rate for extra work', 'agency-care-portal' ); ?><input type="number" name="hourly_rate" min="0" step="1" value="<?php echo esc_attr( $s['hourly_rate'] ); ?>"></label>
			<label class="is-narrow"><?php esc_html_e( 'Currency symbol', 'agency-care-portal' ); ?><input type="text" name="currency" maxlength="4" value="<?php echo esc_attr( $s['currency'] ); ?>"></label>
		</div>
	</section>

	<section class="acp-panel">
		<h2>
			<?php
			/* translators: %s: month */
			printf( esc_html__( 'Report figures for %s', 'agency-care-portal' ), esc_html( wp_date( 'F' ) ) );
			?>
		</h2>
		<p class="acp-hint"><?php esc_html_e( 'Copy these from Search Console, GA4 or your call tracking. One per line, values separated by a | character.', 'agency-care-portal' ); ?></p>
		<label><?php esc_html_e( 'Results: name | this month | last month, add "| lower" when a lower number is better', 'agency-care-portal' ); ?>
			<textarea name="kpis" rows="5" class="code"><?php echo esc_textarea( $rows( $s['kpis'] ) ); ?></textarea>
		</label>
		<label><?php esc_html_e( 'Searches: search term | clicks | average position', 'agency-care-portal' ); ?>
			<textarea name="top_queries" rows="5" class="code"><?php echo esc_textarea( $rows( $s['top_queries'] ) ); ?></textarea>
		</label>
		<label><?php esc_html_e( 'Plan for next month, one item per line', 'agency-care-portal' ); ?>
			<textarea name="next_month" rows="4"><?php echo esc_textarea( $s['next_month'] ); ?></textarea>
		</label>
	</section>

	<p><button type="submit" class="button button-primary"><?php esc_html_e( 'Save settings', 'agency-care-portal' ); ?></button></p>
</form>

<section class="acp-panel acp-danger">
	<h2><?php esc_html_e( 'Sample data', 'agency-care-portal' ); ?></h2>
	<p><?php esc_html_e( 'Loads a fictional landscaping client with a month of work, requests and two posts to approve. It replaces any requests and time already in the portal.', 'agency-care-portal' ); ?></p>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="acp_load_demo">
		<?php wp_nonce_field( 'acp_load_demo' ); ?>
		<button class="button"><?php esc_html_e( 'Load sample data', 'agency-care-portal' ); ?></button>
	</form>
</section>
