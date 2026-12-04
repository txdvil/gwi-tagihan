<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\TagihanStats as S;

/**
 * Menu Tagihan → Statistik, dan widget ringkasan di Dashboard.
 */
class StatistikPage
{
    const CAP = 'edit_others_posts';

    const SLUG = 'gwi-tagihan-statistik';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'menu'], 11);
        add_action('wp_dashboard_setup', [$this, 'dashboard']);
        add_action('admin_post_gwi_tagihan_stats_csv', [$this, 'csv']);
    }

    public function menu()
    {
        add_submenu_page('edit.php?post_type=tagihan', 'Statistik Tagihan', 'Statistik', self::CAP, self::SLUG, [$this, 'render'], 1);
    }

    public static function url(): string
    {
        return admin_url('edit.php?post_type=tagihan&page=' . self::SLUG);
    }

    private static function styles()
    {
        ?>
        <style>
            .gwi-st{max-width:1400px}.gwi-st *{box-sizing:border-box}
            .gwi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:16px 0}
            .gwi-card{background:#fff;border:1px solid #c3c4c7;padding:14px 16px}
            .gwi-card .l{color:#50575e}.gwi-card .v{font-size:24px;font-weight:600;line-height:1.35;margin-top:4px}
            .gwi-card .s{color:#50575e;font-size:12px}
            .gwi-row{display:flex;flex-wrap:wrap;gap:16px;margin-bottom:16px}
            .gwi-box{flex:1 1 420px;min-width:0;background:#fff;border:1px solid #c3c4c7;padding:16px 18px}
            .gwi-box h2{margin:0 0 4px;font-size:15px}.gwi-box .sub{color:#50575e;margin-bottom:14px}
            .gwi-bar{display:grid;grid-template-columns:52px minmax(0,1fr) 170px;gap:10px;align-items:center;margin-bottom:12px}
            .gwi-track{height:22px;background:#f0f0f1;border-radius:3px}.gwi-fill{height:22px;border-radius:3px}
            .gwi-num{font-variant-numeric:tabular-nums}
            .gwi-red{color:#b32d2e}.gwi-green{color:#00733c}.gwi-muted{color:#50575e}
            .gwi-cols{display:flex;align-items:flex-end;gap:10px;height:200px;border-bottom:1px solid #c3c4c7;padding:0 4px}
            .gwi-col{flex:1 1 0;display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:4px;height:200px}
            .gwi-col i{display:block;width:100%;max-width:56px;background:#2271b1;border-radius:3px 3px 0 0}
            .gwi-col span{font-size:11px}
            .gwi-collab{display:flex;gap:10px;padding:6px 4px 0}.gwi-collab div{flex:1 1 0;text-align:center;color:#50575e;font-size:12px}
            .gwi-stack{display:flex;height:28px;border-radius:3px;overflow:hidden}
            .gwi-leg{display:flex;align-items:center;gap:10px;margin-top:8px}.gwi-leg b{flex:0 0 12px;height:12px;border-radius:2px}
            .gwi-tabs{display:flex;border:1px solid #2271b1;border-radius:3px;overflow:hidden}
            .gwi-tabs button{height:32px;min-width:64px;border:0;padding:0 14px;font-weight:600;background:#fff;color:#2271b1;cursor:pointer}
            .gwi-tabs button[aria-selected=true]{background:#2271b1;color:#fff}
            .gwi-table{width:100%;border-collapse:collapse;min-width:720px}
            .gwi-table th{text-align:left;font-weight:400;color:#50575e;padding:8px;border-bottom:1px solid #c3c4c7}
            .gwi-table td{padding:9px 8px;border-bottom:1px solid #f0f0f1}
            .gwi-delta-up{color:#b32d2e}.gwi-delta-down{color:#00733c}
        </style>
        <?php
    }

    private static function delta($now, $before, bool $money = true, bool $upIsBad = true): string
    {
        $d = $now - $before;
        if (abs($d) < 0.5) {
            return '<span class="gwi-muted">tetap</span>';
        }
        $bad = $upIsBad ? $d > 0 : $d < 0;
        $txt = ($d > 0 ? '▲ ' : '▼ ') . ($money ? S::rp_short(abs($d)) : number_format(abs($d), 0, ',', '.'));

        return '<span class="' . ($bad ? 'gwi-delta-up' : 'gwi-delta-down') . '">' . esc_html($txt) . '</span>';
    }

    public function render()
    {
        if (! current_user_can(self::CAP)) {
            return;
        }
        $st = S::get();
        $t = $st['totals'];
        $units = $st['units'];
        $maxSisa = max(1, max(array_column($units, 'sisa') ?: [1]));
        $last = $st['last_import'] ? mysql2date('j M Y, H:i', $st['last_import']) : '';
        $hist = S::history();

        self::styles();
        ?>
        <div class="wrap gwi-st">
            <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap">
                <div>
                    <h1 style="margin-bottom:0">Statistik Tagihan</h1>
                    <div class="gwi-muted"><?php echo (int) $t['siswa']; ?> siswa<?php echo $last ? ' · data impor terakhir ' . esc_html($last) : ''; ?></div>
                </div>
                <a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=gwi_tagihan_stats_csv'), 'gwi_tagihan_stats_csv')); ?>">Unduh ringkasan (CSV)</a>
            </div>

            <?php if (! $t['siswa']) : ?>
                <div class="notice notice-info"><p>Belum ada data tagihan. Unggah file di <a href="<?php echo esc_url(admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-import')); ?>">Import KSE</a>.</p></div>
            </div><?php return; endif; ?>

            <div class="gwi-grid">
                <div class="gwi-card"><div class="l">Total kewajiban</div><div class="v"><?php echo esc_html(S::rp_short($t['kewajiban'])); ?></div><div class="s"><?php echo (int) $t['siswa']; ?> siswa</div></div>
                <div class="gwi-card"><div class="l">Sudah terbayar</div><div class="v gwi-green"><?php echo esc_html(S::rp_short($t['bayar'])); ?></div><div class="s"><?php echo (int) $t['pct']; ?>% dari kewajiban</div></div>
                <div class="gwi-card"><div class="l">Sisa yang harus dibayar</div><div class="v gwi-red"><?php echo esc_html(S::rp_short($t['sisa'])); ?></div><div class="s">rata-rata <?php echo esc_html(S::rp_short($t['avg_sisa'])); ?> per siswa belum lunas</div></div>
                <div class="gwi-card"><div class="l">Siswa lunas</div><div class="v"><?php echo (int) $t['lunas']; ?> <span style="font-size:14px;font-weight:400" class="gwi-muted">/ <?php echo (int) $t['siswa']; ?></span></div><div class="s gwi-red"><?php echo (int) $t['belum']; ?> belum lunas</div></div>
                <div class="gwi-card"><div class="l">Perlu perhatian</div><div class="v"><?php echo (int) $t['perhatian']; ?> siswa</div><div class="s">tidak bayar &gt; 60 hari, sisa ≥ Rp 5 jt</div></div>
            </div>

            <?php // ---------- perbandingan dengan impor sebelumnya ?>
            <div class="gwi-box" style="margin-bottom:16px">
                <h2>Dibanding impor sebelumnya</h2>
                <?php if (count($hist) >= 2) :
                    $now = $hist[0]; $prev = $hist[1]; ?>
                    <div class="sub">Impor <?php echo esc_html(mysql2date('j M Y', $now['time'])); ?> dibanding <?php echo esc_html(mysql2date('j M Y', $prev['time'])); ?></div>
                    <div style="overflow-x:auto"><table class="gwi-table">
                        <thead><tr><th>Unit</th><th style="text-align:right">Sisa sekarang</th><th>Perubahan sisa</th><th style="text-align:right">Belum lunas</th><th>Perubahan</th></tr></thead>
                        <tbody>
                        <?php foreach ($now['units'] as $name => $u) :
                            $p = $prev['units'][$name] ?? ['sisa' => 0, 'belum' => 0]; ?>
                            <tr><td><strong><?php echo esc_html($name); ?></strong></td>
                                <td style="text-align:right" class="gwi-num"><?php echo esc_html(S::rp_short($u['sisa'])); ?></td>
                                <td><?php echo self::delta($u['sisa'], $p['sisa']); // phpcs:ignore ?></td>
                                <td style="text-align:right" class="gwi-num"><?php echo (int) $u['belum']; ?> siswa</td>
                                <td><?php echo self::delta($u['belum'], $p['belum'], false); // phpcs:ignore ?></td></tr>
                        <?php endforeach; ?>
                            <tr><td><strong>Semua</strong></td>
                                <td style="text-align:right" class="gwi-num"><strong><?php echo esc_html(S::rp_short($now['totals']['sisa'])); ?></strong></td>
                                <td><?php echo self::delta($now['totals']['sisa'], $prev['totals']['sisa']); // phpcs:ignore ?></td>
                                <td style="text-align:right" class="gwi-num"><strong><?php echo (int) $now['totals']['belum']; ?> siswa</strong></td>
                                <td><?php echo self::delta($now['totals']['belum'], $prev['totals']['belum'], false); // phpcs:ignore ?></td></tr>
                        </tbody>
                    </table></div>
                <?php else : ?>
                    <div class="sub" style="margin:0">Perbandingan muncul setelah dua kali Import KSE. Setiap impor yang selesai dicatat otomatis.</div>
                <?php endif; ?>
            </div>

            <div class="gwi-row">
                <div class="gwi-box">
                    <h2>Sisa yang harus dibayar per unit</h2>
                    <div class="sub">Batang = sisa; angka kanan = siswa belum lunas</div>
                    <?php foreach ($units as $u) : ?>
                        <div class="gwi-bar"><strong><?php echo esc_html($u['name']); ?></strong>
                            <div class="gwi-track"><div class="gwi-fill" style="width:<?php echo esc_attr(round($u['sisa'] / $maxSisa * 100)); ?>%;background:#b32d2e"></div></div>
                            <div class="gwi-num"><strong><?php echo esc_html(S::rp_short($u['sisa'])); ?></strong> · <?php echo (int) $u['belum']; ?> siswa</div></div>
                    <?php endforeach; ?>
                </div>
                <div class="gwi-box">
                    <h2>Tingkat pelunasan per unit</h2>
                    <div class="sub">Persentase kewajiban yang sudah terbayar</div>
                    <?php foreach ($units as $u) : ?>
                        <div class="gwi-bar"><strong><?php echo esc_html($u['name']); ?></strong>
                            <div class="gwi-track"><div class="gwi-fill" style="width:<?php echo (int) $u['pct']; ?>%;background:#00733c"></div></div>
                            <div class="gwi-num"><strong><?php echo (int) $u['pct']; ?>%</strong> · <?php echo (int) ($u['siswa'] - $u['belum']); ?>/<?php echo (int) $u['siswa']; ?> lunas</div></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="gwi-row">
                <div class="gwi-box">
                    <h2>Pembayaran masuk per bulan</h2>
                    <div class="sub">Dari riwayat pembayaran di data KSE (juta rupiah)</div>
                    <?php if ($st['months']) :
                        $maxM = max(1, max(array_column($st['months'], 'total'))); ?>
                        <div class="gwi-cols">
                            <?php foreach ($st['months'] as $m) : ?>
                                <div class="gwi-col"><span class="gwi-num"><?php echo esc_html(number_format($m['total'] / 1e6, 0, ',', '.')); ?></span><i style="height:<?php echo (int) max(2, round($m['total'] / $maxM * 170)); ?>px"></i></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="gwi-collab"><?php foreach ($st['months'] as $m) : ?><div><?php echo esc_html($m['label']); ?></div><?php endforeach; ?></div>
                    <?php else : ?><p class="gwi-muted">Belum ada tanggal pembayaran yang terbaca.</p><?php endif; ?>
                </div>
                <div class="gwi-box">
                    <h2>Sebaran siswa menurut sisa</h2>
                    <div class="sub"><?php echo (int) $t['siswa']; ?> siswa</div>
                    <?php
                    $b = $st['buckets'];
                    $legend = [
                        ['Lunas', $b['lunas'], '#00733c'], ['Sisa < Rp 1 jt', $b['lt1'], '#9ec2e6'], ['Rp 1–5 jt', $b['1_5'], '#2271b1'],
                        ['Rp 5–10 jt', $b['5_10'], '#dba617'], ['> Rp 10 jt', $b['gt10'], '#b32d2e'],
                    ]; ?>
                    <div class="gwi-stack"><?php foreach ($legend as $l) : if (! $l[1]) continue; ?><div title="<?php echo esc_attr($l[0]); ?>" style="width:<?php echo esc_attr($l[1] / max(1, $t['siswa']) * 100); ?>%;background:<?php echo esc_attr($l[2]); ?>"></div><?php endforeach; ?></div>
                    <?php foreach ($legend as $l) : ?>
                        <div class="gwi-leg"><b style="background:<?php echo esc_attr($l[2]); ?>"></b><span style="flex:1 1 auto"><?php echo esc_html($l[0]); ?></span><strong class="gwi-num"><?php echo (int) $l[1]; ?> siswa</strong><span class="gwi-muted" style="width:48px;text-align:right"><?php echo esc_html(number_format($l[1] / max(1, $t['siswa']) * 100, 1, ',', '.')); ?>%</span></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="gwi-row">
                <div class="gwi-box">
                    <h2>Kelas dengan sisa terbesar</h2>
                    <div class="sub">5 kelas teratas di tiap unit</div>
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px">
                    <?php foreach ($units as $u) : if (! $u['kelas']) continue; ?>
                        <div><strong><?php echo esc_html($u['name']); ?></strong>
                            <?php foreach ($u['kelas'] as $k) : ?>
                                <div style="display:flex;justify-content:space-between;gap:8px;padding:6px 0;border-bottom:1px solid #f0f0f1">
                                    <span><?php echo esc_html($k['kelas']); ?> <span class="gwi-muted">· <?php echo (int) $k['belum']; ?>/<?php echo (int) $k['siswa']; ?> belum</span></span>
                                    <strong class="gwi-num"><?php echo esc_html(S::rp_short($k['sisa'])); ?></strong>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endforeach; ?>
                    </div>
                </div>
                <div class="gwi-box" style="flex:0 1 360px">
                    <h2>Tunggakan tahun sebelumnya</h2>
                    <div class="sub">Dari kolom tunggakan di data KSE</div>
                    <div class="gwi-card" style="border:0;padding:0"><div class="v gwi-red"><?php echo esc_html(S::rp_short($st['tunggakan']['total'])); ?></div><div class="s"><?php echo (int) $st['tunggakan']['siswa']; ?> siswa</div></div>
                    <?php foreach (S::sort_units(array_keys($st['tunggakan']['units'])) as $name) : ?>
                        <div style="display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #f0f0f1"><span><?php echo esc_html($name); ?></span><strong class="gwi-num"><?php echo esc_html(S::rp_short($st['tunggakan']['units'][$name])); ?></strong></div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="gwi-box" id="gwi-top">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px">
                    <div><h2>Sisa bayar tertinggi per unit</h2><div class="sub" style="margin:0">10 siswa teratas · urut dari sisa terbesar</div></div>
                    <div class="gwi-tabs" role="tablist" aria-label="Unit">
                        <?php foreach ($units as $i => $u) : ?>
                            <button type="button" role="tab" aria-selected="<?php echo $i === count($units) - 1 ? 'true' : 'false'; ?>" data-unit="<?php echo esc_attr($u['name']); ?>"><?php echo esc_html($u['name']); ?></button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php foreach ($units as $i => $u) : ?>
                    <div data-panel="<?php echo esc_attr($u['name']); ?>" style="overflow-x:auto<?php echo $i === count($units) - 1 ? '' : ';display:none'; ?>">
                        <?php if (! $u['top']) : ?><p class="gwi-green">Semua siswa <?php echo esc_html($u['name']); ?> sudah lunas.</p><?php else : ?>
                        <table class="gwi-table">
                            <thead><tr><th style="width:32px">#</th><th>Nama siswa</th><th>Kelas</th><th style="text-align:right">Sisa</th><th>Porsi dari sisa unit</th><th>Pembayaran terakhir</th><th>Aksi</th></tr></thead>
                            <tbody>
                            <?php foreach ($u['top'] as $r => $s) :
                                $share = $u['sisa'] > 0 ? round($s['sisa'] / $u['sisa'] * 100) : 0;
                                $days = S::days_ago($s['last']); ?>
                                <tr>
                                    <td class="gwi-muted"><?php echo (int) $r + 1; ?></td>
                                    <td><strong><?php echo esc_html($s['nama']); ?></strong></td>
                                    <td><?php echo esc_html($s['kelas']); ?></td>
                                    <td style="text-align:right" class="gwi-num gwi-red"><strong><?php echo esc_html(S::rp($s['sisa'])); ?></strong></td>
                                    <td><div style="display:flex;align-items:center;gap:8px"><div style="flex:1 1 auto;max-width:140px;height:8px;background:#f0f0f1;border-radius:4px"><div style="height:8px;width:<?php echo (int) $share; ?>%;background:#b32d2e;border-radius:4px"></div></div><span class="gwi-muted"><?php echo (int) $share; ?>%</span></div></td>
                                    <td class="<?php echo ($days === null || $days > 60) ? 'gwi-red' : ''; ?>"><?php echo esc_html($s['last'] ? S::format_date($s['last']) . ' · ' . $days . ' hari lalu' : 'Belum pernah bayar'); ?></td>
                                    <td><a href="<?php echo esc_url(get_permalink($s['id'])); ?>" target="_blank" rel="noopener">KSE</a> · <a href="<?php echo esc_url(get_edit_post_link($s['id'])); ?>">Edit</a></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <p class="gwi-muted">Angka dihitung dari data hasil Import KSE dan diperbarui otomatis setiap kali data berubah.</p>
        </div>
        <script>
        (function () {
            var box = document.getElementById('gwi-top'); if (!box) return;
            box.querySelectorAll('[role=tab]').forEach(function (b) {
                b.addEventListener('click', function () {
                    box.querySelectorAll('[role=tab]').forEach(function (x) { x.setAttribute('aria-selected', x === b ? 'true' : 'false'); });
                    box.querySelectorAll('[data-panel]').forEach(function (p) { p.style.display = p.getAttribute('data-panel') === b.getAttribute('data-unit') ? '' : 'none'; });
                });
            });
        })();
        </script>
        <?php
    }

    public function dashboard()
    {
        if (! current_user_can(self::CAP)) {
            return;
        }
        wp_add_dashboard_widget('gwi_tagihan_ringkasan', 'Ringkasan Tagihan', [$this, 'widget']);
    }

    public function widget()
    {
        $st = S::get();
        $t = $st['totals'];
        if (! $t['siswa']) {
            echo '<p>Belum ada data tagihan. <a href="' . esc_url(admin_url('edit.php?post_type=tagihan&page=gwi-tagihan-import')) . '">Import KSE</a></p>';

            return;
        }
        $maxSisa = max(1, max(array_column($st['units'], 'sisa') ?: [1]));
        ?>
        <div style="display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px 16px;margin-bottom:12px">
            <div><div style="color:#50575e">Sisa yang harus dibayar</div><div style="font-size:20px;font-weight:600;color:#b32d2e"><?php echo esc_html(S::rp_short($t['sisa'])); ?></div></div>
            <div><div style="color:#50575e">Terbayar</div><div style="font-size:20px;font-weight:600;color:#00733c"><?php echo (int) $t['pct']; ?>%</div></div>
            <div><div style="color:#50575e">Belum lunas</div><div style="font-size:20px;font-weight:600"><?php echo (int) $t['belum']; ?> <span style="font-size:13px;font-weight:400;color:#50575e">/ <?php echo (int) $t['siswa']; ?> siswa</span></div></div>
            <div><div style="color:#50575e">Perlu perhatian</div><div style="font-size:20px;font-weight:600"><?php echo (int) $t['perhatian']; ?> <span style="font-size:13px;font-weight:400;color:#50575e">siswa</span></div></div>
        </div>
        <?php foreach ($st['units'] as $u) : ?>
            <div style="display:grid;grid-template-columns:40px minmax(0,1fr) 92px;gap:8px;align-items:center;margin-bottom:6px">
                <strong><?php echo esc_html($u['name']); ?></strong>
                <div style="height:12px;background:#f0f0f1;border-radius:3px"><div style="height:12px;width:<?php echo esc_attr(round($u['sisa'] / $maxSisa * 100)); ?>%;background:#b32d2e;border-radius:3px"></div></div>
                <span style="text-align:right;font-variant-numeric:tabular-nums"><?php echo esc_html(S::rp_short($u['sisa'])); ?></span>
            </div>
        <?php endforeach; ?>
        <p style="margin:12px 0 0;display:flex;justify-content:space-between;gap:8px;flex-wrap:wrap">
            <span style="color:#50575e"><?php echo $st['last_import'] ? 'Impor terakhir ' . esc_html(mysql2date('j M Y', $st['last_import'])) : ''; ?></span>
            <a href="<?php echo esc_url(self::url()); ?>"><strong>Selengkapnya di Statistik →</strong></a>
        </p>
        <?php
    }

    public function csv()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_stats_csv');
        $st = S::get();

        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=statistik-tagihan-' . current_time('Y-m-d') . '.csv');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, ['Unit', 'Siswa', 'Belum lunas', 'Total kewajiban', 'Sudah terbayar', 'Sisa yang harus dibayar', 'Persen terbayar']);
        foreach ($st['units'] as $u) {
            fputcsv($out, [$u['name'], $u['siswa'], $u['belum'], $u['kewajiban'], $u['bayar'], $u['sisa'], $u['pct']]);
        }
        $t = $st['totals'];
        fputcsv($out, ['Semua', $t['siswa'], $t['belum'], $t['kewajiban'], $t['bayar'], $t['sisa'], $t['pct']]);
        fclose($out);
        exit;
    }
}
