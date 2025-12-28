<?php

class igallery_admin {

	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;

	}

	// Enqueve frontend css styles
	public function enqueue_styles() {

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/image-gallery-admin.css', array(), $this->version, 'all' );

	}

	// Enqueue scripts and localize data for JavaScript
	public function enqueue_scripts() {

		wp_enqueue_media();

		wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/image-gallery-admin.js', array( 'jquery' ), $this->version, false );
		


		$options = get_option( 'igallery_settings' );
		$AllowedTypes  = $options['allowed_types'];
		$maxSize   = $options['max_upload_size'] ?? 5;

    	wp_localize_script('image_gallery', 'IGdata', array(
        'ajax_url' => admin_url( 'admin-ajax.php' ),
        'nonce'    => wp_create_nonce( 'igallery_upload' ),
        'allowed_types'    => $AllowedTypes,
        'max_upload_size'    => $maxSize,
    	) );

	}

	// Register post type image gallery
	function register_igallery_cpt() {

	    $labels = [
	        'name'               => 'Image Gallery',
	        'singular_name'      => 'Image Gallery',
	        'menu_name'          => 'Image Gallery',
	        'add_new'            => 'Add New',
	        'add_new_item'       => 'Add New Gallery',
	        'edit_item'          => 'Edit Gallery',
	        'new_item'           => 'New Gallery',
	        'view_item'          => 'View Gallery',
	        'search_items'       => 'Search Gallery',
	        'not_found'          => 'No gallery found',
	        'not_found_in_trash' => 'No gallery found in Trash'
	    ];

	    $args = [
	        'labels'             => $labels,
	        'public'             => false,
	        'show_ui'            => true,
	        'show_in_menu'       => true,
	        'menu_icon'          => 'dashicons-format-gallery',
	        'supports'           => ['title'],
	        'exclude_from_search'=> true,
	        'show_in_rest'       => true
	    ];

	    register_post_type('image_gallery', $args);
	}

	// Register a custom image gallery field in the post editor.
	function igallery_add_metabox() {
	    add_meta_box(
	        'igp_gallery_images',
	        'Gallery Images',
	        [$this,'igallery_metabox_html'],
	        'image_gallery',
	        'normal',
	        'high'
	    );
	}



	function igallery_add_multipart_form_enctype(){
		echo ' enctype="multipart/form-data"';
	}

	// Adding settings submenu for CPT image gallery
	public function igallery_register_settings_page() {

	    add_submenu_page(
	        'edit.php?post_type=image_gallery', // Parent CPT menu
	        'Gallery Settings',
	        'Settings',
	        'manage_options',
	        'igallery-settings',
	        [ $this, 'igallery_settings_page_html' ]
	    );
	}

	// Register Image Gallery plugin settings
	public function igallery_register_settings() {

	    register_setting(
	        'igallery_settings_group',
	        'igallery_settings',
	        [ $this, 'igallery_sanitize_settings' ]
	    );

	    add_settings_section(
	        'igallery_main_section',
	        'General Settings',
	        null,
	        'igallery-settings'
	    );

	    add_settings_field(
	        'max_upload_size',
	        'Max Upload Size (MB)',
	        [ $this, 'igallery_max_upload_size_field' ],
	        'igallery-settings',
	        'igallery_main_section'
	    );

	    add_settings_field(
	        'allowed_types',
	        'Allowed Image Types',
	        [ $this, 'igallery_allowed_types_field' ],
	        'igallery-settings',
	        'igallery_main_section'
	    );
	}

	// Display and populate the max upload size input field in plugin settings.
	public function igallery_max_upload_size_field() {

	    $options = get_option( 'igallery_settings' );
	    $value   = $options['max_upload_size'] ?? 5;

	    echo '<input type="number" min="1" name="igallery_settings[max_upload_size]" value="' . esc_attr( $value ) . '" /> MB';
	}

	// Display and populate the allowed file types in plugin settings.
	public function igallery_allowed_types_field() {

	    $options = get_option( 'igallery_settings' );
	    $types   = $options['allowed_types'] ?? [ 'jpg', 'png', 'webp' ];

	    $all = [ 'jpg', 'jpeg', 'png', 'gif', 'webp' ];

	    foreach ( $all as $type ) {
	        $checked = in_array( $type, $types ) ? 'checked' : '';
	        echo '<label style="margin-right:10px">
	            <input type="checkbox" name="igallery_settings[allowed_types][]" value="' . esc_attr( $type ) . '" ' .  $checked . '> ' . esc_html(strtoupper( $type )) . '
	        </label>';
	    }
	}

	// Sanitize and validate Image Gallery plugin settings before saving.
	public function igallery_sanitize_settings( $input ) {

	    return [
	        'max_upload_size' => absint( $input['max_upload_size'] ?? 5 ),
	        'allowed_types'   => array_map( 'sanitize_text_field', $input['allowed_types'] ?? [] ),
	    ];
	}


	// Render the Image Gallery plugin settings page markup.
	public function igallery_settings_page_html() {

		echo '<div class="wrap">
	        <h1>Image Gallery Settings</h1>

	        <form method="post" action="options.php">';
	            
	                settings_fields( 'igallery_settings_group' );
	                do_settings_sections( 'igallery-settings' );
	                submit_button();

		    echo '</form>
	    </div>';
	}

	// Render the images and add media to the popst editor.
	function igallery_metabox_html( $post ) {

	    wp_nonce_field( 'igallery_save', 'igallery_nonce' );

	    $images = get_post_meta( $post->ID, '_igallery_images', true );
	    $images = is_array( $images ) ? $images : [];

	    // Preview container
	    echo '<div class="igallery-container" id="sortableList">';

		foreach ( $images as $id ) {
		    echo '
		    <div class="igallery-item" draggable="true" data-id="' . esc_attr( $id ) . '">
		        <span class="igallery-remove" title="Remove image">&times;</span>
		        <img class="igalleryItem" src="' . esc_url( wp_get_attachment_url( $id ) ) . '" />
		    </div>';
		}

		echo '</div>';

	    // Media Library button
	    echo '<button type="button" class="button" id="igallery_upload">
	            Add to gallery
	          </button>';

	    // Hidden field to store attachment IDs
	    echo '<input type="hidden"
	                 name="igallery_image_ids"
	                 id="igallery_image_ids"
	                 value="' . esc_attr( implode( ',', $images ) ) . '">';

	}

	// save images gallery
	function igallery_save_images( $post_id ) {

	    if ( wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) return;

	    if (
	        ! isset( $_POST['igallery_nonce'] ) ||
            ! wp_verify_nonce(wp_unslash( $_POST['igallery_nonce'] ), 'igallery_save' )
	    ) {
	        return;
	    }


	    if ( isset( $_POST['igallery_image_ids'] ) ) {

	        $ids = array_filter(
	            array_map( 'intval', explode( ',', $_POST['igallery_image_ids'] ) )
	        );

	        update_post_meta( $post_id, '_igallery_images', $ids );
	    }
	}


	// Add shortcode column to admin post list table
	function igallery_add_shortcode_column( $columns ) {

	    $columns['igallery_shortcode'] = 'Shortcode';
	    return $columns;
	}


	// Display shortcode in the custom admin column.
	function igallery_render_shortcode_column( $column, $post_id ) {

	    if ( $column === 'igallery_shortcode' ) {

	    $shortcode = '[image_gallery id="' . $post_id . '"]';

	    echo '<input
	        type="text"
	        readonly
	        style="width:100%; font-family:monospace;"
	        value="' . esc_attr( $shortcode ) . '"
	        onclick="this.select();"
	    />';
	    }
	}

	// Register a shortcode column field in the post editor.
	function igallery_add_shortcode_metabox() {

	    add_meta_box(
	        'igallery_shortcode_box',
	        'Gallery Shortcode',
	        [$this,'igallery_shortcode_metabox_html'],
	        'image_gallery',
	        'side',
	        'high'
	    );
	}

	// display the shortcode column data
	function igallery_shortcode_metabox_html( $post ) {

	    $shortcode = '[image_gallery id="' . $post->ID . '"]';

	    echo '<input
	        type="text"
	        readonly
	        style="width:100%; font-family:monospace;"
	        value="' . esc_attr( $shortcode ) . '"
	        onclick="this.select();"
	    />';
	}

}
