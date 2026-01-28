<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

function is_text(string $text, int $min, int $max): bool {
    $len = strlen($text);
    return $len >= $min && $len <= $max;
}

if (!isset($_SESSION['txataren_mezuak'])) {
    $_SESSION['txataren_mezuak'] = [];
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    echo json_encode(['ok' => false, 'error' => 'JSON okerra'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($payload['action'] ?? '') === 'clear') {
    $_SESSION['txataren_mezuak'] = [];
    echo json_encode(['ok' => true], JSON_UNESCAPED_UNICODE);
    exit;
}

$mezua = trim($payload['mezua'] ?? '');

if (!is_text($mezua, 1, 500)) {
    echo json_encode(['ok' => false, 'error' => 'Mesedez, sartu mezua.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$apiKey = getenv('OPENAI_API_KEY') ?? '';
if ($apiKey === '') {
    echo json_encode(['ok' => false, 'error' => 'OPENAI_API_KEY falta da (ingurune-aldagaia)'], JSON_UNESCAPED_UNICODE);
    exit;
}

// Guardar user
$_SESSION['txataren_mezuak'][] = ['role' => 'user', 'content' => $mezua];

// System + historial
$messages = array_merge(
    [[
        'role' => 'system',
        'content' => 'Zu laguntzailea zara. Erantzun laburrak eta argiak eman behar dituzu testu formatuan.'
    ]],
    $_SESSION['txataren_mezuak']
);

// cURL chat/completions
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, 'https://api.openai.com/v1/chat/completions');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_CUSTOMREQUEST, 'POST');
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Content-Type: application/json',
    'Authorization: Bearer ' . $apiKey,
]);

$postData = [
    'model' => 'gpt-4o-mini',
    'messages' => $messages,
    'temperature' => 0.7
];

curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData, JSON_UNESCAPED_UNICODE));

$response = curl_exec($ch);

if ($response === false) {
    $err = curl_error($ch);
    curl_close($ch);
    array_pop($_SESSION['txataren_mezuak']);
    echo json_encode(['ok' => false, 'error' => 'cURL errorea: ' . $err], JSON_UNESCAPED_UNICODE);
    exit;
}

curl_close($ch);

$result = json_decode($response, true);

if (isset($result['choices'][0]['message']['content'])) {
    $bot = $result['choices'][0]['message']['content'];

    $_SESSION['txataren_mezuak'][] = ['role' => 'assistant', 'content' => $bot];

    echo json_encode(['ok' => true, 'bot' => $bot], JSON_UNESCAPED_UNICODE);
    exit;
}

if (isset($result['error']['message'])) {
    array_pop($_SESSION['txataren_mezuak']);
    echo json_encode(['ok' => false, 'error' => 'Errorea: ' . $result['error']['message']], JSON_UNESCAPED_UNICODE);
    exit;
}

array_pop($_SESSION['txataren_mezuak']);
echo json_encode(['ok' => false, 'error' => 'Errore ezezaguna gertatu da.'], JSON_UNESCAPED_UNICODE);
