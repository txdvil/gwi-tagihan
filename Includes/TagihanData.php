<?php

namespace GwiTagihan\Includes;

/**
 * Menyiapkan data satu tagihan (post type `tagihan`) untuk tampilan
 * Kartu Sekolah Elektronik (KSE). Dipakai halaman /tagihan/{va} dan
 * hasil pencarian shortcode [search_tagihan].
 */
class TagihanData
{
    /** Awalan No VA → nama bank. Bisa diubah lewat filter `gwi_tagihan_va_banks`. */
    public static function banks(): array
    {
        return apply_filters('gwi_tagihan_va_banks', [
            '8616' => 'Danamon',
            '6826' => 'BCA',
        ]);
    }

    public static function rupiah($value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }

    public static function build(int $post_id): array
    {
        $meta = function ($key) use ($post_id) {
            return get_post_meta($post_id, GWITAGIHAN_PREFIX . $key, true);
        };

        $va   = preg_replace('/\D+/', '', (string) $meta('va'));
        $nama = trim((string) $meta('nama'));

        // --- kewajiban ---------------------------------------------------
        $rows = [];

        $tunggakan     = (float) $meta('tunggakan');
        $ket_tunggakan = trim((string) $meta('ket_tunggakan'));
        $rows[] = [
            'jenis'   => 'Tunggakan tahun sebelumnya',
            'periode' => ($ket_tunggakan !== '' && $ket_tunggakan !== '---') ? $ket_tunggakan : ($tunggakan > 0 ? '' : 'Tidak ada tunggakan'),
            'jumlah'  => $tunggakan,
        ];

        foreach (['up' => 'Uang Pangkal', 'uk' => 'Uang Kegiatan', 'ut' => 'Uang Sarpras'] as $key => $label) {
            $rows[] = ['jenis' => $label, 'periode' => '', 'jumlah' => (float) $meta($key)];
        }

        $kewajiban_period = $meta('kewajiban_period');
        $kewajiban_period = is_array($kewajiban_period) ? $kewajiban_period : [];
        // periode terakhir digantikan baris piutang (update_inv_spp), sama seperti tampilan lama
        array_pop($kewajiban_period);

        foreach ($kewajiban_period as $k) {
            if (! is_array($k) || ! isset($k['kewajiban_period_amount'])) {
                continue;
            }
            $rows[] = [
                'jenis'   => 'Dana Partisipasi',
                'periode' => (string) ($k['kewajiban_period_date'] ?? ''),
                'jumlah'  => (float) $k['kewajiban_period_amount'],
            ];
        }

        $total_piutang = (float) $meta('update_inv_spp');
        if ($total_piutang) {
            $rows[] = [
                'jenis'   => 'Dana Partisipasi',
                'periode' => (string) $meta('ket_bulan_piutang'),
                'jumlah'  => $total_piutang,
            ];
        }

        // --- pembayaran --------------------------------------------------
        $payments = [];
        $pembayaran_period = $meta('pembayaran_period');
        foreach ((is_array($pembayaran_period) ? $pembayaran_period : []) as $p) {
            if (! is_array($p) || ! isset($p['pembayaran_period_amount']) || $p['pembayaran_period_amount'] === '') {
                continue;
            }
            $payments[] = [
                'tanggal' => (string) ($p['pembayaran_period_date'] ?? ''),
                'jumlah'  => (float) $p['pembayaran_period_amount'],
            ];
        }

        $total_kewajiban  = (float) $meta('kewajiban_period_total');
        $total_pembayaran = (float) $meta('pembayaran_period_total');
        $sisa             = (float) $meta('sisa_kewajiban_total');
        $lunas            = $sisa <= 0;

        $pct = $total_kewajiban > 0 ? min(100, max(0, round($total_pembayaran / $total_kewajiban * 100))) : ($lunas ? 100 : 0);

        // --- lain-lain ---------------------------------------------------
        $bank = '';
        foreach (self::banks() as $prefix => $name) {
            if ($prefix !== '' && strpos($va, (string) $prefix) === 0) {
                $bank = $name;
                break;
            }
        }

        $words    = preg_split('/\s+/', $nama, -1, PREG_SPLIT_NO_EMPTY);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
        }

        $wa = QiscusWhatsApp::settings();
        $admin_wa = QiscusWhatsApp::normalize_phone($wa['admin_wa'] ?? '');

        return [
            'va'               => $va,
            'va_spaced'        => trim(chunk_split($va, 4, ' ')),
            'nama'             => $nama,
            'initials'         => $initials ?: '?',
            'jenjang'          => (string) $meta('jenjang'),
            'kelas'            => (string) $meta('kelas'),
            'tahun_ajaran'     => (string) $meta('tahun_ajaran'),
            'start_date'       => (string) $meta('start_date'),
            'end_date'         => (string) $meta('end_date'),
            'diperbarui'       => get_the_modified_date('d/m/Y H:i', $post_id),
            'kewajiban'        => $rows,
            'pembayaran'       => $payments,
            'total_kewajiban'  => $total_kewajiban,
            'total_pembayaran' => $total_pembayaran,
            'sisa'             => max(0, $sisa),
            'lunas'            => $lunas,
            'paid_pct'         => $pct,
            'bank'             => $bank,
            'admin_wa'         => $admin_wa,
            'arsip'            => get_post_status($post_id) === Arsip::STATUS,
        ];
    }
}
