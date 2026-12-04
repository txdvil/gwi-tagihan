<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\BladeLoader;

class AdminMenus
{

    protected $plugin_name;
    protected $plugin_version;

    private $blade;

    public function __construct($plugin_name, $plugin_version)
    {
        $this->plugin_name = $plugin_name;
        $this->plugin_version = $plugin_version;
        $this->blade = BladeLoader::getInstance();

        add_action('admin_menu', array($this, 'add_admin_menus'));
    }

    public function add_admin_menus()
    {
        // Tagihan → Import KSE
        $import = add_submenu_page(
            'edit.php?post_type=tagihan',
            'Import KSE',
            'Import KSE',
            'edit_others_posts',
            'gwi-tagihan-import',
            function () {
                $this->display_template('import-kse');
            },
            2
        );

        // menu utama: Kirim WA
        $kirim = add_menu_page(
            'Kirim WA',
            'Kirim WA',
            'edit_others_posts',
            'gwi-tagihan-kirim-wa',
            function () {
                $this->display_template('kirim-wa');
            },
            'dashicons-whatsapp',
            7
        );

        add_action('admin_print_scripts-' . $import, array($this, 'define_currently_access'));
        add_action('admin_print_scripts-' . $kirim, array($this, 'define_currently_access'));

        // tautan lama "Alat Tagihan" diarahkan ke halaman baru
        add_action('admin_init', function () {
            if (($_GET['page'] ?? '') === 'gwi-tagihan-tools') {
                wp_safe_redirect(admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-import'));
                exit;
            }
        });
    }

    private function display_template(string $template)
    {
        echo $this->blade->template($template);
    }

    public function define_currently_access()
    {
        define('GWITAGIHAN_IS_ADMIN_PAGE', true);
    }
}
