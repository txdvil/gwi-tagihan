<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\TagihanStats as S;

/**
 * Menu Tagihan → All Tagihan:
 * kolom Sisa yang harus dibayar & Pembayaran terakhir, filter unit/kelas/status,
 * ringkasan angka, ekspor CSV. Menu "Add New" dihapus (data masuk lewat Import KSE).
 */
class TagihanList
{
    const CAP = 'edit_others_posts';

    public function __construct()
    {
        add_filter('manage_tagihan_posts_columns', [$this, 'columns'], 20);
        add_action('manage_tagihan_posts_custom_column', [$this, 'column'], 10, 2);
        add_filter('manage_edit-tagihan_sortable_columns', [$this, 'sortable']);
        add_action('pre_get_posts', [$this, 'query']);
        add_filter('views_edit-tagihan', [$this, 'views']);
        add_action('restrict_manage_posts', [$this, 'filters'], 10, 2);
        add_filter('post_row_actions', [$this, 'row_actions'], 10, 2);
        add_filter('page_row_actions', [$this, 'row_actions'], 10, 2);
        add_action('all_admin_notices', [$this, 'summary']);
        add_filter('the_title', [$this, 'title'], 10, 2);
        add_action('admin_post_gwi_tagihan_export', [$this, 'export']);

        // Add New tidak dipakai
        add_action('admin_menu', function () {
            remove_submenu_page('edit.php?post_type=tagihan', 'post-new.php?post_type=tagihan');
        }, 99);
        add_action('load-post-new.php', function () {
            if (($_GET['post_type'] ?? '') === 'tagihan') {
                wp_safe_redirect(admin_url('edit.php?post_type=tagihan'));
                exit;
            }
        });
        add_action('admin_head-edit.php', [$this, 'styles']);
        add_action('admin_head-post.php', [$this, 'styles']);

        add_action('admin_init', function () {
            if (current_user_can(self::CAP)) {
                S::backfill();
            }
        });
    }

    private function is_list(): bool
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;

        return $screen && $screen->id === 'edit-tagihan';
    }

    public function styles()
    {
        $screen = get_current_screen();
        if (! $screen || $screen->post_type !== 'tagihan') {
            return;
        }
        echo '<style>
            .post-type-tagihan .page-title-action{display:none}
            .gwi-kpis{display:flex;flex-wrap:wrap;gap:12px;margin:12px 0 4px}
            .gwi-kpi{flex:1 1 180px;background:#fff;border:1px solid #c3c4c7;padding:12px 16px}
            .gwi-kpi span{display:block;color:#50575e}.gwi-kpi strong{display:block;font-size:22px;font-weight:600;line-height:1.4}
            .gwi-kpi strong.is-red{color:#b32d2e}.gwi-kpi strong.is-green{color:#00733c}
            .wp-list-table .column-gwi_va{width:150px}.wp-list-table .column-gwi_unit{width:130px}
            .wp-list-table .column-gwi_sisa{width:170px;text-align:right}
            .wp-list-table .column-gwi_last{width:190px}.wp-list-table .column-gwi_updated{width:110px}
            .gwi-sisa{font-weight:600;font-size:14px;font-variant-numeric:tabular-nums}
            .gwi-red{color:#b32d2e}.gwi-green{color:#00733c}.gwi-muted{color:#50575e;font-size:12px}
            .wp-list-table tr.gwi-high{background:#fcf0f1}
        </style>';
    }

    // ---------------------------------------------------------------- kolom

    public function columns($cols)
    {
        $cb = $cols['cb'] ?? '<input type="checkbox">';

        return [
            'cb'          => $cb,
            'title'       => 'Nama siswa',
            'gwi_va'      => 'No VA',
            'gwi_unit'    => 'Unit · Kelas',
            'gwi_sisa'    => 'Sisa yang harus dibayar',
            'gwi_last'    => 'Pembayaran terakhir',
            'gwi_updated' => 'Diperbarui',
        ];
    }

    public function sortable($cols)
    {
        $cols['gwi_sisa'] = ['gwi_sisa', true];
        $cols['gwi_last'] = ['gwi_last', true];
        $cols['gwi_updated'] = ['modified', true];

        return $cols;
    }

    public function title($title, $id = 0)
    {
        if ($id && is_admin() && $this->is_list() && get_post_type($id) === 'tagihan') {
            $nama = (string) S::meta($id, 'nama');

            return $nama !== '' ? $nama : $title;
        }

        return $title;
    }

    public function column($col, $id)
    {
        switch ($col) {
            case 'gwi_va':
                $va = preg_replace('/\D+/', '', (string) S::meta($id, 'va'));
                echo '<span style="font-variant-numeric:tabular-nums">' . esc_html(trim(chunk_split($va, 4, ' '))) . '</span>';
                break;

            case 'gwi_unit':
                echo esc_html(S::unit(S::meta($id, 'jenjang')) . ' · ' . S::meta($id, 'kelas'));
                break;

            case 'gwi_sisa':
                $sisa = (float) S::meta($id, 'sisa_kewajiban_total');
                if ($sisa > 0) {
                    $cls = $sisa >= 10000000 ? 'gwi-sisa gwi-red' : 'gwi-sisa';
                    echo '<span class="' . $cls . '" data-high="' . ($sisa >= 10000000 ? 1 : 0) . '">' . esc_html(S::rp($sisa)) . '</span>';
                } else {
                    echo '<span class="gwi-sisa gwi-green">Lunas</span>';
                }
                break;

            case 'gwi_last':
                $d = (string) S::meta($id, 'last_bayar_tgl');
                if ($d === '') {
                    echo '<span class="gwi-red">Belum pernah bayar</span>';
                    break;
                }
                $days = S::days_ago($d);
                echo '<span style="font-variant-numeric:tabular-nums">' . esc_html(S::rp(S::meta($id, 'last_bayar_jml'))) . '</span>';
                echo '<div class="gwi-muted' . ($days > 60 ? ' gwi-red' : '') . '">' . esc_html(S::format_date($d) . ' · ' . ($days === 0 ? 'hari ini' : $days . ' hari lalu')) . '</div>';
                break;

            case 'gwi_updated':
                echo esc_html(get_the_modified_date('d/m/Y', $id));
                break;
        }
    }

    public function row_actions($actions, $post)
    {
        if ($post->post_type !== 'tagihan') {
            return $actions;
        }
        unset($actions['inline hide-if-no-js']);
        if ($post->post_status === \GwiTagihan\Includes\Arsip::STATUS) {
            $actions['gwi_kembali'] = '<a href="' . esc_url(\GwiTagihan\Includes\Arsip::action_url($post->ID, 'publish')) . '">Kembalikan dari arsip</a>';
        } elseif ($post->post_status === 'publish') {
            $actions['gwi_arsip'] = '<a href="' . esc_url(\GwiTagihan\Includes\Arsip::action_url($post->ID, \GwiTagihan\Includes\Arsip::STATUS)) . '">Arsipkan</a>';
        }
        if (isset($actions['view'])) {
            $actions['view'] = '<a href="' . esc_url(get_permalink($post)) . '" target="_blank" rel="noopener">Lihat KSE</a>';
        }

        return $actions;
    }

    // ------------------------------------------------------- query & filter

    private static function current_filters(): array
    {
        return [
            'status' => sanitize_key($_GET['status_bayar'] ?? ''),
            'unit'   => sanitize_text_field(wp_unslash($_GET['gwi_unit'] ?? '')),
            'kelas'  => sanitize_text_field(wp_unslash($_GET['gwi_kelas'] ?? '')),
        ];
    }

    private static function meta_query(array $f): array
    {
        $mq = [];
        if ($f['status'] === 'lunas') {
            $mq[] = ['key' => GWITAGIHAN_PREFIX . 'sisa_kewajiban_total', 'value' => 0, 'compare' => '<=', 'type' => 'NUMERIC'];
        } elseif ($f['status'] === 'belum') {
            $mq[] = ['key' => GWITAGIHAN_PREFIX . 'sisa_kewajiban_total', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC'];
        }
        if ($f['status'] === 'missing') {
            $mq[] = [
                'relation' => 'OR',
                ['key' => GWITAGIHAN_PREFIX . 'import_id', 'compare' => 'NOT EXISTS'],
                ['key' => GWITAGIHAN_PREFIX . 'import_id', 'value' => \GwiTagihan\Includes\Arsip::last_import_id(), 'compare' => '!='],
            ];
        }
        if ($f['unit'] !== '') {
            $mq[] = ['key' => GWITAGIHAN_PREFIX . 'jenjang', 'value' => $f['unit']];
        }
        if ($f['kelas'] !== '') {
            $mq[] = ['key' => GWITAGIHAN_PREFIX . 'kelas', 'value' => $f['kelas']];
        }

        return $mq;
    }

    public function query($q)
    {
        if (! is_admin() || ! $q->is_main_query() || $q->get('post_type') !== 'tagihan') {
            return;
        }

        $mq = self::meta_query(self::current_filters());
        if ($mq) {
            $q->set('meta_query', $mq);
        }

        $orderby = $q->get('orderby');
        if ($orderby === '' || $orderby === 'menu_order title' || $orderby === 'gwi_sisa') {
            $q->set('meta_key', GWITAGIHAN_PREFIX . 'sisa_kewajiban_total');
            $q->set('orderby', 'meta_value_num');
            if ($orderby !== 'gwi_sisa') {
                $q->set('order', 'DESC');
            }
        } elseif ($orderby === 'gwi_last') {
            $q->set('meta_key', GWITAGIHAN_PREFIX . 'last_bayar_tgl');
            $q->set('orderby', 'meta_value');
        }
    }

    public function views($views)
    {
        $t = S::get()['totals'];
        $base = admin_url('edit.php?post_type=tagihan');
        $isArsip = ($_GET['post_status'] ?? '') === \GwiTagihan\Includes\Arsip::STATUS;
        $cur = $isArsip ? 'arsip' : self::current_filters()['status'];
        $link = function ($status, $label, $n) use ($base, $cur) {
            $url = $status ? add_query_arg('status_bayar', $status, $base) : $base;
            $on = $cur === $status;

            return '<a href="' . esc_url($url) . '"' . ($on ? ' class="current" aria-current="page"' : '') . '>' . esc_html($label) . ' <span class="count">(' . (int) $n . ')</span></a>';
        };

        $out = [
            'all'   => $link('', 'Semua', $t['siswa']),
            'lunas' => $link('lunas', 'Lunas', $t['lunas']),
            'belum' => $link('belum', 'Belum lunas', $t['belum']),
        ];
        $missing = count(\GwiTagihan\Includes\Arsip::missing_ids());
        if ($missing) {
            $out['missing'] = $link('missing', 'Tidak ada di impor terakhir', $missing);
        }
        $arsip = \GwiTagihan\Includes\Arsip::count_archived();
        $out['arsip'] = '<a href="' . esc_url(add_query_arg('post_status', \GwiTagihan\Includes\Arsip::STATUS, $base)) . '"' . ($isArsip ? ' class="current" aria-current="page"' : '') . '>Arsip (lulus/pindah) <span class="count">(' . (int) $arsip . ')</span></a>';
        if (isset($views['trash'])) {
            $out['trash'] = $views['trash'];
        }

        return $out;
    }

    private static function distinct(string $key): array
    {
        global $wpdb;

        return array_filter($wpdb->get_col($wpdb->prepare(
            "SELECT DISTINCT pm.meta_value FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
             WHERE pm.meta_key = %s AND p.post_type = 'tagihan' AND p.post_status = 'publish' ORDER BY pm.meta_value",
            GWITAGIHAN_PREFIX . $key
        )), 'strlen');
    }

    public function filters($post_type, $which = 'top')
    {
        if ($post_type !== 'tagihan' || $which !== 'top') {
            return;
        }
        $f = self::current_filters();

        $units = S::sort_units(self::distinct('jenjang'));
        echo '<label class="screen-reader-text" for="gwi_unit">Unit</label><select name="gwi_unit" id="gwi_unit"><option value="">Semua unit</option>';
        foreach ($units as $u) {
            echo '<option value="' . esc_attr($u) . '"' . selected($f['unit'], $u, false) . '>' . esc_html($u) . '</option>';
        }
        echo '</select>';

        echo '<label class="screen-reader-text" for="gwi_kelas">Kelas</label><select name="gwi_kelas" id="gwi_kelas"><option value="">Semua kelas</option>';
        foreach (self::distinct('kelas') as $k) {
            echo '<option value="' . esc_attr($k) . '"' . selected($f['kelas'], $k, false) . '>' . esc_html($k) . '</option>';
        }
        echo '</select>';

        if ($f['status']) {
            echo '<input type="hidden" name="status_bayar" value="' . esc_attr($f['status']) . '">';
        }

        $export = wp_nonce_url(add_query_arg([
            'action'       => 'gwi_tagihan_export',
            'status_bayar' => $f['status'],
            'gwi_unit'     => $f['unit'],
            'gwi_kelas'    => $f['kelas'],
        ], admin_url('admin-post.php')), 'gwi_tagihan_export');
        add_action('admin_footer', function () use ($export) {
            // tombol Ekspor CSV di samping tombol Filter
            echo '<script>(function(){var b=document.getElementById("post-query-submit");if(!b)return;var a=document.createElement("a");a.className="button";a.style.marginLeft="4px";a.href=' . wp_json_encode($export) . ';a.textContent="Ekspor CSV";b.parentNode.insertBefore(a,b.nextSibling);})();</script>';
        });
    }

    public function summary()
    {
        if (! $this->is_list() || ! current_user_can(self::CAP)) {
            return;
        }
        $st = S::get();
        $t  = $st['totals'];
        $last = $st['last_import'] ? mysql2date('j M Y, H:i', $st['last_import']) : '';
        ?>
        <div class="wrap" style="margin-bottom:0">
            <p style="margin:12px 0 0">
                <a class="button button-primary" href="<?php echo esc_url(admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-import')); ?>">Import KSE</a>
                <a class="button" href="<?php echo esc_url(admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-statistik')); ?>">Lihat Statistik</a>
                <?php if ($last) : ?><span class="gwi-muted" style="margin-left:8px">Data terakhir diimpor <?php echo esc_html($last); ?></span><?php endif; ?>
            </p>
            <?php if (self::current_filters()['status'] === 'missing') { echo \GwiTagihan\Includes\Arsip::missing_box(false); } // phpcs:ignore ?>
            <?php if (($_GET['post_status'] ?? '') === \GwiTagihan\Includes\Arsip::STATUS) : ?>
                <p class="gwi-muted" style="margin:10px 0 0">Siswa di arsip tidak ikut dihitung di ringkasan, Statistik dan Dashboard. Halaman KSE mereka tetap bisa dibuka.</p>
            <?php endif; ?>
            <div class="gwi-kpis">
                <div class="gwi-kpi"><span>Siswa</span><strong><?php echo (int) $t['siswa']; ?></strong></div>
                <div class="gwi-kpi"><span>Belum lunas</span><strong class="is-red"><?php echo (int) $t['belum']; ?></strong></div>
                <div class="gwi-kpi"><span>Total sisa yang harus dibayar</span><strong><?php echo esc_html(S::rp($t['sisa'])); ?></strong></div>
                <div class="gwi-kpi"><span>Terbayar dari total kewajiban</span><strong class="is-green"><?php echo (int) $t['pct']; ?>%</strong></div>
            </div>
        </div>
        <script>
        document.addEventListener('DOMContentLoaded', function () {
            document.querySelectorAll('.wp-list-table [data-high="1"]').forEach(function (el) {
                var tr = el.closest('tr'); if (tr) tr.classList.add('gwi-high');
            });
        });
        </script>
        <?php
    }

    // ---------------------------------------------------------------- CSV

    public function export()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_export');

        $ids = get_posts([
            'post_type'   => 'tagihan',
            'post_status' => 'publish',
            'numberposts' => -1,
            'fields'      => 'ids',
            'meta_query'  => self::meta_query(self::current_filters()),
            'meta_key'    => GWITAGIHAN_PREFIX . 'sisa_kewajiban_total',
            'orderby'     => 'meta_value_num',
            'order'       => 'DESC',
        ]);
        update_meta_cache('post', $ids);

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=tagihan-' . current_time('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Nama siswa', 'No VA', 'Unit', 'Kelas', 'Total kewajiban', 'Sudah dibayar', 'Sisa yang harus dibayar', 'Pembayaran terakhir', 'Jumlah pembayaran terakhir']);
        foreach ($ids as $id) {
            $cell = function ($v) {
                $v = (string) $v;
                // cegah formula injection di Excel
                return preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
            };
            fputcsv($out, [
                $cell(S::meta($id, 'nama')),
                $cell(S::meta($id, 'va')),
                $cell(S::unit(S::meta($id, 'jenjang'))),
                $cell(S::meta($id, 'kelas')),
                (float) S::meta($id, 'kewajiban_period_total'),
                (float) S::meta($id, 'pembayaran_period_total'),
                max(0, (float) S::meta($id, 'sisa_kewajiban_total')),
                S::meta($id, 'last_bayar_tgl'),
                (float) S::meta($id, 'last_bayar_jml'),
            ]);
        }
        fclose($out);
        exit;
    }
}
