<?php
namespace ACP;

defined( 'ABSPATH' ) || exit;

/**
 * Admin menu, assets, dashboard widget and the shared page frame.
 */
class Admin {
	const PAGES = array( 'acp-overview', 'acp-requests', 'acp-approvals', 'acp-report', 'acp-settings' );

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
		add_filter( 'admin_body_class', array( __CLASS__, 'body_class' ) );
		add_filter( 'login_redirect', array( __CLASS__, 'client_landing' ), 10, 3 );
	}

	/** Clients land on the portal after logging in, not on the generic dashboard. */
	public static function client_landing( $redirect, $requested, $user ) {
		if ( $user instanceof \WP_User && in_array( 'acp_client', (array) $user->roles, true ) && ( ! $requested || admin_url() === $requested ) ) {
			return admin_url( 'admin.php?page=acp-overview' );
		}
		return $redirect;
	}

	public static function menu() {
		$waiting = count( Data::requests( 'estimated' ) );
		$posts   = count( Data::pending_posts() );
		$bubble  = function ( $n ) {
			return $n ? ' <span class="awaiting-mod">' . (int) $n . '</span>' : '';
		};
		add_menu_page( Settings::get( 'plan_name' ), esc_html__( 'Care plan', 'agency-care-portal' ) . $bubble( $waiting + $posts ), Roles::VIEW, 'acp-overview', array( __CLASS__, 'page' ), 'dashicons-heart', 3 );
		add_submenu_page( 'acp-overview', __( 'This month', 'agency-care-portal' ), __( 'This month', 'agency-care-portal' ), Roles::VIEW, 'acp-overview', array( __CLASS__, 'page' ) );
		add_submenu_page( 'acp-overview', __( 'Requests', 'agency-care-portal' ), __( 'Requests', 'agency-care-portal' ) . $bubble( $waiting ), Roles::VIEW, 'acp-requests', array( __CLASS__, 'page' ) );
		add_submenu_page( 'acp-overview', __( 'Approvals', 'agency-care-portal' ), __( 'Approvals', 'agency-care-portal' ) . $bubble( $posts ), Roles::VIEW, 'acp-approvals', array( __CLASS__, 'page' ) );
		add_submenu_page( 'acp-overview', __( 'Monthly report', 'agency-care-portal' ), __( 'Monthly report', 'agency-care-portal' ), Roles::VIEW, 'acp-report', array( __CLASS__, 'page' ) );
		if ( Roles::is_agency() ) {
			add_submenu_page( 'acp-overview', __( 'Portal settings', 'agency-care-portal' ), __( 'Settings', 'agency-care-portal' ), Roles::MANAGE, 'acp-settings', array( __CLASS__, 'page' ) );
		}
	}

	public static function current_page() {
		return isset( $_GET['page'] ) ? sanitize_key( $_GET['page'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- read only.
	}

	public static function body_class( $classes ) {
		return in_array( self::current_page(), self::PAGES, true ) ? $classes . ' acp-screen' : $classes;
	}

	public static function assets( $hook ) {
		if ( 'index.php' !== $hook && ! in_array( self::current_page(), self::PAGES, true ) ) {
			return;
		}
		wp_enqueue_style( 'acp-admin', ACP_URL . 'assets/admin.css', array(), ACP_VERSION );
		wp_add_inline_style( 'acp-admin', ':root{--acp-brand:' . Settings::brand() . ';--acp-on-brand:' . Settings::on_brand() . ';}' );
		wp_enqueue_script( 'acp-admin', ACP_URL . 'assets/admin.js', array(), ACP_VERSION, true );
	}

	public static function page() {
		$page = self::current_page();
		$map  = array(
			'acp-overview'  => 'overview',
			'acp-requests'  => 'requests',
			'acp-approvals' => 'approvals',
			'acp-report'    => 'report',
			'acp-settings'  => 'settings',
		);
		if ( ! isset( $map[ $page ] ) ) {
			return;
		}
		if ( 'acp-settings' === $page && ! Roles::is_agency() ) {
			wp_die( esc_html__( 'Only the agency can change these settings.', 'agency-care-portal' ) );
		}
		echo '<div class="wrap acp-wrap">';
		self::frame_header( $page );
		self::notice();
		include ACP_DIR . 'views/' . $map[ $page ] . '.php';
		echo '</div>';
	}

	private static function frame_header( $page ) {
		$s    = Settings::all();
		$tabs = array(
			'acp-overview'  => __( 'This month', 'agency-care-portal' ),
			'acp-requests'  => __( 'Requests', 'agency-care-portal' ),
			'acp-approvals' => __( 'Content approvals', 'agency-care-portal' ),
			'acp-report'    => __( 'Monthly report', 'agency-care-portal' ),
		);
		if ( Roles::is_agency() ) {
			$tabs['acp-settings'] = __( 'Settings', 'agency-care-portal' );
		}
		?>
		<header class="acp-head">
			<div class="acp-brand">
				<span class="acp-mark" aria-hidden="true"><?php echo esc_html( mb_substr( $s['agency_name'], 0, 1 ) ); ?></span>
				<div>
					<p class="acp-agency"><?php echo esc_html( $s['agency_name'] ); ?></p>
					<h1 class="acp-title">
						<?php
						/* translators: 1: plan name, 2: client name */
						printf( esc_html__( '%1$s for %2$s', 'agency-care-portal' ), esc_html( $s['plan_name'] ), esc_html( $s['client_name'] ) );
						?>
					</h1>
				</div>
			</div>
			<div class="acp-head-actions">
				<?php if ( get_option( 'acp_demo' ) ) : ?>
					<span class="acp-chip" title="<?php esc_attr_e( 'Names, numbers and posts are sample data.', 'agency-care-portal' ); ?>"><?php esc_html_e( 'Sample data', 'agency-care-portal' ); ?></span>
				<?php endif; ?>
				<?php if ( current_user_can( Roles::MANAGE ) ) : ?>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
						<input type="hidden" name="action" value="acp_toggle_view">
						<?php wp_nonce_field( 'acp_toggle_view' ); ?>
						<button type="submit" class="acp-ghost" aria-pressed="<?php echo Roles::client_view() ? 'true' : 'false'; ?>">
							<?php Roles::client_view() ? esc_html_e( 'Back to agency view', 'agency-care-portal' ) : esc_html_e( 'See it as your client', 'agency-care-portal' ); ?>
						</button>
					</form>
				<?php elseif ( $s['contact_email'] ) : ?>
					<a class="acp-ghost" href="<?php echo esc_url( 'mailto:' . $s['contact_email'] ); ?>"><?php esc_html_e( 'Message your agency', 'agency-care-portal' ); ?></a>
				<?php endif; ?>
			</div>
		</header>
		<?php if ( Roles::client_view() ) : ?>
			<p class="acp-viewing"><?php esc_html_e( 'You are seeing the portal exactly as your client does. Agency controls are hidden.', 'agency-care-portal' ); ?></p>
		<?php endif; ?>
		<nav class="acp-tabs" aria-label="<?php esc_attr_e( 'Care plan sections', 'agency-care-portal' ); ?>">
			<?php foreach ( $tabs as $slug => $label ) : ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . $slug ) ); ?>" class="<?php echo $slug === $page ? 'is-active' : ''; ?>" <?php echo $slug === $page ? 'aria-current="page"' : ''; ?>><?php echo esc_html( $label ); ?></a>
			<?php endforeach; ?>
		</nav>
		<?php
	}

	private static function notice() {
		$code = isset( $_GET['acp_notice'] ) ? sanitize_key( $_GET['acp_notice'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification -- display only.
		$msgs = array(
			'request_created'   => array( 'success', __( 'Request sent. Your agency replies with a written estimate before any work starts.', 'agency-care-portal' ) ),
			'estimate_sent'     => array( 'success', __( 'Estimate sent to the client for approval.', 'agency-care-portal' ) ),
			'estimate_approved' => array( 'success', __( 'Estimate approved. The agency can start the work.', 'agency-care-portal' ) ),
			'estimate_declined' => array( 'info', __( 'Noted. This request will not go ahead.', 'agency-care-portal' ) ),
			'request_done'      => array( 'success', __( 'Request marked as done.', 'agency-care-portal' ) ),
			'time_logged'       => array( 'success', __( 'Time logged against this month\'s plan.', 'agency-care-portal' ) ),
			'post_scheduled'    => array( 'success', __( 'Approved and scheduled for the next publishing slot.', 'agency-care-portal' ) ),
			'post_published'    => array( 'success', __( 'Approved and published.', 'agency-care-portal' ) ),
			'changes_requested' => array( 'info', __( 'Changes requested. The post went back to the writer with your note.', 'agency-care-portal' ) ),
			'settings_saved'    => array( 'success', __( 'Settings saved.', 'agency-care-portal' ) ),
			'demo_loaded'       => array( 'success', __( 'Demo data loaded.', 'agency-care-portal' ) ),
			'missing_title'     => array( 'error', __( 'Please give the request a short title.', 'agency-care-portal' ) ),
			'missing_hours'     => array( 'error', __( 'Add the estimated hours.', 'agency-care-portal' ) ),
			'missing_time'      => array( 'error', __( 'Add what was done and how long it took.', 'agency-care-portal' ) ),
			'missing_note'      => array( 'error', __( 'Tell the writer what to change.', 'agency-care-portal' ) ),
			'post_missing'      => array( 'error', __( 'That post is no longer waiting for approval.', 'agency-care-portal' ) ),
		);
		if ( isset( $msgs[ $code ] ) ) {
			printf( '<div class="acp-notice is-%1$s" role="status">%2$s</div>', esc_attr( $msgs[ $code ][0] ), esc_html( $msgs[ $code ][1] ) );
		}
	}

	/**
	 * Hours used, split by category. The track is the plan; segments are categories
	 * in a fixed order. Over plan, the track stretches and a marker shows the plan line.
	 */
	public static function meter( array $by_cat, $plan_hours, $show_legend = true ) {
		$plan  = max( 0.25, (float) $plan_hours ) * 60;
		$used  = array_sum( $by_cat );
		$scale = max( $plan, $used );
		$cats  = Data::categories();
		?>
		<div class="acp-meter<?php echo $used > $plan ? ' is-over' : ''; ?>">
			<div class="acp-track" role="img" aria-label="<?php echo esc_attr( sprintf( /* translators: 1: used, 2: plan */ __( '%1$s of %2$s hours used', 'agency-care-portal' ), Data::num( $used / 60 ), Data::num( $plan / 60 ) ) ); ?>">
				<?php
				foreach ( $by_cat as $key => $min ) :
					if ( ! $min ) {
						continue;
					}
					?>
					<span class="acp-seg" data-cat="<?php echo esc_attr( $key ); ?>" style="width:<?php echo esc_attr( round( $min / $scale * 100, 2 ) ); ?>%" title="<?php echo esc_attr( $cats[ $key ] . ': ' . Data::duration( $min ) ); ?>"></span>
				<?php endforeach; ?>
				<?php if ( $used > $plan ) : ?>
					<span class="acp-planline" style="left:<?php echo esc_attr( round( $plan / $scale * 100, 2 ) ); ?>%"><span><?php esc_html_e( 'Plan', 'agency-care-portal' ); ?></span></span>
				<?php endif; ?>
			</div>
			<?php if ( $show_legend ) : ?>
				<ul class="acp-legend">
					<?php
					foreach ( $by_cat as $key => $min ) :
						if ( ! $min ) {
							continue;
						}
						?>
						<li><span class="acp-swatch" data-cat="<?php echo esc_attr( $key ); ?>"></span><?php echo esc_html( $cats[ $key ] ); ?> <strong><?php echo esc_html( Data::num( $min / 60 ) ); ?> h</strong></li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>
		<?php
	}

	/** Small progress bar for logged time vs an estimate. */
	public static function progress( $minutes, $estimate_hours ) {
		$est = max( 0.25, (float) $estimate_hours ) * 60;
		$pct = min( 100, round( $minutes / $est * 100 ) );
		?>
		<div class="acp-progress<?php echo $minutes > $est ? ' is-over' : ''; ?>">
			<span class="acp-progress-bar"><span style="width:<?php echo esc_attr( $pct ); ?>%"></span></span>
			<span class="acp-progress-text">
				<?php
				/* translators: 1: time logged, 2: estimate in hours */
				printf( esc_html__( '%1$s logged of %2$s h estimate', 'agency-care-portal' ), esc_html( Data::duration( $minutes ) ), esc_html( Data::num( $estimate_hours, 2 ) ) );
				?>
			</span>
		</div>
		<?php
	}

	public static function status_badge( $status ) {
		$labels = Data::statuses();
		$label  = isset( $labels[ $status ] ) ? $labels[ $status ] : $status;
		printf( '<span class="acp-badge is-%1$s">%2$s</span>', esc_attr( $status ), esc_html( $label ) );
	}

	public static function dashboard_widget() {
		if ( ! Roles::can_view() ) {
			return;
		}
		/* translators: %s: agency name */
		wp_add_dashboard_widget( 'acp_widget', sprintf( __( 'Your care plan with %s', 'agency-care-portal' ), Settings::get( 'agency_name' ) ), array( __CLASS__, 'render_widget' ) );
		// Show it first.
		global $wp_meta_boxes;
		$normal = $wp_meta_boxes['dashboard']['normal']['core'];
		$mine   = array( 'acp_widget' => $normal['acp_widget'] );
		unset( $normal['acp_widget'] );
		$wp_meta_boxes['dashboard']['normal']['core'] = array_merge( $mine, $normal ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
	}

	public static function render_widget() {
		$logs    = Data::logs();
		$used    = array_sum( wp_list_pluck( $logs, 'minutes' ) );
		$waiting = count( Data::requests( 'estimated' ) );
		$posts   = count( Data::pending_posts() );
		echo '<div class="acp-widget">';
		/* translators: 1: hours used, 2: plan hours */
		printf( '<p class="acp-widget-num"><strong>%1$s</strong> %2$s</p>', esc_html( Data::num( $used / 60 ) ), esc_html( sprintf( __( 'of %s hours used this month', 'agency-care-portal' ), Data::num( Settings::get( 'plan_hours' ) ) ) ) );
		self::meter( Data::by_category( $logs ), Settings::get( 'plan_hours' ), false );
		echo '<ul class="acp-widget-list">';
		$label = Roles::is_agency()
			/* translators: %d: count */
			? _n( '%d estimate waiting for the client', '%d estimates waiting for the client', $waiting, 'agency-care-portal' )
			/* translators: %d: count */
			: _n( '%d estimate waiting for your OK', '%d estimates waiting for your OK', $waiting, 'agency-care-portal' );
		printf( '<li><a href="%s">%s</a></li>', esc_url( admin_url( 'admin.php?page=acp-requests' ) ), esc_html( sprintf( $label, $waiting ) ) );
		/* translators: %d: count */
		printf( '<li><a href="%s">%s</a></li>', esc_url( admin_url( 'admin.php?page=acp-approvals' ) ), esc_html( sprintf( _n( '%d blog post to approve', '%d blog posts to approve', $posts, 'agency-care-portal' ), $posts ) ) );
		echo '</ul>';
		printf( '<p><a class="button button-primary" href="%s">%s</a></p>', esc_url( admin_url( 'admin.php?page=acp-overview' ) ), esc_html__( 'Open the client portal', 'agency-care-portal' ) );
		echo '</div>';
	}
}
