<?php
/**
 * Plugin Name:       Agency Care Portal
 * Plugin URI:        https://github.com/vaibhav-kumar-dev/agency-care-portal
 * Description:       White-label client portal for agencies: care plan hours, change requests with written estimates, blog post approvals and a printable monthly report.
 * Version:           1.0.0
 * Requires at least: 6.4
 * Requires PHP:      7.4
 * Author:            Vaibhav Kumar
 * Author URI:        https://github.com/vaibhav-kumar-dev
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       agency-care-portal
 */

defined( 'ABSPATH' ) || exit;

define( 'ACP_VERSION', '1.0.0' );
define( 'ACP_FILE', __FILE__ );
define( 'ACP_DIR', plugin_dir_path( __FILE__ ) );
define( 'ACP_URL', plugin_dir_url( __FILE__ ) );

require_once ACP_DIR . 'includes/class-settings.php';
require_once ACP_DIR . 'includes/class-data.php';
require_once ACP_DIR . 'includes/class-roles.php';
require_once ACP_DIR . 'includes/class-seo-check.php';
require_once ACP_DIR . 'includes/class-actions.php';
require_once ACP_DIR . 'includes/class-notify.php';
require_once ACP_DIR . 'includes/class-admin.php';
require_once ACP_DIR . 'includes/class-demo.php';

register_activation_hook( __FILE__, array( 'ACP\\Roles', 'activate' ) );
register_activation_hook( __FILE__, array( 'ACP\\Demo', 'maybe_seed' ) );
register_deactivation_hook( __FILE__, array( 'ACP\\Roles', 'deactivate' ) );

add_action( 'init', array( 'ACP\\Data', 'register' ) );
add_action( 'plugins_loaded', array( 'ACP\\Admin', 'init' ) );
add_action( 'plugins_loaded', array( 'ACP\\Actions', 'init' ) );
add_action( 'plugins_loaded', array( 'ACP\\Notify', 'init' ) );
