<?php
require __DIR__ . '/../src/Api.php';

header('Access-Control-Allow-Origin: ' . (getenv('CORS_ORIGIN') ?: 'http://localhost'));
header('Access-Control-Allow-Headers: Content-Type, Authorization');
header('Content-Type: application/json');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}
$predict = function (array $input): array {
    $context = stream_context_create(['http' => ['method' => 'POST', 'header' => 'Content-Type: application/json',
        'content' => json_encode($input), 'ignore_errors' => true, 'timeout' => 10]]);
    $raw = @file_get_contents((getenv('ML_URL') ?: 'http://ml:5000') . '/api/predict', false, $context);
    $data = $raw === false ? null : json_decode($raw, true);
    if (!is_array($data)) {
        return [502, ['error' => 'Model service unavailable']];
    }
    return [isset($data['label']) ? 200 : 400, $data];
};
$api = new Api(new PDO('sqlite:' . (getenv('DB_PATH') ?: '/data/app.db')), $predict);
$body = json_decode((string) file_get_contents('php://input'), true);
$token = str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION'] ?? '');
[$code, $out] = $api->handle($_SERVER['REQUEST_METHOD'], (string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), is_array($body) ? $body : [], $token);
http_response_code($code);
echo json_encode($out);
