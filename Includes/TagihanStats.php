<?php

namespace GwiTagihan\Includes;

/**
 * Statistik tagihan dari data hasil Import KSE (post type `tagihan`).
 * Dipakai menu Statistik, widget Dashboard, dan daftar All Tagihan.
 */
class TagihanStats
{
    const CACHE = 'gwi_tagihan_stats';

    const HISTORY = 'gwi_tagihan_import_history';

    const HISTORY_MAX = 12;

    const UNIT_ORDER = ['PG', 'KB', 'TK', 'SD', 'SMP', 'SMA', 'SMK'];

    private static $months = [
        'JAN' => 1, 'FEB' => 2, 'PEB' => 2, 'MAR' => 3, 'APR' => 4, 'MEI' => 5, 'MAY' => 5,
        'JUN' => 6, 'JUL' => 7, 'AGU' => 8, 'AGS' => 8, 'AGT' => 8, 'AUG' => 8, 'SEP' => 9,
        'OKT' => 10, 'OCT' => 10, 'NOV' => 11, 'NOP' => 11, 'DES' => 12, 'DEC' => 12,
    ];

    private static $monthNames = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    // ------------------------------------------------------------------
    // Util
    // ------------------------------------------------------------------

    public static function meta($id, $key)
    {
        return get_post_meta($id, GWITAGIHAN_PREFIX . $key, true);
    }

    /** "07-OKT-2026", "7 Okt 2026", "07/10/2026", "2026-10-07", serial Excel → "2026-10-07" (atau ""). */
    public static function parse_date($value): string
    {
        $v = strtoupper(trim((string) $value));
        if ($v === '') {
            return '';
        }

        if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            return gmdate('Y-m-d', (int) round(((float) $v - 25569) * 86400));
        }

        if (preg_match('/^(\d{1,2})[\s\-\/\.]+([A-Z]{3,9})[\s\-\/\.,]+(\d{2,4})$/', $v, $m)) {
            $mon = self::$months[substr($m[2], 0, 3)] ?? 0;
            $y   = strlen($m[3]) === 2 ? 2000 + (int) $m[3] : (int) $m[3];
            if ($mon && checkdate($mon, (int) $m[1], $y)) {
                return sprintf('%04d-%02d-%02d', $y, $mon, (int) $m[1]);
            }
        }

        if (preg_match('/^(\d{1,2})[\/\-\.](\d{1,2})[\/\-\.](\d{4})$/', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }

        return '';
    }

    public static function format_date(string $ymd): string
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m)) {
            return '';
        }

        return (int) $m[3] . ' ' . self::$monthNames[(int) $m[2]] . ' ' . $m[1];
    }

    public static function days_ago(string $ymd): ?int
    {
        if ($ymd === '') {
            return null;
        }
        $today = new \DateTimeImmutable(current_time('Y-m-d'));

        return (int) $today->diff(new \DateTimeImmutable($ymd))->format('%a');
    }

    public static function rp($n): string
    {
        return 'Rp ' . number_format((float) $n, 0, ',', '.');
    }

    /** Rp 418,65 jt / Rp 3,48 M */
    public static function rp_short($n): string
    {
        $n = (float) $n;
        if (abs($n) >= 1e9) {
            return 'Rp ' . rtrim(rtrim(number_format($n / 1e9, 2, ',', '.'), '0'), ',') . ' M';
        }
        if (abs($n) >= 1e6) {
            return 'Rp ' . rtrim(rtrim(number_format($n / 1e6, 2, ',', '.'), '0'), ',') . ' jt';
        }

        return self::rp($n);
    }

    public static function unit($jenjang): string
    {
        $u = strtoupper(trim((string) $jenjang));

        return $u === '' ? 'Lainnya' : $u;
    }

    public static function sort_units(array $names): array
    {
        usort($names, function ($a, $b) {
            $ia = array_search($a, self::UNIT_ORDER, true);
            $ib = array_search($b, self::UNIT_ORDER, true);
            $ia = $ia === false ? 99 : $ia;
            $ib = $ib === false ? 99 : $ib;

            return $ia === $ib ? strcmp($a, $b) : $ia - $ib;
        });

        return $names;
    }

    // ------------------------------------------------------------------
    // Pembayaran terakhir (disimpan sebagai meta supaya bisa diurutkan)
    // ------------------------------------------------------------------

    public static function update_last_payment(int $post_id): void
    {
        $periods = self::meta($post_id, 'pembayaran_period');
        $best    = '';
        $amount  = 0.0;

        foreach (is_array($periods) ? $periods : [] as $p) {
            if (! is_array($p) || ! isset($p['pembayaran_period_amount']) || $p['pembayaran_period_amount'] === '') {
                continue;
            }
            $d = self::parse_date($p['pembayaran_period_date'] ?? '');
            if ($d === '') {
                continue;
            }
            if ($d > $best) {
                $best   = $d;
                $amount = (float) $p['pembayaran_period_amount'];
            } elseif ($d === $best) {
                $amount += (float) $p['pembayaran_period_amount'];
            }
        }

        update_post_meta($post_id, GWITAGIHAN_PREFIX . 'last_bayar_tgl', $best);
        update_post_meta($post_id, GWITAGIHAN_PREFIX . 'last_bayar_jml', $amount);
    }

    /** Sekali setelah update plugin: isi meta pembayaran terakhir untuk data lama. */
    public static function backfill(): void
    {
        if ((int) get_option('gwi_tagihan_lastpay_v') === 1) {
            return;
        }
        foreach (self::ids() as $id) {
            self::update_last_payment($id);
        }
        update_option('gwi_tagihan_lastpay_v', 1, false);
        self::flush();
    }

    // ------------------------------------------------------------------
    // Data & statistik
    // ------------------------------------------------------------------

    public static function ids(): array
    {
        return array_map('intval', get_posts([
            'post_type'        => 'tagihan',
            'post_status'      => 'publish',
            'numberposts'      => -1,
            'fields'           => 'ids',
            'suppress_filters' => true,
            'orderby'          => 'ID',
            'order'            => 'ASC',
        ]));
    }

    public static function flush(): void
    {
        delete_transient(self::CACHE);
    }

    public static function students(): array
    {
        $ids = self::ids();
        update_meta_cache('post', $ids);

        $out = [];
        foreach ($ids as $id) {
            $out[] = [
                'id'        => $id,
                'nama'      => (string) self::meta($id, 'nama'),
                'va'        => (string) self::meta($id, 'va'),
                'unit'      => self::unit(self::meta($id, 'jenjang')),
                'kelas'     => trim((string) self::meta($id, 'kelas')),
                'kewajiban' => (float) self::meta($id, 'kewajiban_period_total'),
                'bayar'     => (float) self::meta($id, 'pembayaran_period_total'),
                'sisa'      => max(0.0, (float) self::meta($id, 'sisa_kewajiban_total')),
                'tunggakan' => (float) self::meta($id, 'tunggakan'),
                'last'      => (string) self::meta($id, 'last_bayar_tgl'),
                'payments'  => self::meta($id, 'pembayaran_period'),
            ];
        }

        return $out;
    }

    public static function get(): array
    {
        $cached = get_transient(self::CACHE);
        if (is_array($cached)) {
            return $cached;
        }
        $stats = self::compute(self::students());
        set_transient(self::CACHE, $stats, 12 * HOUR_IN_SECONDS);

        return $stats;
    }

    public static function compute(array $students): array
    {
        $tot = ['siswa' => 0, 'kewajiban' => 0.0, 'bayar' => 0.0, 'sisa' => 0.0, 'belum' => 0, 'perhatian' => 0];
        $units = [];
        $kelas = [];
        $top = [];
        $monthly = [];
        $buckets = ['lunas' => 0, 'lt1' => 0, '1_5' => 0, '5_10' => 0, 'gt10' => 0];
        $tunggak = ['siswa' => 0, 'total' => 0.0, 'units' => []];

        foreach ($students as $s) {
            $u = $s['unit'];
            if (! isset($units[$u])) {
                $units[$u] = ['siswa' => 0, 'kewajiban' => 0.0, 'bayar' => 0.0, 'sisa' => 0.0, 'belum' => 0];
            }

            $tot['siswa']++;
            $tot['kewajiban'] += $s['kewajiban'];
            $tot['bayar']     += $s['bayar'];
            $tot['sisa']      += $s['sisa'];
            $units[$u]['siswa']++;
            $units[$u]['kewajiban'] += $s['kewajiban'];
            $units[$u]['bayar']     += $s['bayar'];
            $units[$u]['sisa']      += $s['sisa'];

            $k = $s['kelas'] !== '' ? $s['kelas'] : '—';
            if (! isset($kelas[$u][$k])) {
                $kelas[$u][$k] = ['kelas' => $k, 'siswa' => 0, 'belum' => 0, 'sisa' => 0.0];
            }
            $kelas[$u][$k]['siswa']++;
            $kelas[$u][$k]['sisa'] += $s['sisa'];

            if ($s['sisa'] > 0) {
                $tot['belum']++;
                $units[$u]['belum']++;
                $kelas[$u][$k]['belum']++;
                $top[$u][] = $s;

                $days = self::days_ago($s['last']);
                if ($s['sisa'] >= 5000000 && ($days === null || $days > 60)) {
                    $tot['perhatian']++;
                }
            }

            if ($s['sisa'] <= 0) {
                $buckets['lunas']++;
            } elseif ($s['sisa'] < 1000000) {
                $buckets['lt1']++;
            } elseif ($s['sisa'] < 5000000) {
                $buckets['1_5']++;
            } elseif ($s['sisa'] <= 10000000) {
                $buckets['5_10']++;
            } else {
                $buckets['gt10']++;
            }

            if ($s['tunggakan'] > 0) {
                $tunggak['siswa']++;
                $tunggak['total'] += $s['tunggakan'];
                $tunggak['units'][$u] = ($tunggak['units'][$u] ?? 0) + $s['tunggakan'];
            }

            foreach (is_array($s['payments']) ? $s['payments'] : [] as $p) {
                if (! is_array($p) || empty($p['pembayaran_period_amount'])) {
                    continue;
                }
                $d = self::parse_date($p['pembayaran_period_date'] ?? '');
                if ($d !== '') {
                    $ym = substr($d, 0, 7);
                    $monthly[$ym] = ($monthly[$ym] ?? 0) + (float) $p['pembayaran_period_amount'];
                }
            }
        }

        $order = self::sort_units(array_keys($units));
        $unitsOut = [];
        foreach ($order as $u) {
            $x = $units[$u];
            $x['name'] = $u;
            $x['pct']  = $x['kewajiban'] > 0 ? round($x['bayar'] / $x['kewajiban'] * 100) : 100;

            $list = $top[$u] ?? [];
            usort($list, function ($a, $b) {
                return $b['sisa'] <=> $a['sisa'];
            });
            $x['top'] = array_map(function ($s) {
                unset($s['payments']);

                return $s;
            }, array_slice($list, 0, 10));

            $kl = array_values($kelas[$u] ?? []);
            usort($kl, function ($a, $b) {
                return $b['sisa'] <=> $a['sisa'];
            });
            $x['kelas'] = array_slice(array_values(array_filter($kl, function ($r) {
                return $r['sisa'] > 0;
            })), 0, 5);

            $unitsOut[] = $x;
        }

        ksort($monthly);
        $monthly = array_slice($monthly, -12, null, true);
        $monthsOut = [];
        foreach ($monthly as $ym => $v) {
            $monthsOut[] = ['label' => self::$monthNames[(int) substr($ym, 5, 2)] . ' ' . substr($ym, 2, 2), 'ym' => $ym, 'total' => $v];
        }

        $tot['pct']      = $tot['kewajiban'] > 0 ? round($tot['bayar'] / $tot['kewajiban'] * 100) : 100;
        $tot['lunas']    = $tot['siswa'] - $tot['belum'];
        $tot['avg_sisa'] = $tot['belum'] > 0 ? $tot['sisa'] / $tot['belum'] : 0;

        return [
            'generated' => current_time('mysql'),
            'totals'    => $tot,
            'units'     => $unitsOut,
            'months'    => $monthsOut,
            'buckets'   => $buckets,
            'tunggakan' => $tunggak,
            'last_import' => get_option('gwi_tagihan_last_import', ''),
        ];
    }

    // ------------------------------------------------------------------
    // Riwayat impor (untuk perbandingan dengan impor sebelumnya)
    // ------------------------------------------------------------------

    public static function snapshot(): void
    {
        self::flush();
        $s = self::get();

        $snap = [
            'time'   => current_time('mysql'),
            'totals' => [
                'siswa' => $s['totals']['siswa'],
                'sisa'  => $s['totals']['sisa'],
                'bayar' => $s['totals']['bayar'],
                'belum' => $s['totals']['belum'],
            ],
            'units' => [],
        ];
        foreach ($s['units'] as $u) {
            $snap['units'][$u['name']] = ['sisa' => $u['sisa'], 'belum' => $u['belum'], 'pct' => $u['pct']];
        }

        $hist = get_option(self::HISTORY, []);
        $hist = is_array($hist) ? $hist : [];
        array_unshift($hist, $snap);
        update_option(self::HISTORY, array_slice($hist, 0, self::HISTORY_MAX), false);
        update_option('gwi_tagihan_last_import', $snap['time'], false);
        self::flush();
    }

    public static function history(): array
    {
        $h = get_option(self::HISTORY, []);

        return is_array($h) ? $h : [];
    }
}
