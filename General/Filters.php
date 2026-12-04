<?php
namespace GwiTagihan\General;

use GwiTagihan\Includes\BladeLoader;

class Filters {

	protected $plugin_name;
	protected $plugin_version;

	private $blade;

    public function __construct( $plugin_name, $plugin_version ) {
		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;
		$this->blade = BladeLoader::getInstance();

        add_filter('the_content', array($this, 'tagihan_the_content'));
	}

    public function tagihan_the_content($content) {
        if (!is_singular('tagihan')) {
            return $content;
        }

        $content = $this->blade->template('tagihan', \GwiTagihan\Includes\TagihanData::build((int) get_the_ID()));
        return $content;
    }

}
