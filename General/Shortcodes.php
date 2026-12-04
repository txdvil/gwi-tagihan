<?php
namespace GwiTagihan\General;

use GwiTagihan\Includes\BladeLoader;

class Shortcodes {

	protected $plugin_name;
	protected $plugin_version;

	private $blade;

  	public function __construct( $plugin_name, $plugin_version ) {
		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;
		$this->blade = BladeLoader::getInstance();

    	add_action( 'init', array($this, 'add_shortcodes') );
	}

	public function add_shortcodes() {
    	add_shortcode( 'search_tagihan', array($this, 'search_tagihan') );
        return;
	}

	public function search_tagihan($atts, $content = "") {
        $default = [
            'title' => 'Cari Tagihan',
            'placeholder' => 'Masukkan Nomor Virtual Account',
            'not_found' => 'Tagihan tidak ditemukan atau kosong',
        ];

        $atts = shortcode_atts($default, $atts);

        // query tagihans post type
        $args = array(
            'post_type' => 'tagihan',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        );

        $tagihans = new \WP_Query($args);

		return $this->blade->template('search-tagihan', [
            'tagihans' => $tagihans,
            'title' => $atts['title'],
            'placeholder' => $atts['placeholder'],
            'not_found' => $atts['not_found'],
        ]);
	}

}
