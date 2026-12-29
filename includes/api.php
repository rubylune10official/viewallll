<?php
// includes/api.php

require_once __DIR__ . '/config.php';

/**
 * Send HTTP request to Node.js backend API
 *
 * @param string      $method      GET, POST, PUT, DELETE
 * @param string      $endpoint    e.g. '/creators' or '/admin/videos/1'
 * @param array|null  $data        Payload array (JSON or multipart)
 * @param string|null $token       JWT Bearer token for admin endpoints
 * @param bool        $isMultipart True if $data contains CURLFile or multipart fields
 * @return array ['status' => int, 'success' => bool, 'message' => string, 'data' => mixed]
 */
function api_request(
    string $method,
    string $endpoint,
    ?array $data = null,
    ?string $token = null,
    bool $isMultipart = false
): array {
    $url = rtrim(API_BASE_URL, '/') . '/' . ltrim($endpoint, '/');
    $ch = curl_init();

    $headers = ['Accept: application/json'];
    if ($token) {
        $headers[] = 'Authorization: Bearer ' . $token;
    }

    $method = strtoupper($method);
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);

    if ($data !== null && in_array($method, ['POST', 'PUT', 'PATCH'], true)) {
        if ($isMultipart) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        } else {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        }
    }

    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

    $responseBody = curl_exec($ch);
    $curlErr = curl_error($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($curlErr) {
        return [
            'status' => 503,
            'success' => false,
            'message' => 'Backend API server is unreachable. Ensure server.js is running.',
            'data' => null
        ];
    }

    $decoded = json_decode((string)$responseBody, true);
    if (!is_array($decoded)) {
        return [
            'status' => $httpCode ?: 500,
            'success' => false,
            'message' => 'Invalid response received from backend API.',
            'data' => null
        ];
    }

    return [
        'status' => $httpCode,
        'success' => (bool)($decoded['success'] ?? false),
        'message' => (string)($decoded['message'] ?? ''),
        'data' => $decoded['data'] ?? null
    ];
}

/**
 * Helper to fetch public site settings (cached per request)
 */
function get_site_settings(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $defaults = [
        'site_name' => 'View Hub',
        'site_tagline' => 'Curated Creator Videos & Channels',
        'videos_per_page' => '12'
    ];

    $res = api_request('GET', '/settings');
    if ($res['success'] && is_array($res['data'])) {
        $cached = array_merge($defaults, $res['data']);
    } else {
        $cached = $defaults;
    }

    return $cached;
}

/**
 * Convert PHP $_FILES entry into CURLFile safely
 */
function make_curl_file(array $file): ?CURLFile
{
    if (empty($file['tmp_name']) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }
    $mime = mime_content_type($file['tmp_name']) ?: ($file['type'] ?? 'application/octet-stream');
    return new CURLFile($file['tmp_name'], $mime, $file['name'] ?? 'upload.jpg');
}