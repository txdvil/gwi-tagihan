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
        $page = add_submenu_page(
            'edit.php?post_type=tagihan',
            __('Alat Tagihan', 'gwi-tagihan'),
            __('Alat Tagihan', 'gwi-tagihan'),
            'edit_others_posts',
            'gwi-tagihan-tools',
            function () {
                $this->display_template('tools');
            }
        );

        add_action('admin_print_scripts-' . $page, array($this, 'define_currently_access'));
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
