<?php

namespace GwiTagihan\Admin;

use GwiTagihan\Includes\QiscusWhatsApp;

/**
 * Menu Tagihan -> WhatsApp: pengaturan Qiscus, cek template, kirim tes, riwayat.
 */
class WhatsAppSettings
{
    const CAP = 'manage_options';

    const GROUP = 'gwi_tagihan_wa_group';

    const SLUG = 'gwi-tagihan-whatsapp';

    public function __construct()
    {
        add_action('admin_init', [$this, 'register']);
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_post_gwi_tagihan_wa_test', [$this, 'handle_test']);
        add_action('admin_post_gwi_tagihan_wa_check', [$this, 'handle_check']);
        add_action('admin_post_gwi_tagihan_wa_clear_log', [$this, 'handle_clear_log']);
        add_action('admin_post_gwi_tagihan_wa_webhook', [$this, 'handle_webhook']);
    }

    public function register()
    {
        register_setting(self::GROUP, QiscusWhatsApp::OPTION, [
            'type'              => 'array',
            'sanitize_callback' => [QiscusWhatsApp::class, 'sanitize'],
            'default'           => [],
        ]);
    }

    public function menu()
    {
        add_submenu_page(
            'edit.php?post_type=tagihan',
            'Pengaturan Tagihan',
            'Pengaturan',
            self::CAP,
            self::SLUG,
            [$this, 'render'],
            3
        );
    }

    private function page_url(array $args = []): string
    {
        return add_query_arg(array_merge(['post_type' => 'tagihan', 'page' => self::SLUG], $args), admin_url('edit.php'));
    }

    public function handle_test()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_wa_test');

        $phone = sanitize_text_field(wp_unslash($_POST['phone'] ?? ''));
        $va    = '8616000000000001';
        $data  = [
            'nama'              => 'Contoh Siswa',
            'kelas'             => '7A',
            'va'                => $va,
            'bank'              => 'DANAMON',
            'bulan'             => 'DESEMBER',
            'rp'                => '1500000',
            'thn_ajar'          => '2026/2027',
            'tunggakan'         => '0',
            'jumlah_kewajiban'  => '1500000',
            'jumlah_pembayaran' => '0',
        ];
        $data = array_merge($data, AjaxActions::social_defaults());

        $result = QiscusWhatsApp::send($phone, QiscusWhatsApp::build_vars($data), 'TES', QiscusWhatsApp::build_button($data), ['batch' => 'TES', 'nama' => 'Kirim Tes']);
        set_transient('gwi_tagihan_wa_notice_' . get_current_user_id(), $result, 120);

        wp_safe_redirect($this->page_url(['tab' => 'uji', 'wa_test' => $result['ok'] ? 'ok' : 'fail']));
        exit;
    }

    public function handle_check()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_wa_check');

        set_transient('gwi_tagihan_wa_check_' . get_current_user_id(), QiscusWhatsApp::check_template(), 300);

        wp_safe_redirect($this->page_url(['tab' => 'uji', 'wa_check' => 1]));
        exit;
    }

    public function handle_webhook()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_wa_webhook', '_wpnonce_hook');

        set_transient('gwi_tagihan_wa_hook_' . get_current_user_id(), \GwiTagihan\Includes\WaWebhook::register(), 120);

        wp_safe_redirect($this->page_url(['tab' => 'kredensial', 'wa_hook' => 1]));
        exit;
    }

    public function handle_clear_log()
    {
        if (! current_user_can(self::CAP)) {
            wp_die('Tidak diizinkan', 403);
        }
        check_admin_referer('gwi_tagihan_wa_clear_log');

        delete_option(QiscusWhatsApp::LOG_OPTION);

        wp_safe_redirect($this->page_url(['tab' => 'uji']));
        exit;
    }

    public function render()
    {
        if (! current_user_can(self::CAP)) {
            return;
        }

        $s    = QiscusWhatsApp::settings();
        $opt  = QiscusWhatsApp::OPTION;
        $uid  = get_current_user_id();
        $log  = QiscusWhatsApp::get_log();
        $last = get_option(QiscusWhatsApp::LAST_OPTION);

        $text = function ($key, $label, $desc = '') use ($s, $opt) {
            echo '<tr><th scope="row"><label for="gwi_' . esc_attr($key) . '">' . esc_html($label) . '</label></th><td>';
            echo '<input type="text" id="gwi_' . esc_attr($key) . '" name="' . esc_attr($opt . '[' . $key . ']') . '" class="regular-text" value="' . esc_attr($s[$key]) . '">';
            if ($desc) {
                echo '<p class="description">' . wp_kses_post($desc) . '</p>';
            }
            echo '</td></tr>';
        };
        ?>
        <div class="wrap">
            <h1>Pengaturan Tagihan</h1>
            <?php settings_errors(); ?>
            <?php
            $tabs = ['kredensial' => 'Kredensial Qiscus', 'template' => 'Template WhatsApp', 'kse' => 'Halaman KSE', 'uji' => 'Uji & Riwayat'];
            $tab  = sanitize_key($_GET['tab'] ?? '');
            if (isset($_GET['wa_test']) || isset($_GET['wa_check'])) {
                $tab = 'uji';
            }
            $tab = isset($tabs[$tab]) ? $tab : 'kredensial';
            ?>
            <nav class="nav-tab-wrapper gwi-tabnav" style="margin-bottom:12px">
                <?php foreach ($tabs as $key => $label) { ?>
                    <a href="<?php echo esc_url($this->page_url(['tab' => $key])); ?>" data-tab="<?php echo esc_attr($key); ?>" class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a>
                <?php } ?>
            </nav>

            <?php
            if (isset($_GET['wa_test'])) {
                $n = get_transient('gwi_tagihan_wa_notice_' . $uid);
                delete_transient('gwi_tagihan_wa_notice_' . $uid);
                if ($n) {
                    printf(
                        '<div class="notice notice-%s"><p><strong>Kirim tes %s:</strong> %s</p></div>',
                        $n['ok'] ? 'success' : 'error',
                        $n['ok'] ? 'berhasil' : 'gagal',
                        esc_html($n['message'])
                    );
                }
            }

            if (isset($_GET['wa_hook'])) {
                $h = get_transient('gwi_tagihan_wa_hook_' . $uid);
                delete_transient('gwi_tagihan_wa_hook_' . $uid);
                if ($h) {
                    printf('<div class="notice notice-%s"><p><strong>Webhook:</strong> %s</p></div>', $h['ok'] ? 'success' : 'error', esc_html($h['message']));
                }
            }

            if (isset($_GET['wa_check'])) {
                $c = get_transient('gwi_tagihan_wa_check_' . $uid);
                delete_transient('gwi_tagihan_wa_check_' . $uid);
                if ($c) {
                    $icons = ['ok' => '✔', 'error' => '✘', 'warn' => '!', 'info' => 'ℹ'];
                    echo '<div class="notice notice-' . ($c['ok'] ? 'success' : 'error') . '"><p><strong>Cek Template Qiscus</strong></p><ul>';
                    foreach ($c['items'] as $item) {
                        echo '<li>' . esc_html(($icons[$item[0]] ?? '') . ' ' . $item[1]) . '</li>';
                    }
                    echo '</ul></div>';
                }
            }
            ?>

            <form action="options.php" method="POST">
                <?php settings_fields(self::GROUP); ?>

                <div class="gwi-tab" data-tab="kredensial">
                <h2>Kredensial Qiscus</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Sumber kredensial</th>
                        <td>
                            <label><input type="radio" name="<?php echo esc_attr($opt); ?>[cred_source]" value="uniq" <?php checked($s['cred_source'], 'uniq'); ?> <?php disabled(! QiscusWhatsApp::uniq_available()); ?>>
                                Pakai App ID, Secret Key &amp; server dari plugin UNIQ Form (Register Form → WhatsApp)</label>
                            <?php if (! QiscusWhatsApp::uniq_available()) { ?>
                                <em>(belum ada kredensial Qiscus di UNIQ Form)</em>
                            <?php } ?>
                            <br>
                            <label><input type="radio" name="<?php echo esc_attr($opt); ?>[cred_source]" value="own" <?php checked($s['cred_source'], 'own'); ?>>
                                Isi sendiri di bawah</label>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="gwi_base_url">Server</label></th>
                        <td>
                            <select id="gwi_base_url" name="<?php echo esc_attr($opt); ?>[base_url]">
                                <?php foreach (QiscusWhatsApp::servers() as $val => $label) { ?>
                                    <option value="<?php echo esc_attr($val); ?>" <?php selected($s['base_url'], $val); ?>><?php echo esc_html($label); ?></option>
                                <?php } ?>
                            </select>
                            <p class="description">Diabaikan jika memakai kredensial UNIQ Form.</p>
                        </td>
                    </tr>
                    <?php $text('app_id', 'App ID', 'Diabaikan jika memakai kredensial UNIQ Form.'); ?>
                    <tr>
                        <th scope="row"><label for="gwi_secret_key">Secret Key</label></th>
                        <td>
                            <input type="password" autocomplete="new-password" id="gwi_secret_key" name="<?php echo esc_attr($opt); ?>[secret_key]" class="regular-text" value=""
                                placeholder="<?php echo esc_attr($s['secret_key'] !== '' ? '•••••••• (tersimpan, kosongkan jika tidak diubah)' : ''); ?>">
                            <?php if ($s['secret_key'] !== '') { ?>
                                <label><input type="checkbox" name="<?php echo esc_attr($opt); ?>[secret_key_clear]" value="1"> hapus</label>
                            <?php } ?>
                            <p class="description">Diabaikan jika memakai kredensial UNIQ Form.</p>
                        </td>
                    </tr>
                    <?php $text('channel_id', 'Channel ID', 'Integration → WhatsApp di dashboard Qiscus. Jika kosong dan memakai kredensial UNIQ Form, Channel ID UNIQ Form yang dipakai.'); ?>
                </table>

                <h2>Webhook status pesan</h2>
                <p>Supaya status <em>sampai di HP</em>, <em>dibaca</em> dan <em>gagal</em> tampil di Log Kirim WA, Qiscus perlu mengirim status ke alamat ini:</p>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row">Alamat webhook</th>
                        <td>
                            <input type="text" class="large-text code" readonly value="<?php echo esc_attr(\GwiTagihan\Includes\WaWebhook::url()); ?>" onclick="this.select()">
                            <p class="description">
                                <?php $reg = get_option('gwi_tagihan_wa_webhook_registered'); $last = \GwiTagihan\Includes\WaWebhook::last_event(); ?>
                                <?php echo $reg ? 'Didaftarkan ke Qiscus ' . esc_html(mysql2date('j M Y, H:i', $reg)) . '. ' : 'Belum didaftarkan ke Qiscus. '; ?>
                                <?php echo $last ? 'Status terakhir diterima ' . esc_html(mysql2date('j M Y, H:i', $last)) . '.' : 'Belum ada status yang diterima.'; ?>
                            </p>
                            <p><button type="submit" form="gwi-webhook-form" class="button">Pasang webhook ke Qiscus</button></p>
                            <p class="description">Satu channel WhatsApp hanya punya satu alamat webhook. Jika channel ini sudah dipakai chatbot atau sistem lain, isi alamat lamanya di bawah supaya tetap menerima data.</p>
                        </td>
                    </tr>
                    <?php $text('forward_url', 'Teruskan juga ke (opsional)', 'Semua data webhook dari Qiscus diteruskan ke alamat ini, mis. webhook chatbot yang sudah ada.'); ?>
                </table>
                </div>

                <div class="gwi-tab" data-tab="template">
                <h2>Template WhatsApp</h2>
                <p>Pesan Kirim WA memakai <strong>template WhatsApp yang sudah Approved</strong> di Qiscus (Outbound → WhatsApp Broadcast Template).</p>
                <table class="form-table" role="presentation">
                    <?php
                    $text('template', 'Nama Template');
                    $text('namespace', 'Namespace Template');
                    $text('language', 'Kode Bahasa', 'Biasanya <code>id</code>.');
                    ?>
                    <tr>
                        <th scope="row">Isi variabel</th>
                        <td>
                            <p class="description" style="margin-top:0">Otomatis, tidak perlu diatur. Template harus memakai urutan ini:</p>
                            <ol style="margin:6px 0 0 18px;columns:2;max-width:520px">
                                <?php foreach (QiscusWhatsApp::variable_keys($s) as $k) { ?>
                                    <li><?php echo esc_html(QiscusWhatsApp::fields()[$k] ?? $k); ?></li>
                                <?php } ?>
                            </ol>
                            <p class="description">Tombol URL dinamis diisi No VA: <code><?php echo esc_html(home_url('/tagihan/')); ?>{{1}}</code>. Nominal otomatis 1.500.000, bulan <code>JUN25</code> menjadi <code>JUN 2025</code>.</p>
                        </td>
                    </tr>
                </table>

                </div>

                <div class="gwi-tab" data-tab="kse">
                <h2>Halaman KSE</h2>
                <table class="form-table" role="presentation">
                    <?php $text('admin_wa', 'Nomor WA Admin TU', 'Untuk tombol "Chat Admin TU" di halaman tagihan (KSE). Kosongkan untuk menyembunyikan tombol.'); ?>
                </table>

                </div>

                <div class="gwi-save"><?php submit_button('Simpan Pengaturan'); ?></div>
            </form>
            <form id="gwi-webhook-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" style="display:none">
                <input type="hidden" name="action" value="gwi_tagihan_wa_webhook">
                <?php wp_nonce_field('gwi_tagihan_wa_webhook', '_wpnonce_hook', false); ?>
            </form>

            <div class="gwi-tab" data-tab="uji">
            <h2>Uji</h2>
            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" style="display:inline-block;margin-right:16px">
                <input type="hidden" name="action" value="gwi_tagihan_wa_check">
                <?php wp_nonce_field('gwi_tagihan_wa_check'); ?>
                <?php submit_button('Cek Template Qiscus', 'secondary', 'submit', false); ?>
            </form>

            <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" style="display:inline-block">
                <input type="hidden" name="action" value="gwi_tagihan_wa_test">
                <?php wp_nonce_field('gwi_tagihan_wa_test'); ?>
                <input type="text" name="phone" placeholder="08xxxxxxxxxx" required>
                <?php submit_button('Kirim Tes (data contoh)', 'secondary', 'submit', false); ?>
            </form>

            <?php if (is_array($last) && ! empty($last['time'])) { ?>
                <h3>Permintaan terakhir ke Qiscus</h3>
                <p class="description">Untuk dikirim ke support Qiscus jika ada error. Secret Key tidak ikut tersimpan.</p>
                <textarea class="large-text code" rows="6" readonly><?php
                    echo esc_textarea(
                        'Waktu: ' . $last['time'] . "\nURL: POST " . $last['url'] . "\nBody: " . $last['request'] .
                        "\nHTTP: " . $last['http'] . "\nRespons: " . $last['response']
                    );
                ?></textarea>
            <?php } ?>

            <h2 style="margin-top:28px">Riwayat (<?php echo count($log); ?> terakhir)</h2>
            <p class="description">"Diterima Qiscus" berarti pesan diterima server Qiscus. Jika tetap tidak sampai (kredit habis, nomor tidak ber-WhatsApp), alasannya terlihat di dashboard Qiscus.</p>
            <table class="widefat striped">
                <thead><tr><th>Waktu</th><th>Nomor</th><th>VA / Ref</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                <?php if (! $log) { ?>
                    <tr><td colspan="5">Belum ada.</td></tr>
                <?php } ?>
                <?php foreach ($log as $row) { ?>
                    <tr>
                        <td><?php echo esc_html($row['time']); ?></td>
                        <td><?php echo esc_html($row['phone']); ?></td>
                        <td><?php echo esc_html($row['ref']); ?></td>
                        <td><?php echo $row['ok'] ? '<span style="color:#008a20">Berhasil</span>' : '<span style="color:#d63638">Gagal</span>'; ?></td>
                        <td><?php echo esc_html($row['message']); ?></td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
            <?php if ($log) { ?>
                <form action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="POST" style="margin-top:8px">
                    <input type="hidden" name="action" value="gwi_tagihan_wa_clear_log">
                    <?php wp_nonce_field('gwi_tagihan_wa_clear_log'); ?>
                    <?php submit_button('Kosongkan Riwayat', 'delete small', 'submit', false); ?>
                </form>
            <?php } ?>
            </div>
        </div>
        <script>
        (function () {
            var current = <?php echo wp_json_encode($tab); ?>;
            function show(tab) {
                document.querySelectorAll('.gwi-tab').forEach(function (el) { el.style.display = el.getAttribute('data-tab') === tab ? '' : 'none'; });
                document.querySelectorAll('.gwi-tabnav .nav-tab').forEach(function (a) { a.classList.toggle('nav-tab-active', a.getAttribute('data-tab') === tab); });
                var save = document.querySelector('.gwi-save'); if (save) save.style.display = tab === 'uji' ? 'none' : '';
                var url = new URL(window.location.href); url.searchParams.set('tab', tab);
                ['wa_test', 'wa_check', 'settings-updated'].forEach(function (k) { url.searchParams.delete(k); });
                var ref = document.querySelector('input[name=_wp_http_referer]');
                if (ref) ref.value = url.pathname + url.search;
                return url;
            }
            document.querySelectorAll('.gwi-tabnav .nav-tab').forEach(function (a) {
                a.addEventListener('click', function (e) { e.preventDefault(); var u = show(a.getAttribute('data-tab')); history.replaceState(null, '', u); });
            });
            show(current);
        })();
        </script>
        <?php
    }
}
