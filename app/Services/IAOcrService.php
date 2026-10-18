<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IAOcrService
{
    public function extractDataFromTicket(string $imagePath): ?array
    {
        $apiKey = config('services.openai.api_key') ?: env('OPENAI_API_KEY');
        if (!$apiKey) {
            Log::error('Falta la API Key de OpenAI (OPENAI_API_KEY) en el archivo .env o en config/services.php');
            return null;
        }

        $fullPath = storage_path('app/public/' . $imagePath);
        if (!file_exists($fullPath)) {
            $fullPath = storage_path('app/' . $imagePath);
        }

        if (!file_exists($fullPath)) {
            Log::error('La imagen del ticket no existe en las rutas de almacenamiento: ' . $imagePath);
            return null;
        }

        // Optimizar y redimensionar imagen a un máximo de 1600px en backend
        $optimized = $this->getOptimizedBase64($fullPath);
        $base64Image = $optimized['base64'];
        $mimeType = $optimized['mime_type'];

        $prompt = "Extrae la siguiente información de este ticket de balanza y devuelve ÚNICAMENTE un objeto JSON válido (sin formato Markdown, sin código, solo las llaves). Las claves del JSON deben ser exactamente:
        - fecha_hora_ingreso (formato YYYY-MM-DD HH:MM:SS o null si no se encuentra)
        - peso_ingreso_kg (solo el número decimal o null si no se encuentra)
        - fecha_hora_salida (formato YYYY-MM-DD HH:MM:SS o null si no se encuentra)
        - peso_salida_kg (solo el número decimal o null si no se encuentra)
        - observacion (el texto del campo de observaciones o notas que indique el destino/campo, o null si no hay)";

        $model = config('services.openai.model') ?: env('OPENAI_MODEL', 'gpt-6-luna');

        $maxAttempts = 2;
        for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
            try {
                $response = Http::withoutVerifying()
                    ->timeout(60)
                    ->withToken($apiKey)
                    ->post('https://api.openai.com/v1/chat/completions', [
                        'model' => $model,
                        'messages' => [
                            [
                                'role' => 'user',
                                'content' => [
                                    [
                                        'type' => 'text',
                                        'text' => $prompt,
                                    ],
                                    [
                                        'type' => 'image_url',
                                        'image_url' => [
                                            'url' => "data:{$mimeType};base64,{$base64Image}",
                                            'detail' => 'high',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                        'response_format' => [
                            'type' => 'json_object',
                        ],
                        'max_completion_tokens' => 2500,
                    ]);

                if ($response->successful()) {
                    $data = $response->json();
                    $content = $data['choices'][0]['message']['content'] ?? '';
                    $text = str_replace(['```json', '```'], '', $content);
                    $json = json_decode(trim($text), true);

                    if (!$json && preg_match('/\{[\s\S]*\}/', $text, $matches)) {
                        $json = json_decode($matches[0], true);
                    }

                    if ($json) {
                        Log::info("OpenAI OCR completado con éxito usando {$model}:", $json);
                        return $json;
                    }

                    Log::warning("OpenAI OCR devolvió respuesta no parseable con {$model} (Intento {$attempt}/{$maxAttempts}): " . $content);
                } else {
                    Log::warning("OpenAI OCR falló con modelo {$model} (Status {$response->status()}, Intento {$attempt}/{$maxAttempts}): " . $response->body());
                }
            } catch (\Exception $e) {
                Log::error("OpenAI OCR excepción con modelo {$model} (Intento {$attempt}/{$maxAttempts}): " . $e->getMessage());
            }

            if ($attempt < $maxAttempts) {
                sleep(2);
            }
        }

        return null;
    }

    /**
     * Redimensiona la imagen a un máximo de 1600px de ancho para optimizar memoria,
     * ancho de banda y velocidad de procesamiento de la IA.
     */
    protected function getOptimizedBase64(string $fullPath): array
    {
        $mimeType = mime_content_type($fullPath) ?: 'image/jpeg';
        $fileData = file_get_contents($fullPath);

        if (function_exists('getimagesize') && function_exists('imagecreatefromstring')) {
            $imageInfo = @getimagesize($fullPath);
            if ($imageInfo && isset($imageInfo[0]) && $imageInfo[0] > 1600) {
                $srcWidth = $imageInfo[0];
                $srcHeight = $imageInfo[1];
                $targetWidth = 1600;
                $targetHeight = (int) round(($srcHeight / $srcWidth) * $targetWidth);

                $srcImage = @imagecreatefromstring($fileData);
                if ($srcImage) {
                    $dstImage = imagecreatetruecolor($targetWidth, $targetHeight);

                    if ($mimeType === 'image/png') {
                        imagealphablending($dstImage, false);
                        imagesavealpha($dstImage, true);
                    }

                    imagecopyresampled($dstImage, $srcImage, 0, 0, 0, 0, $targetWidth, $targetHeight, $srcWidth, $srcHeight);

                    ob_start();
                    if ($mimeType === 'image/png') {
                        imagepng($dstImage, null, 7);
                    } else {
                        imagejpeg($dstImage, null, 85);
                        $mimeType = 'image/jpeg';
                    }
                    $fileData = ob_get_clean();

                    imagedestroy($srcImage);
                    imagedestroy($dstImage);
                }
            }
        }

        return [
            'base64' => base64_encode($fileData),
            'mime_type' => $mimeType,
        ];
    }
}
