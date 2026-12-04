<?php

namespace GwiTagihan\General;

class CustomFields
{

    protected $plugin_name;
    protected $plugin_version;

    public function __construct($plugin_name, $plugin_version)
    {
        $this->plugin_name = $plugin_name;
        $this->plugin_version = $plugin_version;

        add_action('after_setup_theme', array($this, 'load_cf'));
        add_action('carbon_fields_register_fields', array($this, 'register_fields'));
    }

    public function load_cf()
    {
        add_action('cmb2_admin_init', array($this, 'register_fields'));
    }

    public function register_fields()
    {
        $box = new_cmb2_box(array(
            'id' => GWITAGIHAN_PREFIX . 'tagihan_meta',
            'title' => 'Detail Tagihan',
            'object_types' => array('tagihan'),
        ));

        $box->add_field(array(
            'name' => 'Tahun Ajaran',
            'id' => GWITAGIHAN_PREFIX . 'tahun_ajaran',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'No VA',
            'id' => GWITAGIHAN_PREFIX . 'va',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box->add_field(array(
            'name' => 'Nama Siswa',
            'id' => GWITAGIHAN_PREFIX . 'nama',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'Jenjang',
            'id' => GWITAGIHAN_PREFIX . 'jenjang',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'Kelas',
            'id' => GWITAGIHAN_PREFIX . 'kelas',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'Start Date',
            'id' => GWITAGIHAN_PREFIX . 'start_date',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'End Date',
            'id' => GWITAGIHAN_PREFIX . 'end_date',
            'type' => 'text',
        ));

        $box->add_field(array(
            'name' => 'Email Orang Tua',
            'id' => GWITAGIHAN_PREFIX . 'email_ortu',
            'type' => 'text',
            'attributes' => array(
                'type' => 'email',
            ),
        ));

        $box->add_field(array(
            'name' => 'Kontak Orang Tua',
            'id' => GWITAGIHAN_PREFIX . 'kontak_ortu',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        // ----- box 2 -----
        $box_2 = new_cmb2_box(array(
            'id' => GWITAGIHAN_PREFIX . 'tagihan_meta_2',
            'title' => 'Kewajiban Setahun',
            'object_types' => array('tagihan'),
        ));

        $box_2->add_field(array(
            'name' => 'Tunggakan',
            'id' => GWITAGIHAN_PREFIX . 'tunggakan',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_2->add_field(array(
            'name' => 'Keterangan Tunggakan',
            'id' => GWITAGIHAN_PREFIX . 'ket_tunggakan',
            'type' => 'textarea_small',
        ));

        $box_2->add_field(array(
            'name' => 'Uang Pangkal',
            'id' => GWITAGIHAN_PREFIX . 'up',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_2->add_field(array(
            'name' => 'Uang Kegiatan',
            'id' => GWITAGIHAN_PREFIX . 'uk',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_2->add_field(array(
            'name' => 'Uang Sarpras',
            'id' => GWITAGIHAN_PREFIX . 'ut',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $group_field_id = $box_2->add_field(array(
            'id' => GWITAGIHAN_PREFIX . 'kewajiban_period',
            'type' => 'group',
            'options' => array(
                'group_title' => 'Periode Kewajiban {#}',
                'add_button' => 'Tambah Periode',
                'remove_button' => 'Hapus Periode',
                'closed' => true,
                'sortable' => true,
                'remove_confirm' => 'Yakin ingin menghapus periode ini?',
            ),
        ));

            $box_2->add_group_field($group_field_id, array(
                'name' => 'Periode',
                'id' => 'kewajiban_period_date',
                'type' => 'text',
            ));
            $box_2->add_group_field($group_field_id, array(
                'name' => 'Nominal',
                'id' => 'kewajiban_period_amount',
                'type' => 'text',
                'attributes' => array(
                    'type' => 'number',
                ),
            ));

        $box_2->add_field(array(
            'name' => 'Bulan Piutang',
            'id' => GWITAGIHAN_PREFIX . 'bulan_piutang',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_2->add_field(array(
            'name' => 'Keterangan Bulan',
            'id' => GWITAGIHAN_PREFIX . 'ket_bulan_piutang',
            'type' => 'text',
        ));

        $box_2->add_field(array(
            'name' => 'Total Piutang',
            'id' => GWITAGIHAN_PREFIX . 'update_inv_spp',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_2->add_field(array(
            'name' => 'Total Kewajiban',
            'id' => GWITAGIHAN_PREFIX . 'kewajiban_period_total',
            'description' => 'Otomatis terhitung dari daftar periode kewajiban',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        // ----- box 3 -----
        $box_3 = new_cmb2_box(array(
            'id' => GWITAGIHAN_PREFIX . 'tagihan_meta_3',
            'title' => 'Periode Pembayaran',
            'object_types' => array('tagihan'),
        ));

        $group_field_id_2 = $box_3->add_field(array(
            'id' => GWITAGIHAN_PREFIX . 'pembayaran_period',
            'type' => 'group',
            'options' => array(
                'group_title' => 'Periode Pembayaran {#}',
                'add_button' => 'Tambah Periode',
                'remove_button' => 'Hapus Periode',
                'closed' => true,
                'sortable' => true,
                'remove_confirm' => 'Yakin ingin menghapus periode ini?',
            ),
        ));

            $box_3->add_group_field($group_field_id_2, array(
                'name' => 'Tanggal',
                'id' => 'pembayaran_period_date',
                'type' => 'text',
            ));
            $box_3->add_group_field($group_field_id_2, array(
                'name' => 'Nominal',
                'id' => 'pembayaran_period_amount',
                'type' => 'text',
                'attributes' => array(
                    'type' => 'number',
                ),
            ));

        $box_3->add_field(array(
            'name' => 'Total Pembayaran',
            'id' => GWITAGIHAN_PREFIX . 'pembayaran_period_total',
            'description' => 'Otomatis terhitung dari daftar periode pembayaran',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));

        $box_3->add_field(array(
            'name' => 'Total Sisa Kewajiban',
            'id' => GWITAGIHAN_PREFIX . 'sisa_kewajiban_total',
            'description' => 'Otomatis terhitung dari total kewajiban - total pembayaran',
            'type' => 'text',
            'attributes' => array(
                'type' => 'number',
            ),
        ));
    }
}
