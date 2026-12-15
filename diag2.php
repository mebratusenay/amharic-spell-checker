<?php
/**
 * Simulates exactly what app.js does — POST JSON to check.php
 * Visit: http://localhost/AI/amharic-spell-checker/diag2.php
 */
ini_set('display_errors', 1);
error_reporting(E_ALL);

$url     = 'http://localhost/AI/amharic-spell-checker/check.php';
$payload = json_encode(['text' => 'ሰዉ ቤቱ ሄደ ምድብ ጠጣ'], JSON_UNESCAPED_UNICODE);

$opts = [
    'http' => [
        'method'  => 'POST',
        'header'  => "Content-Type: application/json\r\nAccept: application/json\r\n",
        'content' => $payload,
        'ignore_errors' => true,
    ]
];

$context  = stream_context_create($opts);
$response = file_get_contents($url, false, $context);
$httpCode = $http_response_header[0] ?? 'unknown';

echo '<pre>';
echo "=== REQUEST ===\n";
echo "URL: $url\n";
echo "Payload: $payload\n\n";

echo "=== HTTP STATUS ===\n";
echo $httpCode . "\n\n";

echo "=== RAW RESPONSE ===\n";
echo htmlspecialchars($response) . "\n\n";

echo "=== JSON DECODE ===\n";
$decoded = json_decode($response, true);
if ($decoded === null) {
    echo "JSON PARSE FAILED: " . json_last_error_msg() . "\n";
    echo "Response length: " . strlen($response) . " bytes\n";
    echo "First 500 chars (hex):\n";
    echo chunk_split(bin2hex(substr($response, 0, 500)), 2, ' ') . "\n";
} else {
    print_r($decoded);
}
echo '</pre>';
?>
