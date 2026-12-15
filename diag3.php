<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// Use cURL which handles gzip/deflate automatically
$url     = 'http://localhost/AI/amharic-spell-checker/check.php';
$payload = json_encode(['text' => 'ሰዉ ቤቱ ሄደ ምድብ ጠጣ'], JSON_UNESCAPED_UNICODE);

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Accept-Encoding: identity',   // tell server: NO gzip
    'Accept: application/json',
]);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_ENCODING, '');   // auto-decode gzip if any
curl_setopt($ch, CURLOPT_VERBOSE, false);
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error    = curl_error($ch);
curl_close($ch);

echo '<pre>';
echo "HTTP: $httpCode\n";
if ($error) echo "cURL error: $error\n";
echo "Response length: " . strlen($response) . " bytes\n\n";
echo "RAW:\n" . htmlspecialchars($response) . "\n\n";

$dec = json_decode($response, true);
echo "JSON decoded:\n";
print_r($dec);
echo '</pre>';
?>
