<?php
// Silencia errores por si acaso, los capturaremos
error_reporting(0);
ini_set('display_errors', 0);

header('Content-Type: text/plain');

$binPath = __DIR__ . '/../bin/llama-cli';
$modelPath = __DIR__ . '/../models/tinyllama-1.1b-chat-v1.0.Q8_0.gguf';

echo "--- Verificando permisos como usuario: " . shell_exec('whoami') . "\n";

echo "\n--- ¿Existe el binario? --- \n";
echo "Ruta: $binPath\n";
var_dump(file_exists($binPath));

echo "\n--- ¿Existe el modelo? --- \n";
echo "Ruta: $modelPath\n";
var_dump(file_exists($modelPath));

echo "\n--- Intentando leer el directorio 'models' --- \n";
$output = shell_exec('ls -la ' . escapeshellarg(__DIR__ . '/../models/') . ' 2>&1');
echo $output;

echo "\n--- Intentando leer el directorio 'bin' --- \n";
$output = shell_exec('ls -la ' . escapeshellarg(__DIR__ . '/../bin/') . ' 2>&1');
echo $output;

?>