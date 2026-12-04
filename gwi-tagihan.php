<?php
/**
 * The plugin bootstrap file
 *
 * @wordpress-plugin
 * Plugin Name:       GwiTagihan
 * Plugin URI:
 * Description:       Tagihan Plugin
 * Version:           1.1.0
 * Author:            niznet
 * Author URI:        https://niznet.my.id/
 * Text Domain:       gwi-tagihan
 * Domain Path:       /languages
 * Requires PHP:      7.4
 * Update URI:        https://github.com/txdvil/gwi-tagihan
 */

// Direct access, abort.
if ( ! defined( 'WPINC' ) ) {
	die('YOU SHALL NOT PASS!');
}

define( 'GWITAGIHAN_NAME', 'GwiTagihan' );
define( 'GWITAGIHAN_VERSION', '1.1.0' );
define( 'GWITAGIHAN_PATH', plugin_dir_path( __FILE__ ) );
define( 'GWITAGIHAN_URL', plugin_dir_url( __FILE__ ) );
define( 'GWITAGIHAN_PREFIX', 'gwi_' );

require_once GWITAGIHAN_PATH . 'vendor/autoload.php';

register_activation_hook( __FILE__, function() {
  GwiTagihan\Includes\Activator::activate();
} );

register_deactivation_hook( __FILE__, function() {
  GwiTagihan\Includes\Deactivator::deactivate();
} );

register_uninstall_hook( __FILE__, [GwiTagihan\Includes\Uninstaller::class, 'uninstall'] );

//LOAD ALL PLUGIN FILES
$loader = new GwiTagihan\Includes\Loader();

// update otomatis dari GitHub Releases (txdvil/gwi-tagihan)
new GwiTagihan\Includes\GitHubUpdater(__FILE__, GWITAGIHAN_VERSION);
