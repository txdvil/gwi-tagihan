<?php

namespace GwiTagihan\Includes;

/**
 * Penerima webhook Qiscus untuk status pesan WhatsApp.
 *
 * Alamat: {home_url}/?gwi_wa_webhook={kunci rahasia}
 * Didaftarkan ke Qiscus lewat POST {server}/whatsapp/{app_id}/{channel_id}/settings
 * dengan body {"webhooks":{"url":"..."}} (satu URL per channel).
 *
 * Karena satu channel hanya punya satu URL webhook, payload bisa diteruskan
 * ke URL lain (mis. chatbot yang sebelumnya terpasang) lewat pengaturan
 * "Teruskan juga ke".
 */
class WaWebhook
{
    const SECRET = 'gwi_tagihan_wa_webhook_key';

    const LAST = 'gwi_tagihan_wa_webhook_last';

    public function __construct()
    {
        add_action('init', [$this, 'listen'], 1);
    }

    public static function secret(): string
    {
        $k = (string) get_option(self::SECRET, '');
        if (strlen($k) < 24) {
            $k = wp_generate_password(32, false, false);
            update_option(self::SECRET, $k, false);
        }

        return $k;
    }

    public static function url(): string
    {
        return add_query_arg('gwi_wa_webhook', self::secret(), home_url('/'));
    }

    public static function last_event(): string
    {
        return (string) get_option(self::LAST, '');
    }

    public function listen()
    {
        if (! isset($_GET['gwi_wa_webhook'])) {
            return;
        }
        if (! hash_equals(self::secret(), (string) $_GET['gwi_wa_webhook'])) {
            status_header(403);
            exit;
        }
        if (strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            status_header(200);
            echo 'ok';
            exit;
        }

        $raw  = (string) file_get_contents('php://input');
        $json = json_decode($raw, true);
        $updated = 0;

        if (is_array($json)) {
            foreach (self::statuses($json) as $st) {
                if (! is_array($st) || empty($st['id']) || empty($st['status'])) {
                    continue;
                }
                $note = '';
                if (! empty($st['errors']) && is_array($st['errors'])) {
                    $e = $st['errors'][0] ?? [];
                    $parts = array_filter([
                        isset($e['code']) ? '#' . $e['code'] : '',
                        $e['title'] ?? '',
                        $e['message'] ?? '',
                        $e['error_data']['details'] ?? '',
                    ], 'is_scalar');
                    $note = mb_substr(implode(' - ', array_unique(array_filter($parts, 'strlen'))), 0, 500);
                }
                if (WaMessageLog::update_status((string) $st['id'], (string) $st['status'], $note)) {
                    $updated++;
                }
            }
            update_option(self::LAST, current_time('mysql'), false);
        }

        self::forward($raw);

        status_header(200);
        header('Content-Type: application/json');
        echo wp_json_encode(['ok' => true, 'updated' => $updated]);
        exit;
    }

    /** Payload Qiscus: {statuses:[...]} atau bentuk Cloud API {entry:[{changes:[{value:{statuses:[...]}}]}]}. */
    public static function statuses(array $json): array
    {
        if (isset($json['statuses']) && is_array($json['statuses'])) {
            return $json['statuses'];
        }
        $out = [];
        foreach ((array) ($json['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $ch) {
                foreach ((array) ($ch['value']['statuses'] ?? []) as $st) {
                    $out[] = $st;
                }
            }
        }

        return $out;
    }

    private static function forward(string $raw): void
    {
        $url = (string) (QiscusWhatsApp::settings()['forward_url'] ?? '');
        if ($url === '' || strpos($url, 'gwi_wa_webhook=') !== false) {
            return;
        }
        wp_remote_post($url, [
            'timeout'  => 3,
            'blocking' => false,
            'headers'  => ['Content-Type' => 'application/json'],
            'body'     => $raw,
        ]);
    }

    /**
     * Daftarkan URL webhook plugin ke channel Qiscus.
     *
     * @return array ['ok' => bool, 'message' => string]
     */
    public static function register(): array
    {
        $s = QiscusWhatsApp::effective();
        foreach (['app_id' => 'App ID', 'secret_key' => 'Secret Key', 'channel_id' => 'Channel ID'] as $k => $label) {
            if ((string) $s[$k] === '') {
                return ['ok' => false, 'message' => $label . ' belum diisi.'];
            }
        }

        $endpoint = sprintf('%s/whatsapp/%s/%s/settings', $s['base_url'], rawurlencode($s['app_id']), rawurlencode($s['channel_id']));
        $res = wp_remote_post($endpoint, [
            'timeout' => 20,
            'headers' => [
                'Qiscus-App-Id'     => $s['app_id'],
                'Qiscus-Secret-Key' => $s['secret_key'],
                'Content-Type'      => 'application/json',
            ],
            'body' => wp_json_encode(['webhooks' => ['url' => self::url()]]),
        ]);
        if (is_wp_error($res)) {
            return ['ok' => false, 'message' => 'Koneksi ke Qiscus gagal: ' . $res->get_error_message()];
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $json = json_decode((string) wp_remote_retrieve_body($res), true);
        $set  = is_array($json) ? (string) ($json['webhooks']['url'] ?? '') : '';

        if ($code >= 200 && $code < 300 && $set === self::url()) {
            update_option('gwi_tagihan_wa_webhook_registered', current_time('mysql'), false);

            return ['ok' => true, 'message' => 'Webhook terpasang di channel ' . $s['channel_id'] . '.'];
        }

        return ['ok' => false, 'message' => 'Qiscus membalas HTTP ' . $code . ': ' . mb_substr(wp_strip_all_tags((string) wp_remote_retrieve_body($res)), 0, 300)];
    }
}
