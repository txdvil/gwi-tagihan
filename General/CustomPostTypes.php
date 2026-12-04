<?php
namespace GwiTagihan\General;

class CustomPostTypes {

	protected $plugin_name;
	protected $plugin_version;

  public function __construct( $plugin_name, $plugin_version ) {
		$this->plugin_name = $plugin_name;
		$this->plugin_version = $plugin_version;

        add_action( 'init', array($this, 'register_post_types') );

        /** Rewrite rules */
        add_action('init', [$this, 'tagihanRewriteRules']);

        /** Transform the tagihan permalink */
        add_filter('post_type_link', [$this, 'tagihanTransformPermalink'], 10, 2);

        /** Parse request to get the tagihan ID from database */
        add_action('parse_request', [$this, 'tagihanParseRequest']);
	}

	public function register_post_types() {
		//register_post_type( $cpt['slug'], $cpt['args'] );
        register_extended_post_type('tagihan', [
            'block_editor' => false,
            'menu_icon' => 'dashicons-media-spreadsheet',
            'exclude_from_search' => true,
            // tidak ada halaman arsip /tagihan/ (daftar semua siswa) dan tidak lewat REST API
            'has_archive'         => false,
            'show_in_rest'        => false,
            'show_in_nav_menus'   => false,
            // daftar admin bisa diurutkan per kolom (sisa, pembayaran terakhir)
            'hierarchical'        => false,
        ]);
	}

    public function tagihanRewriteRules() {
        add_rewrite_endpoint('tagihan', EP_PERMALINK);
        add_rewrite_rule('tagihan/([^/]+)/?$', 'index.php?post_type=tagihan&tagihan=$matches[1]', 'top');
    }

    public function tagihanTransformPermalink($permalink, $post) {
        if (!$post) {
            return $permalink;
        }

        if ($post->post_type !== 'tagihan') {
            return $permalink;
        }

        $va = get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'va', true);

        if (!$va) {
            return $permalink;
        }

        $permalink = home_url('tagihan/' . $va);

        return $permalink;
    }

    public function tagihanParseRequest($wp) {
        if (!isset($wp->query_vars['tagihan'])) {
            return;
        }

        $va = $wp->query_vars['tagihan'];

        global $wpdb;

        $tableName = $wpdb->prefix . 'tagihan_va';

        $post_id = $wpdb->get_var(
            $wpdb->prepare(
                "SELECT ID FROM $tableName WHERE va = %s",
                $va
            )
        );

        if (!$post_id) {
            return;
        }

        $wp->query_vars['p'] = $post_id;
        $wp->query_vars['post_type'] = 'tagihan';

        unset($wp->query_vars['tagihan']);
        unset($wp->query_vars['name']);
    }

}
