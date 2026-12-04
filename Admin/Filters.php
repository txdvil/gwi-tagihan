<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\BladeLoader;

class Filters
{

    protected $plugin_name;
    protected $plugin_version;

    private $blade;

    public function __construct($plugin_name, $plugin_version)
    {
        $this->plugin_name = $plugin_name;
        $this->plugin_version = $plugin_version;
        $this->blade = BladeLoader::getInstance();
    }

    public function send_emails()
    {
    }
}
