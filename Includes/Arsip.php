<?php

namespace GwiTagihan\Includes;

/**
 * Arsip siswa yang sudah lulus/pindah.
 *
 * - Status post `gwi_arsip`: data & sisa tagihan tetap tersimpan, halaman KSE
 *   /tagihan/{va}/ tetap bisa dibuka, tetapi tidak ikut daftar utama, Statistik
 *   dan Dashboard.
 * - Setiap Import KSE memberi tanda (meta import_id) pada siswa yang ada di file.
 *   Siswa tanpa tanda impor terakhir = "tidak ada di impor terakhir".
 * - Siswa yang muncul lagi di file impor otomatis aktif kembali.
 */
class Arsip
{
    const STATUS = 'gwi_arsip';

    const LAST_IMPORT_ID = 'gwi_tagihan_last_import_id';

    const CAP = 'edit_others_posts';

    public function __construct()
    {
        add_action('init', [$this, 'register_status']);
        add_filter('bulk_actions-edit-tagihan', [$this, 'bulk_actions']);
        add_filter('handle_bulk_actions-edit-tagihan', [$this, 'handle_bulk'], 10, 3);
        add_action('admin_post_gwi_tagihan_arsip', [$this, 'handle_single']);
        add_action('admin_post_gwi_tagihan_arsip_missing', [$this, 'handle_missing']);
        add_action('admin_notices', [$this, 'notices']);
    }

    public function register_status()
    {
        register_post_status(self::STATUS, [
            'label'                     => 'Arsip',
            'public'                    => true,   // halaman KSE tetap bisa dibuka
            'exclude_from_search'       => true,
            'show_in_admin_all_list'    => false,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop('Arsip <span class="count">(%s)</span>', 'Arsip <span class="count">(%s)</span>'),
        ]);
    }

    // ------------------------------------------------------------ data

    public static function last_import_id(): string
    {
        return (string) get_option(self::LAST_IMPORT_ID, '');
    }

    /** ID siswa aktif yang tidak ada di file Import KSE terakhir. */
    public static function missing_ids(): array
    {
        $last = self::last_import_id();
        if ($last === '') {
            return [];
        }
        global $wpdb;

        return array_map('intval', $wpdb->get_col($wpdb->prepare(
            "SELECT p.ID FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = %s
             WHERE p.post_type = 'tagihan' AND p.post_status = 'publish'
               AND (m.meta_value IS NULL OR m.meta_value <> %s)",
            GWITAGIHAN_PREFIX . 'import_id',
            $last
        )));
    }

    public static function count_archived(): int
    {
        $c = wp_count_posts('tagihan');

        return (int) ($c->{self::STATUS} ?? 0);
    }

    public static function set_status(array $ids, string $status): int
    {
        $n = 0;
        foreach (array_map('intval', $ids) as $id) {
            if ($id && get_post_type($id) === 'tagihan' && get_post_status($id) !== $status) {
                wp_update_post(['ID' => $id, 'post_status' => $status]);
                $n++;
            }
        }
        if ($n) {
            TagihanStats::flush();
        }

        return $n;
    }

    // ------------------------------------------------------------ admin

    public function bulk_actions($actions)
    {
        $actions['gwi_arsipkan'] = 'Arsipkan (lulus/pindah)';
        $actions['gwi_kembalikan'] = 'Kembalikan dari arsip';

        return $actions;
    }

    public function handle_bulk($redirect, $action, $ids)
    {
        if (! current_user_can(self::CAP)) {
            return $redirect;
        }
        if ($action === 'gwi_arsipkan') {
            return add_query_arg('gwi_arsip_done', self::set_status($ids, self::STATUS), $redirect);
        }
        if ($action === 'gwi_kembalikan') {
            return add_query_arg('gwi_kembali_done', self::set_status($ids, 'publish'), $redirect);
        }

        return $redirect;
    }

    public static function action_url(int $id, string $to): string
    {
        return wp_nonce_url(add_query_arg([
            'action' => 'gwi_tagihan_arsip',
            'id'     => $id,
            'to'     => $to,
        ], admin_url('admin-post.php')), 'gwi_tagihan_arsip_' . $id);
    }

    public function handle_single()
    {
        $id = (int) ($_GET['id'] ?? 0);
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_arsip_' . $id);
        $to = ($_GET['to'] ?? '') === 'publish' ? 'publish' : self::STATUS;
        $n = self::set_status([$id], $to);

        wp_safe_redirect(add_query_arg($to === 'publish' ? 'gwi_kembali_done' : 'gwi_arsip_done', $n, wp_get_referer() ?: admin_url('edit.php?post_type=tagihan')));
        exit;
    }

    public function handle_missing()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_arsip_missing');
        $n = self::set_status(self::missing_ids(), self::STATUS);

        wp_safe_redirect(add_query_arg('gwi_arsip_done', $n, admin_url('edit.php?post_type=tagihan')));
        exit;
    }

    public function notices()
    {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if (! $screen || $screen->id !== 'edit-tagihan') {
            return;
        }
        if (isset($_GET['gwi_arsip_done'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . (int) $_GET['gwi_arsip_done'] . ' siswa diarsipkan. Data dan halaman KSE-nya tetap tersimpan; lihat di tampilan <a href="' . esc_url(admin_url('edit.php?post_type=tagihan&post_status=' . self::STATUS)) . '">Arsip</a>.</p></div>';
        }
        if (isset($_GET['gwi_kembali_done'])) {
            echo '<div class="notice notice-success is-dismissible"><p>' . (int) $_GET['gwi_kembali_done'] . ' siswa dikembalikan dari arsip.</p></div>';
        }
    }

    /** Kotak di halaman Import KSE dan tampilan "Tidak ada di impor terakhir". */
    public static function missing_box(bool $with_list_link = true): string
    {
        if (! current_user_can(self::CAP)) {
            return '';
        }
        $ids = self::missing_ids();
        if (! $ids) {
            return '';
        }
        $n = count($ids);
        $last = (string) get_option('gwi_tagihan_last_import', '');
        $list = admin_url('edit.php?post_type=tagihan&status_bayar=missing');

        ob_start();
        ?>
        <div style="background:#fff8e5;border:1px solid #dba617;border-left-width:4px;padding:12px 16px;margin:12px 0;font-size:13px;color:#1d2327">
            <strong><?php echo (int) $n; ?> siswa tidak ada di file Import KSE terakhir</strong><?php echo $last ? ' (' . esc_html(mysql2date('j M Y, H:i', $last)) . ')' : ''; ?>.
            Biasanya siswa yang sudah lulus atau pindah. Periksa daftarnya dulu, lalu arsipkan: data dan sisa tagihannya tetap tersimpan dan halaman KSE-nya tetap bisa dibuka, tetapi tidak ikut daftar utama, Statistik dan Dashboard.
            <div style="margin-top:10px;display:flex;gap:8px;flex-wrap:wrap;align-items:center">
                <?php if ($with_list_link) : ?>
                    <a class="button" href="<?php echo esc_url($list); ?>">Periksa daftar <?php echo (int) $n; ?> siswa</a>
                <?php endif; ?>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:0" onsubmit="return window.confirm('Arsipkan <?php echo (int) $n; ?> siswa yang tidak ada di impor terakhir?');">
                    <input type="hidden" name="action" value="gwi_tagihan_arsip_missing">
                    <?php wp_nonce_field('gwi_tagihan_arsip_missing'); ?>
                    <button type="submit" class="button button-primary">Arsipkan <?php echo (int) $n; ?> siswa</button>
                </form>
                <span style="color:#50575e">Siswa yang muncul lagi di impor berikutnya otomatis aktif kembali.</span>
            </div>
        </div>
        <?php

        return (string) ob_get_clean();
    }
}
