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
            'title' => 'Nomor Virtual Account (VA) murid',
            'placeholder' => 'Contoh: 8616 2024 0201 4940',
            'not_found' => 'Tagihan tidak ditemukan atau kosong',
        ];

        $atts = shortcode_atts($default, $atts);

		return $this->blade->template('search-tagihan', [
            'title' => $atts['title'],
            'placeholder' => $atts['placeholder'],
            'not_found' => $atts['not_found'],
        ]);
	}

}
