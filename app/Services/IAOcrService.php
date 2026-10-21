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

        // Si la imagen viene en formato HEIC/HEIF (iPhone/Samsung), convertirla a JPEG
        $this->ensureJpegFormat($fullPath);

        // Optimizar y redimensionar imagen a un máximo de 1600px en backend
        $optimized = $this->getOptimizedBase64($fullPath);
        $base64Image = $optimized['base64'];
        $mimeType = $optimized['mime_type'];

        $prompt = "Extrae la siguiente información de este ticket de balanza y devuelve ÚNICAMENTE un objeto JSON válido (sin formato Markdown, sin código, solo las llaves). Las claves del JSON deben ser exactamente:
        - chofer (el nombre completo del chofer o conductor tal como figura en el ticket, por ejemplo en el campo 'CHOFER' o 'CONDUCTOR', o null si no se encuentra)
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
            'mime_type' => $mimeType === 'image/jpg' ? 'image/jpeg' : $mimeType,
        ];
    }

    /**
     * Si la imagen está en formato HEIC o HEIF, la convierte automáticamente a JPEG estándar
     * para que pueda ser leída por OpenAI y visualizada en navegadores.
     */
    protected function ensureJpegFormat(string $fullPath): void
    {
        $mime = @mime_content_type($fullPath) ?: '';
        if ($mime === 'image/heic' || $mime === 'image/heif') {
            Log::info("Detectada imagen HEIC/HEIF en {$fullPath}, convirtiendo a JPEG...");
            $tempJpg = $fullPath . '_converted.jpg';

            // 1. Intentar con heic-cli
            @exec("npx -y heic-cli -i \"{$fullPath}\" -o \"{$tempJpg}\"", $out, $code);
            if ($code === 0 && file_exists($tempJpg) && filesize($tempJpg) > 0) {
                @rename($tempJpg, $fullPath);
                Log::info("Conversión HEIC a JPEG exitosa con heic-cli: {$fullPath}");
                return;
            }

            // 2. Intentar con ImageMagick (magick)
            @exec("magick \"{$fullPath}\" \"{$tempJpg}\"", $out2, $code2);
            if ($code2 === 0 && file_exists($tempJpg) && filesize($tempJpg) > 0) {
                @rename($tempJpg, $fullPath);
                Log::info("Conversión HEIC a JPEG exitosa con ImageMagick: {$fullPath}");
                return;
            }

            // 3. Intentar con heif-convert (Linux)
            @exec("heif-convert \"{$fullPath}\" \"{$tempJpg}\"", $out3, $code3);
            if ($code3 === 0 && file_exists($tempJpg) && filesize($tempJpg) > 0) {
                @rename($tempJpg, $fullPath);
                Log::info("Conversión HEIC a JPEG exitosa con heif-convert: {$fullPath}");
                return;
            }
        }
    }

    /**
     * Valida si el nombre del chofer extraído del ticket coincide con el conductor o usuario asignado.
     */
    public function validarCoincidenciaConductor(?string $choferTicket, $conductor, $user = null): bool
    {
        if (empty($choferTicket)) {
            // Si el OCR no detectó ningún texto en el campo chofer, no bloquear indebidamente
            return true;
        }

        $normTicket = $this->normalizarTexto($choferTicket);
        $ticketTokens = array_filter(explode(' ', $normTicket), fn($t) => strlen($t) >= 3);

        if (empty($ticketTokens)) {
            return true;
        }

        $nombresConductor = '';
        if ($conductor) {
            $nombresConductor .= " {$conductor->nombres} {$conductor->apellidos} ";
        }
        if ($user) {
            $nombresConductor .= " {$user->name} ";
        }

        $normTarget = $this->normalizarTexto($nombresConductor);
        $targetTokens = array_filter(explode(' ', $normTarget), fn($t) => strlen($t) >= 3);

        if (empty($targetTokens)) {
            return true;
        }

        foreach ($ticketTokens as $tToken) {
            foreach ($targetTokens as $cToken) {
                // Coincidencia exacta de token (nombre o apellido)
                if ($tToken === $cToken) {
                    return true;
                }
                // Variantes fonéticas o de tipeo menores (ej. Yoandy vs Johandy)
                if (strlen($tToken) >= 4 && strlen($cToken) >= 4) {
                    if (levenshtein($tToken, $cToken) <= 1 || soundex($tToken) === soundex($cToken)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * Normaliza un texto removiendo tildes, signos y pasando a minúsculas.
     */
    public function normalizarTexto(string $str): string
    {
        $str = mb_strtolower($str, 'UTF-8');
        $str = str_replace(
            ['á', 'é', 'í', 'ó', 'ú', 'ü', 'ñ'],
            ['a', 'e', 'i', 'o', 'u', 'u', 'n'],
            $str
        );
        return preg_replace('/[^a-z0-9\s]/', ' ', $str);
    }
}

