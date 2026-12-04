<?php

namespace GwiTagihan\Includes;

/**
 * Kirim WhatsApp tagihan lewat Qiscus Omnichannel (BSP resmi WhatsApp).
 * Dok: https://documentation.qiscus.com/omnichannel-chat/whatsapp-business-api
 *
 * POST {server}/whatsapp/v1/{app_id}/{channel_id}/messages
 * Header: Qiscus-App-Id, Qiscus-Secret-Key
 *
 * Semua pengaturan disimpan di option `gwi_tagihan_wa`. Kredensial bisa
 * diambil dari pengaturan Qiscus plugin UNIQ Form (option `uniq_wa`)
 * supaya Secret Key tidak perlu diisi dua kali.
 */
class QiscusWhatsApp
{
    const OPTION = 'gwi_tagihan_wa';

    const LOG_OPTION = 'gwi_tagihan_wa_log';

    const LAST_OPTION = 'gwi_tagihan_wa_last';

    const LOG_MAX = 200;

    const UNIQ_OPTION = 'uniq_wa';

    /**
     * Urutan variabel template tagihan_kse ({{1}}..{{10}}), tetap seperti UNIQ Form:
     * nama, kelas, No VA, bulan, nominal, lalu link Instagram, Facebook, TikTok, YouTube, website.
     */
    const VARIABLES = 'nama,kelas,va,bulan,rp,ig,fb,tk,yt,web';

    /** Tombol "Lihat Tagihan": https://.../tagihan/{{1}} diisi No VA. */
    const BUTTON_PARAM = 'va';

    /**
     * Data yang bisa dipakai sebagai variabel template, urut {{1}}, {{2}}, ...
     */
    public static function fields(): array
    {
        return [
            'nama'              => 'Nama siswa',
            'kelas'             => 'Kelas',
            'va'                => 'No VA',
            'bank'              => 'Nama bank VA (BCA/DANAMON, dari awalan VA)',
            'bulan'             => 'Invoice s/d bulan',
            'rp'                => 'Sisa yang harus dibayar',
            'thn_ajar'          => 'Tahun ajaran (file format email)',
            'tunggakan'         => 'Tunggakan (file format email)',
            'jumlah_kewajiban'  => 'Jumlah kewajiban (file format email)',
            'jumlah_pembayaran' => 'Jumlah pembayaran (file format email)',
            'ig'                => 'Link Instagram (kolom ig, file format WhatsApp)',
            'fb'                => 'Link Facebook (kolom fb)',
            'tw'                => 'Link Twitter/X (kolom tw)',
            'tk'                => 'Link TikTok (kolom tk)',
            'yt'                => 'Link YouTube (kolom yt)',
            'web'               => 'Link website (kolom web)',
        ];
    }

    public static function servers(): array
    {
        return [
            'https://omnichannel.qiscus.com'    => 'Indonesia (omnichannel.qiscus.com)',
            'https://omnichannel-my.qiscus.com' => 'Malaysia (omnichannel-my.qiscus.com)',
        ];
    }

    public static function defaults(): array
    {
        return [
            'cred_source' => self::uniq_available() ? 'uniq' : 'own',
            'base_url'    => 'https://omnichannel.qiscus.com',
            'app_id'      => '',
            'secret_key'  => '',
            'channel_id'  => '',
            'template'    => '',
            'namespace'   => '',
            'language'    => 'id',
            'variables'   => self::VARIABLES,
            // isi variabel tombol URL dinamis, mis. https://.../tagihan/{{1}} -> No VA
            'button_param' => self::BUTTON_PARAM,
            // tombol "Chat Admin TU" di halaman KSE
            'admin_wa'     => '62811488314',
            // payload webhook juga diteruskan ke URL ini (mis. chatbot yang sudah ada)
            'forward_url'  => '',
        ];
    }

    /** Apakah UNIQ Form sudah punya kredensial Qiscus. */
    public static function uniq_available(): bool
    {
        $u = get_option(self::UNIQ_OPTION, []);

        return is_array($u) && ! empty($u['qiscus_app_id']) && ! empty($u['qiscus_secret_key']);
    }

    /** Pengaturan tersimpan (tanpa menggabungkan kredensial UNIQ Form). */
    public static function settings(): array
    {
        $saved = get_option(self::OPTION, []);
        $s     = array_merge(self::defaults(), is_array($saved) ? $saved : []);

        // urutan variabel & isi tombol tidak lagi diatur dari halaman pengaturan
        $s['variables']    = self::VARIABLES;
        $s['button_param'] = self::BUTTON_PARAM;

        return $s;
    }

    /** Pengaturan yang benar-benar dipakai untuk mengirim. */
    public static function effective(): array
    {
        $s = self::settings();

        if ($s['cred_source'] === 'uniq') {
            $u = get_option(self::UNIQ_OPTION, []);
            $u = is_array($u) ? $u : [];
            $s['base_url']   = $u['qiscus_base_url'] ?? $s['base_url'];
            $s['app_id']     = $u['qiscus_app_id'] ?? '';
            $s['secret_key'] = $u['qiscus_secret_key'] ?? '';
            if ($s['channel_id'] === '') {
                $s['channel_id'] = $u['qiscus_channel_id'] ?? '';
            }
        }

        if (! array_key_exists($s['base_url'], self::servers())) {
            $s['base_url'] = 'https://omnichannel.qiscus.com';
        }

        return $s;
    }

    /** sanitize_callback untuk register_setting. */
    public static function sanitize($input): array
    {
        $old   = self::settings();
        $input = is_array($input) ? $input : [];
        $out   = [];

        foreach (self::defaults() as $key => $default) {
            $val = isset($input[$key]) ? trim((string) $input[$key]) : '';

            if ($key === 'secret_key') {
                $out[$key] = $val === '' ? $old[$key] : $val;
                if (! empty($input['secret_key_clear'])) {
                    $out[$key] = '';
                }
                continue;
            }

            $out[$key] = sanitize_text_field($val);
        }

        if (! in_array($out['cred_source'], ['own', 'uniq'], true)) {
            $out['cred_source'] = 'own';
        }
        if (! array_key_exists($out['base_url'], self::servers())) {
            $out['base_url'] = 'https://omnichannel.qiscus.com';
        }

        // variabel: hanya nama field yang dikenal, urutan dipertahankan
        $out['forward_url']  = esc_url_raw($out['forward_url']);
        $out['variables']    = self::VARIABLES;
        $out['button_param'] = self::BUTTON_PARAM;

        return $out;
    }

    public static function variable_keys(array $s = null): array
    {
        $s = $s ?: self::settings();

        return array_values(array_filter(array_map('trim', explode(',', $s['variables']))));
    }

    /** 08xx / +62xx / 62xx / 8xx -> 62xx (hanya angka). */
    public static function normalize_phone($phone): string
    {
        $phone = preg_replace('/\D+/', '', (string) $phone);
        if ($phone === '') {
            return '';
        }
        if (strpos($phone, '0') === 0) {
            $phone = '62' . substr($phone, 1);
        } elseif (strpos($phone, '8') === 0) {
            $phone = '62' . $phone;
        }

        return $phone;
    }

    /** Parameter template WA tidak boleh berisi baris baru/tab. */
    public static function clean_param($value): string
    {
        $value = trim(preg_replace('/\s+/', ' ', (string) $value));

        return $value === '' ? '-' : $value;
    }

    /**
     * Nominal -> 1.500.000 (tanpa "Rp", tulis "Rp" di teks template).
     * Menerima 1500000, "1,500,000", "Rp 1.100.000", "Rp. 990.000".
     */
    public static function format_amount($value): string
    {
        $raw = trim(preg_replace('/^rp\.?/i', '', trim((string) $value)));
        $raw = str_replace(' ', '', $raw);

        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $raw)) {
            // format Indonesia: titik ribuan, koma desimal
            $raw = str_replace(['.', ','], ['', '.'], $raw);
        } elseif (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $raw)) {
            $raw = str_replace(',', '', $raw);
        }

        if ($raw !== '' && is_numeric($raw)) {
            return number_format(round((float) $raw), 0, ',', '.');
        }

        return trim((string) $value);
    }

    /** "JUN25" / "jun 2025" / "SEP23" -> "JUN 2025"; selain itu dibiarkan. */
    public static function format_month($value): string
    {
        $v = strtoupper(trim((string) $value));
        if (preg_match('/^([A-Z]{3,9})[\s\-\/]*(\d{2}|\d{4})$/', $v, $m)) {
            $year = strlen($m[2]) === 2 ? '20' . $m[2] : $m[2];

            return $m[1] . ' ' . $year;
        }

        return trim((string) $value);
    }

    /**
     * Susun nilai variabel template dari satu baris data broadcast.
     */
    public static function build_vars(array $data, array $s = null): array
    {
        $money = ['rp', 'tunggakan', 'jumlah_kewajiban', 'jumlah_pembayaran'];
        $vars  = [];

        foreach (self::variable_keys($s) as $key) {
            $val    = $data[$key] ?? '';
            $val    = in_array($key, $money, true) ? self::format_amount($val) : $val;
            $val    = $key === 'bulan' ? self::format_month($val) : $val;
            $vars[] = self::clean_param($val);
        }

        return $vars;
    }

    /** Nilai variabel tombol URL dinamis, atau '' jika tidak dipakai. */
    public static function build_button(array $data, array $s = null): string
    {
        $s   = $s ?: self::settings();
        $key = (string) ($s['button_param'] ?? '');

        if ($key === '') {
            return '';
        }

        return rawurlencode(trim((string) ($data[$key] ?? '')));
    }

    /**
     * Kirim satu pesan template.
     *
     * @return array ['ok' => bool, 'message' => string]
     */
    public static function send(string $phone, array $vars, string $ref = '', string $button = '', array $info = []): array
    {
        $s     = self::effective();
        $phone = self::normalize_phone($phone);

        $labels = [
            'app_id'     => 'App ID',
            'secret_key' => 'Secret Key',
            'channel_id' => 'Channel ID',
            'template'   => 'Nama Template',
            'namespace'  => 'Namespace Template',
            'language'   => 'Kode Bahasa',
        ];

        $result = null;
        foreach ($labels as $req => $label) {
            if ((string) $s[$req] === '') {
                $result = ['ok' => false, 'message' => 'Pengaturan Qiscus belum lengkap: ' . $label];
                break;
            }
        }
        if (! $result && strlen($phone) < 9) {
            $result = ['ok' => false, 'message' => 'Nomor WA tidak valid'];
        }
        if (! $result && $s['button_param'] !== '' && $button === '') {
            $result = ['ok' => false, 'message' => 'Variabel tombol (' . $s['button_param'] . ') kosong'];
        }
        if (! $result) {
            $result = self::request($s, $phone, $vars, $button);
        }

        self::log($phone, $ref, $result);
        WaMessageLog::record($phone, $ref, $result, $info);

        return $result;
    }

    private static function request(array $s, string $phone, array $vars, string $button = ''): array
    {
        $url = sprintf(
            '%s/whatsapp/v1/%s/%s/messages',
            $s['base_url'],
            rawurlencode($s['app_id']),
            rawurlencode($s['channel_id'])
        );

        $components = [
            [
                'type'       => 'body',
                'parameters' => array_map(function ($text) {
                    return ['type' => 'text', 'text' => (string) $text];
                }, array_values($vars)),
            ],
        ];

        if ($button !== '') {
            $components[] = [
                'type'       => 'button',
                'sub_type'   => 'url',
                'index'      => 0,
                'parameters' => [['type' => 'text', 'text' => $button]],
            ];
        }

        $body = wp_json_encode([
            'to'       => $phone,
            'type'     => 'template',
            'template' => [
                'namespace'  => $s['namespace'],
                'name'       => $s['template'],
                'language'   => ['policy' => 'deterministic', 'code' => $s['language']],
                'components' => $components,
            ],
        ]);

        $res = wp_remote_post($url, [
            'timeout' => 20,
            'headers' => [
                'Qiscus-App-Id'     => $s['app_id'],
                'Qiscus-Secret-Key' => $s['secret_key'],
                'Content-Type'      => 'application/json',
            ],
            'body' => $body,
        ]);

        if (is_wp_error($res)) {
            return ['ok' => false, 'message' => 'Koneksi ke Qiscus gagal: ' . $res->get_error_message()];
        }

        $code = (int) wp_remote_retrieve_response_code($res);
        $raw  = (string) wp_remote_retrieve_body($res);

        // permintaan & respons terakhir (tanpa Secret Key) untuk dikirim ke support Qiscus
        update_option(self::LAST_OPTION, [
            'time'     => current_time('mysql'),
            'url'      => $url,
            'request'  => $body,
            'http'     => $code,
            'response' => mb_substr($raw, 0, 2000),
        ], false);

        $json = json_decode($raw, true);
        $json = is_array($json) ? $json : [];

        if ($code >= 200 && $code < 300 && empty($json['errors']) && empty($json['error'])) {
            $id = $json['messages'][0]['id'] ?? '';

            return ['ok' => true, 'wamid' => (string) $id, 'message' => 'Diterima Qiscus' . ($id ? ' (id ' . $id . ')' : ' (HTTP ' . $code . ')')];
        }

        return ['ok' => false, 'message' => 'HTTP ' . $code . ' - ' . self::error_text($code, $json, $raw)];
    }

    private static function error_text(int $code, array $json, string $raw): string
    {
        $msg = '';
        if (! empty($json['errors'][0]) && is_array($json['errors'][0])) {
            $e     = $json['errors'][0];
            $parts = [];
            foreach (['code', 'title', 'message', 'details'] as $k) {
                if (isset($e[$k]) && is_scalar($e[$k]) && $e[$k] !== '') {
                    $parts[] = (string) $e[$k];
                }
            }
            if (isset($e['error_data']['details']) && is_string($e['error_data']['details'])) {
                $parts[] = $e['error_data']['details'];
            }
            $msg = implode(' - ', array_unique($parts));
        } elseif (isset($json['errors']['message']) && is_string($json['errors']['message'])) {
            $msg = $json['errors']['message'];
        } elseif (! empty($json['errors']) && is_string($json['errors'])) {
            $msg = $json['errors'];
        } elseif (isset($json['error']['message'])) {
            $msg = (string) $json['error']['message'];
        } elseif (isset($json['error']) && is_string($json['error'])) {
            $msg = $json['error'];
        } elseif (isset($json['message']) && is_string($json['message'])) {
            $msg = $json['message'];
        } else {
            $msg = mb_substr(trim(wp_strip_all_tags($raw)), 0, 200);
        }

        $hint = [
            401 => 'cek App ID / Secret Key',
            403 => 'cek App ID / Secret Key / Channel ID',
            404 => 'cek Channel ID dan server (Indonesia/Malaysia)',
            500 => 'biasanya template/namespace/bahasa/jumlah variabel atau Channel ID tidak cocok; klik "Cek Template Qiscus"',
        ];
        if (isset($hint[$code])) {
            $msg = trim($msg . ' (' . $hint[$code] . ')');
        }

        return $msg === '' ? 'respons kosong' : $msg;
    }

    /**
     * Bandingkan pengaturan dengan template di Qiscus.
     * GET {server}/api/v3/admin/hsm?name=..&page=1&limit=5
     *
     * @return array ['ok' => bool, 'items' => [[level, text], ...]]
     */
    public static function check_template(): array
    {
        $s     = self::effective();
        $items = [];
        $add   = function ($level, $text) use (&$items) {
            $items[] = [$level, $text];
        };

        foreach (['app_id' => 'App ID', 'secret_key' => 'Secret Key', 'template' => 'Nama Template'] as $k => $label) {
            if ((string) $s[$k] === '') {
                $add('error', $label . ' belum diisi.');

                return ['ok' => false, 'items' => $items];
            }
        }

        $url = add_query_arg([
            'name'  => rawurlencode($s['template']),
            'page'  => 1,
            'limit' => 5,
        ], $s['base_url'] . '/api/v3/admin/hsm');

        $res = wp_remote_get($url, [
            'timeout' => 20,
            'headers' => [
                'Qiscus-App-Id'     => $s['app_id'],
                'Qiscus-Secret-Key' => $s['secret_key'],
            ],
        ]);
        if (is_wp_error($res)) {
            $add('error', 'Koneksi ke Qiscus gagal: ' . $res->get_error_message());

            return ['ok' => false, 'items' => $items];
        }

        $code = (int) wp_remote_retrieve_response_code($res);
        $raw  = (string) wp_remote_retrieve_body($res);
        $json = json_decode($raw, true);
        $json = is_array($json) ? $json : [];

        if ($code === 401 || $code === 403) {
            $add('error', 'App ID / Secret Key ditolak Qiscus (HTTP ' . $code . ').');

            return ['ok' => false, 'items' => $items];
        }
        if ($code < 200 || $code >= 300) {
            $add('error', 'Daftar template tidak bisa diambil: HTTP ' . $code . ' - ' . self::error_text($code, $json, $raw));

            return ['ok' => false, 'items' => $items];
        }
        $add('ok', 'App ID & Secret Key diterima Qiscus.');

        $templates = $json['data']['hsm_templates'] ?? [];
        $templates = is_array($templates) ? $templates : [];
        $tpl       = null;
        $names     = [];
        foreach ($templates as $t) {
            $names[] = (string) ($t['name'] ?? '');
            if ((string) ($t['name'] ?? '') === $s['template']) {
                $tpl = $t;
                break;
            }
        }
        if (! $tpl) {
            $add('error', 'Template "' . $s['template'] . '" tidak ditemukan di Qiscus.' . (array_filter($names) ? ' Yang mirip: ' . implode(', ', array_filter($names)) . '.' : ''));

            return ['ok' => false, 'items' => $items];
        }
        $add('ok', 'Template "' . $tpl['name'] . '" ditemukan' . (isset($tpl['category']) ? ' (kategori ' . $tpl['category'] . ')' : '') . '.');

        $ok = true;

        $tplChannel = (string) ($tpl['channel_id'] ?? '');
        if ($tplChannel !== '' && $tplChannel !== (string) $s['channel_id']) {
            $ok = false;
            $add('error', 'Channel ID tidak cocok. Template milik channel ' . $tplChannel . ', plugin memakai "' . $s['channel_id'] . '".');
        } elseif ($tplChannel !== '') {
            $add('ok', 'Channel ID cocok (' . $tplChannel . ').');
        }

        $tplNs = (string) ($tpl['namespace'] ?? '');
        if ($tplNs !== '' && $tplNs !== $s['namespace']) {
            $ok = false;
            $add('error', 'Namespace tidak cocok. Di Qiscus: ' . $tplNs . ' (di plugin: "' . $s['namespace'] . '").');
        } elseif ($tplNs !== '') {
            $add('ok', 'Namespace cocok.');
        }

        $detail = null;
        $langs  = [];
        foreach ((array) ($tpl['hsm_details'] ?? []) as $d) {
            $langs[] = (string) ($d['language'] ?? '');
            if ((string) ($d['language'] ?? '') === $s['language']) {
                $detail = $d;
            }
        }
        if (! $detail) {
            $add('error', 'Bahasa "' . $s['language'] . '" tidak ada di template ini. Tersedia: ' . (implode(', ', array_filter($langs)) ?: '-') . '.');

            return ['ok' => false, 'items' => $items];
        }
        $add('ok', 'Bahasa "' . $s['language'] . '" tersedia.');

        if (isset($detail['approval_status'])) {
            $st        = is_scalar($detail['approval_status']) ? (string) $detail['approval_status'] : wp_json_encode($detail['approval_status']);
            $rr        = trim((string) ($detail['rejection_reason'] ?? ''));
            $hasReason = $rr !== '' && ! in_array(strtoupper($rr), ['NONE', 'NULL', '-', 'N/A'], true);
            if ($hasReason) {
                $ok = false;
                $add('error', 'Template ditolak (status ' . $st . '): ' . $rr);
            } elseif ($st === '1') {
                $add('ok', 'Template berstatus Approved.');
            } else {
                $add('info', 'Status persetujuan di Qiscus: ' . $st . '. Pastikan template Approved.');
            }
        }

        $expected = count(self::variable_keys($s));
        if (isset($detail['number_of_arguments'])) {
            $n = (int) $detail['number_of_arguments'];
            if ($n !== $expected) {
                $ok = false;
                $add('error', 'Template punya ' . $n . ' variabel, plugin mengirim ' . $expected . ' (' . implode(', ', self::variable_keys($s)) . '). Pakai template tagihan dengan ' . $expected . ' variabel dalam urutan itu.');
            } else {
                $add('ok', 'Jumlah variabel cocok (' . $n . ').');
            }
        }

        $hType    = strtolower((string) ($detail['header_type'] ?? ''));
        $hContent = (string) ($detail['header_content'] ?? '');
        if (in_array($hType, ['image', 'document', 'video'], true)) {
            $ok = false;
            $add('error', 'Template memakai header ' . $hType . '. Plugin belum mengirim header media.');
        } elseif ($hType === 'text' && strpos($hContent, '{{') !== false) {
            $ok = false;
            $add('error', 'Header template berisi variabel. Plugin hanya mengisi variabel di isi pesan.');
        }

        $dynamicButtons = 0;
        foreach ((array) ($detail['buttons'] ?? []) as $i => $b) {
            $bJson = is_array($b) ? wp_json_encode($b) : (string) $b;
            if (strpos($bJson, '{{') !== false) {
                $dynamicButtons++;
                if ($i !== 0 || $s['button_param'] === '') {
                    $ok = false;
                    $add('error', 'Tombol #' . ($i + 1) . ' berisi variabel (' . $bJson . '). Plugin hanya mengisi variabel pada tombol URL pertama.');
                } else {
                    $add('ok', 'Tombol #1 URL dinamis diisi dengan ' . $s['button_param'] . ': ' . $bJson);
                }
            } else {
                $add('info', 'Tombol #' . ($i + 1) . ': ' . $bJson);
            }
        }
        if ($s['button_param'] !== '' && $dynamicButtons === 0) {
            $ok = false;
            $add('error', 'Template tidak punya tombol URL dinamis. Plugin mengirim No VA untuk tombol "Lihat Tagihan" (https://kalamkudusjayapura.sch.id/tagihan/{{1}}).');
        }

        if (! empty($detail['content'])) {
            $add('info', 'Isi template: ' . $detail['content']);
        }

        if ($ok) {
            $add('ok', 'Pengaturan cocok dengan template.');
        }

        return ['ok' => $ok, 'items' => $items];
    }

    private static function log(string $phone, string $ref, array $result): void
    {
        $log = get_option(self::LOG_OPTION, []);
        $log = is_array($log) ? $log : [];

        array_unshift($log, [
            'time'    => current_time('mysql'),
            'phone'   => $phone !== '' ? substr($phone, 0, 5) . '****' . substr($phone, -3) : '-',
            'ref'     => $ref,
            'ok'      => ! empty($result['ok']),
            'message' => (string) ($result['message'] ?? ''),
        ]);

        update_option(self::LOG_OPTION, array_slice($log, 0, self::LOG_MAX), false);
    }

    public static function get_log(): array
    {
        $log = get_option(self::LOG_OPTION, []);

        return is_array($log) ? $log : [];
    }
}
