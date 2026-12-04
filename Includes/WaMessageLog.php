<?php

namespace GwiTagihan\Includes;

/**
 * Log Kirim WA: setiap pesan yang dikirim lewat Qiscus dicatat (dengan ID pesan
 * WhatsApp/wamid). Status sent/delivered/read/failed diperbarui dari webhook
 * Qiscus (lihat WaWebhook). Ditampilkan di bawah halaman Kirim WA.
 */
class WaMessageLog
{
    const DB_VERSION = 1;

    const KEEP_DAYS = 180;

    /** Urutan status; status yang lebih tinggi tidak diturunkan lagi (kecuali failed). */
    const RANK = ['error' => 0, 'accepted' => 1, 'sent' => 2, 'delivered' => 3, 'read' => 4, 'failed' => 5];

    /** Kelompok pengiriman yang sedang berjalan (diisi AjaxActions / Kirim Tes). */
    public static $batch = '';

    public static function table(): string
    {
        global $wpdb;

        return $wpdb->prefix . 'gwi_wa_messages';
    }

    public static function install(): void
    {
        if ((int) get_option('gwi_tagihan_wa_db') === self::DB_VERSION) {
            return;
        }
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $t = self::table();
        $charset = $wpdb->get_charset_collate();
        dbDelta("CREATE TABLE $t (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            wamid varchar(191) NOT NULL DEFAULT '',
            batch varchar(40) NOT NULL DEFAULT '',
            va varchar(40) NOT NULL DEFAULT '',
            nama varchar(191) NOT NULL DEFAULT '',
            phone varchar(30) NOT NULL DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'accepted',
            note text NULL,
            sent_at datetime NOT NULL,
            updated_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY wamid (wamid),
            KEY batch (batch),
            KEY sent_at (sent_at)
        ) $charset;");
        update_option('gwi_tagihan_wa_db', self::DB_VERSION, false);
    }

    public static function mask(string $phone): string
    {
        return $phone === '' ? '-' : substr($phone, 0, 5) . '****' . substr($phone, -3);
    }

    /** Dipanggil QiscusWhatsApp::send() setelah setiap permintaan kirim. */
    public static function record(string $phone, string $ref, array $result, array $info = []): void
    {
        global $wpdb;
        self::install();

        $now = current_time('mysql');
        $wpdb->insert(self::table(), [
            'wamid'      => (string) ($result['wamid'] ?? ''),
            'batch'      => (string) ($info['batch'] ?? (self::$batch !== '' ? self::$batch : 'LAIN')),
            'va'         => substr($ref, 0, 40),
            'nama'       => mb_substr((string) ($info['nama'] ?? ''), 0, 190),
            'phone'      => self::mask($phone),
            'status'     => ! empty($result['ok']) ? 'accepted' : 'error',
            'note'       => ! empty($result['ok']) ? '' : (string) ($result['message'] ?? ''),
            'sent_at'    => $now,
            'updated_at' => $now,
        ]);

        // bersihkan log lama sesekali
        if (wp_rand(1, 50) === 1) {
            $wpdb->query($wpdb->prepare('DELETE FROM ' . self::table() . ' WHERE sent_at < %s', gmdate('Y-m-d H:i:s', time() - self::KEEP_DAYS * DAY_IN_SECONDS)));
        }
    }

    /** Dipanggil webhook untuk tiap entri `statuses`. */
    public static function update_status(string $wamid, string $status, string $note = ''): bool
    {
        global $wpdb;
        $status = strtolower($status);
        if ($wamid === '' || ! isset(self::RANK[$status])) {
            return false;
        }
        self::install();

        $row = $wpdb->get_row($wpdb->prepare('SELECT id, status FROM ' . self::table() . ' WHERE wamid = %s ORDER BY id DESC LIMIT 1', $wamid));
        if (! $row) {
            return false;
        }
        $cur = self::RANK[$row->status] ?? 0;
        if ($status !== 'failed' && self::RANK[$status] <= $cur) {
            return true; // status lama yang datang terlambat
        }

        $data = ['status' => $status, 'updated_at' => current_time('mysql')];
        if ($note !== '') {
            $data['note'] = $note;
        }
        $wpdb->update(self::table(), $data, ['id' => (int) $row->id]);

        return true;
    }

    // ------------------------------------------------------------ ringkasan

    private static function counts_sql(): string
    {
        return "COUNT(*) AS total,
            SUM(status <> 'error') AS diterima,
            SUM(status IN ('delivered','read')) AS delivered,
            SUM(status = 'read') AS dibaca,
            SUM(status IN ('failed','error')) AS gagal,
            SUM(status IN ('accepted','sent')) AS menunggu";
    }

    public static function totals(int $days = 30): array
    {
        global $wpdb;
        self::install();
        $row = $wpdb->get_row($wpdb->prepare(
            'SELECT ' . self::counts_sql() . ' FROM ' . self::table() . " WHERE sent_at >= %s AND batch <> 'TES'",
            gmdate('Y-m-d H:i:s', strtotime(current_time('mysql')) - $days * DAY_IN_SECONDS)
        ), ARRAY_A);

        return array_map('intval', $row ?: []);
    }

    public static function batches(int $limit = 20): array
    {
        global $wpdb;
        self::install();

        return $wpdb->get_results(
            'SELECT batch, MIN(sent_at) AS mulai, MAX(sent_at) AS selesai, ' . self::counts_sql() .
            ' FROM ' . self::table() . ' GROUP BY batch ORDER BY mulai DESC LIMIT ' . (int) $limit,
            ARRAY_A
        ) ?: [];
    }

    public static function messages(string $batch, string $status = '', int $limit = 500): array
    {
        global $wpdb;
        self::install();
        $where = $wpdb->prepare('batch = %s', $batch);
        $map = [
            'delivered' => "status IN ('delivered','read')",
            'dibaca'    => "status = 'read'",
            'gagal'     => "status IN ('failed','error')",
            'menunggu'  => "status IN ('accepted','sent')",
        ];
        if (isset($map[$status])) {
            $where .= ' AND ' . $map[$status];
        }

        return $wpdb->get_results('SELECT * FROM ' . self::table() . " WHERE $where ORDER BY id ASC LIMIT " . (int) $limit, ARRAY_A) ?: [];
    }

    // ------------------------------------------------------------ tampilan

    private static function label(string $status): array
    {
        $l = [
            'error'     => ['Ditolak Qiscus', '#b32d2e', '#fcf0f1'],
            'accepted'  => ['Menunggu status', '#50575e', '#f0f0f1'],
            'sent'      => ['Terkirim ke WhatsApp', '#2271b1', '#f0f6fc'],
            'delivered' => ['Sampai di HP', '#00733c', '#edfaef'],
            'read'      => ['Dibaca', '#0a4b78', '#d8ecf9'],
            'failed'    => ['Gagal', '#b32d2e', '#fcf0f1'],
        ];

        return $l[$status] ?? [$status, '#50575e', '#f0f0f1'];
    }

    private static function pct($n, $d): string
    {
        return $d > 0 ? round($n / $d * 100) . '%' : '–';
    }

    public static function render_admin(): string
    {
        if (! current_user_can('edit_others_posts')) {
            return '';
        }
        $base   = admin_url('admin.php?page=gwi-tagihan-kirim-wa');
        $batch  = sanitize_text_field(wp_unslash($_GET['wa_batch'] ?? ''));
        $filter = sanitize_key($_GET['wa_status'] ?? '');
        $hook   = WaWebhook::last_event();
        $settings = admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-whatsapp&tab=kredensial');

        ob_start();
        ?>
        <style>
            .gwi-log *{box-sizing:border-box}.gwi-log{font-size:13px;color:#1d2327}
            .gwi-log h2{font-size:18px;margin:0 0 4px}.gwi-log .muted{color:#50575e}
            .gwi-log .cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:14px 0}
            .gwi-log .card{background:#fff;border:1px solid #c3c4c7;padding:12px 14px}
            .gwi-log .card b{display:block;font-size:22px;font-weight:600;line-height:1.4}
            .gwi-log table{width:100%;border-collapse:collapse;background:#fff;border:1px solid #c3c4c7}
            .gwi-log th{text-align:left;font-weight:400;color:#50575e;padding:8px 10px;border-bottom:1px solid #c3c4c7}
            .gwi-log td{padding:9px 10px;border-bottom:1px solid #f0f0f1;vertical-align:top}
            .gwi-log .num{text-align:right;font-variant-numeric:tabular-nums}
            .gwi-log .bar{display:flex;height:8px;border-radius:4px;overflow:hidden;background:#f0f0f1;min-width:120px}
            .gwi-log .pill{display:inline-block;padding:2px 8px;border-radius:999px;font-size:12px;font-weight:600}
            .gwi-log .filters a{margin-right:10px}
        </style>
        <div class="gwi-log">
            <h2>Log Kirim WA</h2>
            <p class="muted" style="margin:0">
                <?php if ($hook) : ?>
                    Status dari Qiscus diterima lewat webhook · terakhir <?php echo esc_html(mysql2date('j M Y, H:i', $hook)); ?>.
                <?php else : ?>
                    <strong style="color:#b32d2e">Webhook belum menerima status dari Qiscus.</strong>
                    Pesan tetap terkirim, tetapi status sampai/dibaca/gagal baru muncul setelah webhook dipasang:
                    <a href="<?php echo esc_url($settings); ?>">Pengaturan → Kredensial Qiscus → Pasang webhook ke Qiscus</a>.
                <?php endif; ?>
                Pembaca yang mematikan "tanda dibaca" di WhatsApp tetap tercatat "Sampai di HP".
            </p>

            <?php if ($batch === '') :
                $t = self::totals(30);
                $rows = self::batches(20); ?>
                <div class="cards">
                    <div class="card"><span class="muted">Dikirim (30 hari)</span><b><?php echo (int) ($t['total'] ?? 0); ?></b></div>
                    <div class="card"><span class="muted">Sampai di HP</span><b style="color:#00733c"><?php echo (int) ($t['delivered'] ?? 0); ?></b><span class="muted"><?php echo esc_html(self::pct($t['delivered'] ?? 0, $t['diterima'] ?? 0)); ?> dari yang diterima Qiscus</span></div>
                    <div class="card"><span class="muted">Dibaca</span><b style="color:#0a4b78"><?php echo (int) ($t['dibaca'] ?? 0); ?></b><span class="muted"><?php echo esc_html(self::pct($t['dibaca'] ?? 0, $t['delivered'] ?? 0)); ?> dari yang sampai</span></div>
                    <div class="card"><span class="muted">Gagal</span><b style="color:#b32d2e"><?php echo (int) ($t['gagal'] ?? 0); ?></b></div>
                    <div class="card"><span class="muted">Menunggu status</span><b><?php echo (int) ($t['menunggu'] ?? 0); ?></b></div>
                </div>

                <table>
                    <thead><tr><th>Pengiriman</th><th class="num">Pesan</th><th class="num">Sampai di HP</th><th class="num">Dibaca</th><th class="num">Gagal</th><th class="num">Menunggu</th><th>Proporsi</th><th></th></tr></thead>
                    <tbody>
                    <?php if (! $rows) : ?>
                        <tr><td colspan="8" class="muted">Belum ada pesan yang dikirim sejak fitur log ini dipasang.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $r) :
                        $tot = max(1, (int) $r['total']); ?>
                        <tr>
                            <td><strong><?php echo esc_html(mysql2date('j M Y, H:i', $r['mulai'])); ?></strong><?php echo $r['batch'] === 'TES' ? ' <span class="muted">(Kirim Tes)</span>' : ''; ?></td>
                            <td class="num"><?php echo (int) $r['total']; ?></td>
                            <td class="num" style="color:#00733c"><?php echo (int) $r['delivered']; ?></td>
                            <td class="num" style="color:#0a4b78"><?php echo (int) $r['dibaca']; ?></td>
                            <td class="num" style="color:#b32d2e"><?php echo (int) $r['gagal']; ?></td>
                            <td class="num"><?php echo (int) $r['menunggu']; ?></td>
                            <td><div class="bar" title="dibaca / sampai / menunggu / gagal">
                                <span style="width:<?php echo esc_attr($r['dibaca'] / $tot * 100); ?>%;background:#0a4b78"></span>
                                <span style="width:<?php echo esc_attr(($r['delivered'] - $r['dibaca']) / $tot * 100); ?>%;background:#68de7c"></span>
                                <span style="width:<?php echo esc_attr($r['menunggu'] / $tot * 100); ?>%;background:#c3c4c7"></span>
                                <span style="width:<?php echo esc_attr($r['gagal'] / $tot * 100); ?>%;background:#b32d2e"></span>
                            </div></td>
                            <td><a href="<?php echo esc_url(add_query_arg('wa_batch', $r['batch'], $base)); ?>#gwi-log">Detail</a></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else :
                $list = self::messages($batch, $filter);
                $link = function ($key, $label) use ($base, $batch, $filter) {
                    $u = add_query_arg(array_filter(['wa_batch' => $batch, 'wa_status' => $key]), $base) . '#gwi-log';

                    return '<a href="' . esc_url($u) . '"' . ($filter === $key ? ' style="font-weight:700;color:#1d2327"' : '') . '>' . esc_html($label) . '</a>';
                }; ?>
                <p style="margin:12px 0 8px"><a href="<?php echo esc_url($base); ?>#gwi-log">← Semua pengiriman</a></p>
                <p class="filters"><?php echo $link('', 'Semua') . $link('delivered', 'Sampai di HP') . $link('dibaca', 'Dibaca') . $link('menunggu', 'Menunggu') . $link('gagal', 'Gagal'); // phpcs:ignore ?></p>
                <table>
                    <thead><tr><th>Siswa</th><th>No VA</th><th>Nomor</th><th>Status</th><th>Diperbarui</th><th>Keterangan</th></tr></thead>
                    <tbody>
                    <?php if (! $list) : ?><tr><td colspan="6" class="muted">Tidak ada pesan.</td></tr><?php endif; ?>
                    <?php foreach ($list as $m) :
                        [$lbl, $fg, $bg] = self::label($m['status']); ?>
                        <tr>
                            <td><strong><?php echo esc_html($m['nama'] ?: '-'); ?></strong></td>
                            <td style="font-variant-numeric:tabular-nums"><?php echo esc_html($m['va']); ?></td>
                            <td><?php echo esc_html($m['phone']); ?></td>
                            <td><span class="pill" style="color:<?php echo esc_attr($fg); ?>;background:<?php echo esc_attr($bg); ?>"><?php echo esc_html($lbl); ?></span></td>
                            <td class="muted"><?php echo esc_html(mysql2date('j M, H:i', $m['updated_at'])); ?></td>
                            <td><?php echo esc_html((string) $m['note']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
        <?php

        return (string) ob_get_clean();
    }
}
