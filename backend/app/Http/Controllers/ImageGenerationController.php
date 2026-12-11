<?php

namespace App\Http\Controllers;

use App\Models\GeneratedImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageGenerationController extends Controller
{
    /**
     * Membuat gambar menggunakan Stable Diffusion.
     */
    public function generate(Request $request)
    {
        $validated = $request->validate([
            'prompt' => 'required|string|max:3000',
            'negative_prompt' => 'nullable|string|max:1000',
            'width' => 'nullable|integer|in:384,432,512,768',
            'height' => 'nullable|integer|in:384,432,512,768',
            'style' => 'nullable|string|max:100',
        ]);

        try {
            $prompt = $validated['prompt'];
            $negative = $validated['negative_prompt'] ?? '';

            $width = $validated['width'] ?? 512;
            $height = $validated['height'] ?? 512;
            $style = $validated['style'] ?? 'Cinematic';

            $seed = random_int(1, 2147483647);

            $workflow = $this->createWorkflow(
                $prompt,
                $negative,
                $width,
                $height,
                $seed
            );

            $response = Http::timeout(30)->post(
                config('services.comfyui.url') . '/prompt',
                [
                    'prompt' => $workflow,
                    'client_id' => 'nova-ai-studio',
                ]
            );

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'ComfyUI menolak permintaan.',
                    'detail' => $response->json(),
                ], 502);
            }

            $promptId = $response->json('prompt_id');

            if (!$promptId) {
                throw new \Exception('Prompt ID tidak ditemukan.');
            }

            // Simpan data generasi ke MySQL
            $image = GeneratedImage::create([
                'prompt_id' => $promptId,
                'prompt' => $prompt,
                'negative_prompt' => $negative,
                'model' => 'Stable Diffusion 1.5',
                'style' => $style,
                'width' => $width,
                'height' => $height,
                'seed' => $seed,
                'status' => 'processing',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Generasi gambar dimulai.',
                'prompt_id' => $promptId,
                'image_id' => $image->id,
                'seed' => $seed,
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memulai generasi gambar.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Memeriksa status dan menyimpan hasil gambar.
     */
    public function status(string $promptId)
    {
        $image = GeneratedImage::where(
            'prompt_id',
            $promptId
        )->firstOrFail();

        // Jika sudah selesai, jangan menyimpan ulang.
        if ($image->status === 'completed') {
            return response()->json([
                'success' => true,
                'status' => 'completed',
                'image' => $image,
            ]);
        }

        if ($image->status === 'failed') {
            return response()->json([
                'success' => false,
                'status' => 'failed',
                'message' => 'Generasi gambar gagal.',
            ], 422);
        }

        try {
            $response = Http::timeout(20)->get(
                config('services.comfyui.url') .
                '/history/' . urlencode($promptId)
            );

            if (!$response->successful()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Gagal memeriksa ComfyUI.',
                ], 502);
            }

            $history = $response->json($promptId);

            if (!$history) {
                return response()->json([
                    'success' => true,
                    'status' => 'processing',
                    'message' => 'Gambar sedang dibuat.',
                ]);
            }

            // Cari hasil gambar pada output ComfyUI.
            $outputs = $history['outputs'] ?? [];
            $outputImage = null;

            foreach ($outputs as $node) {
                if (!empty($node['images'])) {
                    $outputImage = $node['images'][0];
                    break;
                }
            }

            if (!$outputImage) {
                $executionError = $history['status']['status_str'] ?? '';

                if ($executionError === 'error') {
                    $image->update(['status' => 'failed']);

                    return response()->json([
                        'success' => false,
                        'status' => 'failed',
                        'message' => 'ComfyUI gagal menghasilkan gambar.',
                    ], 422);
                }

                return response()->json([
                    'success' => true,
                    'status' => 'processing',
                    'message' => 'Sedang memproses gambar.',
                ]);
            }

            // Ambil file gambar dari ComfyUI.
            $fileResponse = Http::timeout(60)->get(
                config('services.comfyui.url') . '/view',
                [
                    'filename' => $outputImage['filename'],
                    'subfolder' => $outputImage['subfolder'] ?? '',
                    'type' => $outputImage['type'] ?? 'output',
                ]
            );

            if (!$fileResponse->successful()) {
                throw new \Exception('Gagal mengambil file gambar ComfyUI.');
            }

            $filename = Str::uuid() . '.png';
            $path = 'generated/' . $filename;

            // Simpan gambar secara permanen.
            Storage::disk('public')->put(
                $path,
                $fileResponse->body()
            );

            // Perbarui data MySQL.
            $image->update([
                'filename' => $filename,
                'image_path' => $path,
                'status' => 'completed',
            ]);

            return response()->json([
                'success' => true,
                'status' => 'completed',
                'image' => $image->fresh(),
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'status' => 'error',
                'message' => 'Terjadi kesalahan saat menyimpan gambar.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Workflow Stable Diffusion 1.5.
     */
    private function createWorkflow(
        string $prompt,
        string $negativePrompt,
        int $width,
        int $height,
        int $seed
    ): array {
        return [
            "1" => [
                "class_type" => "CheckpointLoaderSimple",
                "inputs" => [
                    "ckpt_name" => config('services.comfyui.checkpoint'),
                ],
            ],
            "2" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => $prompt,
                    "clip" => ["1", 1],
                ],
            ],
            "3" => [
                "class_type" => "CLIPTextEncode",
                "inputs" => [
                    "text" => $negativePrompt,
                    "clip" => ["1", 1],
                ],
            ],
            "4" => [
                "class_type" => "EmptyLatentImage",
                "inputs" => [
                    "width" => $width,
                    "height" => $height,
                    "batch_size" => 1,
                ],
            ],
            "5" => [
                "class_type" => "KSampler",
                "inputs" => [
                    "seed" => $seed,
                    "steps" => 20,
                    "cfg" => 7,
                    "sampler_name" => "euler",
                    "scheduler" => "normal",
                    "denoise" => 1,
                    "model" => ["1", 0],
                    "positive" => ["2", 0],
                    "negative" => ["3", 0],
                    "latent_image" => ["4", 0],
                ],
            ],
            "6" => [
                "class_type" => "VAEDecode",
                "inputs" => [
                    "samples" => ["5", 0],
                    "vae" => ["1", 2],
                ],
            ],
            "7" => [
                "class_type" => "SaveImage",
                "inputs" => [
                    "filename_prefix" => "nova_ai",
                    "images" => ["6", 0],
                ],
            ],
        ];
    }
}
