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
        if (!wp_verify_nonce($_POST['_wpnonce'], 'gwi-tagihan-search')) {
            wp_send_json_error('');
        }

        // query tagihans post type
        $args = array(
            'post_type' => 'tagihan',
            'post_status' => 'publish',
            'posts_per_page' => 1,
            'orderby' => 'title',
            'order' => 'ASC',
        );

        $search = $_POST['query'] ?? null;
        $search = sanitize_text_field($search);

        if (strlen($search) < 16) {
            wp_send_json_error('');
        }

        if (preg_match('/[a-zA-Z]/', $search)) {
            wp_send_json_error('');
        }

        if ($search) {
            $args['s'] = $search;
        }

        $tagihans = get_posts($args);
        $data = array();

        if (!$tagihans) {
            wp_send_json_error('');
        }

        $tagihan = array_shift($tagihans);

        $tahun_ajaran = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'tahun_ajaran', true);
        $va = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'va', true);
        $nama = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'nama', true);
        $jenjang = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'jenjang', true);
        $kelas = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'kelas', true);
        $start_date = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'start_date', true);
        $end_date = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'end_date', true);
        $tgl_cetak = get_the_modified_date('d/m/Y H:i', $tagihan->ID);

        // kewajiban
        $tunggakan = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'tunggakan', true);
        $keterangan_tunggakan = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'ket_tunggakan', true);
        $up = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'up', true);
        $uk = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'uk', true);
        $ut = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'ut', true);
        $kewajiban_period = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'kewajiban_period', true);
        $kewajiban_period = is_array($kewajiban_period) ? $kewajiban_period : [];
        array_pop($kewajiban_period);
        $bulan_piutang = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'bulan_piutang', true);
        $keterangan_bulan_piutang = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'ket_bulan_piutang', true);
        $total_piutang = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'update_inv_spp', true);
        $total_kewajiban = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'kewajiban_period_total', true);

        // pembayaran
        $uang_muka = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'uang_muka', true);
        $pembayaran_period = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'pembayaran_period', true);
        $pembayaran_period = array_pad(is_array($pembayaran_period) ? $pembayaran_period : [], 15, array());
        $total_pembayaran = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'pembayaran_period_total', true);

        $sisa_kewajiban = get_post_meta($tagihan->ID, GWITAGIHAN_PREFIX . 'sisa_kewajiban_total', true);

        $data[] = $this->blade->template('tagihan', [
            'tahun_ajaran' => $tahun_ajaran,
            'va' => $va,
            'nama' => $nama,
            'jenjang' => $jenjang,
            'kelas' => $kelas,
            'start_date' => $start_date,
            'end_date' => $end_date,
            'tgl_cetak' => $tgl_cetak,
            'tunggakan' => $tunggakan,
            'ket_tunggakan' => $keterangan_tunggakan,
            'up' => $up,
            'uk' => $uk,
            'ut' => $ut,
            'kewajiban' => $kewajiban_period,
            'first_kewajiban' => $kewajiban_period[0] ?? [],
            'bulan_piutang' => $bulan_piutang,
            'ket_bulan_piutang' => $keterangan_bulan_piutang,
            'total_piutang' => $total_piutang,
            'total_kewajiban' => $total_kewajiban,
            'uang_muka' => $uang_muka,
            'pembayaran' => $pembayaran_period,
            'total_pembayaran' => $total_pembayaran,
            'sisa_kewajiban' => $sisa_kewajiban,
        ]);

        wp_send_json_success($data);
    }
}
