<?php

namespace App;

class LlamaService
{
    private string $llamaExecPath;
    private string $modelPath;

    /**
     * ¡CONFIGURACIÓN CRUCIAL!
     * Ajusta estas rutas a las de tu Mac.
     */
    public function __construct(
        string $llamaExecPath = __DIR__ . '/../bin/llama-cli',
        string $modelPath = __DIR__ . '/../models/tinyllama-1.1b-chat-v1.0.Q8_0.gguf'
    ) {
        $this->llamaExecPath = $llamaExecPath;
        $this->modelPath = $modelPath;

        if (!file_exists($this->llamaExecPath)) {
            throw new \Exception("No se encuentra el ejecutable de Llama: $this->llamaExecPath");
        }
        if (!file_exists($this->modelPath)) {
            throw new \Exception("No se encuentra el modelo GGUF: $this->modelPath");
        }
    }

    /**
     * Ejecuta el modelo "en frío".
     */
    public function extractData(string $rawText): array
    {
        // 1. Crear el prompt
        $prompt = $this->createPrompt($rawText);

        // 2. Definir el esquema JSON que esperamos (la "gramática")
        // Esta cadena define el JSON: {"fecha": "string", "total": numero}
        // Ya está formateada correctamente para GBNF, no debe modificarse.
        $jsonSchema = 'root ::= "{" S "\\"fecha\\"" S ":" S string S "," S "\\"total\\"" S ":" S number S "}" S';

        // 3. Construir el comando de shell
        // escapeshellarg se encarga de proteger la gramática y el prompt
        $command = escapeshellarg($this->llamaExecPath) .
            " -m " . escapeshellarg($this->modelPath) . // Modelo a usar
            " -n 256" .                 // Máx tokens de respuesta
            " --temp 0.0" .               // Cero aleatoriedad (determinista)
            " --prompt " . escapeshellarg($prompt) . // El prompt
            " --grammar " . escapeshellarg($jsonSchema) .  // ¡La magia! Forzar JSON
            //" 2>/dev/null"; // <-- CORRECCIÓN: Ignora los logs (stderr) para capturar solo el JSON (stdout)
            " 2>&1"; // <-- CAMBIO TEMPORAL

        // 4. Ejecutar el comando (¡ESTO TARDARÁ SEGUNDOS!)
        $output = shell_exec($command);

        if ($output === null || empty($output)) {
            throw new \Exception("Error al ejecutar llama.cpp o no hubo salida.");
        }

        // 5. El 'output' DEBERÍA ser solo el JSON gracias a la gramática
        $data = json_decode(trim($output), true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            // Si falla, es útil ver qué devolvió el modelo
            throw new \Exception("llama.cpp no devolvió un JSON válido. Salida: " . $output);
        }

        return $data;
    }

    /**
     * El prompt que le daremos al modelo.
     * Es diferente al de Ollama; debe ser más directo.
     */
    private function createPrompt(string $rawText): string
    {
        // Para llamadas directas, es mejor usar un formato de chat si el modelo fue entrenado para ello.
        $systemPrompt = "Eres un asistente experto en extraer datos de tickets. Responde solo con JSON.";

        $userPrompt = "Analiza el siguiente texto de ticket y extrae la fecha (YYYY-MM-DD) y el total. " .
            "Texto: \"\"\"" . $rawText . "\"\"\"";

        // Formato específico de TinyLlama
        return "<|system|>\n" . $systemPrompt . "</s>\n<|user|>\n" . $userPrompt . "</s>\n<|assistant|>\n";
    }
}