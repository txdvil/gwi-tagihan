<?php

namespace GwiTagihan\Migration;

use PinkCrab\Table_Builder\Schema;
use PinkCrab\DB_Migration\Database_Migration;

class TagihanVa extends Database_Migration
{
    protected $table_name = 'tagihan_va';

    public function __construct()
    {
        global $wpdb;

        $this->table_name = $wpdb->prefix . $this->table_name;

        parent::__construct();
    }

    public function schema(Schema $schemaConfig): void
    {
        global $wpdb;

        $schemaConfig->column('ID')
            ->unsigned_big(20);

        $schemaConfig->column('va')
            ->unsigned_big(20);

        $schemaConfig->index('ID')
            ->primary();

        $schemaConfig->index('va');

        $schemaConfig->foreign_key('ID')
            ->reference_table($wpdb->prefix . 'posts')
            ->reference_column('ID')
            ->on_update('cascade')
            ->on_delete('cascade');
    }
}
