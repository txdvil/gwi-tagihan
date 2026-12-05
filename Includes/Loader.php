<?php

namespace GwiTagihan\Includes;

use GwiTagihan\Admin\Actions;
use GwiTagihan\Admin\AdminMenus;
use GwiTagihan\Admin\AjaxActions;
use GwiTagihan\Admin\Filters;
use GwiTagihan\Admin\PostActions;
use GwiTagihan\Admin\WhatsAppSettings;
use GwiTagihan\General\Ajaxes;
use GwiTagihan\General\ApiEndpoints;
use GwiTagihan\General\CustomFields;
use GwiTagihan\General\CustomPostTypes;
use GwiTagihan\General\Filters as GeneralFilters;
use GwiTagihan\General\Routes;
use GwiTagihan\General\Roles;
use GwiTagihan\General\Shortcodes;
use GwiTagihan\General\Taxonomies;

use GwiTagihan\React\ReactLoader;

class Loader
{

    protected $plugin_name;
    protected $plugin_version;

    public function __construct()
    {
        $this->plugin_version = defined('GWITAGIHAN_VERSION') ? GWITAGIHAN_VERSION : '1.0.0';
        $this->plugin_name = 'gwi-tagihan';
        $this->load_dependencies();
    }

    private function load_dependencies()
    {
        \PluboRoutes\RoutesProcessor::init();
        \PluboRoles\RolesProcessor::init();

        $plugin_i18n = new Languages();

        $react = new ReactLoader($this->plugin_name, $this->plugin_version);

        $admin_filters = new Filters($this->plugin_name, $this->plugin_version);
        $admin_actions = new Actions($this->plugin_name, $this->plugin_version);
        $admin_menus = new AdminMenus($this->plugin_name, $this->plugin_version);
        $ajax_actions = new AjaxActions($this->plugin_name, $this->plugin_version);
        $post_actions = new PostActions($this->plugin_name, $this->plugin_version);
        $whatsapp_settings = new WhatsAppSettings();
        $tagihan_list = new \GwiTagihan\Admin\TagihanList();
        $statistik = new \GwiTagihan\Admin\StatistikPage();
        $wa_webhook = new \GwiTagihan\Includes\WaWebhook();
        $arsip = new \GwiTagihan\Includes\Arsip();
        add_action('admin_init', [\GwiTagihan\Includes\WaMessageLog::class, 'install']);

        // setelah update: segarkan rewrite rules (route publik lama ikut terhapus)
        add_action('init', function () {
            if (get_option('gwi_tagihan_version') !== $this->plugin_version) {
                flush_rewrite_rules(false);
                update_option('gwi_tagihan_version', $this->plugin_version);
            }
        }, 99);

        $ajaxes = new Ajaxes($this->plugin_name, $this->plugin_version);
        $api_endpoints = new ApiEndpoints($this->plugin_name, $this->plugin_version);
        $custom_fields = new CustomFields($this->plugin_name, $this->plugin_version);
        $custom_post_types = new CustomPostTypes($this->plugin_name, $this->plugin_version);
        $routes = new Routes($this->plugin_name, $this->plugin_version);
        $roles = new Roles();
        $shortcodes = new Shortcodes($this->plugin_name, $this->plugin_version);
        $taxonomies = new Taxonomies($this->plugin_name, $this->plugin_version);
        $filters = new GeneralFilters($this->plugin_name, $this->plugin_version);
        $single_template = new \GwiTagihan\General\SingleTemplate();

        add_filter('do_shortcode_tag', function ($output, $tag, $attr) {
            return "<span style='display: none;' class='plubo-shortcode' data-tag='$tag'></span>" . $output;
        }, 22, 3);

        add_action('admin_print_scripts', function () {
            wp_enqueue_style('gwi-tagihan/app.css', GWITAGIHAN_URL . 'dist/app.css', false, null);
            wp_enqueue_script('gwi-tagihan/app.js', GWITAGIHAN_URL . 'dist/app.js', [], null, true);

            wp_localize_script('gwi-tagihan/app.js', 'gwi_tagihan_ajax', array(
                'ajaxurl'   => admin_url('admin-ajax.php'),
                'nonce'     => wp_create_nonce('ajax-nonce'),
            ));
        }, 100);
    }
}
