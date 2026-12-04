<?php
/**
 * Magazine Afrique — Native Pure-PHP Cloudflare R2 Media Offload & CDN Engine
 * Zero third-party plugins. Zero Composer dependencies.
 *
 * Capabilities:
 * - Pure PHP 8+ AWS Signature V4 (S3-compatible) client for Cloudflare R2 (PUT / HEAD / DELETE)
 * - Automatic straight-to-R2 upload for all new Media Library uploads + every generated thumbnail size
 * - Transparent CDN URL rewriting across wp_get_attachment_url, srcset, post content, Media Library, & sitemaps
 * - Optional safe deletion of local server copies ONLY after verified HTTP 200 R2 upload of all sizes
 * - Automatic R2 object cleanup when attachments are permanently deleted in WordPress
 * - Resumable AJAX Batch Migrator + 1-click Connection & Public Domain Probe inside Gazette Desk -> Cloudflare R2 Media
 *
 * Optional wp-config.php constants (override saved WP options when defined):
 *   MAGAZINEAFRIQUE_R2_ACCOUNT_ID
 *   MAGAZINEAFRIQUE_R2_BUCKET
 *   MAGAZINEAFRIQUE_R2_ACCESS_KEY
 *   MAGAZINEAFRIQUE_R2_SECRET_KEY
 *   MAGAZINEAFRIQUE_R2_PUBLIC_URL
 *
 * @package MagazineAfrique
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ==========================================================================
 * 1. CONFIGURATION & SETTINGS HELPER
 * ==========================================================================
 */
if (!function_exists('magazineafrique_r2_get_config')) {
    function magazineafrique_r2_get_config() {
        $saved = get_option('magazineafrique_r2_settings', array());
        if (!is_array($saved)) {
            $saved = array();
        }

        $account_id = defined('MAGAZINEAFRIQUE_R2_ACCOUNT_ID') ? MAGAZINEAFRIQUE_R2_ACCOUNT_ID : ($saved['account_id'] ?? '');
        $bucket     = defined('MAGAZINEAFRIQUE_R2_BUCKET') ? MAGAZINEAFRIQUE_R2_BUCKET : ($saved['bucket'] ?? '');
        $access_key = defined('MAGAZINEAFRIQUE_R2_ACCESS_KEY') ? MAGAZINEAFRIQUE_R2_ACCESS_KEY : ($saved['access_key'] ?? '');
        $secret_key = defined('MAGAZINEAFRIQUE_R2_SECRET_KEY') ? MAGAZINEAFRIQUE_R2_SECRET_KEY : ($saved['secret_key'] ?? '');
        $public_url = defined('MAGAZINEAFRIQUE_R2_PUBLIC_URL') ? MAGAZINEAFRIQUE_R2_PUBLIC_URL : ($saved['public_url'] ?? '');

        $prefix = isset($saved['path_prefix']) ? trim((string) $saved['path_prefix'], "/ \t\n\r") : 'wp-content/uploads';

        return array(
            'account_id'      => trim((string) $account_id),
            'bucket'          => trim((string) $bucket),
            'access_key'      => trim((string) $access_key),
            'secret_key'      => trim((string) $secret_key),
            'public_url'      => rtrim(trim((string) $public_url), '/'),
            'path_prefix'     => $prefix,
            'auto_offload'    => !empty($saved['auto_offload']),
            'serve_from_r2'   => !empty($saved['serve_from_r2']),
            'delete_local'    => !empty($saved['delete_local']),
            'rewrite_content' => !empty($saved['rewrite_content']),
            'has_constants'   => defined('MAGAZINEAFRIQUE_R2_SECRET_KEY') || defined('MAGAZINEAFRIQUE_R2_ACCESS_KEY'),
        );
    }
}

if (!function_exists('magazineafrique_r2_is_configured')) {
    function magazineafrique_r2_is_configured($cfg = null) {
        $cfg = $cfg ?: magazineafrique_r2_get_config();
        return !empty($cfg['account_id'])
            && !empty($cfg['bucket'])
            && !empty($cfg['access_key'])
            && !empty($cfg['secret_key'])
            && !empty($cfg['public_url']);
    }
}

/**
 * ==========================================================================
 * 2. PURE-PHP AWS SIGNATURE V4 CLIENT FOR CLOUDFLARE R2
 * ==========================================================================
 */
if (!function_exists('magazineafrique_r2_encode_key')) {
    function magazineafrique_r2_encode_key($key) {
        $parts = explode('/', ltrim((string) $key, '/'));
        return implode('/', array_map('rawurlencode', $parts));
    }
}

if (!function_exists('magazineafrique_r2_request')) {
    function magazineafrique_r2_request($method, $object_key, $body = '', $content_type = '', $extra_headers = array(), $cfg = null) {
        $cfg = $cfg ?: magazineafrique_r2_get_config();
        if (empty($cfg['account_id']) || empty($cfg['bucket']) || empty($cfg['access_key']) || empty($cfg['secret_key'])) {
            return new WP_Error('r2_not_configured', 'Cloudflare R2 credentials are incomplete.');
        }

        $method        = strtoupper($method);
        $host          = strtolower($cfg['account_id']) . '.r2.cloudflarestorage.com';
        $encoded_key   = magazineafrique_r2_encode_key($object_key);
        $canonical_uri = '/' . rawurlencode($cfg['bucket']) . '/' . $encoded_key;
        $endpoint_url  = 'https://' . $host . $canonical_uri;

        $amz_date     = gmdate('Ymd\THis\Z');
        $date_stamp   = gmdate('Ymd');
        $region       = 'auto';
        $service      = 's3';
        $payload_hash = hash('sha256', (string) $body);

        $headers_to_sign = array(
            'host'                 => $host,
            'x-amz-content-sha256' => $payload_hash,
            'x-amz-date'           => $amz_date,
        );

        if (!empty($content_type)) {
            $headers_to_sign['content-type'] = $content_type;
        }
        foreach ($extra_headers as $hk => $hv) {
            $headers_to_sign[strtolower($hk)] = trim((string) $hv);
        }
        ksort($headers_to_sign);

        $canonical_headers = '';
        $signed_header_keys = array();
        foreach ($headers_to_sign as $k => $v) {
            $canonical_headers .= $k . ':' . $v . "\n";
            $signed_header_keys[] = $k;
        }
        $signed_headers = implode(';', $signed_header_keys);

        $canonical_request = implode("\n", array(
            $method,
            $canonical_uri,
            '', // canonical query string
            $canonical_headers,
            $signed_headers,
            $payload_hash,
        ));

        $credential_scope = $date_stamp . '/' . $region . '/' . $service . '/aws4_request';
        $string_to_sign   = implode("\n", array(
            'AWS4-HMAC-SHA256',
            $amz_date,
            $credential_scope,
            hash('sha256', $canonical_request),
        ));

        $k_date    = hash_hmac('sha256', $date_stamp, 'AWS4' . $cfg['secret_key'], true);
        $k_region  = hash_hmac('sha256', $region, $k_date, true);
        $k_service = hash_hmac('sha256', $service, $k_region, true);
        $k_signing = hash_hmac('sha256', 'aws4_request', $k_service, true);
        $signature = hash_hmac('sha256', $string_to_sign, $k_signing);

        $auth_header = sprintf(
            'AWS4-HMAC-SHA256 Credential=%s/%s, SignedHeaders=%s, Signature=%s',
            $cfg['access_key'],
            $credential_scope,
            $signed_headers,
            $signature
        );

        $http_headers = array(
            'Authorization'        => $auth_header,
            'x-amz-date'           => $amz_date,
            'x-amz-content-sha256' => $payload_hash,
        );
        if (!empty($content_type)) {
            $http_headers['Content-Type'] = $content_type;
        }
        foreach ($extra_headers as $hk => $hv) {
            $http_headers[$hk] = $hv;
        }

        $args = array(
            'method'  => $method,
            'headers' => $http_headers,
            'timeout' => 30,
        );
        if ($method === 'PUT' || $method === 'POST') {
            $args['body'] = $body;
        }

        $response = wp_remote_request($endpoint_url, $args);
        if (is_wp_error($response)) {
            return $response;
        }

        $code = (int) wp_remote_retrieve_response_code($response);
        if ($code < 200 || $code >= 300) {
            $err_body = wp_strip_all_tags((string) wp_remote_retrieve_body($response));
            return new WP_Error(
                'r2_http_' . $code,
                sprintf('R2 %s failed (HTTP %d): %s', $method, $code, substr($err_body, 0, 220))
            );
        }

        return array(
            'code' => $code,
            'key'  => ltrim($object_key, '/'),
            'url'  => !empty($cfg['public_url']) ? $cfg['public_url'] . '/' . magazineafrique_r2_encode_key($object_key) : $endpoint_url,
        );
    }
}

if (!function_exists('magazineafrique_r2_put_file')) {
    function magazineafrique_r2_put_file($local_path, $object_key, $cfg = null) {
        if (!file_exists($local_path) || !is_readable($local_path)) {
            return new WP_Error('r2_missing_file', 'Local file missing or unreadable: ' . basename($local_path));
        }

        $bytes = @file_get_contents($local_path);
        if ($bytes === false) {
            return new WP_Error('r2_read_error', 'Failed reading local file: ' . basename($local_path));
        }

        $filetype = wp_check_filetype($local_path);
        $mime     = !empty($filetype['type']) ? $filetype['type'] : (function_exists('mime_content_type') ? @mime_content_type($local_path) : 'application/octet-stream');
        if (empty($mime)) {
            $mime = 'application/octet-stream';
        }

        return magazineafrique_r2_request(
            'PUT',
            $object_key,
            $bytes,
            $mime,
            array('Cache-Control' => 'public, max-age=31536000, immutable'),
            $cfg
        );
    }
}

if (!function_exists('magazineafrique_r2_build_key')) {
    function magazineafrique_r2_build_key($relative_upload_path, $cfg = null) {
        $cfg  = $cfg ?: magazineafrique_r2_get_config();
        $rel  = ltrim(str_replace('\\', '/', (string) $relative_upload_path), '/');
        $pref = trim((string) $cfg['path_prefix'], '/');
        return $pref !== '' ? ($pref . '/' . $rel) : $rel;
    }
}

/**
 * ==========================================================================
 * 3. OFFLOAD ATTACHMENT (MAIN FILE + ORIGINAL + ALL THUMBNAILS) TO R2
 * ==========================================================================
 */
if (!function_exists('magazineafrique_r2_offload_attachment')) {
    function magazineafrique_r2_offload_attachment($attachment_id, $metadata = null, $force = false) {
        $cfg = magazineafrique_r2_get_config();
        if (!magazineafrique_r2_is_configured($cfg)) {
            return new WP_Error('r2_not_configured', 'Cloudflare R2 is not configured.');
        }

        $attachment_id = (int) $attachment_id;
        if (!$force && get_post_meta($attachment_id, '_magafrique_r2_offloaded', true) === '1') {
            return array('skipped' => true, 'files' => 0);
        }

        $upload_dir = wp_get_upload_dir();
        $basedir    = rtrim(str_replace('\\', '/', $upload_dir['basedir']), '/');

        $attached_file = get_post_meta($attachment_id, '_wp_attached_file', true);
        if (empty($attached_file)) {
            $abs = get_attached_file($attachment_id);
            if ($abs) {
                $abs_norm      = str_replace('\\', '/', $abs);
                $attached_file = ltrim(str_replace($basedir, '', $abs_norm), '/');
            }
        }
        if (empty($attached_file)) {
            return new WP_Error('r2_no_file', 'Attachment #' . $attachment_id . ' has no attached file.');
        }

        $attached_file = ltrim(str_replace('\\', '/', $attached_file), '/');
        $rel_dir       = dirname($attached_file);
        if ($rel_dir === '.' || $rel_dir === '/') {
            $rel_dir = '';
        }

        if ($metadata === null) {
            $metadata = wp_get_attachment_metadata($attachment_id);
        }

        // Collect every file belonging to this attachment (main + unscaled original + all thumbnail sizes)
        $files_to_upload = array();
        $files_to_upload[$attached_file] = $basedir . '/' . $attached_file;

        if (is_array($metadata)) {
            if (!empty($metadata['original_image'])) {
                $orig_rel = ($rel_dir !== '' ? $rel_dir . '/' : '') . ltrim($metadata['original_image'], '/');
                $files_to_upload[$orig_rel] = $basedir . '/' . $orig_rel;
            }
            if (!empty($metadata['sizes']) && is_array($metadata['sizes'])) {
                foreach ($metadata['sizes'] as $size_data) {
                    if (!empty($size_data['file'])) {
                        $sz_rel = ($rel_dir !== '' ? $rel_dir . '/' : '') . ltrim($size_data['file'], '/');
                        $files_to_upload[$sz_rel] = $basedir . '/' . $sz_rel;
                    }
                }
            }
        }

        $uploaded_keys  = array();
        $uploaded_local = array();
        $bytes_total    = 0;

        foreach ($files_to_upload as $rel_path => $abs_path) {
            if (!file_exists($abs_path)) {
                // Skip missing intermediate size silently if main file succeeds
                if ($rel_path === $attached_file) {
                    return new WP_Error('r2_missing_main', 'Main file missing on disk: ' . $rel_path);
                }
                continue;
            }
            $obj_key = magazineafrique_r2_build_key($rel_path, $cfg);
            $res     = magazineafrique_r2_put_file($abs_path, $obj_key, $cfg);
            if (is_wp_error($res)) {
                return $res;
            }
            $uploaded_keys[]  = $obj_key;
            $uploaded_local[] = $abs_path;
            $bytes_total     += (int) @filesize($abs_path);
        }

        if (empty($uploaded_keys)) {
            return new WP_Error('r2_empty_upload', 'No files were uploaded for attachment #' . $attachment_id);
        }

        $main_key = magazineafrique_r2_build_key($attached_file, $cfg);
        update_post_meta($attachment_id, '_magafrique_r2_offloaded', '1');
        update_post_meta($attachment_id, '_magafrique_r2_key', $main_key);
        update_post_meta($attachment_id, '_magafrique_r2_files', $uploaded_keys);
        update_post_meta($attachment_id, '_magafrique_r2_bytes', $bytes_total);
        update_post_meta($attachment_id, '_magafrique_r2_synced_at', current_time('mysql'));

        // Optional local cleanup ONLY if delete_local is enabled and every upload returned HTTP 200
        $local_deleted = false;
        if (!empty($cfg['delete_local']) && !empty($cfg['serve_from_r2'])) {
            foreach ($uploaded_local as $lp) {
                if (file_exists($lp)) {
                    @unlink($lp);
                }
            }
            update_post_meta($attachment_id, '_magafrique_r2_local_removed', '1');
            $local_deleted = true;
        }

        return array(
            'skipped'       => false,
            'files'         => count($uploaded_keys),
            'bytes'         => $bytes_total,
            'main_key'      => $main_key,
            'local_deleted' => $local_deleted,
        );
    }
}

/**
 * 3.1 Automatic Straight-to-R2 Hooks for All New Media Uploads
 */
add_filter('wp_generate_attachment_metadata', function ($metadata, $attachment_id) {
    $cfg = magazineafrique_r2_get_config();
    if (!empty($cfg['auto_offload']) && magazineafrique_r2_is_configured($cfg)) {
        magazineafrique_r2_offload_attachment($attachment_id, $metadata, true);
    }
    return $metadata;
}, 99, 2);

// Non-image uploads (PDF, SVG, MP4, audio) that skip image thumbnail generation
add_action('add_attachment', function ($attachment_id) {
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['auto_offload']) || !magazineafrique_r2_is_configured($cfg)) {
        return;
    }
    $mime = get_post_mime_type($attachment_id);
    if ($mime && strpos($mime, 'image/') === 0 && $mime !== 'image/svg+xml') {
        // Handled after thumbnail generation in wp_generate_attachment_metadata
        return;
    }
    magazineafrique_r2_offload_attachment($attachment_id, array(), false);
}, 99);

/**
 * 3.2 Automatic R2 Cleanup When Attachment Is Permanently Deleted
 */
add_action('delete_attachment', function ($attachment_id) {
    $cfg = magazineafrique_r2_get_config();
    if (!magazineafrique_r2_is_configured($cfg)) {
        return;
    }
    if (get_post_meta($attachment_id, '_magafrique_r2_offloaded', true) !== '1') {
        return;
    }

    $keys = get_post_meta($attachment_id, '_magafrique_r2_files', true);
    if (!is_array($keys) || empty($keys)) {
        $single = get_post_meta($attachment_id, '_magafrique_r2_key', true);
        $keys   = $single ? array($single) : array();
    }

    foreach ($keys as $key) {
        if (!empty($key)) {
            magazineafrique_r2_request('DELETE', $key, '', '', array(), $cfg);
        }
    }
}, 20);

/**
 * ==========================================================================
 * 4. TRANSPARENT CDN URL REWRITING (FRONTEND, SRCSET, CONTENT, MEDIA LIBRARY)
 * ==========================================================================
 */
if (!function_exists('magazineafrique_r2_rewrite_upload_url')) {
    function magazineafrique_r2_rewrite_upload_url($url, $cfg = null) {
        $cfg = $cfg ?: magazineafrique_r2_get_config();
        if (empty($cfg['serve_from_r2']) || empty($cfg['public_url']) || empty($url)) {
            return $url;
        }
        if (strpos($url, $cfg['public_url']) === 0) {
            return $url;
        }

        $upload_dir = wp_get_upload_dir();
        $baseurl    = rtrim((string) $upload_dir['baseurl'], '/');
        if (empty($baseurl)) {
            return $url;
        }

        // Match both http and https variants of local uploads baseurl
        $baseurl_http  = preg_replace('#^https://#i', 'http://', $baseurl);
        $baseurl_https = preg_replace('#^http://#i', 'https://', $baseurl);

        $rel = '';
        if (stripos($url, $baseurl_https . '/') === 0) {
            $rel = substr($url, strlen($baseurl_https) + 1);
        } elseif (stripos($url, $baseurl_http . '/') === 0) {
            $rel = substr($url, strlen($baseurl_http) + 1);
        } else {
            return $url;
        }

        $prefix = trim((string) $cfg['path_prefix'], '/');
        $target = $cfg['public_url'] . '/' . ($prefix !== '' ? $prefix . '/' : '') . ltrim($rel, '/');
        return $target;
    }
}

add_filter('wp_get_attachment_url', function ($url, $post_id) {
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2']) || empty($cfg['public_url'])) {
        return $url;
    }
    if (get_post_meta($post_id, '_magafrique_r2_offloaded', true) !== '1') {
        return $url;
    }
    return magazineafrique_r2_rewrite_upload_url($url, $cfg);
}, 99, 2);

add_filter('wp_get_attachment_image_src', function ($image, $attachment_id) {
    if (!is_array($image) || empty($image[0])) {
        return $image;
    }
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2']) || empty($cfg['public_url'])) {
        return $image;
    }
    if (get_post_meta($attachment_id, '_magafrique_r2_offloaded', true) !== '1') {
        return $image;
    }
    $image[0] = magazineafrique_r2_rewrite_upload_url($image[0], $cfg);
    return $image;
}, 99, 2);

add_filter('wp_calculate_image_srcset', function ($sources, $size_array, $image_src, $image_meta, $attachment_id) {
    if (!is_array($sources) || empty($sources)) {
        return $sources;
    }
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2']) || empty($cfg['public_url'])) {
        return $sources;
    }
    if ($attachment_id && get_post_meta($attachment_id, '_magafrique_r2_offloaded', true) !== '1') {
        return $sources;
    }
    foreach ($sources as $width => $source) {
        if (!empty($source['url'])) {
            $sources[$width]['url'] = magazineafrique_r2_rewrite_upload_url($source['url'], $cfg);
        }
    }
    return $sources;
}, 99, 5);

add_filter('wp_prepare_attachment_for_js', function ($response, $attachment) {
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2']) || empty($cfg['public_url'])) {
        return $response;
    }
    if (get_post_meta($attachment->ID, '_magafrique_r2_offloaded', true) !== '1') {
        return $response;
    }
    if (!empty($response['url'])) {
        $response['url'] = magazineafrique_r2_rewrite_upload_url($response['url'], $cfg);
    }
    if (!empty($response['sizes']) && is_array($response['sizes'])) {
        foreach ($response['sizes'] as $k => $sz) {
            if (!empty($sz['url'])) {
                $response['sizes'][$k]['url'] = magazineafrique_r2_rewrite_upload_url($sz['url'], $cfg);
            }
        }
    }
    return $response;
}, 99, 2);

// Rewrite inline /wp-content/uploads/ URLs in post HTML when enabled (after bulk migration)
add_filter('the_content', function ($content) {
    if (empty($content) || is_admin()) {
        return $content;
    }
    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2']) || empty($cfg['rewrite_content']) || empty($cfg['public_url'])) {
        return $content;
    }

    $upload_dir    = wp_get_upload_dir();
    $baseurl       = rtrim((string) $upload_dir['baseurl'], '/');
    $baseurl_https = preg_replace('#^http://#i', 'https://', $baseurl);
    $baseurl_http  = preg_replace('#^https://#i', 'http://', $baseurl);
    $prefix        = trim((string) $cfg['path_prefix'], '/');
    $r2_base       = $cfg['public_url'] . ($prefix !== '' ? '/' . $prefix : '');

    return str_replace(array($baseurl_https, $baseurl_http), $r2_base, $content);
}, 99);

/**
 * ==========================================================================
 * 5. AJAX ENDPOINTS (CONNECTION PROBE, BATCH MIGRATOR, LOCAL CLEANUP)
 * ==========================================================================
 */

// 5.1 Test R2 Credentials & Public Custom Domain
add_action('wp_ajax_magazineafrique_r2_test_connection', function () {
    check_ajax_referer('magafrique_r2_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized.'));
    }

    $cfg = magazineafrique_r2_get_config();
    if (!magazineafrique_r2_is_configured($cfg)) {
        wp_send_json_error(array('message' => 'Please save Account ID, Bucket, Access Key, Secret Key, and Public URL first.'));
    }

    $probe_key  = magazineafrique_r2_build_key('_mga-r2-probe-' . time() . '.txt', $cfg);
    $probe_body = 'Magazine Afrique Cloudflare R2 Probe OK - ' . gmdate('c');

    $put = magazineafrique_r2_request('PUT', $probe_key, $probe_body, 'text/plain', array(), $cfg);
    if (is_wp_error($put)) {
        wp_send_json_error(array('message' => 'Write test failed: ' . $put->get_error_message()));
    }

    // Verify public CDN reachability
    $public_check = wp_remote_get($put['url'], array('timeout' => 10));
    $public_ok    = !is_wp_error($public_check) && (int) wp_remote_retrieve_response_code($public_check) === 200;
    $public_code  = is_wp_error($public_check) ? $public_check->get_error_message() : 'HTTP ' . wp_remote_retrieve_response_code($public_check);

    // Clean up probe object
    magazineafrique_r2_request('DELETE', $probe_key, '', '', array(), $cfg);

    if ($public_ok) {
        wp_send_json_success(array(
            'message' => '✓ R2 Bucket Write/Delete OK & Public URL verified (' . $cfg['public_url'] . ' returned HTTP 200)!',
        ));
    }

    wp_send_json_success(array(
        'message' => '⚠ R2 Bucket Write/Delete succeeded, but Public URL (' . $put['url'] . ') returned ' . $public_code . '. Enable R2 Public Access or connect your Custom Domain before turning on "Serve From R2".',
        'warning' => true,
    ));
});

// 5.2 Resumable AJAX Batch Migrator (Uploads existing WP Media Library to R2)
add_action('wp_ajax_magazineafrique_r2_migrate_batch', function () {
    check_ajax_referer('magafrique_r2_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized.'));
    }

    $cfg = magazineafrique_r2_get_config();
    if (!magazineafrique_r2_is_configured($cfg)) {
        wp_send_json_error(array('message' => 'Cloudflare R2 is not configured.'));
    }

    $batch_size = isset($_POST['batch_size']) ? max(1, min(25, (int) $_POST['batch_size'])) : 10;

    global $wpdb;
    $pending_ids = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT p.ID
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm
               ON p.ID = pm.post_id AND pm.meta_key = '_magafrique_r2_offloaded'
             WHERE p.post_type = 'attachment'
               AND p.post_status = 'inherit'
               AND (pm.meta_value IS NULL OR pm.meta_value != '1')
             ORDER BY p.ID DESC
             LIMIT %d",
            $batch_size
        )
    );

    $processed = 0;
    $errors    = array();
    $logs      = array();

    foreach ($pending_ids as $att_id) {
        $res = magazineafrique_r2_offload_attachment((int) $att_id, null, false);
        if (is_wp_error($res)) {
            // Mark failed items as skipped-missing only if file is genuinely gone on disk to avoid infinite loop
            if ($res->get_error_code() === 'r2_missing_main' || $res->get_error_code() === 'r2_no_file') {
                update_post_meta((int) $att_id, '_magafrique_r2_offloaded', 'missing');
            }
            $errors[] = '#' . $att_id . ': ' . $res->get_error_message();
            $logs[]   = 'ERR #' . $att_id . ' — ' . $res->get_error_message();
        } else {
            $processed++;
            $logs[] = sprintf('OK #%d — %d file(s) synced (%s)', $att_id, (int) ($res['files'] ?? 1), size_format((int) ($res['bytes'] ?? 0)));
        }
    }

    $stats = magazineafrique_r2_get_stats();
    wp_send_json_success(array(
        'processed' => $processed,
        'errors'    => $errors,
        'logs'      => $logs,
        'done'      => empty($pending_ids) || $stats['remaining'] === 0,
        'stats'     => $stats,
    ));
});

// 5.3 Safe Local Cleanup for Already-Verified R2 Attachments (Batch)
add_action('wp_ajax_magazineafrique_r2_purge_local_batch', function () {
    check_ajax_referer('magafrique_r2_nonce', 'nonce');
    if (!current_user_can('manage_options')) {
        wp_send_json_error(array('message' => 'Unauthorized.'));
    }

    $cfg = magazineafrique_r2_get_config();
    if (empty($cfg['serve_from_r2'])) {
        wp_send_json_error(array('message' => 'Enable "Serve Offloaded Media From R2" and verify images load from R2 before deleting local copies.'));
    }

    global $wpdb;
    $ids = $wpdb->get_col(
        "SELECT p.ID
         FROM {$wpdb->posts} p
         INNER JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_magafrique_r2_offloaded' AND pm1.meta_value = '1'
         LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_magafrique_r2_local_removed'
         WHERE p.post_type = 'attachment'
           AND (pm2.meta_value IS NULL OR pm2.meta_value != '1')
         LIMIT 25"
    );

    $upload_dir = wp_get_upload_dir();
    $basedir    = rtrim(str_replace('\\', '/', $upload_dir['basedir']), '/');
    $removed    = 0;

    foreach ($ids as $att_id) {
        $attached = get_post_meta($att_id, '_wp_attached_file', true);
        $meta     = wp_get_attachment_metadata($att_id);
        $rel_dir  = $attached ? dirname($attached) : '';
        if ($rel_dir === '.' || $rel_dir === '/') {
            $rel_dir = '';
        }

        $paths = array();
        if ($attached) {
            $paths[] = $basedir . '/' . ltrim($attached, '/');
        }
        if (is_array($meta)) {
            if (!empty($meta['original_image'])) {
                $paths[] = $basedir . '/' . ($rel_dir !== '' ? $rel_dir . '/' : '') . ltrim($meta['original_image'], '/');
            }
            if (!empty($meta['sizes']) && is_array($meta['sizes'])) {
                foreach ($meta['sizes'] as $sd) {
                    if (!empty($sd['file'])) {
                        $paths[] = $basedir . '/' . ($rel_dir !== '' ? $rel_dir . '/' : '') . ltrim($sd['file'], '/');
                    }
                }
            }
        }

        foreach (array_unique($paths) as $p) {
            if (file_exists($p)) {
                @unlink($p);
            }
        }
        update_post_meta($att_id, '_magafrique_r2_local_removed', '1');
        $removed++;
    }

    $stats = magazineafrique_r2_get_stats();
    wp_send_json_success(array(
        'removed' => $removed,
        'done'    => empty($ids),
        'stats'   => $stats,
    ));
});

/**
 * 5.4 Real-Time Media Offload Telemetry Helper
 */
if (!function_exists('magazineafrique_r2_get_stats')) {
    function magazineafrique_r2_get_stats() {
        global $wpdb;
        $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit'");
        $offloaded = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID)
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'attachment' AND p.post_status = 'inherit'
               AND pm.meta_key = '_magafrique_r2_offloaded' AND pm.meta_value = '1'"
        );
        $missing = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT p.ID)
             FROM {$wpdb->posts} p
             INNER JOIN {$wpdb->postmeta} pm ON p.ID = pm.post_id
             WHERE p.post_type = 'attachment' AND p.post_status = 'inherit'
               AND pm.meta_key = '_magafrique_r2_offloaded' AND pm.meta_value = 'missing'"
        );
        $local_removed = (int) $wpdb->get_var(
            "SELECT COUNT(DISTINCT post_id) FROM {$wpdb->postmeta} WHERE meta_key = '_magafrique_r2_local_removed' AND meta_value = '1'"
        );
        $bytes = (int) $wpdb->get_var(
            "SELECT COALESCE(SUM(CAST(meta_value AS UNSIGNED)), 0) FROM {$wpdb->postmeta} WHERE meta_key = '_magafrique_r2_bytes'"
        );
        $remaining = max(0, $total - $offloaded - $missing);
        $percent   = $total > 0 ? min(100, round((($offloaded + $missing) / $total) * 100, 1)) : 0;

        return array(
            'total'         => $total,
            'offloaded'     => $offloaded,
            'missing'       => $missing,
            'remaining'     => $remaining,
            'local_removed' => $local_removed,
            'bytes'         => $bytes,
            'bytes_human'   => size_format($bytes),
            'percent'       => $percent,
        );
    }
}

/**
 * ==========================================================================
 * 6. ADMIN CONSOLE UI (GAZETTE DESK -> CLOUDFLARE R2 MEDIA)
 * ==========================================================================
 */
add_action('admin_menu', function () {
    add_submenu_page(
        'magazineafrique-desk',
        'Cloudflare R2 Media CDN',
        'Cloudflare R2 Media',
        'manage_options',
        'magazineafrique-r2',
        'magazineafrique_render_r2_admin_page'
    );
}, 30);

if (!function_exists('magazineafrique_render_r2_admin_page')) {
    function magazineafrique_render_r2_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $notice_msg = '';
        if (isset($_POST['magafrique_r2_save_nonce']) && wp_verify_nonce($_POST['magafrique_r2_save_nonce'], 'magafrique_r2_save')) {
            $existing = get_option('magazineafrique_r2_settings', array());
            if (!is_array($existing)) {
                $existing = array();
            }

            $new_secret = isset($_POST['r2_secret_key']) ? trim((string) wp_unslash($_POST['r2_secret_key'])) : '';
            if ($new_secret === '' && !empty($existing['secret_key'])) {
                $new_secret = $existing['secret_key'];
            }

            $updated = array(
                'account_id'      => sanitize_text_field(wp_unslash($_POST['r2_account_id'] ?? '')),
                'bucket'          => sanitize_text_field(wp_unslash($_POST['r2_bucket'] ?? '')),
                'access_key'      => sanitize_text_field(wp_unslash($_POST['r2_access_key'] ?? '')),
                'secret_key'      => $new_secret,
                'public_url'      => esc_url_raw(rtrim((string) wp_unslash($_POST['r2_public_url'] ?? ''), '/')),
                'path_prefix'     => trim(sanitize_text_field(wp_unslash($_POST['r2_path_prefix'] ?? 'wp-content/uploads')), '/'),
                'auto_offload'    => !empty($_POST['r2_auto_offload']) ? 1 : 0,
                'serve_from_r2'   => !empty($_POST['r2_serve_from_r2']) ? 1 : 0,
                'delete_local'    => !empty($_POST['r2_delete_local']) ? 1 : 0,
                'rewrite_content' => !empty($_POST['r2_rewrite_content']) ? 1 : 0,
            );
            update_option('magazineafrique_r2_settings', $updated, false);
            $notice_msg = 'Cloudflare R2 configuration saved successfully.';
        }

        $cfg        = magazineafrique_r2_get_config();
        $configured = magazineafrique_r2_is_configured($cfg);
        $stats      = magazineafrique_r2_get_stats();
        $nonce      = wp_create_nonce('magafrique_r2_nonce');
        ?>
        <div class="wrap artcraft-dark-canvas">

            <!-- Masthead -->
            <div style="display: flex; justify-content: space-between; align-items: flex-start; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem; border-bottom: 1px solid rgba(255,255,255,0.12); padding-bottom: 1.25rem;">
                <div>
                    <div style="display: flex; align-items: center; gap: 0.6rem; margin-bottom: 0.4rem;">
                        <span style="background: #D97706; color: #171513; font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 900; padding: 2px 7px; border-radius: 3px; letter-spacing: 0.08em;">
                            OBJECT STORAGE &amp; EDGE CDN
                        </span>
                        <span style="font-family: 'Geist Mono', monospace; font-size: 11px; color: #A39A8E;">
                            CLOUDFLARE R2 · ZERO EGRESS · PURE PHP SIGV4
                        </span>
                    </div>
                    <h1 style="color: #FFFFFF; font-family: 'Newsreader', Georgia, serif; font-size: 2rem; font-weight: 800; margin: 0; border: none; padding: 0;">
                        Cloudflare R2 Media Offload &amp; Migrator
                    </h1>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button type="button" id="mga-r2-test-btn" class="button">⚡ Test R2 Connection</button>
                    <a href="<?php echo esc_url(admin_url('upload.php')); ?>" class="button">Open Media Library →</a>
                </div>
            </div>

            <?php if ($notice_msg) : ?>
                <div style="background: rgba(16, 185, 129, 0.14); border: 1px solid rgba(16, 185, 129, 0.4); border-left: 3px solid #10B981; color: #A7F3D0; padding: 11px 14px; border-radius: 4px; margin-bottom: 1.25rem; font-family: 'Geist Mono', monospace; font-size: 12px;">
                    ✓ <?php echo esc_html($notice_msg); ?>
                </div>
            <?php endif; ?>

            <div id="mga-r2-probe-banner" style="display: none; padding: 11px 14px; border-radius: 4px; margin-bottom: 1.25rem; font-family: 'Geist Mono', monospace; font-size: 12px;"></div>

            <!-- 4 KPI Stat Cards -->
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); gap: 1rem; margin-bottom: 1.5rem;">
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1.25rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase; letter-spacing: 0.08em;">Total Media Attachments</div>
                    <div id="r2-stat-total" style="font-family: 'Geist Mono', monospace; font-size: 1.75rem; font-weight: 800; color: #FFFFFF; margin-top: 4px;"><?php echo esc_html(number_format($stats['total'])); ?></div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #78716C; margin-top: 4px;">WordPress Media Library items</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1.25rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase; letter-spacing: 0.08em;">Offloaded to Cloudflare R2</div>
                    <div id="r2-stat-offloaded" style="font-family: 'Geist Mono', monospace; font-size: 1.75rem; font-weight: 800; color: #34D399; margin-top: 4px;"><?php echo esc_html(number_format($stats['offloaded'])); ?></div>
                    <div id="r2-stat-bytes" style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #78716C; margin-top: 4px;"><?php echo esc_html($stats['bytes_human']); ?> synced to edge</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1.25rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase; letter-spacing: 0.08em;">Remaining Local</div>
                    <div id="r2-stat-remaining" style="font-family: 'Geist Mono', monospace; font-size: 1.75rem; font-weight: 800; color: #FBBF24; margin-top: 4px;"><?php echo esc_html(number_format($stats['remaining'])); ?></div>
                    <div id="r2-stat-pct" style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #78716C; margin-top: 4px;"><?php echo esc_html($stats['percent']); ?>% complete</div>
                </div>
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); padding: 1.25rem; border-radius: 4px;">
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #A39A8E; text-transform: uppercase; letter-spacing: 0.08em;">Delivery &amp; Local Policy</div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 1.15rem; font-weight: 800; color: <?php echo ($configured && $cfg['serve_from_r2']) ? '#34D399' : '#F59E0B'; ?>; margin-top: 8px;">
                        <?php echo ($configured && $cfg['serve_from_r2']) ? '● R2 CDN ACTIVE' : '○ LOCAL ORIGIN'; ?>
                    </div>
                    <div style="font-family: 'Geist Mono', monospace; font-size: 10px; color: #78716C; margin-top: 6px;">
                        Auto-Upload: <?php echo $cfg['auto_offload'] ? 'ON' : 'OFF'; ?> · Local Copy: <?php echo $cfg['delete_local'] ? 'DELETE AFTER R2' : 'KEEP BACKUP'; ?>
                    </div>
                </div>
            </div>

            <!-- 2-Column Layout: Left Config Form | Right Batch Migrator + Setup Guide -->
            <div style="display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: 1.25rem; align-items: start;">

                <!-- Left: Credentials & Behavior Form -->
                <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.5rem;">
                    <h2 style="font-family: 'Newsreader', Georgia, serif; font-size: 1.35rem; color: #FFFFFF; margin: 0 0 0.35rem;">
                        R2 Bucket Credentials &amp; Delivery Policy
                    </h2>
                    <p style="font-size: 12.5px; color: #A39A8E; margin: 0 0 1.25rem;">
                        Connect your Cloudflare R2 bucket. For maximum speed and SEO branding, attach a custom domain like <code style="color: #FBBF24;">https://media.magazineafrique.org</code> in Cloudflare R2 settings.
                    </p>

                    <form method="post" action="" style="display: flex; flex-direction: column; gap: 1rem;">
                        <?php wp_nonce_field('magafrique_r2_save', 'magafrique_r2_save_nonce'); ?>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem;">
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Cloudflare Account ID</label>
                                <input type="text" name="r2_account_id" value="<?php echo esc_attr($cfg['account_id']); ?>" placeholder="32-char hex account ID" style="width: 100%; font-family: 'Geist Mono', monospace;" required />
                            </div>
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">R2 Bucket Name</label>
                                <input type="text" name="r2_bucket" value="<?php echo esc_attr($cfg['bucket']); ?>" placeholder="magazineafrique-media" style="width: 100%; font-family: 'Geist Mono', monospace;" required />
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.9rem;">
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">R2 Access Key ID</label>
                                <input type="text" name="r2_access_key" value="<?php echo esc_attr($cfg['access_key']); ?>" placeholder="R2 S3 API Access Key" style="width: 100%; font-family: 'Geist Mono', monospace;" required />
                            </div>
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">R2 Secret Access Key</label>
                                <input type="password" name="r2_secret_key" value="" placeholder="<?php echo !empty($cfg['secret_key']) ? '•••••••••••••••• (saved — leave blank to keep)' : 'Paste R2 Secret Access Key'; ?>" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                            </div>
                        </div>

                        <div style="display: grid; grid-template-columns: 1.5fr 1fr; gap: 0.9rem;">
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Public CDN URL (Custom Domain or r2.dev)</label>
                                <input type="url" name="r2_public_url" value="<?php echo esc_attr($cfg['public_url']); ?>" placeholder="https://media.magazineafrique.org" style="width: 100%; font-family: 'Geist Mono', monospace;" required />
                            </div>
                            <div>
                                <label style="display: block; font-family: 'Geist Mono', monospace; font-size: 10.5px; font-weight: 700; color: #FAF7F2; text-transform: uppercase; margin-bottom: 5px;">Object Key Prefix</label>
                                <input type="text" name="r2_path_prefix" value="<?php echo esc_attr($cfg['path_prefix']); ?>" placeholder="wp-content/uploads" style="width: 100%; font-family: 'Geist Mono', monospace;" />
                            </div>
                        </div>

                        <!-- Policy Checkboxes -->
                        <div style="background: #11100F; border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; padding: 1rem; display: flex; flex-direction: column; gap: 0.7rem;">
                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; color: #FAF7F2; font-size: 13px;">
                                <input type="checkbox" name="r2_auto_offload" value="1" <?php checked($cfg['auto_offload']); ?> style="margin-top: 2px;" />
                                <span><strong>Auto-Offload New Uploads Straight to R2</strong><br><small style="color: #A39A8E;">Every new image, thumbnail size, and PDF uploaded to WordPress immediately pushes to R2.</small></span>
                            </label>

                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; color: #FAF7F2; font-size: 13px;">
                                <input type="checkbox" name="r2_serve_from_r2" value="1" <?php checked($cfg['serve_from_r2']); ?> style="margin-top: 2px;" />
                                <span><strong>Serve Offloaded Media From Cloudflare R2</strong><br><small style="color: #A39A8E;">Rewrites featured images, srcset, Media Library previews, and sitemaps to your R2 Public URL.</small></span>
                            </label>

                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; color: #FAF7F2; font-size: 13px;">
                                <input type="checkbox" name="r2_rewrite_content" value="1" <?php checked($cfg['rewrite_content']); ?> style="margin-top: 2px;" />
                                <span><strong>Rewrite All Inline Article Image URLs</strong><br><small style="color: #A39A8E;">Enable once existing library migration reaches 100% so all legacy post HTML images load from R2 too.</small></span>
                            </label>

                            <label style="display: flex; align-items: flex-start; gap: 8px; cursor: pointer; color: #FBBF24; font-size: 13px;">
                                <input type="checkbox" name="r2_delete_local" value="1" <?php checked($cfg['delete_local']); ?> style="margin-top: 2px;" />
                                <span><strong>Delete Local Server Copy After Verified R2 Upload</strong><br><small style="color: #A39A8E;">Recommended: keep OFF during initial migration so local files act as backup; turn ON once R2 delivery is verified.</small></span>
                            </label>
                        </div>

                        <div style="display: flex; justify-content: flex-end; gap: 8px; padding-top: 4px;">
                            <button type="submit" class="button button-primary">Save R2 Configuration</button>
                        </div>
                    </form>
                </div>

                <!-- Right: Live Resumable Batch Migrator & Local Cleanup -->
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.5rem;">
                        <h2 style="font-family: 'Newsreader', Georgia, serif; font-size: 1.35rem; color: #FFFFFF; margin: 0 0 0.35rem;">
                            Migrate Existing Media Library to R2
                        </h2>
                        <p style="font-size: 12.5px; color: #A39A8E; margin: 0 0 1rem;">
                            Safely copies every existing image &amp; thumbnail to R2 in resumable batches. You can pause anytime without losing progress.
                        </p>

                        <!-- Progress Bar -->
                        <div style="margin-bottom: 1rem;">
                            <div style="display: flex; justify-content: space-between; font-family: 'Geist Mono', monospace; font-size: 11px; color: #D6CEC3; margin-bottom: 6px;">
                                <span id="r2-progress-label"><?php echo esc_html($stats['offloaded'] . ' / ' . $stats['total'] . ' offloaded'); ?></span>
                                <strong id="r2-progress-pct" style="color: #FBBF24;"><?php echo esc_html($stats['percent']); ?>%</strong>
                            </div>
                            <div style="height: 10px; background: #11100F; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; overflow: hidden;">
                                <div id="r2-progress-bar" style="width: <?php echo esc_attr($stats['percent']); ?>%; height: 100%; background: linear-gradient(90deg, #B45309 0%, #FBBF24 100%); transition: width 0.25s ease;"></div>
                            </div>
                        </div>

                        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 1rem;">
                            <select id="r2-batch-size">
                                <option value="5">5 items / batch</option>
                                <option value="10" selected>10 items / batch</option>
                                <option value="20">20 items / batch</option>
                            </select>
                            <button type="button" id="mga-r2-start-btn" class="button button-primary" <?php disabled(!$configured); ?>>
                                ▶ Start / Resume Migration
                            </button>
                            <button type="button" id="mga-r2-pause-btn" class="button" style="display: none;">
                                ⏸ Pause
                            </button>
                        </div>

                        <!-- Live Console Log -->
                        <div id="mga-r2-log" style="background: #0E0D0C; border: 1px solid rgba(255,255,255,0.1); border-radius: 4px; padding: 10px 12px; height: 165px; overflow-y: auto; font-family: 'Geist Mono', monospace; font-size: 11px; color: #A39A8E; line-height: 1.55;">
                            <div>[READY] <?php echo $configured ? 'R2 credentials detected. Click "Test R2 Connection" first, then start migration.' : 'Enter your Cloudflare R2 credentials on the left to enable migration.'; ?></div>
                        </div>

                        <!-- Safe Local Cleanup Action -->
                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px dashed rgba(255,255,255,0.12); display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
                            <div style="font-size: 11.5px; color: #A39A8E;">
                                <strong style="color: #FAF7F2;">Free Server Disk Space:</strong> Remove local copies of verified R2 media (<?php echo esc_html($stats['local_removed']); ?> already freed).
                            </div>
                            <button type="button" id="mga-r2-purge-local-btn" class="button" <?php disabled(!$configured || !$cfg['serve_from_r2'] || $stats['offloaded'] === 0); ?>>
                                🗑 Purge Verified Local Copies
                            </button>
                        </div>
                    </div>

                    <!-- 3-Step Setup Reference Card -->
                    <div style="background: #171513; border: 1px solid rgba(255,255,255,0.12); border-radius: 4px; padding: 1.25rem 1.5rem;">
                        <div style="font-family: 'Geist Mono', monospace; font-size: 10px; font-weight: 800; color: #FBBF24; letter-spacing: 0.1em; text-transform: uppercase; margin-bottom: 0.5rem;">
                            3-STEP CLOUDFLARE R2 SETUP
                        </div>
                        <ol style="margin: 0; padding-left: 1.15rem; font-size: 12.5px; color: #D6CEC3; line-height: 1.65;">
                            <li>In Cloudflare Dashboard → <strong>R2 Object Storage</strong>, create a bucket (e.g. <code>magazineafrique-media</code>).</li>
                            <li>Under Bucket → <strong>Settings → Custom Domains</strong>, connect <code>media.magazineafrique.org</code> (zero egress, global CDN).</li>
                            <li>Under <strong>R2 → Manage R2 API Tokens</strong>, create an <strong>Object Read &amp; Write</strong> token scoped to that bucket, paste keys on the left, click <strong>Test R2 Connection</strong>, then run Migration!</li>
                        </ol>
                    </div>
                </div>

            </div>
        </div>

        <script>
        (function () {
          var ajaxUrl = <?php echo wp_json_encode(admin_url('admin-ajax.php')); ?>;
          var nonce   = <?php echo wp_json_encode($nonce); ?>;
          var running = false;

          var testBtn      = document.getElementById('mga-r2-test-btn');
          var probeBanner  = document.getElementById('mga-r2-probe-banner');
          var startBtn     = document.getElementById('mga-r2-start-btn');
          var pauseBtn     = document.getElementById('mga-r2-pause-btn');
          var purgeBtn     = document.getElementById('mga-r2-purge-local-btn');
          var batchSelect  = document.getElementById('r2-batch-size');
          var logBox       = document.getElementById('mga-r2-log');

          function appendLog(line, color) {
            if (!logBox) return;
            var div = document.createElement('div');
            div.textContent = '[' + new Date().toLocaleTimeString() + '] ' + line;
            if (color) div.style.color = color;
            logBox.appendChild(div);
            logBox.scrollTop = logBox.scrollHeight;
          }

          function updateStats(s) {
            if (!s) return;
            var elTotal = document.getElementById('r2-stat-total');
            var elOff   = document.getElementById('r2-stat-offloaded');
            var elBytes = document.getElementById('r2-stat-bytes');
            var elRem   = document.getElementById('r2-stat-remaining');
            var elPct   = document.getElementById('r2-stat-pct');
            var lbl     = document.getElementById('r2-progress-label');
            var pct     = document.getElementById('r2-progress-pct');
            var bar     = document.getElementById('r2-progress-bar');

            if (elTotal) elTotal.textContent = Number(s.total).toLocaleString();
            if (elOff)   elOff.textContent   = Number(s.offloaded).toLocaleString();
            if (elBytes) elBytes.textContent = s.bytes_human + ' synced to edge';
            if (elRem)   elRem.textContent   = Number(s.remaining).toLocaleString();
            if (elPct)   elPct.textContent   = s.percent + '% complete';
            if (lbl)     lbl.textContent     = s.offloaded + ' / ' + s.total + ' offloaded';
            if (pct)     pct.textContent     = s.percent + '%';
            if (bar)     bar.style.width     = s.percent + '%';
          }

          if (testBtn) {
            testBtn.addEventListener('click', function () {
              testBtn.disabled = true;
              testBtn.textContent = 'Testing R2...';
              var fd = new FormData();
              fd.append('action', 'magazineafrique_r2_test_connection');
              fd.append('nonce', nonce);

              fetch(ajaxUrl, { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (res) {
                  testBtn.disabled = false;
                  testBtn.textContent = '⚡ Test R2 Connection';
                  if (!probeBanner) return;
                  probeBanner.style.display = 'block';
                  if (res.success && !res.data.warning) {
                    probeBanner.style.background = 'rgba(16, 185, 129, 0.14)';
                    probeBanner.style.border = '1px solid rgba(16, 185, 129, 0.4)';
                    probeBanner.style.color = '#A7F3D0';
                    probeBanner.textContent = res.data.message;
                    appendLog(res.data.message, '#34D399');
                  } else if (res.success && res.data.warning) {
                    probeBanner.style.background = 'rgba(217, 119, 6, 0.16)';
                    probeBanner.style.border = '1px solid rgba(245, 158, 11, 0.45)';
                    probeBanner.style.color = '#FDE68A';
                    probeBanner.textContent = res.data.message;
                    appendLog(res.data.message, '#FBBF24');
                  } else {
                    probeBanner.style.background = 'rgba(239, 68, 68, 0.14)';
                    probeBanner.style.border = '1px solid rgba(239, 68, 68, 0.45)';
                    probeBanner.style.color = '#FCA5A5';
                    probeBanner.textContent = '✕ ' + ((res.data && res.data.message) || 'Connection failed.');
                    appendLog(probeBanner.textContent, '#F87171');
                  }
                })
                .catch(function (err) {
                  testBtn.disabled = false;
                  testBtn.textContent = '⚡ Test R2 Connection';
                  appendLog('Network error: ' + err.message, '#F87171');
                });
            });
          }

          function runNextBatch() {
            if (!running) return;
            var fd = new FormData();
            fd.append('action', 'magazineafrique_r2_migrate_batch');
            fd.append('nonce', nonce);
            fd.append('batch_size', batchSelect ? batchSelect.value : '10');

            fetch(ajaxUrl, { method: 'POST', body: fd })
              .then(function (r) { return r.json(); })
              .then(function (res) {
                if (!res.success) {
                  appendLog('STOPPED: ' + ((res.data && res.data.message) || 'Batch error'), '#F87171');
                  stopMigration();
                  return;
                }
                if (res.data.logs && res.data.logs.length) {
                  res.data.logs.forEach(function (l) {
                    appendLog(l, l.indexOf('ERR') === 0 ? '#F87171' : '#34D399');
                  });
                }
                updateStats(res.data.stats);
                if (res.data.done) {
                  appendLog('✓ MIGRATION COMPLETE — All Media Library items synced to Cloudflare R2!', '#FBBF24');
                  stopMigration();
                } else if (running) {
                  setTimeout(runNextBatch, 300);
                }
              })
              .catch(function (err) {
                appendLog('Network interruption: ' + err.message + ' — click Resume to continue.', '#F87171');
                stopMigration();
              });
          }

          function stopMigration() {
            running = false;
            if (startBtn) {
              startBtn.disabled = false;
              startBtn.textContent = '▶ Start / Resume Migration';
            }
            if (pauseBtn) pauseBtn.style.display = 'none';
          }

          if (startBtn) {
            startBtn.addEventListener('click', function () {
              running = true;
              startBtn.disabled = true;
              startBtn.textContent = 'Migrating...';
              if (pauseBtn) pauseBtn.style.display = 'inline-flex';
              appendLog('Starting Cloudflare R2 batch offload...', '#FBBF24');
              runNextBatch();
            });
          }

          if (pauseBtn) {
            pauseBtn.addEventListener('click', function () {
              appendLog('Migration paused by operator.', '#FBBF24');
              stopMigration();
            });
          }

          if (purgeBtn) {
            purgeBtn.addEventListener('click', function () {
              if (!window.confirm('Delete local server copies ONLY for attachments already verified on Cloudflare R2? Make sure your live site images load cleanly from R2 first.')) {
                return;
              }
              purgeBtn.disabled = true;
              purgeBtn.textContent = 'Purging local copies...';

              function purgeNext() {
                var fd = new FormData();
                fd.append('action', 'magazineafrique_r2_purge_local_batch');
                fd.append('nonce', nonce);
                fetch(ajaxUrl, { method: 'POST', body: fd })
                  .then(function (r) { return r.json(); })
                  .then(function (res) {
                    if (!res.success) {
                      appendLog('Cleanup halted: ' + ((res.data && res.data.message) || 'Error'), '#F87171');
                      purgeBtn.disabled = false;
                      purgeBtn.textContent = '🗑 Purge Verified Local Copies';
                      return;
                    }
                    if (res.data.removed > 0) {
                      appendLog('Freed local disk copies for ' + res.data.removed + ' verified R2 attachments.', '#34D399');
                    }
                    if (res.data.done) {
                      appendLog('✓ Local disk cleanup complete.', '#FBBF24');
                      purgeBtn.textContent = '✓ Local Copies Freed';
                    } else {
                      setTimeout(purgeNext, 250);
                    }
                  });
              }
              purgeNext();
            });
          }
        })();
        </script>
        <?php
    }
}
