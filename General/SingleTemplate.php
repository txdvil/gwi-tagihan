<?php

namespace GwiTagihan\General;

use GwiTagihan\Includes\BladeLoader;

/**
 * Halaman tunggal tagihan memakai template plugin (tampilan KSE), bukan
 * template artikel tema. Halaman tagihan juga tidak diindeks mesin pencari
 * dan tidak masuk sitemap.
 */
class SingleTemplate
{
    public function __construct()
    {
        add_filter('template_include', [$this, 'template'], 99);
        add_filter('wp_robots', [$this, 'robots']);
        add_action('send_headers', [$this, 'header_noindex']);

        // keluarkan dari sitemap WordPress, Yoast dan Rank Math
        add_filter('wp_sitemaps_post_types', function ($types) {
            unset($types['tagihan']);

            return $types;
        });
        add_filter('wpseo_sitemap_exclude_post_type', function ($exclude, $type) {
            return $type === 'tagihan' ? true : $exclude;
        }, 10, 2);
        add_filter('rank_math/sitemap/exclude_post_type', function ($exclude, $type) {
            return $type === 'tagihan' ? true : $exclude;
        }, 10, 2);
    }

    public function template($template)
    {
        if (is_singular('tagihan')) {
            $ours = GWITAGIHAN_PATH . 'templates/single-tagihan.php';
            if (file_exists($ours)) {
                return $ours;
            }
        }

        return $template;
    }

    public function robots(array $robots): array
    {
        if (is_singular('tagihan')) {
            $robots['noindex']  = true;
            $robots['nofollow'] = true;
            unset($robots['max-image-preview']);
        }

        return $robots;
    }

    public function header_noindex()
    {
        if (! headers_sent() && strpos((string) ($_SERVER['REQUEST_URI'] ?? ''), '/tagihan/') !== false) {
            header('X-Robots-Tag: noindex, nofollow', true);
        }
    }

    public static function render(array $data): string
    {
        return BladeLoader::getInstance()->template('tagihan', $data);
    }

    /** URL halaman yang memuat [search_tagihan] (halaman KSE), disimpan sementara. */
    public static function kse_page_url(): string
    {
        $cached = get_transient('gwi_tagihan_kse_page');
        if ($cached !== false) {
            return (string) $cached;
        }

        global $wpdb;
        $id = (int) $wpdb->get_var(
            "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post')
             AND post_content LIKE '%[search_tagihan%' ORDER BY post_type = 'page' DESC, ID ASC LIMIT 1"
        );
        if (! $id) {
            // halaman Elementor menyimpan shortcode di meta
            $id = (int) $wpdb->get_var(
                "SELECT pm.post_id FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
                 WHERE pm.meta_key = '_elementor_data' AND pm.meta_value LIKE '%search_tagihan%' AND p.post_status = 'publish' LIMIT 1"
            );
        }

        $url = $id ? (string) get_permalink($id) : '';
        set_transient('gwi_tagihan_kse_page', $url, DAY_IN_SECONDS);

        return $url;
    }
}
