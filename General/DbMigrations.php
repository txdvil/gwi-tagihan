<?php

namespace GwiTagihan\General;

use PinkCrab\Table_Builder\Builder;
use PinkCrab\Table_Builder\Engines\WPDB_DB_Delta\DB_Delta_Engine;
use PinkCrab\DB_Migration\Migration_Manager;
use GwiTagihan\Migration\TagihanVa;

class DbMigrations {
    public function get(): Migration_Manager
    {
        global $wpdb;

        $tableBuilder =  new Builder(
            new DB_Delta_Engine($wpdb)
        );

        return new Migration_Manager(
            $tableBuilder,
            $wpdb,
            GWITAGIHAN_NAME . '_migrations'
        );
    }

    public function getMigrations(): array
    {
        return [
            new TagihanVa()
        ];
    }

    public function activationCallback(): void
    {
        $manager = $this->get();

        foreach ($this->getMigrations() as $migration) {
            $manager->add_migration($migration);
        }

        try {
            $manager->create_tables();
        } catch (\Throwable $e) {
            add_action('admin_notices', function () use ($e) {
                echo '<div class="notice notice-error error is-dismissible"><p>' . $e->getMessage() . '</p></div>';
            });
        }
    }

    function uninstallCallback(): void
    {
        $manager = $this->get();

        foreach ($this->getMigrations() as $migration) {
            $manager->add_migration($migration);
        }

        try {
            $manager->drop_tables();
        } catch (\Throwable $e) {
            // Do nothing
        }
    }
}
