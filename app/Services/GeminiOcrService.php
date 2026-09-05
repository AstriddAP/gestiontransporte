<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiOcrService
{
    public function extractDataFromTicket(string $imagePath): ?array
    {
        $apiKey = env('GEMINI_API_KEY');
        if (!$apiKey) {
            Log::error('Falta la API Key de Gemini en el archivo .env');
            return null;
        }

        $fullPath = storage_path('app/public/' . $imagePath);
        if (!file_exists($fullPath)) {
            Log::error('La imagen del ticket no existe en: ' . $fullPath);
            return null;
        }

        $base64Image = base64_encode(file_get_contents($fullPath));
        $mimeType = mime_content_type($fullPath);

        $prompt = "Extrae la siguiente información de este ticket de balanza y devuelve ÚNICAMENTE un objeto JSON válido (sin formato Markdown, sin código, solo las llaves). Las claves del JSON deben ser exactamente:
        - fecha_hora_ingreso (formato YYYY-MM-DD HH:MM:SS o null si no se encuentra)
        - peso_ingreso_kg (solo el número decimal o null si no se encuentra)
        - fecha_hora_salida (formato YYYY-MM-DD HH:MM:SS o null si no se encuentra)
        - peso_salida_kg (solo el número decimal o null si no se encuentra)
        - observacion (el texto del campo de observaciones o notas que indique el destino/campo, o null si no hay)";

        $models = ['gemini-3.6-flash', 'gemini-3.5-flash', 'gemini-3.5-flash-lite'];
        $json = null;

        foreach ($models as $model) {
            $response = Http::withoutVerifying()->timeout(60)->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}", [
                'contents' => [
                    [
                        'parts' => [
                            ['text' => $prompt],
                            [
                                'inline_data' => [
                                    'mime_type' => $mimeType,
                                    'data' => $base64Image
                                ]
                            ]
                        ]
                    ]
                ],
                'generationConfig' => [
                    'response_mime_type' => 'application/json',
                ]
            ]);

            if ($response->successful()) {
                $data = $response->json();
                $text = $data['candidates'][0]['content']['parts'][0]['text'] ?? '';
                $text = str_replace(['```json', '```'], '', $text);
                $json = json_decode(trim($text), true);

                if ($json) {
                    Log::info("Gemini OCR completado con éxito usando {$model}:", $json);
                    return $json;
                }
            } else {
                Log::warning("Gemini OCR fallo con modelo {$model} (Status {$response->status()}): " . $response->body());
            }
        }

        Log::error('Fallo la llamada a Gemini API en todos los modelos disponibles.');
        return null;
    }
}
