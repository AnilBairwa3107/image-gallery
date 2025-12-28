<?php

class igallery_public {

	private $plugin_name;
	private $version;

	public function __construct( $plugin_name, $version ) {

		$this->plugin_name = $plugin_name;
		$this->version = $version;
		add_shortcode( 'image_gallery', [ $this, 'igallery_shortcode' ] );

	}


	// Enqueue frontend CSS styles
	public function enqueue_styles() {

		wp_enqueue_style( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'css/image-gallery-public.css', array(), $this->version, 'all' );

	}

	// Enqueue script
	public function enqueue_scripts() {

		// wp_enqueue_script( $this->plugin_name, plugin_dir_url( __FILE__ ) . 'js/image-gallery-public.js', array( 'jquery' ), $this->version, false );

	}

	// Render the image gallery for the given shortcode attributes.
	public function igallery_shortcode( $atts ) {

	    $atts = shortcode_atts(
	        [
	            'id' => 0,
	        ],
	        $atts,
	        'image_gallery'
	    );

	    $gallery_id = absint( $atts['id'] );
	    $image_ids  = [];

	    // if Id exist then show specific posts
	    if ( $gallery_id ) {

	        $images = get_post_meta( $gallery_id, '_igallery_images', true );

	        if ( is_array( $images ) ) {
	            $image_ids = $images;
	        }

	    }
	    // if not then show all posts
	    else {

	        $galleries = get_posts([
	            'post_type'      => 'image_gallery',
	            'posts_per_page' => -1,
	            'post_status'    => 'publish',
	            'fields'         => 'ids',
	        ]);

	        foreach ( $galleries as $gid ) {
	            $images = get_post_meta( $gid, '_igallery_images', true );
	            if ( is_array( $images ) ) {
	                $image_ids = array_merge( $image_ids, $images );
	            }
	        }

	        // Remove duplicates
	        $image_ids = array_unique( $image_ids );
	    }

	    if ( empty( $image_ids ) ) {
	        return '';
	    }

        ob_start();
        ?>
        <div class="igallery-frontend">
            <?php foreach ( $image_ids as $image_id ) : ?>
                <?php
                $url = wp_get_attachment_image_url( $image_id);
                if ( ! $url ) continue;
                ?>
                <img class="igalleryItems" src="<?php echo esc_url( $url ); ?>" alt="">
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

}
