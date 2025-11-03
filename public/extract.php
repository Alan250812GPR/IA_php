<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
// ------------------------------------

header("Content-Type: application/json");

// 1. Cargar Composer
require __DIR__ . '/../vendor/autoload.php';

// 2. Usar nuestra clase
use App\LlamaService;

// 3. Validar POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido. Use POST.']);
    exit;
}

// 4. Leer el JSON crudo
$jsonPayload = file_get_contents("php://input");
$data = json_decode($jsonPayload, true);

// 5. Validar el texto
if (json_last_error() !== JSON_ERROR_NONE || !isset($data['text']) || empty(trim($data['text']))) {
    http_response_code(400);
    echo json_encode(['error' => 'JSON inválido o campo "text" faltante o vacío.']);
    exit;
}

$rawText = $data['text'];

// 6. Ejecutar el proceso
try {
    // Asegúrate de que PHP tenga tiempo de ejecutar el modelo
    set_time_limit(120);

    // ¡Importante! Pasa tus rutas aquí si son diferentes
    // $llama = new LlamaService('/ruta/a/llama', '/ruta/a/modelo.gguf');
    $llama = new LlamaService(
        '/opt/homebrew/bin/llama-cli',  // <-- ¡VERIFICA ESTO!
        '/Applications/XAMPP/xamppfiles/htdocs/AsturianoOcrByNuts/tinyllama-1.1b-chat-v1.0.Q8_0.gguf'
    );

    $extractedData = $llama->extractData($rawText);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'data' => $extractedData,
    ]);

} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}