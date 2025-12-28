<?php
/*
 * Plugin Name:       Image Gallery
 * Description:       The image gallery plugin that lets you create galleries in seconds.
 * Version:           1.0.0
 * Author:            Anil Bairwa
 * Text Domain:       image-gallery
 * License:           GPL-2.0+
 * License URI:       http://www.gnu.org/licenses/gpl-2.0.txt
 * Requires at least: 6.7
 * Tested up to: 6.9
 * Requires PHP: 7.4
 */


// If this file is called directly, abort.
if ( ! defined( 'WPINC' ) ) {
	die;
}

// Current Image Gallery Plugin Version
define( 'IMAGE_GALLERY_VERSION', '1.0.0' );

//The code that runs during plugin activation.
function igallery_activate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-image-gallery-activator.php';
	igallery_activation::activate();
}

//The code that runs during plugin deactivation.
function igallery_deactivate() {
	require_once plugin_dir_path( __FILE__ ) . 'includes/class-image-gallery-deactivator.php';
	igallery_deactivation::activate();
}


register_activation_hook( __FILE__, 'igallery_activate' );
register_deactivation_hook( __FILE__, 'igallery_deactivate' );


/**
 * The core plugin class that is used to define internationalization,
 * admin-specific hooks, and public-facing site hooks.
 */
require plugin_dir_path( __FILE__ ) . 'includes/class-image-gallery.php';


function igallery_run() {

	$plugin = new igallery();
	$plugin->run();

}
igallery_run();

