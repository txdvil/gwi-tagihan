<?php

namespace GwiTagihan\Admin;

use Exception;
use GwiTagihan\Includes\BroadcastTagihanReader;
use GwiTagihan\Includes\EmailBroadcast;
use GwiTagihan\Includes\ImportTagihanReader;
use GwiTagihan\Includes\QiscusWhatsApp;

/**
 * Import & broadcast tagihan dari file XLSX, diproses bertahap (batch).
 *
 * Keamanan (1.1.0):
 *  - hanya user dengan hak `edit_others_posts` (Editor/Administrator),
 *    sama dengan hak untuk membuka menu Import KSE dan Kirim WA;
 *  - langkah persiapan wajib nonce dari form;
 *  - data batch disimpan di transient dengan token acak yang terikat ke
 *    user yang memulai (bukan PHP session yang ID-nya dikirim dari browser).
 */
class AjaxActions
{
    const CAP = 'edit_others_posts';

    const JOB_TTL = 6 * HOUR_IN_SECONDS;

    /** Jeda minimal (detik) antar pesan WA ke nomor yang sama. */
    const PAIR_GAP = 6.5;

    /** Tunggu (detik) sebelum coba ulang setelah error 131056. */
    const PAIR_RETRY_WAIT = 10;

    protected $plugin_name;
    protected $plugin_version;

    public function __construct($plugin_name, $plugin_version)
    {
        $this->plugin_name    = $plugin_name;
        $this->plugin_version = $plugin_version;

        add_action('wp_ajax_import_tagihan', [$this, 'do_import_tagihan_prepare']);
        add_action('wp_ajax_import_tagihan_batch', [$this, 'do_import_tagihan_batch']);
        add_action('wp_ajax_broadcast_tagihan', [$this, 'do_broadcast_tagihan_prepare']);
        add_action('wp_ajax_broadcast_tagihan_batch', [$this, 'do_broadcast_tagihan_batch']);
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------

    private function guard(string $nonce_action = '')
    {
        if (! current_user_can(self::CAP)) {
            wp_send_json_error(['message' => 'Anda tidak punya izin untuk tindakan ini'], 403);
        }
        if ($nonce_action !== '' && ! check_ajax_referer($nonce_action, '_wpnonce', false)) {
            wp_send_json_error(['message' => 'Sesi kedaluwarsa, muat ulang halaman lalu coba lagi'], 403);
        }
    }

    private function uploaded_xlsx(): string
    {
        $file = $_FILES['xlsx'] ?? null;

        if (! $file || ! empty($file['error']) || empty($file['tmp_name']) || ! is_uploaded_file($file['tmp_name'])) {
            wp_send_json_error(['message' => 'File gagal terupload atau tidak ditemukan']);
        }
        if (strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION)) !== 'xlsx') {
            wp_send_json_error(['message' => 'File harus berformat .xlsx']);
        }

        return $file['tmp_name'];
    }

    private function create_job(string $type, array $data, int $per_batch, array $extra = []): array
    {
        $token   = wp_generate_password(32, false, false);
        $batches = array_chunk(array_values($data), $per_batch);

        $job = array_merge($extra, [
            'type'    => $type,
            'user'    => get_current_user_id(),
            'batches' => $batches,
            'current' => 0,
            'max'     => count($batches) - 1,
            'rows'    => 0,
            'total'   => count($data),
            'errors'  => [],
        ]);

        set_transient('gwi_tagihan_job_' . $token, $job, self::JOB_TTL);

        return [$token, $job];
    }

    /** Ambil job milik user yang sedang login. */
    private function load_job(string $type): array
    {
        $token = preg_replace('/[^A-Za-z0-9]/', '', (string) ($_POST['session_id'] ?? ''));
        $job   = $token !== '' ? get_transient('gwi_tagihan_job_' . $token) : false;

        if (! is_array($job) || $job['type'] !== $type || (int) $job['user'] !== get_current_user_id()) {
            wp_send_json_error(['message' => 'Data proses tidak ditemukan atau sudah kedaluwarsa']);
        }

        return [$token, $job];
    }

    private function finish_or_continue(string $token, array $job, string $done_message)
    {
        if ($job['current'] > $job['max']) {
            delete_transient('gwi_tagihan_job_' . $token);
            wp_send_json_success([
                'message' => $done_message,
                'current' => $job['current'],
                'max'     => $job['max'],
                'rows'    => $job['rows'],
                'total'   => $job['total'],
                'status'  => 'done',
                'errors'  => $job['errors'],
            ]);
        }
    }

    private function respond(string $token, array $job)
    {
        if ($job['current'] > $job['max']) {
            if ($job['type'] === 'import') {
                if (! empty($job['import_id'])) {
                    update_option(\GwiTagihan\Includes\Arsip::LAST_IMPORT_ID, $job['import_id'], false);
                }
                // simpan ringkasan untuk perbandingan dengan impor berikutnya
                \GwiTagihan\Includes\TagihanStats::snapshot();
            }
            $this->finish_or_continue($token, $job, sprintf(
                'Selesai: %d dari %d baris berhasil%s.',
                $job['rows'],
                $job['total'],
                $job['errors'] ? ', ' . count($job['errors']) . ' bermasalah (lihat daftar di bawah)' : ''
            ));
        }

        set_transient('gwi_tagihan_job_' . $token, $job, self::JOB_TTL);

        wp_send_json_success([
            'current' => $job['current'],
            'max'     => $job['max'],
            'rows'    => $job['rows'],
            'total'   => $job['total'],
            'status'  => 'ongoing',
            'errors'  => $job['errors'],
        ]);
    }

    // ------------------------------------------------------------------
    // Import
    // ------------------------------------------------------------------

    public function do_import_tagihan_prepare()
    {
        $this->guard('do_import_tagihan');
        set_time_limit(0);

        try {
            $data = (new ImportTagihanReader($this->uploaded_xlsx()))->prepare()->getData();
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'File tidak bisa dibaca: ' . $e->getMessage()]);
        }

        if (! $data) {
            wp_send_json_error(['message' => 'Tidak ada data di file']);
        }

        // tanda impor: siswa yang tidak ada di file ini bisa diarsipkan
        [$token, $job] = $this->create_job('import', $data, 30, ['import_id' => wp_generate_password(12, false, false)]);

        wp_send_json_success([
            'message'    => 'Data berhasil dipersiapkan, proses import data akan dimulai',
            'current'    => 0,
            'max'        => $job['max'],
            'session_id' => $token,
        ]);
    }

    public function do_import_tagihan_batch()
    {
        $this->guard();
        set_time_limit(0);

        [$token, $job] = $this->load_job('import');
        $this->finish_or_continue($token, $job, 'Import data selesai');

        global $wpdb;
        $table_name = $wpdb->prefix . 'tagihan_va';

        foreach ($job['batches'][$job['current']] as $row) {
            $post_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM $table_name WHERE va = %s", $row['va']));

            $post_meta = [
                GWITAGIHAN_PREFIX . 'tahun_ajaran'            => $row['tahun_ajaran'],
                GWITAGIHAN_PREFIX . 'va'                      => $row['va'],
                GWITAGIHAN_PREFIX . 'nama'                    => $row['nama'] ?: '',
                GWITAGIHAN_PREFIX . 'jenjang'                 => $row['jenjang'] ?: '',
                GWITAGIHAN_PREFIX . 'kelas'                   => $row['kelas'] ?: '',
                GWITAGIHAN_PREFIX . 'start_date'              => $row['start_date'] ?: '',
                GWITAGIHAN_PREFIX . 'end_date'                => $row['end_date'] ?: '',
                GWITAGIHAN_PREFIX . 'tunggakan'               => intval($row['tunggakan']),
                GWITAGIHAN_PREFIX . 'ket_tunggakan'           => $row['ket_tunggakan'] ?: '---',
                GWITAGIHAN_PREFIX . 'up'                      => intval($row['up']),
                GWITAGIHAN_PREFIX . 'uk'                      => intval($row['uk']),
                GWITAGIHAN_PREFIX . 'ut'                      => intval($row['ut']),
                GWITAGIHAN_PREFIX . 'kewajiban_period'        => $row['kewajiban_period'] ?? [],
                GWITAGIHAN_PREFIX . 'bulan_piutang'           => intval($row['bulan_piutang']),
                GWITAGIHAN_PREFIX . 'ket_bulan_piutang'       => $row['ket_bulan_piutang'],
                GWITAGIHAN_PREFIX . 'update_inv_spp'          => intval($row['update_inv_spp']),
                GWITAGIHAN_PREFIX . 'kewajiban_period_total'  => intval($row['kewajiban_period_total']),
                GWITAGIHAN_PREFIX . 'pembayaran_period'       => $row['pembayaran_period'] ?? [],
                GWITAGIHAN_PREFIX . 'pembayaran_period_total' => intval($row['pembayaran_period_total']),
                GWITAGIHAN_PREFIX . 'sisa_kewajiban_total'    => intval($row['sisa_kewajiban_total']),
                GWITAGIHAN_PREFIX . 'email_ortu'              => $row['email_ortu'] ?: '',
                GWITAGIHAN_PREFIX . 'kontak_ortu'             => $row['kontak_ortu'] ?: '',
                GWITAGIHAN_PREFIX . 'import_id'               => (string) ($job['import_id'] ?? ''),
            ];

            if ($post_id) {
                $post_id = wp_update_post([
                    'ID'           => $post_id,
                    'post_title'   => $row['va'] . ' - ' . $row['nama'],
                    'post_content' => '',
                    'post_status'  => 'publish',
                    'post_type'    => 'tagihan',
                ], true);

                if ($post_id && ! is_wp_error($post_id)) {
                    foreach ($post_meta as $key => $value) {
                        update_post_meta($post_id, $key, $value);
                    }

                    wp_after_insert_post($post_id, true, null);
                }
            } else {
                $post_id = wp_insert_post([
                    'post_title'   => $row['va'] . ' - ' . $row['nama'],
                    'post_content' => '',
                    'post_status'  => 'publish',
                    'post_type'    => 'tagihan',
                    'meta_input'   => $post_meta,
                ], true);
            }

            if (is_wp_error($post_id) || ! $post_id) {
                $job['errors'][] = [
                    'row'     => $row['no'] ?? '?',
                    'message' => 'Tidak dapat disimpan ke database' . (is_wp_error($post_id) ? ': ' . $post_id->get_error_message() : '') . '. Pastikan tagihan pembayaran tidak kosong.',
                ];
                continue;
            }

            $job['rows']++;
        }

        $job['current']++;
        $this->respond($token, $job);
    }

    // ------------------------------------------------------------------
    // Broadcast (WhatsApp via Qiscus dan/atau email)
    // ------------------------------------------------------------------

    public function do_broadcast_tagihan_prepare()
    {
        $this->guard('do_broadcast_tagihan');
        set_time_limit(0);

        $title      = sanitize_text_field(wp_unslash($_POST['title'] ?? ''));
        $dry_run    = ! empty($_POST['dry_run']);
        $send_wa    = ! empty($_POST['send_wa']);
        $send_email = ! empty($_POST['send_email']);

        if (! $send_wa && ! $send_email) {
            wp_send_json_error(['message' => 'Pilih minimal satu: WhatsApp atau Email']);
        }

        try {
            $reader = new BroadcastTagihanReader($this->uploaded_xlsx());
            $data   = $reader->data;
            $type   = $reader->type;
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'File tidak bisa dibaca: ' . $e->getMessage()]);
        }

        if (! $data) {
            wp_send_json_error(['message' => 'Tidak ada data di file (kolom VA kosong?)']);
        }

        // file format WhatsApp tidak punya kolom email
        if ($type !== 'email') {
            $send_email = false;
        }

        if ($dry_run) {
            wp_send_json_error(['message' => self::simulate($data, $reader->sheetCounts, $send_wa, $send_email)]);
        }

        // kakak-adik dengan nomor sama dijauhkan urutannya (batas Meta per penerima)
        $data = self::spread_same_phone($data);

        [$token, $job] = $this->create_job('broadcast', $data, 10, [
            'title'      => $title,
            'file_type'  => $type,
            'send_wa'    => $send_wa,
            'send_email' => $send_email,
        ]);

        wp_send_json_success([
            'message'    => 'Data berhasil dipersiapkan, proses broadcast akan dimulai',
            'current'    => 0,
            'max'        => $job['max'],
            'session_id' => $token,
        ]);
    }

    public function do_broadcast_tagihan_batch()
    {
        $this->guard();
        set_time_limit(0);

        [$token, $job] = $this->load_job('broadcast');
        $this->finish_or_continue($token, $job, 'Broadcast selesai');

        $wa_settings = QiscusWhatsApp::settings();
        $email       = new EmailBroadcast();
        // satu pengiriman = satu kelompok di Log Kirim WA
        $batch       = substr($token, 0, 12);

        foreach ($job['batches'][$job['current']] as $row) {
            $data     = self::normalize_row($row);
            $problems = [];

            if ($job['send_wa']) {
                if ($data['phone'] === '') {
                    $problems[] = 'WA: nomor kosong';
                } else {
                    $phoneKey = QiscusWhatsApp::normalize_phone($data['phone']);
                    $lastSent = $job['last_sent'][$phoneKey] ?? 0;

                    // jeda ke nomor yang baru saja dikirimi (pair rate limit Meta ~1 pesan / 6 detik)
                    $wait = self::PAIR_GAP - (microtime(true) - $lastSent);
                    if ($wait > 0) {
                        usleep((int) ($wait * 1000000));
                    }

                    // setiap baris membangun parameternya sendiri, tidak ada sisa dari baris sebelumnya
                    $send = function () use ($data, $wa_settings, $batch) {
                        return QiscusWhatsApp::send(
                            $data['phone'],
                            QiscusWhatsApp::build_vars($data, $wa_settings),
                            (string) $data['va'],
                            QiscusWhatsApp::build_button($data, $wa_settings),
                            ['batch' => $batch, 'nama' => (string) $data['nama']]
                        );
                    };
                    $res = $send();

                    // error 131056 = terlalu cepat ke nomor yang sama: tunggu lalu coba sekali lagi
                    if (! $res['ok'] && strpos($res['message'], '131056') !== false) {
                        sleep(self::PAIR_RETRY_WAIT);
                        $res = $send();
                    }

                    $job['last_sent'][$phoneKey] = microtime(true);
                    if (! $res['ok']) {
                        $problems[] = 'WA: ' . $res['message'];
                    }
                }
            }

            if ($job['send_email']) {
                if (! is_email($data['email_ortu'])) {
                    $problems[] = 'Email: alamat kosong/tidak valid';
                } else {
                    $email->subject    = $job['title'] !== '' ? $job['title'] : 'Informasi Tagihan Sekolah';
                    $email->email      = $data['email_ortu'];
                    $email->view       = 'emails.broadcast';
                    $email->parameters = $data['email_params'];
                    if (! $email->send()) {
                        $problems[] = 'Email: gagal dikirim (cek pengaturan SMTP)';
                    }
                }
            }

            if ($problems) {
                $job['errors'][] = [
                    'row'     => self::row_label($row),
                    'message' => $data['nama'] . ' (VA ' . $data['va'] . ') — ' . implode('; ', $problems),
                ];
            } else {
                $job['rows']++;
            }
        }

        $job['current']++;
        $this->respond($token, $job);
    }

    /**
     * Urutkan ulang supaya baris dengan nomor WA yang sama tidak berdekatan:
     * semua anak pertama tiap nomor dulu, lalu anak kedua, dst.
     * Urutan asli di dalam tiap putaran tetap dipertahankan.
     */
    public static function spread_same_phone(array $rows): array
    {
        $rounds = [];
        $seen   = [];

        foreach (array_values($rows) as $row) {
            $key = QiscusWhatsApp::normalize_phone($row['phone_number'] ?? '');
            $n   = $key === '' ? 0 : ($seen[$key] ?? 0);
            if ($key !== '') {
                $seen[$key] = $n + 1;
            }
            $rounds[$n][] = $row;
        }

        ksort($rounds);
        $out = [];
        foreach ($rounds as $round) {
            foreach ($round as $row) {
                $out[] = $row;
            }
        }

        return $out;
    }

    private static function row_label(array $row): string
    {
        if (! empty($row['_sheet'])) {
            return $row['_sheet'] . ' baris ' . ($row['_row'] ?? '?');
        }

        return (string) (($row['no'] ?? '') !== '' ? $row['no'] : ($row['va'] ?? '?'));
    }

    /** Link sosial media bawaan bila kolom di file kosong. */
    public static function social_defaults(): array
    {
        return [
            'ig'  => 'https://www.instagram.com/skkkjayapura/',
            'fb'  => 'https://www.facebook.com/kalamkudusjayapuraschid',
            'tw'  => 'https://www.twitter.com/skkkjayapura',
            'tk'  => 'https://www.tiktok.com/@skkkjayapura',
            'yt'  => 'https://www.youtube.com/c/SKKKJayapura',
            'web' => home_url('/'),
        ];
    }

    /**
     * Ringkasan tanpa mengirim apa pun: jumlah penerima, masalah data, contoh isi pesan.
     */
    private static function simulate(array $rows, array $sheetCounts, bool $send_wa, bool $send_email): string
    {
        $s        = QiscusWhatsApp::settings();
        $keys     = QiscusWhatsApp::variable_keys($s);
        $badPhone = [];
        $badEmail = 0;
        $phones   = [];

        foreach ($rows as $row) {
            $d = self::normalize_row($row);
            $p = QiscusWhatsApp::normalize_phone($d['phone']);
            if (strlen($p) < 9) {
                $badPhone[] = self::row_label($row);
            } else {
                $phones[$p] = true;
            }
            if ($send_email && ! is_email($d['email_ortu'])) {
                $badEmail++;
            }
        }

        $parts   = [];
        $parts[] = 'SIMULASI — belum ada pesan yang dikirim.';
        $sheets  = [];
        foreach ($sheetCounts as $name => $n) {
            $sheets[] = $name . ': ' . $n;
        }
        $parts[] = count($rows) . ' baris data (' . implode(', ', $sheets) . '), ' . count($phones) . ' nomor WA berbeda.';
        $shared = count($rows) - count($phones) - count($badPhone);
        if ($send_wa && $shared > 0) {
            $parts[] = 'Ada nomor yang menerima lebih dari satu tagihan (kakak-adik): pesannya dikirim terpisah per anak, diberi jarak beberapa detik.';
        }
        $parts[] = 'Akan dikirim lewat: ' . implode(' + ', array_filter([$send_wa ? 'WhatsApp' : '', $send_email ? 'Email' : ''])) . '.';
        if ($send_wa && $badPhone) {
            $parts[] = count($badPhone) . ' nomor WA tidak valid: ' . implode(', ', array_slice($badPhone, 0, 10)) . (count($badPhone) > 10 ? ', ...' : '') . '.';
        }
        if ($send_email && $badEmail) {
            $parts[] = $badEmail . ' baris tanpa email yang valid.';
        }

        $first = self::normalize_row(reset($rows));
        $vars  = QiscusWhatsApp::build_vars($first, $s);
        $shown = [];
        foreach ($vars as $i => $v) {
            $shown[] = '{{' . ($i + 1) . '}} ' . ($keys[$i] ?? '?') . ' = ' . $v;
        }
        $parts[] = 'Contoh baris pertama (' . self::row_label(reset($rows)) . '): ' . implode(' | ', $shown);
        $btn = QiscusWhatsApp::build_button($first, $s);
        if ($btn !== '') {
            $parts[] = 'Tombol URL: {{1}} = ' . $btn;
        }

        return implode(' ', $parts);
    }

    /**
     * Satukan nama kolom file format WhatsApp dan format email.
     */
    public static function normalize_row(array $row): array
    {
        $va = trim((string) ($row['va'] ?? ''));

        $bank = [];
        if (strpos($va, '8616') === 0) {
            $bank = [
                'name'  => 'DANAMON',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/thumb/7/7b/Danamon.svg/2560px-Danamon.svg.png',
            ];
        } elseif (strpos($va, '6826') === 0) {
            $bank = [
                'name'  => 'BCA',
                'image' => 'https://upload.wikimedia.org/wikipedia/commons/5/5c/Bank_Central_Asia.svg',
            ];
        }

        $get = function ($key) use ($row) {
            return isset($row[$key]) && $row[$key] !== null ? $row[$key] : '';
        };

        $email_keys = [
            'thn_ajar', 'va', 'nama', 'kelas', 'tunggakan', 'ket_tunggakan', 'up', 'uk', 'ut', 'dpp',
            'tarif_dpp_per_bln', 'dpp_bln_terutang', 'ket_bulan_dpp', 'jumlah_dpp_terutang',
            'jumlah_kewajiban', 'jumlah_pembayaran', 'sisa_yg_harus_dibayar', 'inv_sd_bulan', 'tgk_inv',
        ];
        $email_params = [];
        foreach ($email_keys as $k) {
            $email_params[$k] = $get($k);
        }
        $email_params['bank'] = $bank;

        $social = [];
        foreach (self::social_defaults() as $key => $default) {
            $social[$key] = trim((string) $get($key)) !== '' ? trim((string) $get($key)) : $default;
        }

        return [
            'va'                => $va,
            'nama'              => trim((string) $get('nama')),
            'kelas'             => trim((string) $get('kelas')),
            'bank'              => $bank['name'] ?? '',
            'bulan'             => $get('inv_sd_bulan') !== '' ? $get('inv_sd_bulan') : $get('bulan'),
            'rp'                => $get('sisa_yg_harus_dibayar') !== '' ? $get('sisa_yg_harus_dibayar') : $get('rp'),
            'thn_ajar'          => $get('thn_ajar'),
            'tunggakan'         => $get('tunggakan'),
            'jumlah_kewajiban'  => $get('jumlah_kewajiban'),
            'jumlah_pembayaran' => $get('jumlah_pembayaran'),
            'phone'             => trim((string) $get('phone_number')),
            'email_ortu'        => trim((string) $get('email_ortu')),
            'email_params'      => $email_params,
        ] + $social;
    }
}
