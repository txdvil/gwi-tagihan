<?php

namespace GwiTagihan\General;

use GwiTagihan\Includes\BladeLoader;

class Ajaxes {
	protected $plugin_name;
	protected $plugin_version;

    private BladeLoader $blade;

    public function __construct( $plugin_name, $plugin_version ) {
		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;
        $this->blade = BladeLoader::getInstance();

        add_action('init', array($this, 'add_ajaxes'));
	}

    public function add_ajaxes() {
        add_action('wp_ajax_nopriv_search_tagihan', array($this, 'search_tagihan'));
        add_action('wp_ajax_search_tagihan', array($this, 'search_tagihan'));
        return;
    }

    public function search_tagihan() {
        if (!wp_verify_nonce($_POST['_wpnonce'] ?? '', 'gwi-tagihan-search')) {
            wp_send_json_error('');
        }

        // query tagihans post type
        $args = array(
            'post_type' => 'tagihan',
            'post_status' => ['publish', \GwiTagihan\Includes\Arsip::STATUS],
            'posts_per_page' => 1,
            'orderby' => 'title',
            'order' => 'ASC',
        );

        $search = sanitize_text_field(wp_unslash($_POST['query'] ?? ''));
        // boleh diketik dengan spasi/tanda hubung: 8686 3026 0500 1222
        $search = preg_replace('/[\s\-.]+/', '', $search);

        if (strlen($search) < 16) {
            wp_send_json_error('');
        }

        if (preg_match('/[a-zA-Z]/', $search)) {
            wp_send_json_error('');
        }

        if ($search) {
            $args['s'] = $search;
        }

        // cocokkan persis lewat tabel tagihan_va, baru cari judul jika tidak ketemu
        global $wpdb;
        $exact = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->prefix}tagihan_va WHERE va = %s", $search));
        $tagihans = ($exact && in_array(get_post_status((int) $exact), ['publish', \GwiTagihan\Includes\Arsip::STATUS], true) && get_post_type((int) $exact) === 'tagihan')
            ? [get_post((int) $exact)]
            : get_posts($args);
        $data = array();

        if (!$tagihans) {
            wp_send_json_error('');
        }

        $tagihan = array_shift($tagihans);

        $data[] = $this->blade->template('tagihan', \GwiTagihan\Includes\TagihanData::build((int) $tagihan->ID));

        wp_send_json_success($data);
    }
}
