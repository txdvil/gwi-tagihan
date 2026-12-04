<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\BladeLoader;
use WP_Post;

class Actions
{

    protected $plugin_name;
    protected $plugin_version;

    private $blade;

    public function __construct($plugin_name, $plugin_version)
    {
        $this->plugin_name = $plugin_name;
        $this->plugin_version = $plugin_version;
        $this->blade = BladeLoader::getInstance();

        add_action('wp_after_insert_post', array($this, 'after_va_saved'), 50, 3);
        add_action('wp_after_insert_post', array($this, 'after_kewajiban_period_saved'), 50, 3);
        add_action('wp_after_insert_post', array($this, 'after_pembayaran_period_saved'), 50, 3);
        add_action('wp_after_insert_post', array($this, 'calculate_sisa_kewajiban'), 50, 3);

        // pembayaran terakhir (untuk kolom & statistik) dan cache statistik
        add_action('wp_after_insert_post', function ($post_id, $post) {
            if ($post instanceof WP_Post && $post->post_type === 'tagihan') {
                \GwiTagihan\Includes\TagihanStats::update_last_payment((int) $post_id);
                \GwiTagihan\Includes\TagihanStats::flush();
            }
        }, 60, 2);
        add_action('deleted_post', function ($post_id, $post = null) {
            if ($post instanceof WP_Post && $post->post_type === 'tagihan') {
                \GwiTagihan\Includes\TagihanStats::flush();
            }
        }, 10, 2);
        add_action('trashed_post', function ($post_id) {
            if (get_post_type($post_id) === 'tagihan') {
                \GwiTagihan\Includes\TagihanStats::flush();
            }
        });
    }

    public function after_va_saved(int $post_id, WP_Post $post, bool $update)
    {
        if ($post->post_type !== 'tagihan') {
            return;
        }

        global $wpdb;

        $tableName = $wpdb->prefix . 'tagihan_va';
        $va = get_post_meta($post_id, GWITAGIHAN_PREFIX . 'va', true);
        $nama = get_post_meta($post_id, GWITAGIHAN_PREFIX . 'nama', true);

        // 1.1.0: satu baris per post; kalau No VA diganti, baris lama ikut diganti
        $va = preg_replace('/\D+/', '', (string) $va);
        if ($va === '') {
            $wpdb->delete($tableName, array('ID' => $post->ID));
        } else {
            $wpdb->query($wpdb->prepare(
                "INSERT INTO $tableName (ID, va) VALUES (%d, %s) ON DUPLICATE KEY UPDATE va = VALUES(va)",
                $post->ID,
                $va
            ));
        }

        if (!$nama) {
            return;
        }

        $title = $post->post_title;
        $nama = $va . ' - ' . $nama;

        if ($title === $nama) {
            return;
        }

        remove_action('wp_after_insert_post', array($this, 'after_va_saved'), 50, 3);
        wp_update_post(array('ID' => $post->ID, 'post_title' => $nama));
        add_action('wp_after_insert_post', array($this, 'after_va_saved'), 50, 3);
    }

    /**
     * Calculate kewajiban total
     */
    public function after_kewajiban_period_saved(int $post_id, WP_Post $post, bool $update)
    {
        if ($post->post_type !== 'tagihan' || !$update || !in_array($post->post_status, array('publish', 'draft'))) {
            return;
        }

        $total = 0;
        $total_spp = 0;

        $total += get_post_meta($post_id, GWITAGIHAN_PREFIX . 'tunggakan', true) ?: 0;
        $total += get_post_meta($post_id, GWITAGIHAN_PREFIX . 'up', true) ?: 0;
        $total += get_post_meta($post_id, GWITAGIHAN_PREFIX . 'uk', true) ?: 0;
        $total += get_post_meta($post_id, GWITAGIHAN_PREFIX . 'ut', true) ?: 0;
        $kewajiban_period = get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'kewajiban_period', true);
        $kewajiban_period = is_array($kewajiban_period) ? $kewajiban_period : [];

        $last_kewajiban_period = array_pop($kewajiban_period);
        $last_amount = (float) ($last_kewajiban_period['kewajiban_period_amount'] ?? 0);
        $total_piutang = $last_amount * (float) (get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'bulan_piutang', true) ?: 0) ?: $last_amount;
        $total += $total_piutang;

        foreach ($kewajiban_period as $period) {
            $total += (float) ($period['kewajiban_period_amount'] ?? 0);
        }

        update_post_meta($post->ID, GWITAGIHAN_PREFIX . 'kewajiban_period_total', $total);
        update_post_meta($post->ID, GWITAGIHAN_PREFIX . 'update_inv_spp', $total_piutang);
    }

    /**
     * Calculate pembayaran total
     */
    public function after_pembayaran_period_saved(int $post_id, WP_Post $post, bool $update)
    {
        if ($post->post_type !== 'tagihan' || !$update || !in_array($post->post_status, array('publish', 'draft'))) {
            return;
        }

        $total = 0;
        $pembayaran_period = get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'pembayaran_period', true);
        $pembayaran_period = is_array($pembayaran_period) ? $pembayaran_period : [];

        foreach ($pembayaran_period as $period) {
            if (!is_array($period)) {
                continue;
            }

            $total += (float) ($period['pembayaran_period_amount'] ?? 0);
        }

        update_post_meta($post->ID, GWITAGIHAN_PREFIX . 'pembayaran_period_total', $total);
    }

    /**
     * Calculate sisa kewajiban
     */
    public function calculate_sisa_kewajiban(int $post_id, WP_Post $post, bool $update)
    {
        if ($post->post_type !== 'tagihan' || !$update || !in_array($post->post_status, array('publish', 'draft'))) {
            return;
        }
        $kewajiban_period_total = get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'kewajiban_period_total', true);
        $pembayaran_period_total = get_post_meta($post->ID, GWITAGIHAN_PREFIX . 'pembayaran_period_total', true);
        $sisa_kewajiban = $kewajiban_period_total - $pembayaran_period_total;

        update_post_meta($post->ID, GWITAGIHAN_PREFIX . 'sisa_kewajiban_total', $sisa_kewajiban);
    }
}
