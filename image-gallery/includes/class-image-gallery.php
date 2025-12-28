<?php
class igallery {
	protected $loader;
	protected $plugin_name;
	protected $version;

	public function __construct() {
		if ( defined( 'IMAGE_GALLERY_VERSION' ) ) {
			$this->version = IMAGE_GALLERY_VERSION;
		} else {
			$this->version = '1.0.0';
		}
		$this->plugin_name = 'image_gallery';

		$this->load_dependencies();
		$this->define_admin_hooks();
		$this->define_public_hooks();

	}

	private function load_dependencies() {

		// The main plugin's actions and filters are coordinated by this class.
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'includes/class-image-gallery-loader.php';

		//The class responsible for defining all actions that occur in the admin area.
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'admin/class-image-gallery-admin.php';

		//The class responsible for defining all actions that occur in the public-facing side of the site.
		require_once plugin_dir_path( dirname( __FILE__ ) ) . 'public/class-image-gallery-public.php';

		$this->loader = new igallery_loader();

	}

	// Register admin hooks for enqueuing scripts and styles.
	private function define_admin_hooks() {

		$plugin_admin = new igallery_admin( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_styles' );
		$this->loader->add_action( 'admin_enqueue_scripts', $plugin_admin, 'enqueue_scripts' );
		$this->loader->add_action( 'wp_ajax_igallery_ajax_upload', $plugin_admin, 'igallery_ajax_upload' );
		$this->loader->add_action( 'init', $plugin_admin, 'register_igallery_cpt' );
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'igallery_add_metabox' );
		$this->loader->add_action( 'save_post_image_gallery', $plugin_admin, 'igallery_save_images' );
		$this->loader->add_action( 'post_edit_form_tag', $plugin_admin, 'igallery_add_multipart_form_enctype' );
		$this->loader->add_action( 'wp_ajax_igallery_drop_upload', $plugin_admin, 'igallery_drop_upload' );
		$this->loader->add_action( 'admin_menu', $plugin_admin, 'igallery_register_settings_page' );
		$this->loader->add_action( 'admin_init', $plugin_admin, 'igallery_register_settings' );
		$this->loader->add_action( 'manage_image_gallery_posts_columns', $plugin_admin, 'igallery_add_shortcode_column' );
		$this->loader->add_action( 'manage_image_gallery_posts_custom_column', $plugin_admin, 'igallery_render_shortcode_column',10,2 );
		$this->loader->add_action( 'add_meta_boxes', $plugin_admin, 'igallery_add_shortcode_metabox');


	}

	// Register public hooks for enqueuing scripts and styles.
	private function define_public_hooks() {

		$plugin_public = new igallery_public( $this->get_plugin_name(), $this->get_version() );

		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_styles' );
		$this->loader->add_action( 'wp_enqueue_scripts', $plugin_public, 'enqueue_scripts' );

	}

	// Run the plugin by registering all hooks with WordPress.
	public function run() {
		$this->loader->run();
	}

	// return plugin name
	public function get_plugin_name() {
		return $this->plugin_name;
	}

	// Retrieve the loader instance responsible for registering hooks.
	public function get_loader() {
		return $this->loader;
	}

	// Get the current plugin version.
	public function get_version() {
		return $this->version;
	}

}