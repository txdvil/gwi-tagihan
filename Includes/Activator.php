<?php

namespace GwiTagihan\Includes;

use GwiTagihan\General\DbMigrations;

class Activator
{

    public static function activate()
    {
        // Initialize Database
        (new DbMigrations())->activationCallback();
    }
}
