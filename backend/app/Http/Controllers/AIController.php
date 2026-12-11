<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AIController extends Controller
{
    /**
     * Mengirim prompt ke Qwen untuk dikembangkan.
     */
    public function enhancePrompt(Request $request)
    {
        $request->validate([
            'prompt' => 'required|string|max:3000',
        ]);

        $prompt = $request->prompt;

        try {
            $response = Http::timeout(config('services.lmstudio.timeout'))
                ->post(config('services.lmstudio.url') . '/chat/completions', [
                    'model' => config('services.lmstudio.model'),
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are an expert AI image prompt engineer. Improve the user prompt into a detailed, descriptive English prompt for text-to-image generation. Preserve the original idea. Return only the improved prompt, without explanations.'
                        ],
                        [
                            'role' => 'user',
                            'content' => $prompt
                        ]
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 500,
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Qwen gagal memberikan respons.',
                    'detail' => $response->json(),
                ], 502);
            }

            return response()->json([
                'success' => true,
                'original_prompt' => $prompt,
                'enhanced_prompt' => trim(
                    $response->json('choices.0.message.content', '')
                ),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Tidak dapat terhubung ke LM Studio.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Menganalisis gambar menggunakan Qwen Vision.
     */
    public function analyzeImage(Request $request)
    {
        $request->validate([
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        try {
            $file = $request->file('image');

            $base64 = base64_encode(
                file_get_contents($file->getRealPath())
            );

            $mime = $file->getMimeType();

            $response = Http::timeout(180)
                ->post(config('services.lmstudio.url') . '/chat/completions', [
                    'model' => config('services.lmstudio.model'),
                    'messages' => [
                        [
                            'role' => 'user',
                            'content' => [
                                [
                                    'type' => 'text',
                                    'text' => 'Describe this image in detail. Explain its objects, colors, composition, lighting and visual style. Answer in Indonesian.'
                                ],
                                [
                                    'type' => 'image_url',
                                    'image_url' => [
                                        'url' => "data:{$mime};base64,{$base64}"
                                    ]
                                ]
                            ]
                        ]
                    ],
                    'max_tokens' => 700,
                ]);

            if (!$response->successful()) {
                return response()->json([
                    'message' => 'Gagal menganalisis gambar.',
                    'detail' => $response->json(),
                ], 502);
            }

            return response()->json([
                'success' => true,
                'analysis' => $response->json(
                    'choices.0.message.content',
                    ''
                ),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'message' => 'Terjadi kesalahan saat menganalisis gambar.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }
}
