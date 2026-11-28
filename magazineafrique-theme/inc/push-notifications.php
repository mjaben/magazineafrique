<?php
/**
 * Magazine Afrique (MGA) — Native Web Push Engine & Admin Broadcast Dashboard
 *
 * Complete zero-dependency PHP 8+ Web Push implementation supporting:
 * - iOS 16.4+ Safari Home Screen PWA (Apple Web Push / APNs)
 * - Android Chrome / Edge / Samsung Internet (FCM)
 * - Desktop Chrome / Edge / Firefox / Safari
 * - Pure OpenSSL P-256 VAPID (RFC 8292) & aes128gcm Payload Encryption (RFC 8291)
 * - Custom DB storage for subscribed devices & broadcast delivery history
 * - ArtCraft Admin Dashboard under Gazette Desk -> Push Notifications
 * - Optional Auto-Push & Per-Post Editor Metabox for Breaking News
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

define('MGA_PUSH_DB_VERSION', '1.0.0');

/**
 * 1. Create / Verify Database Tables for Push Subscriptions & Broadcast Logs
 */
if (!function_exists('magafrique_push_ensure_tables')) {
    function magafrique_push_ensure_tables() {
        if (get_option('magafrique_push_db_ver') === MGA_PUSH_DB_VERSION) {
            return;
        }

        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $subs_table = $wpdb->prefix . 'magafrique_push_subscriptions';
        $logs_table = $wpdb->prefix . 'magafrique_push_logs';

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        $sql_subs = "CREATE TABLE {$subs_table} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            endpoint_hash CHAR(64) NOT NULL,
            endpoint TEXT NOT NULL,
            p256dh VARCHAR(255) NOT NULL,
            auth VARCHAR(255) NOT NULL,
            platform VARCHAR(20) NOT NULL DEFAULT 'desktop',
            browser VARCHAR(60) NOT NULL DEFAULT 'unknown',
            is_pwa TINYINT(1) NOT NULL DEFAULT 0,
            user_id BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            last_seen_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY endpoint_hash (endpoint_hash),
            KEY platform (platform),
            KEY user_id (user_id)
        ) {$charset_collate};";

        $sql_logs = "CREATE TABLE {$logs_table} (
            id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            title VARCHAR(255) NOT NULL,
            body TEXT NOT NULL,
            url VARCHAR(500) NOT NULL DEFAULT '/',
            image_url VARCHAR(500) NOT NULL DEFAULT '',
            target_platform VARCHAR(30) NOT NULL DEFAULT 'all',
            sent_count INT(11) NOT NULL DEFAULT 0,
            failed_count INT(11) NOT NULL DEFAULT 0,
            pruned_count INT(11) NOT NULL DEFAULT 0,
            sent_by BIGINT(20) UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY created_at (created_at)
        ) {$charset_collate};";

        dbDelta($sql_subs);
        dbDelta($sql_logs);
        update_option('magafrique_push_db_ver', MGA_PUSH_DB_VERSION, false);
    }
    add_action('init', 'magafrique_push_ensure_tables', 5);
}

/**
 * 2. Base64URL & Cryptographic Helpers (RFC 8291 / RFC 8292)
 */
function magafrique_b64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function magafrique_b64url_decode($data) {
    $data = strtr((string) $data, '-_', '+/');
    $rem = strlen($data) % 4;
    if ($rem > 0) {
        $data .= str_repeat('=', 4 - $rem);
    }
    return base64_decode($data);
}

/**
 * Convert OpenSSL P-256 key resource details to exact 65-byte uncompressed raw public key
 */
function magafrique_ec_raw_public_key($key_res) {
    $details = openssl_pkey_get_details($key_res);
    if (!$details || empty($details['ec']['x']) || empty($details['ec']['y'])) {
        return false;
    }
    $x = str_pad($details['ec']['x'], 32, "\0", STR_PAD_LEFT);
    $y = str_pad($details['ec']['y'], 32, "\0", STR_PAD_LEFT);
    return "\x04" . $x . $y;
}

/**
 * Convert raw 65-byte uncompressed P-256 public key into standard PEM SPKI format
 */
function magafrique_raw_p256_to_pem($raw_pub_65) {
    if (strlen($raw_pub_65) !== 65 || $raw_pub_65[0] !== "\x04") {
        return false;
    }
    // Exact ASN.1 DER SubjectPublicKeyInfo header for prime256v1 (P-256)
    $spki_header = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');
    $der = $spki_header . $raw_pub_65;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/**
 * Convert ASN.1 DER ECDSA signature from openssl_sign into 64-byte IEEE P1363 (r || s)
 */
function magafrique_der_sig_to_p1363($der) {
    $offset = 0;
    $len = strlen($der);
    if ($len < 8 || ord($der[$offset++]) !== 0x30) {
        return false;
    }
    $seq_len = ord($der[$offset++]);
    if ($seq_len & 0x80) {
        $offset += ($seq_len & 0x7f);
    }

    if ($offset >= $len || ord($der[$offset++]) !== 0x02) {
        return false;
    }
    $r_len = ord($der[$offset++]);
    $r = substr($der, $offset, $r_len);
    $offset += $r_len;

    if ($offset >= $len || ord($der[$offset++]) !== 0x02) {
        return false;
    }
    $s_len = ord($der[$offset++]);
    $s = substr($der, $offset, $s_len);

    $r = ltrim($r, "\x00");
    $s = ltrim($s, "\x00");

    if (strlen($r) > 32 || strlen($s) > 32) {
        return false;
    }

    return str_pad($r, 32, "\x00", STR_PAD_LEFT) . str_pad($s, 32, "\x00", STR_PAD_LEFT);
}

/**
 * 3. VAPID Key Management (Auto-Generated & Stored in wp_options)
 */
function magafrique_push_generate_vapid_keys($force = false) {
    if (!$force) {
        $pub = get_option('magafrique_vapid_public_key');
        $priv = get_option('magafrique_vapid_private_pem');
        if (!empty($pub) && !empty($priv)) {
            return array(
                'public'  => $pub,
                'private' => $priv,
                'subject' => get_option('magafrique_vapid_subject', 'mailto:' . get_option('admin_email'))
            );
        }
    }

    if (!function_exists('openssl_pkey_new')) {
        return false;
    }

    $res = openssl_pkey_new(array(
        'curve_name'       => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ));

    if (!$res) {
        return false;
    }

    $private_pem = '';
    if (!openssl_pkey_export($res, $private_pem)) {
        return false;
    }

    $raw_pub = magafrique_ec_raw_public_key($res);
    if (!$raw_pub) {
        return false;
    }

    $public_b64 = magafrique_b64url_encode($raw_pub);
    $subject = get_option('magafrique_vapid_subject');
    if (empty($subject)) {
        $admin_email = get_option('admin_email');
        $subject = $admin_email ? 'mailto:' . $admin_email : home_url('/');
    }

    update_option('magafrique_vapid_public_key', $public_b64, false);
    update_option('magafrique_vapid_private_pem', $private_pem, false);
    update_option('magafrique_vapid_subject', $subject, false);

    return array(
        'public'  => $public_b64,
        'private' => $private_pem,
        'subject' => $subject,
    );
}

function magafrique_push_get_public_key() {
    $keys = magafrique_push_generate_vapid_keys(false);
    return ($keys && !empty($keys['public'])) ? $keys['public'] : '';
}

/**
 * 4. Build RFC 8292 VAPID Authorization Header
 */
function magafrique_push_build_vapid_header($endpoint, $keys) {
    $parsed = wp_parse_url($endpoint);
    if (empty($parsed['scheme']) || empty($parsed['host'])) {
        return false;
    }
    $aud = $parsed['scheme'] . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . $parsed['port'] : '');

    $header = magafrique_b64url_encode(wp_json_encode(array(
        'typ' => 'JWT',
        'alg' => 'ES256',
    )));

    $payload = magafrique_b64url_encode(wp_json_encode(array(
        'aud' => $aud,
        'exp' => time() + 43200,
        'sub' => !empty($keys['subject']) ? $keys['subject'] : home_url('/'),
    )));

    $signing_input = $header . '.' . $payload;
    $priv_key = openssl_pkey_get_private($keys['private']);
    if (!$priv_key) {
        return false;
    }

    $der_sig = '';
    if (!openssl_sign($signing_input, $der_sig, $priv_key, OPENSSL_ALGO_SHA256)) {
        return false;
    }

    $raw_sig = magafrique_der_sig_to_p1363($der_sig);
    if (!$raw_sig) {
        return false;
    }

    $jwt = $signing_input . '.' . magafrique_b64url_encode($raw_sig);
    return 'vapid t=' . $jwt . ', k=' . $keys['public'];
}

/**
 * 5. Encrypt Push Payload per RFC 8291 (aes128gcm)
 */
function magafrique_push_encrypt_payload($plaintext, $user_p256dh_b64, $user_auth_b64) {
    if (!function_exists('openssl_pkey_derive') || !function_exists('openssl_encrypt')) {
        return new WP_Error('openssl_missing', 'Server PHP OpenSSL extension with ECDH (openssl_pkey_derive) is required.');
    }

    $ua_pub_raw = magafrique_b64url_decode($user_p256dh_b64);
    $auth_secret = magafrique_b64url_decode($user_auth_b64);

    if (strlen($ua_pub_raw) !== 65 || strlen($auth_secret) < 16) {
        return new WP_Error('invalid_subscription_keys', 'Invalid subscriber p256dh or auth key.');
    }

    $ua_pub_pem = magafrique_raw_p256_to_pem($ua_pub_raw);
    if (!$ua_pub_pem) {
        return new WP_Error('invalid_peer_key', 'Could not convert subscriber public key to PEM.');
    }

    $local_key = openssl_pkey_new(array(
        'curve_name'       => 'prime256v1',
        'private_key_type' => OPENSSL_KEYTYPE_EC,
    ));
    if (!$local_key) {
        return new WP_Error('ephemeral_key_fail', 'Could not generate ephemeral EC key.');
    }

    $as_pub_raw = magafrique_ec_raw_public_key($local_key);
    $shared_secret = @openssl_pkey_derive($ua_pub_pem, $local_key, 32);
    if (!$as_pub_raw || !$shared_secret) {
        return new WP_Error('ecdh_fail', 'ECDH shared secret derivation failed.');
    }
    $shared_secret = str_pad($shared_secret, 32, "\x00", STR_PAD_LEFT);

    $salt = random_bytes(16);

    // RFC 8291 Section 3.3 & 3.4 Key Derivation (HKDF-SHA-256)
    $prk_key = hash_hmac('sha256', $shared_secret, $auth_secret, true);
    $key_info = "WebPush: info\x00" . $ua_pub_raw . $as_pub_raw;
    $ikm = substr(hash_hmac('sha256', $key_info . "\x01", $prk_key, true), 0, 32);

    $prk = hash_hmac('sha256', $ikm, $salt, true);
    $cek = substr(hash_hmac('sha256', "Content-Encoding: aes128gcm\x00\x01", $prk, true), 0, 16);
    $nonce = substr(hash_hmac('sha256', "Content-Encoding: nonce\x00\x01", $prk, true), 0, 12);

    // RFC 8188 single-record aes128gcm content coding (final record delimiter = 0x02)
    $padded = $plaintext . "\x02";
    $tag = '';
    $ciphertext = openssl_encrypt($padded, 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag, '', 16);

    if ($ciphertext === false || strlen($tag) !== 16) {
        return new WP_Error('encrypt_fail', 'AES-128-GCM payload encryption failed.');
    }

    $record_size = pack('N', 4096);
    $id_len = chr(strlen($as_pub_raw)); // 65

    return $salt . $record_size . $id_len . $as_pub_raw . $ciphertext . $tag;
}

/**
 * 6. Deliver Single Encrypted Push Message to an iOS/Android/Desktop Endpoint
 */
function magafrique_push_send_to_device($sub_row, $payload_array, $keys) {
    $endpoint = $sub_row->endpoint;
    $vapid_auth = magafrique_push_build_vapid_header($endpoint, $keys);
    if (!$vapid_auth) {
        return array('status' => 'failed', 'code' => 0, 'error' => 'VAPID signing failed');
    }

    $json_payload = wp_json_encode($payload_array, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    $encrypted_body = magafrique_push_encrypt_payload($json_payload, $sub_row->p256dh, $sub_row->auth);
    if (is_wp_error($encrypted_body)) {
        return array('status' => 'failed', 'code' => 0, 'error' => $encrypted_body->get_error_message());
    }

    $response = wp_remote_post($endpoint, array(
        'timeout'     => 12,
        'redirection' => 0,
        'httpversion' => '1.1',
        'headers'     => array(
            'Authorization'    => $vapid_auth,
            'Content-Type'     => 'application/octet-stream',
            'Content-Encoding' => 'aes128gcm',
            'Content-Length'   => (string) strlen($encrypted_body),
            'TTL'              => '86400',
            'Urgency'          => 'high',
        ),
        'body' => $encrypted_body,
    ));

    if (is_wp_error($response)) {
        return array('status' => 'failed', 'code' => 0, 'error' => $response->get_error_message());
    }

    $code = (int) wp_remote_retrieve_response_code($response);
    if ($code >= 200 && $code < 300) {
        return array('status' => 'sent', 'code' => $code);
    }
    if ($code === 404 || $code === 410) {
        return array('status' => 'expired', 'code' => $code);
    }

    return array(
        'status' => 'failed',
        'code'   => $code,
        'error'  => wp_remote_retrieve_body($response),
    );
}

/**
 * 7. Broadcast Push Notification to Matching Devices & Log Results
 */
function magafrique_push_broadcast($args) {
    global $wpdb;
    magafrique_push_ensure_tables();

    $keys = magafrique_push_generate_vapid_keys(false);
    if (!$keys) {
        return new WP_Error('vapid_unavailable', 'VAPID keys could not be generated. Ensure PHP OpenSSL extension is active.');
    }

    $title = sanitize_text_field($args['title'] ?? 'MGA — Breaking News');
    $body = sanitize_textarea_field($args['body'] ?? '');
    $url = esc_url_raw($args['url'] ?? home_url('/'));
    $image_url = !empty($args['image_url']) ? esc_url_raw($args['image_url']) : '';
    $target = sanitize_key($args['target_platform'] ?? 'all');

    if (empty($title) || empty($body)) {
        return new WP_Error('missing_fields', 'Notification title and message body are required.');
    }

    $subs_table = $wpdb->prefix . 'magafrique_push_subscriptions';
    $logs_table = $wpdb->prefix . 'magafrique_push_logs';

    $where = '1=1';
    if ($target === 'ios') {
        $where = $wpdb->prepare('platform = %s', 'ios');
    } elseif ($target === 'android') {
        $where = $wpdb->prepare('platform = %s', 'android');
    } elseif ($target === 'mobile') {
        $where = "platform IN ('ios', 'android')";
    } elseif ($target === 'desktop') {
        $where = $wpdb->prepare('platform = %s', 'desktop');
    }

    $devices = $wpdb->get_results("SELECT * FROM {$subs_table} WHERE {$where} ORDER BY id DESC");
    $icon_url = get_theme_file_uri('/assets/images/icon-192.png');

    $payload = array(
        'title' => $title,
        'body'  => $body,
        'url'   => $url ?: home_url('/'),
        'icon'  => $icon_url,
        'badge' => $icon_url,
        'image' => $image_url,
        'tag'   => 'mga-push-' . time(),
    );

    $sent = 0;
    $failed = 0;
    $pruned = 0;
    $last_error = '';

    if (!empty($devices)) {
        foreach ($devices as $device) {
            $res = magafrique_push_send_to_device($device, $payload, $keys);
            if ($res['status'] === 'sent') {
                $sent++;
            } elseif ($res['status'] === 'expired') {
                $pruned++;
                $wpdb->delete($subs_table, array('id' => (int) $device->id), array('%d'));
            } else {
                $failed++;
                if (!empty($res['error'])) {
                    $last_error = 'HTTP ' . $res['code'] . ': ' . substr(wp_strip_all_tags($res['error']), 0, 140);
                }
            }
        }
    }

    $wpdb->insert(
        $logs_table,
        array(
            'title'           => $title,
            'body'            => $body,
            'url'             => $url ?: home_url('/'),
            'image_url'       => $image_url,
            'target_platform' => $target,
            'sent_count'      => $sent,
            'failed_count'    => $failed,
            'pruned_count'    => $pruned,
            'sent_by'         => get_current_user_id(),
            'created_at'      => current_time('mysql'),
        ),
        array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%d', '%d', '%s')
    );

    return array(
        'total_targeted' => is_array($devices) ? count($devices) : 0,
        'sent'           => $sent,
        'failed'         => $failed,
        'pruned'         => $pruned,
        'last_error'     => $last_error,
    );
}

/**
 * 8. Public AJAX Endpoints: Subscribe & Unsubscribe Devices (iOS / Android / Desktop)
 */
function magafrique_ajax_push_subscribe() {
    check_ajax_referer('magafrique_pwa_nonce', 'nonce');
    magafrique_push_ensure_tables();

    $endpoint = isset($_POST['endpoint']) ? esc_url_raw(wp_unslash($_POST['endpoint'])) : '';
    $p256dh = isset($_POST['p256dh']) ? sanitize_text_field(wp_unslash($_POST['p256dh'])) : '';
    $auth = isset($_POST['auth']) ? sanitize_text_field(wp_unslash($_POST['auth'])) : '';
    $platform = isset($_POST['platform']) ? sanitize_key(wp_unslash($_POST['platform'])) : 'desktop';
    $browser = isset($_POST['browser']) ? sanitize_text_field(wp_unslash($_POST['browser'])) : 'Browser';
    $is_pwa = !empty($_POST['is_pwa']) && $_POST['is_pwa'] === '1' ? 1 : 0;

    if (empty($endpoint) || empty($p256dh) || empty($auth)) {
        wp_send_json_error(array('message' => 'Missing push subscription fields.'));
    }

    if (!in_array($platform, array('ios', 'android', 'desktop'), true)) {
        $platform = 'desktop';
    }

    // Double-check Apple / Android push host detection as authoritative platform fallback
    if (stripos($endpoint, 'web.push.apple.com') !== false) {
        $platform = 'ios';
    }

    global $wpdb;
    $subs_table = $wpdb->prefix . 'magafrique_push_subscriptions';
    $hash = hash('sha256', $endpoint);
    $now = current_time('mysql');
    $user_id = get_current_user_id();

    $existing_id = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$subs_table} WHERE endpoint_hash = %s",
        $hash
    ));

    if ($existing_id) {
        $wpdb->update(
            $subs_table,
            array(
                'endpoint'     => $endpoint,
                'p256dh'       => $p256dh,
                'auth'         => $auth,
                'platform'     => $platform,
                'browser'      => substr($browser, 0, 60),
                'is_pwa'       => $is_pwa,
                'user_id'      => $user_id,
                'last_seen_at' => $now,
            ),
            array('id' => (int) $existing_id),
            array('%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s'),
            array('%d')
        );
    } else {
        $wpdb->insert(
            $subs_table,
            array(
                'endpoint_hash' => $hash,
                'endpoint'      => $endpoint,
                'p256dh'        => $p256dh,
                'auth'          => $auth,
                'platform'      => $platform,
                'browser'       => substr($browser, 0, 60),
                'is_pwa'        => $is_pwa,
                'user_id'       => $user_id,
                'created_at'    => $now,
                'last_seen_at'  => $now,
            ),
            array('%s', '%s', '%s', '%s', '%s', '%s', '%d', '%d', '%s', '%s')
        );
    }

    wp_send_json_success(array(
        'message'  => 'Subscribed to MGA Breaking News push alerts.',
        'platform' => $platform,
    ));
}
add_action('wp_ajax_magafrique_push_subscribe', 'magafrique_ajax_push_subscribe');
add_action('wp_ajax_nopriv_magafrique_push_subscribe', 'magafrique_ajax_push_subscribe');

function magafrique_ajax_push_unsubscribe() {
    check_ajax_referer('magafrique_pwa_nonce', 'nonce');
    $endpoint = isset($_POST['endpoint']) ? esc_url_raw(wp_unslash($_POST['endpoint'])) : '';
    if (empty($endpoint)) {
        wp_send_json_error(array('message' => 'Missing endpoint.'));
    }

    global $wpdb;
    $subs_table = $wpdb->prefix . 'magafrique_push_subscriptions';
    $wpdb->delete($subs_table, array('endpoint_hash' => hash('sha256', $endpoint)), array('%s'));
    wp_send_json_success(array('message' => 'Unsubscribed.'));
}
add_action('wp_ajax_magafrique_push_unsubscribe', 'magafrique_ajax_push_unsubscribe');
add_action('wp_ajax_nopriv_magafrique_push_unsubscribe', 'magafrique_ajax_push_unsubscribe');

/**
 * 9. Admin AJAX Endpoints: Send Broadcast, Delete Device, Regenerate Keys, Save Settings
 */
function magafrique_ajax_admin_push_send() {
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(array('message' => 'Insufficient permissions.'));
    }
    check_ajax_referer('magafrique_push_admin_nonce', 'nonce');

    $result = magafrique_push_broadcast(array(
        'title'           => wp_unslash($_POST['title'] ?? ''),
        'body'            => wp_unslash($_POST['body'] ?? ''),
        'url'             => wp_unslash($_POST['url'] ?? home_url('/')),
        'image_url'       => wp_unslash($_POST['image_url'] ?? ''),
        'target_platform' => wp_unslash($_POST['target_platform'] ?? 'all'),
    ));

    if (is_wp_error($result)) {
        wp_send_json_error(array('message' => $result->get_error_message()));
    }

    wp_send_json_success($result);
}
add_action('wp_ajax_magafrique_push_send', 'magafrique_ajax_admin_push_send');

function magafrique_ajax_admin_push_delete_device() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions.'));
    }
    check_ajax_referer('magafrique_push_admin_nonce', 'nonce');

    $device_id = isset($_POST['device_id']) ? absint($_POST['device_id']) : 0;
    if (!$device_id) {
        wp_send_json_error(array('message' => 'Invalid device ID.'));
    }

    global $wpdb;
    $wpdb->delete($wpdb->prefix . 'magafrique_push_subscriptions', array('id' => $device_id), array('%d'));
    wp_send_json_success(array('deleted' => $device_id));
}
add_action('wp_ajax_magafrique_push_delete_device', 'magafrique_ajax_admin_push_delete_device');

function magafrique_ajax_admin_push_settings() {
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Insufficient permissions.'));
    }
    check_ajax_referer('magafrique_push_admin_nonce', 'nonce');

    $auto_push = !empty($_POST['auto_push_on_publish']) && $_POST['auto_push_on_publish'] === '1' ? '1' : '0';
    $subject = isset($_POST['vapid_subject']) ? sanitize_text_field(wp_unslash($_POST['vapid_subject'])) : '';

    update_option('magafrique_push_auto_publish', $auto_push, false);
    if (!empty($subject)) {
        update_option('magafrique_vapid_subject', $subject, false);
    }

    if (!empty($_POST['regenerate_vapid']) && $_POST['regenerate_vapid'] === '1') {
        magafrique_push_generate_vapid_keys(true);
    }

    wp_send_json_success(array(
        'message'    => 'Push notification settings saved.',
        'public_key' => magafrique_push_get_public_key(),
    ));
}
add_action('wp_ajax_magafrique_push_save_settings', 'magafrique_ajax_admin_push_settings');

/**
 * 10. Optional Per-Post Editor Metabox & Auto-Push on Breaking News Publish
 */
add_action('add_meta_boxes', function () {
    add_meta_box(
        'magafrique_push_post_box',
        'MGA Breaking News Push (iOS & Android)',
        function ($post) {
            wp_nonce_field('magafrique_post_push_meta', 'magafrique_post_push_nonce');
            $already_sent = get_post_meta($post->ID, '_magafrique_push_sent', true);
            $auto_default = get_option('magafrique_push_auto_publish', '0') === '1';
            $checked = ($post->post_status !== 'publish' && $auto_default && !$already_sent);
            ?>
            <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;">
                <input type="checkbox" name="magafrique_send_push_on_publish" value="1" <?php checked($checked); ?> />
                <span><strong>Send push alert on publish</strong><br><small style="opacity:0.75;">Notifies all subscribed iOS &amp; Android MGA readers immediately.</small></span>
            </label>
            <?php if ($already_sent) : ?>
                <p style="margin:8px 0 0;font-size:11px;color:#10B981;">✓ Push already dispatched on <?php echo esc_html($already_sent); ?></p>
            <?php endif;
        },
        'post',
        'side',
        'high'
    );
});

add_action('transition_post_status', function ($new_status, $old_status, $post) {
    if ($new_status !== 'publish' || $post->post_type !== 'post') {
        return;
    }
    if (get_post_meta($post->ID, '_magafrique_push_sent', true)) {
        return;
    }

    $manual_checked = (
        isset($_POST['magafrique_post_push_nonce']) &&
        wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['magafrique_post_push_nonce'])), 'magafrique_post_push_meta') &&
        !empty($_POST['magafrique_send_push_on_publish'])
    );
    $auto_enabled = ($old_status !== 'publish' && get_option('magafrique_push_auto_publish', '0') === '1');

    if (!$manual_checked && !$auto_enabled) {
        return;
    }

    $excerpt = !empty($post->post_excerpt)
        ? wp_strip_all_tags($post->post_excerpt)
        : wp_trim_words(wp_strip_all_tags(strip_shortcodes($post->post_content)), 20, '...');

    $thumb = has_post_thumbnail($post->ID) ? get_the_post_thumbnail_url($post->ID, 'magazine-card') : '';

    $res = magafrique_push_broadcast(array(
        'title'           => 'MGA Breaking: ' . html_entity_decode(get_the_title($post->ID), ENT_QUOTES, 'UTF-8'),
        'body'            => html_entity_decode($excerpt, ENT_QUOTES, 'UTF-8'),
        'url'             => get_permalink($post->ID),
        'image_url'       => $thumb ?: '',
        'target_platform' => 'all',
    ));

    if (!is_wp_error($res)) {
        update_post_meta($post->ID, '_magafrique_push_sent', current_time('mysql'));
    }
}, 20, 3);

/**
 * 11. Register Admin Submenu Page Under Gazette Desk -> Push Notifications
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'magazineafrique-desk',
        'Push Notifications — MGA Breaking News',
        'Push Notifications',
        'edit_posts',
        'magazineafrique-push',
        'magafrique_render_push_admin_dashboard'
    );
}, 25);

/**
 * 12. Render ArtCraft Push Notifications Command Dashboard
 */
function magafrique_render_push_admin_dashboard() {
    if (!current_user_can('edit_posts')) {
        wp_die('You do not have permission to access this page.');
    }

    global $wpdb;
    magafrique_push_ensure_tables();
    $vapid_pub = magafrique_push_get_public_key();
    $vapid_subject = get_option('magafrique_vapid_subject', 'mailto:' . get_option('admin_email'));
    $auto_publish = get_option('magafrique_push_auto_publish', '0') === '1';

    $subs_table = $wpdb->prefix . 'magafrique_push_subscriptions';
    $logs_table = $wpdb->prefix . 'magafrique_push_logs';

    $total_devices = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$subs_table}");
    $ios_count     = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$subs_table} WHERE platform = 'ios'");
    $android_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$subs_table} WHERE platform = 'android'");
    $desktop_count = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$subs_table} WHERE platform = 'desktop'");
    $total_logs    = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$logs_table}");

    $recent_logs = $wpdb->get_results("SELECT * FROM {$logs_table} ORDER BY id DESC LIMIT 15");
    $recent_devices = $wpdb->get_results("SELECT * FROM {$subs_table} ORDER BY last_seen_at DESC LIMIT 20");
    $recent_posts = get_posts(array(
        'post_type'      => 'post',
        'post_status'    => 'publish',
        'posts_per_page' => 15,
    ));

    $openssl_ok = function_exists('openssl_pkey_new') && function_exists('openssl_pkey_derive') && function_exists('openssl_encrypt');
    $nonce = wp_create_nonce('magafrique_push_admin_nonce');
    $icon_url = get_theme_file_uri('/assets/images/icon-192.png');
    ?>
    <div class="wrap mga-push-dashboard">
        <style>
            .mga-push-dashboard { max-width: 1280px; margin: 20px auto 40px; color: #FAF7F2; font-family: 'Archivo', -apple-system, BlinkMacSystemFont, sans-serif; }
            .mga-push-header { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; padding-bottom: 1.25rem; border-bottom: 1px solid rgba(255,255,255,0.12); }
            .mga-push-eyebrow { font-family: 'Geist Mono', monospace; font-size: 11px; font-weight: 700; letter-spacing: 0.14em; color: #FBBF24; text-transform: uppercase; margin-bottom: 4px; display: block; }
            .mga-push-header h1 { margin: 0; font-size: 26px; font-weight: 800; color: #FAF7F2; padding: 0; }
            .mga-push-pill-row { display: flex; gap: 8px; flex-wrap: wrap; }
            .mga-status-pill { font-family: 'Geist Mono', monospace; font-size: 11px; font-weight: 700; padding: 6px 10px; border-radius: 4px; background: #18181B; border: 1px solid rgba(255,255,255,0.14); color: #E4E4E7; }
            .mga-status-pill.ok { border-color: rgba(16,185,129,0.45); color: #34D399; }
            .mga-status-pill.warn { border-color: rgba(245,158,11,0.5); color: #FBBF24; }

            .mga-kpi-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 22px; }
            @media (max-width: 1024px) { .mga-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
            .mga-kpi-card { background: #141416; border: 1px solid rgba(255,255,255,0.12); border-radius: 6px; padding: 16px 18px; position: relative; }
            .mga-kpi-label { font-family: 'Geist Mono', monospace; font-size: 10px; letter-spacing: 0.12em; text-transform: uppercase; color: #A1A1AA; margin-bottom: 6px; }
            .mga-kpi-val { font-size: 28px; font-weight: 800; color: #FAF7F2; line-height: 1.1; }
            .mga-kpi-sub { font-size: 11px; color: #71717A; margin-top: 4px; }

            .mga-main-grid { display: grid; grid-template-columns: 1.35fr 1fr; gap: 20px; margin-bottom: 24px; align-items: start; }
            @media (max-width: 1024px) { .mga-main-grid { grid-template-columns: 1fr; } }
            .mga-panel { background: #141416; border: 1px solid rgba(255,255,255,0.14); border-radius: 6px; padding: 20px 22px; margin-bottom: 20px; }
            .mga-panel-title { font-size: 15px; font-weight: 800; color: #FAF7F2; margin: 0 0 4px; }
            .mga-panel-desc { font-size: 12.5px; color: #A1A1AA; margin: 0 0 16px; }

            .mga-field { margin-bottom: 14px; }
            .mga-field label { display: block; font-family: 'Geist Mono', monospace; font-size: 11px; font-weight: 700; letter-spacing: 0.08em; text-transform: uppercase; color: #D4D4D8; margin-bottom: 6px; }
            .mga-field input[type="text"],
            .mga-field input[type="url"],
            .mga-field select,
            .mga-field textarea { width: 100%; background: #0C0C0E !important; color: #FAF7F2 !important; border: 1px solid rgba(255,255,255,0.18) !important; border-radius: 4px !important; padding: 9px 12px !important; font-size: 13.5px !important; box-sizing: border-box; }
            .mga-field input:focus, .mga-field select:focus, .mga-field textarea:focus { border-color: #FBBF24 !important; outline: none !important; box-shadow: 0 0 0 2px rgba(251,191,36,0.2) !important; }
            .mga-row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
            @media (max-width: 640px) { .mga-row-2 { grid-template-columns: 1fr; } }

            .mga-btn-primary { display: inline-flex; align-items: center; gap: 8px; padding: 11px 20px; background: #B45309; color: #FFFFFF; border: 1px solid #F59E0B; border-radius: 4px; font-family: 'Geist Mono', monospace; font-size: 12px; font-weight: 800; letter-spacing: 0.08em; text-transform: uppercase; cursor: pointer; transition: all 0.15s ease; }
            .mga-btn-primary:hover:not(:disabled) { background: #D97706; }
            .mga-btn-primary:disabled { opacity: 0.55; cursor: wait; }
            .mga-btn-secondary { display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; background: #1F1F23; color: #E4E4E7; border: 1px solid rgba(255,255,255,0.18); border-radius: 4px; font-family: 'Geist Mono', monospace; font-size: 11px; font-weight: 700; cursor: pointer; }
            .mga-btn-secondary:hover { border-color: #FBBF24; color: #FBBF24; }
            .mga-btn-danger { background: rgba(225,29,72,0.15); color: #FDA4AF; border: 1px solid rgba(225,29,72,0.4); padding: 4px 8px; border-radius: 3px; font-size: 11px; cursor: pointer; }

            .mga-send-feedback { margin-top: 12px; padding: 10px 14px; border-radius: 4px; font-family: 'Geist Mono', monospace; font-size: 12px; display: none; }
            .mga-send-feedback.success { display: block; background: rgba(16,185,129,0.14); border: 1px solid rgba(16,185,129,0.45); color: #6EE7B7; }
            .mga-send-feedback.error { display: block; background: rgba(225,29,72,0.14); border: 1px solid rgba(225,29,72,0.45); color: #FDA4AF; }

            /* Live iOS & Android Notification Previews */
            .mga-preview-stack { display: flex; flex-direction: column; gap: 14px; }
            .mga-preview-label { font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 700; letter-spacing: 0.12em; text-transform: uppercase; color: #A1A1AA; margin-bottom: 6px; }
            .mga-ios-notif { background: rgba(36, 36, 40, 0.92); border: 1px solid rgba(255,255,255,0.14); border-radius: 16px; padding: 12px 14px; display: flex; gap: 11px; align-items: flex-start; box-shadow: 0 10px 28px rgba(0,0,0,0.4); }
            .mga-ios-notif img.mga-prev-icon { width: 38px; height: 38px; border-radius: 9px; flex-shrink: 0; }
            .mga-android-notif { background: #1E1F22; border: 1px solid rgba(255,255,255,0.12); border-radius: 14px; padding: 12px 14px; box-shadow: 0 8px 22px rgba(0,0,0,0.35); }
            .mga-android-top { display: flex; align-items: center; gap: 6px; font-size: 11px; color: #A1A1AA; margin-bottom: 6px; }
            .mga-android-top img { width: 16px; height: 16px; border-radius: 3px; }
            .mga-prev-head { display: flex; justify-content: space-between; align-items: baseline; gap: 8px; }
            .mga-prev-title { font-size: 13.5px; font-weight: 700; color: #FFFFFF; line-height: 1.3; }
            .mga-prev-time { font-size: 11px; color: #A1A1AA; white-space: nowrap; }
            .mga-prev-body { font-size: 12.5px; color: #D4D4D8; line-height: 1.4; margin-top: 3px; word-break: break-word; }
            .mga-prev-banner { width: 100%; max-height: 140px; object-fit: cover; border-radius: 8px; margin-top: 8px; display: none; }

            .mga-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
            .mga-table th { text-align: left; font-family: 'Geist Mono', monospace; font-size: 10px; letter-spacing: 0.1em; text-transform: uppercase; color: #A1A1AA; padding: 10px 10px; border-bottom: 1px solid rgba(255,255,255,0.14); }
            .mga-table td { padding: 10px 10px; border-bottom: 1px solid rgba(255,255,255,0.07); color: #E4E4E7; vertical-align: middle; }
            .mga-badge { display: inline-block; font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 700; padding: 2px 7px; border-radius: 3px; text-transform: uppercase; }
            .mga-badge-ios { background: rgba(255,255,255,0.12); color: #FFFFFF; }
            .mga-badge-android { background: rgba(16,185,129,0.16); color: #34D399; }
            .mga-badge-desktop { background: rgba(251,191,36,0.15); color: #FBBF24; }
            .mga-badge-pwa { background: rgba(180,83,9,0.28); color: #FDE68A; margin-left: 4px; }
            .mga-code-box { font-family: 'Geist Mono', monospace; font-size: 11px; background: #0C0C0E; border: 1px solid rgba(255,255,255,0.14); padding: 8px 10px; border-radius: 4px; color: #FBBF24; word-break: break-all; }
        </style>

        <!-- Header -->
        <div class="mga-push-header">
            <div>
                <span class="mga-push-eyebrow">MGA · BREAKING NEWS WEB PUSH CONSOLE</span>
                <h1>Push Notifications Dashboard (iOS &amp; Android)</h1>
            </div>
            <div class="mga-push-pill-row">
                <span class="mga-status-pill <?php echo $openssl_ok ? 'ok' : 'warn'; ?>">
                    <?php echo $openssl_ok ? '● OpenSSL ECDH Ready' : '▲ OpenSSL ECDH Missing'; ?>
                </span>
                <span class="mga-status-pill ok">● App: MGA</span>
                <span class="mga-status-pill ok">● Root /sw.js Active</span>
            </div>
        </div>

        <!-- KPI Metrics Row -->
        <div class="mga-kpi-grid">
            <div class="mga-kpi-card">
                <div class="mga-kpi-label">Active Subscribers</div>
                <div class="mga-kpi-val" id="mga-kpi-total"><?php echo esc_html($total_devices); ?></div>
                <div class="mga-kpi-sub">All push-enabled devices</div>
            </div>
            <div class="mga-kpi-card">
                <div class="mga-kpi-label">iOS Devices (APNs)</div>
                <div class="mga-kpi-val"><?php echo esc_html($ios_count); ?></div>
                <div class="mga-kpi-sub">iPhone &amp; iPad PWA (16.4+)</div>
            </div>
            <div class="mga-kpi-card">
                <div class="mga-kpi-label">Android Devices (FCM)</div>
                <div class="mga-kpi-val"><?php echo esc_html($android_count); ?></div>
                <div class="mga-kpi-sub">Chrome, Edge &amp; PWA</div>
            </div>
            <div class="mga-kpi-card">
                <div class="mga-kpi-label">Desktop Browsers</div>
                <div class="mga-kpi-val"><?php echo esc_html($desktop_count); ?></div>
                <div class="mga-kpi-sub">Windows, macOS &amp; Linux</div>
            </div>
            <div class="mga-kpi-card">
                <div class="mga-kpi-label">Broadcasts Sent</div>
                <div class="mga-kpi-val"><?php echo esc_html($total_logs); ?></div>
                <div class="mga-kpi-sub">Logged Breaking News pushes</div>
            </div>
        </div>

        <!-- Main Composer + Live Preview Grid -->
        <div class="mga-main-grid">
            <!-- Left: Broadcast Composer -->
            <div class="mga-panel">
                <h2 class="mga-panel-title">Send Breaking News Push Broadcast</h2>
                <p class="mga-panel-desc">Compose a push notification or pick a recent article to auto-fill title, summary, link, and image.</p>

                <form id="mga-push-compose-form">
                    <div class="mga-field">
                        <label for="mga-quick-post">Quick-Fill From Published Article (Optional)</label>
                        <select id="mga-quick-post">
                            <option value="">— Select an article to auto-fill —</option>
                            <?php foreach ($recent_posts as $rp) :
                                $rp_excerpt = !empty($rp->post_excerpt)
                                    ? wp_strip_all_tags($rp->post_excerpt)
                                    : wp_trim_words(wp_strip_all_tags(strip_shortcodes($rp->post_content)), 18, '...');
                                $rp_img = has_post_thumbnail($rp->ID) ? get_the_post_thumbnail_url($rp->ID, 'magazine-card') : '';
                            ?>
                                <option
                                    value="<?php echo esc_attr($rp->ID); ?>"
                                    data-title="<?php echo esc_attr(html_entity_decode(get_the_title($rp->ID), ENT_QUOTES, 'UTF-8')); ?>"
                                    data-body="<?php echo esc_attr(html_entity_decode($rp_excerpt, ENT_QUOTES, 'UTF-8')); ?>"
                                    data-url="<?php echo esc_url(get_permalink($rp->ID)); ?>"
                                    data-img="<?php echo esc_url($rp_img ?: ''); ?>"
                                >
                                    <?php echo esc_html(get_the_date('M j', $rp->ID) . ' — ' . wp_trim_words(get_the_title($rp->ID), 12)); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="mga-field">
                        <label for="mga-push-title">Notification Title *</label>
                        <input type="text" id="mga-push-title" name="title" placeholder="BREAKING: Major Pan-African Development..." maxlength="120" required />
                    </div>

                    <div class="mga-field">
                        <label for="mga-push-body">Message Body *</label>
                        <textarea id="mga-push-body" name="body" rows="3" placeholder="Concise breaking news summary that appears on iOS &amp; Android lock screens..." maxlength="240" required></textarea>
                    </div>

                    <div class="mga-row-2">
                        <div class="mga-field">
                            <label for="mga-push-url">Destination URL</label>
                            <input type="url" id="mga-push-url" name="url" value="<?php echo esc_url(home_url('/')); ?>" placeholder="https://magazineafrique.org/..." />
                        </div>
                        <div class="mga-field">
                            <label for="mga-push-target">Target Audience</label>
                            <select id="mga-push-target" name="target_platform">
                                <option value="all">All Devices (iOS + Android + Desktop — <?php echo esc_html($total_devices); ?>)</option>
                                <option value="mobile">Mobile Only (iOS + Android — <?php echo esc_html($ios_count + $android_count); ?>)</option>
                                <option value="ios">iOS Only (<?php echo esc_html($ios_count); ?>)</option>
                                <option value="android">Android Only (<?php echo esc_html($android_count); ?>)</option>
                                <option value="desktop">Desktop Only (<?php echo esc_html($desktop_count); ?>)</option>
                            </select>
                        </div>
                    </div>

                    <div class="mga-field">
                        <label for="mga-push-image">Rich Banner Image URL (Optional)</label>
                        <input type="url" id="mga-push-image" name="image_url" placeholder="https://magazineafrique.org/wp-content/uploads/..." />
                    </div>

                    <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:8px;">
                        <button type="submit" id="mga-push-send-btn" class="mga-btn-primary">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                            Send Push Broadcast
                        </button>
                        <button type="button" id="mga-push-clear-btn" class="mga-btn-secondary">Clear Form</button>
                    </div>

                    <div id="mga-send-feedback" class="mga-send-feedback"></div>
                </form>
            </div>

            <!-- Right: Live iOS / Android Lockscreen Previews + VAPID Settings -->
            <div>
                <div class="mga-panel">
                    <h2 class="mga-panel-title">Live Lockscreen Preview</h2>
                    <p class="mga-panel-desc">How your Breaking News dispatch renders on iOS (MGA PWA) and Android.</p>

                    <div class="mga-preview-stack">
                        <div>
                            <div class="mga-preview-label">iOS Lockscreen (MGA Home Screen App)</div>
                            <div class="mga-ios-notif">
                                <img src="<?php echo esc_url($icon_url); ?>" alt="MGA" class="mga-prev-icon" />
                                <div style="flex:1;min-width:0;">
                                    <div class="mga-prev-head">
                                        <span class="mga-prev-title" id="mga-prev-ios-title">MGA — Breaking News</span>
                                        <span class="mga-prev-time">now</span>
                                    </div>
                                    <div class="mga-prev-body" id="mga-prev-ios-body">Type a message to preview your breaking news alert...</div>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="mga-preview-label">Android Notification Shade (Chrome / MGA PWA)</div>
                            <div class="mga-android-notif">
                                <div class="mga-android-top">
                                    <img src="<?php echo esc_url($icon_url); ?>" alt="MGA" />
                                    <span><strong>MGA</strong> · magazineafrique.org · now</span>
                                </div>
                                <div class="mga-prev-title" id="mga-prev-and-title">MGA — Breaking News</div>
                                <div class="mga-prev-body" id="mga-prev-and-body">Type a message to preview your breaking news alert...</div>
                                <img src="" alt="" class="mga-prev-banner" id="mga-prev-and-img" />
                            </div>
                        </div>
                    </div>
                </div>

                <?php if (current_user_can('manage_options')) : ?>
                <div class="mga-panel">
                    <h2 class="mga-panel-title">VAPID &amp; Automation Settings</h2>
                    <p class="mga-panel-desc">iOS requires readers to add <strong>MGA</strong> to their Home Screen (iOS 16.4+) before tapping <em>Enable Alerts</em>.</p>

                    <div class="mga-field">
                        <label>VAPID Public Key (Auto-Configured)</label>
                        <div class="mga-code-box" id="mga-vapid-pub-display"><?php echo esc_html($vapid_pub ?: 'Unavailable — check PHP OpenSSL'); ?></div>
                    </div>

                    <div class="mga-field">
                        <label for="mga-vapid-subject">VAPID Contact Subject (mailto: or https://)</label>
                        <input type="text" id="mga-vapid-subject" value="<?php echo esc_attr($vapid_subject); ?>" />
                    </div>

                    <div class="mga-field">
                        <label style="display:flex;align-items:center;gap:8px;text-transform:none;letter-spacing:0;cursor:pointer;">
                            <input type="checkbox" id="mga-auto-publish-chk" value="1" <?php checked($auto_publish); ?> />
                            <span>Automatically send MGA Breaking News push when publishing new posts</span>
                        </label>
                    </div>

                    <div style="display:flex;gap:10px;flex-wrap:wrap;">
                        <button type="button" id="mga-save-settings-btn" class="mga-btn-secondary">Save Settings</button>
                        <button type="button" id="mga-regen-vapid-btn" class="mga-btn-secondary">Regenerate VAPID Keys</button>
                    </div>
                    <div id="mga-settings-feedback" class="mga-send-feedback"></div>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Broadcast History Table -->
        <div class="mga-panel">
            <h2 class="mga-panel-title">Broadcast Delivery History</h2>
            <p class="mga-panel-desc">Recent Breaking News push campaigns and real-time delivery counts (expired tokens are auto-pruned).</p>
            <?php if (empty($recent_logs)) : ?>
                <p style="color:#71717A;font-size:13px;margin:0;">No push broadcasts sent yet. Use the composer above to send your first Breaking News alert.</p>
            <?php else : ?>
                <div style="overflow-x:auto;">
                    <table class="mga-table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Notification</th>
                                <th>Target</th>
                                <th>Delivered</th>
                                <th>Failed</th>
                                <th>Pruned</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_logs as $log) : ?>
                                <tr>
                                    <td style="white-space:nowrap;font-family:'Geist Mono',monospace;font-size:11px;color:#A1A1AA;"><?php echo esc_html($log->created_at); ?></td>
                                    <td>
                                        <strong style="color:#FAF7F2;display:block;"><?php echo esc_html($log->title); ?></strong>
                                        <span style="color:#A1A1AA;font-size:12px;"><?php echo esc_html(wp_trim_words($log->body, 16)); ?></span>
                                    </td>
                                    <td><span class="mga-badge mga-badge-desktop"><?php echo esc_html($log->target_platform); ?></span></td>
                                    <td style="color:#34D399;font-weight:700;"><?php echo esc_html($log->sent_count); ?></td>
                                    <td style="color:<?php echo $log->failed_count > 0 ? '#FDA4AF' : '#71717A'; ?>;"><?php echo esc_html($log->failed_count); ?></td>
                                    <td style="color:#A1A1AA;"><?php echo esc_html($log->pruned_count); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

        <!-- Subscribed Devices Ledger -->
        <div class="mga-panel">
            <h2 class="mga-panel-title">Recent Subscribed Devices</h2>
            <p class="mga-panel-desc">Active push endpoints registered across iOS, Android, and desktop browsers.</p>
            <?php if (empty($recent_devices)) : ?>
                <p style="color:#71717A;font-size:13px;margin:0;">No devices subscribed yet. Readers who tap <strong>Enable Alerts</strong> on Magazine Afrique or inside the installed <strong>MGA</strong> app will appear here automatically.</p>
            <?php else : ?>
                <div style="overflow-x:auto;">
                    <table class="mga-table">
                        <thead>
                            <tr>
                                <th>Platform</th>
                                <th>Browser / Mode</th>
                                <th>Endpoint Host</th>
                                <th>Subscribed</th>
                                <?php if (current_user_can('manage_options')) : ?><th>Action</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_devices as $dev) :
                                $host = wp_parse_url($dev->endpoint, PHP_URL_HOST) ?: 'push-endpoint';
                                $p_class = $dev->platform === 'ios' ? 'mga-badge-ios' : ($dev->platform === 'android' ? 'mga-badge-android' : 'mga-badge-desktop');
                            ?>
                                <tr data-device-row="<?php echo esc_attr($dev->id); ?>">
                                    <td>
                                        <span class="mga-badge <?php echo esc_attr($p_class); ?>"><?php echo esc_html($dev->platform); ?></span>
                                        <?php if (!empty($dev->is_pwa)) : ?><span class="mga-badge mga-badge-pwa">PWA</span><?php endif; ?>
                                    </td>
                                    <td><?php echo esc_html($dev->browser); ?></td>
                                    <td style="font-family:'Geist Mono',monospace;font-size:11px;color:#A1A1AA;"><?php echo esc_html($host); ?></td>
                                    <td style="font-family:'Geist Mono',monospace;font-size:11px;color:#A1A1AA;"><?php echo esc_html($dev->created_at); ?></td>
                                    <?php if (current_user_can('manage_options')) : ?>
                                        <td><button type="button" class="mga-btn-danger mga-delete-device-btn" data-id="<?php echo esc_attr($dev->id); ?>">Remove</button></td>
                                    <?php endif; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
    (function () {
        var nonce = <?php echo wp_json_encode($nonce); ?>;
        var ajaxUrl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;

        var quickPost = document.getElementById('mga-quick-post');
        var titleInput = document.getElementById('mga-push-title');
        var bodyInput = document.getElementById('mga-push-body');
        var urlInput = document.getElementById('mga-push-url');
        var imgInput = document.getElementById('mga-push-image');
        var targetSelect = document.getElementById('mga-push-target');

        var prevIosTitle = document.getElementById('mga-prev-ios-title');
        var prevIosBody = document.getElementById('mga-prev-ios-body');
        var prevAndTitle = document.getElementById('mga-prev-and-title');
        var prevAndBody = document.getElementById('mga-prev-and-body');
        var prevAndImg = document.getElementById('mga-prev-and-img');

        function syncPreview() {
            var t = (titleInput && titleInput.value.trim()) || 'MGA — Breaking News';
            var b = (bodyInput && bodyInput.value.trim()) || 'Type a message to preview your breaking news alert...';
            var img = (imgInput && imgInput.value.trim()) || '';
            if (prevIosTitle) prevIosTitle.textContent = t;
            if (prevIosBody) prevIosBody.textContent = b;
            if (prevAndTitle) prevAndTitle.textContent = t;
            if (prevAndBody) prevAndBody.textContent = b;
            if (prevAndImg) {
                if (img) {
                    prevAndImg.src = img;
                    prevAndImg.style.display = 'block';
                } else {
                    prevAndImg.style.display = 'none';
                }
            }
        }

        [titleInput, bodyInput, imgInput].forEach(function (el) {
            if (el) el.addEventListener('input', syncPreview);
        });

        if (quickPost) {
            quickPost.addEventListener('change', function () {
                var opt = this.options[this.selectedIndex];
                if (!opt || !opt.value) return;
                if (titleInput) titleInput.value = 'BREAKING: ' + (opt.getAttribute('data-title') || '');
                if (bodyInput) bodyInput.value = opt.getAttribute('data-body') || '';
                if (urlInput) urlInput.value = opt.getAttribute('data-url') || '';
                if (imgInput) imgInput.value = opt.getAttribute('data-img') || '';
                syncPreview();
            });
        }

        var clearBtn = document.getElementById('mga-push-clear-btn');
        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                if (quickPost) quickPost.value = '';
                if (titleInput) titleInput.value = '';
                if (bodyInput) bodyInput.value = '';
                if (imgInput) imgInput.value = '';
                syncPreview();
            });
        }

        var form = document.getElementById('mga-push-compose-form');
        var sendBtn = document.getElementById('mga-push-send-btn');
        var feedback = document.getElementById('mga-send-feedback');

        if (form) {
            form.addEventListener('submit', function (e) {
                e.preventDefault();
                if (!titleInput.value.trim() || !bodyInput.value.trim()) return;

                sendBtn.disabled = true;
                sendBtn.textContent = 'Dispatching...';
                feedback.className = 'mga-send-feedback';
                feedback.textContent = '';

                var fd = new FormData();
                fd.append('action', 'magafrique_push_send');
                fd.append('nonce', nonce);
                fd.append('title', titleInput.value.trim());
                fd.append('body', bodyInput.value.trim());
                fd.append('url', urlInput.value.trim());
                fd.append('image_url', imgInput.value.trim());
                fd.append('target_platform', targetSelect.value);

                fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.success && res.data) {
                            var d = res.data;
                            var msg = '✓ Broadcast complete — Targeted: ' + d.total_targeted + ' · Delivered: ' + d.sent + ' · Failed: ' + d.failed + ' · Pruned expired: ' + d.pruned;
                            if (d.last_error) msg += ' (' + d.last_error + ')';
                            feedback.className = 'mga-send-feedback success';
                            feedback.textContent = msg;
                            setTimeout(function () { window.location.reload(); }, 1800);
                        } else {
                            feedback.className = 'mga-send-feedback error';
                            feedback.textContent = (res.data && res.data.message) || 'Push broadcast failed.';
                        }
                    })
                    .catch(function () {
                        feedback.className = 'mga-send-feedback error';
                        feedback.textContent = 'Network error while dispatching push broadcast.';
                    })
                    .finally(function () {
                        sendBtn.disabled = false;
                        sendBtn.textContent = 'Send Push Broadcast';
                    });
            });
        }

        function saveSettings(regen) {
            var fb = document.getElementById('mga-settings-feedback');
            var fd = new FormData();
            fd.append('action', 'magafrique_push_save_settings');
            fd.append('nonce', nonce);
            fd.append('vapid_subject', (document.getElementById('mga-vapid-subject') || {}).value || '');
            fd.append('auto_push_on_publish', (document.getElementById('mga-auto-publish-chk') || {}).checked ? '1' : '0');
            if (regen) fd.append('regenerate_vapid', '1');

            fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                    if (res.success && fb) {
                        fb.className = 'mga-send-feedback success';
                        fb.textContent = '✓ ' + (res.data.message || 'Saved.');
                        var pubEl = document.getElementById('mga-vapid-pub-display');
                        if (pubEl && res.data.public_key) pubEl.textContent = res.data.public_key;
                    }
                });
        }

        var saveBtn = document.getElementById('mga-save-settings-btn');
        if (saveBtn) saveBtn.addEventListener('click', function () { saveSettings(false); });

        var regenBtn = document.getElementById('mga-regen-vapid-btn');
        if (regenBtn) {
            regenBtn.addEventListener('click', function () {
                if (confirm('Regenerating VAPID keys will require existing subscribers to re-subscribe. Continue?')) {
                    saveSettings(true);
                }
            });
        }

        document.querySelectorAll('.mga-delete-device-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = this.getAttribute('data-id');
                var fd = new FormData();
                fd.append('action', 'magafrique_push_delete_device');
                fd.append('nonce', nonce);
                fd.append('device_id', id);
                fetch(ajaxUrl, { method: 'POST', body: fd })
                    .then(function (r) { return r.json(); })
                    .then(function (res) {
                        if (res.success) {
                            var row = document.querySelector('tr[data-device-row="' + id + '"]');
                            if (row) row.remove();
                        }
                    });
            });
        });
    })();
    </script>
    <?php
}
