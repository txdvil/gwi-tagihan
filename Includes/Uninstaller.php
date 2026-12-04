<?php

namespace GwiTagihan\Includes;

use GwiTagihan\General\DbMigrations;

class Uninstaller
{

    public static function uninstall()
    {
        (new DbMigrations())->uninstallCallback();

        foreach (['gwi_tagihan_wa', 'gwi_tagihan_wa_log', 'gwi_tagihan_wa_last', 'gwi_tagihan_version'] as $option) {
            delete_option($option);
        }
    }
}
