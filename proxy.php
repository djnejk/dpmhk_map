<?php
// =======================
// Jednoduchá CORS proxy
// =======================

// ====== KONFIGURACE ======
$ANONYMIZE_DRIVER_NAMES = false; // ← false = zobrazovat původní jména

// =======================

// povol CORS
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

// OPTIONS preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// cílový backend
$BASE_URL = "https://dpmhk.qrbus.me";

// povolené endpointy (ochrana proti open proxy)
$ALLOWED_PATHS = [
    "/index/getAllRtdVehicles",
    "/index/getLinesWithRoutes",
    "/index/getAllPlatforms",
    "/index/getAllStops",
    "/index/getAllLines",
    "/index/getLineStops",
    "/index/getLineStopList",
    "/index/getPlatformLineSchedule",
    "/index/getAllPlaces"
];

// požadovaná cesta
$path = $_GET['path'] ?? '';
$path = '/' . ltrim($path, '/');

$postPaths = ['/index/getRoute', '/index/getTripsOnPlatform'];
$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($isPost) {
    $ALLOWED_PATHS = $postPaths;
    $body = file_get_contents('php://input', false, null, 0, 1025);
    if (strlen($body) > 1024 || !is_object(json_decode($body))) {
        http_response_code(400);
        exit;
    }
}

// kontrola whitelistu
if (!in_array($path, $ALLOWED_PATHS, true)) {
    http_response_code(403);
    echo json_encode([
        "error" => "Path not allowed",
        "path" => $path
    ]);
    exit;
}

// query string (bez path)
$query = $_SERVER['QUERY_STRING'] ?? '';
$query = preg_replace('/(^|&)path=[^&]*/', '', $query);
$query = ltrim($query, '&');

// výsledná URL
$url = $BASE_URL . $path;
if ($query !== '') {
    $url .= '?' . $query;
}

// cURL
$ch = curl_init($url);
// Na Windows použij systémové certifikáty, pokud PHP nemá vlastní CA soubor.
if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && !ini_get('curl.cainfo')) {
    curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
}
curl_setopt_array($ch, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_FOLLOWLOCATION => true,
    CURLOPT_CONNECTTIMEOUT => 10,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_USERAGENT => "DPmHK-Proxy/1.0",
    CURLOPT_SSL_VERIFYPEER => true
]);

if ($isPost) {
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_POSTFIELDS => $body
    ]);
}

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);

if ($response === false) {
    http_response_code(502);
    echo json_encode([
        "error" => "Upstream request failed",
        "detail" => curl_error($ch)
    ]);
    exit;
}

// ====== ANONYMIZACE JMÉNA ŘIDIČE ======
if (
    $ANONYMIZE_DRIVER_NAMES &&
    $httpCode === 200 &&
    str_contains((string)$contentType, "application/json")
) {
    $data = json_decode($response, true);

    if (json_last_error() === JSON_ERROR_NONE) {
        if (isset($data['vehicles']) && is_array($data['vehicles'])) {
            foreach ($data['vehicles'] as &$v) {
                if (!isset($v['dr'])) {
                    continue;
                }

                $dr = trim((string)$v['dr']);
                if ($dr === '') {
                    continue;
                }

                // pokud je unknown / unkown / UNKNOWN → nech být
                if (preg_match('/unk(n)?own/i', $dr)) {
                    continue;
                }

                // jinak anonymizuj
                $v['dr'] = "Skryté jméno " . $v['dn'];
            }
            unset($v);
        }

        // zpět na JSON
        $response = json_encode($data, JSON_UNESCAPED_UNICODE);
    }
}

// přeposlat content-type
if ($contentType) {
    header("Content-Type: $contentType");
}

http_response_code($httpCode);
echo $response;
