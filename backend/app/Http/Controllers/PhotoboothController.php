<?php

namespace App\Http\Controllers;

use App\Models\GeneratedImage;
use App\Services\PhotoboothThemeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

class PhotoboothController extends Controller
{
    public function __construct(
        private PhotoboothThemeService $themes
    ) {}

    public function themes()
    {
        $data = [];

        foreach ($this->themes->all() as $key => $theme) {
            $data[] = [
                'key' => $key,
                'name' => $theme['name'],
                'description' => $theme['description'],
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $data,
        ]);
    }

    public function generate(Request $request)
    {
        $validated = $request->validate([
            'theme' => 'required|string|in:graduation,corporate,cyberpunk,wedding,anime,yearbook',
            'photo' => 'required|image|mimes:jpg,jpeg,png,webp|max:10240',
        ]);

        try {
            $theme = $this->themes->find($validated['theme']);

            if (!$theme) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tema tidak ditemukan.',
                ], 404);
            }

            $comfyUrl = rtrim(config('services.comfyui.url'), '/');

            // Buat ID generasi terlebih dahulu.
            $seed = random_int(1, 2147483647);

            // Upload foto asli ke penyimpanan sementara Laravel.
            $tempName = Str::uuid() . '.' .
                $request->file('photo')->extension();

            $tempPath = 'photobooth/temp/' . $tempName;

            Storage::disk('local')->put(
                $tempPath,
                file_get_contents($request->file('photo')->getRealPath())
            );

            // Buat workflow khusus background.
            $workflow = $this->createBackgroundWorkflow(
                $theme['background_prompt'],
                $theme['negative_prompt'],
                $seed
            );

            $response = Http::timeout(30)->post(
                $comfyUrl . '/prompt',
                [
                    'prompt' => $workflow,
                    'client_id' => 'nova-photobooth',
                ]
            );

            if (!$response->successful()) {
                Storage::disk('local')->delete($tempPath);

                throw new \Exception(
                    'ComfyUI gagal memulai generasi background.'
                );
            }

            $promptId = $response->json('prompt_id');

            if (!$promptId) {
                Storage::disk('local')->delete($tempPath);

                throw new \Exception('Prompt ID tidak ditemukan.');
            }

            // Simpan foto asli sementara menggunakan nama prompt ID.
            $subjectPath = 'photobooth/temp/' . $promptId . '.png';

            $source = Storage::disk('local')->path($tempPath);
            $destination = Storage::disk('local')->path($subjectPath);

            if (!@copy($source, $destination)) {
                throw new \Exception('Gagal menyimpan foto sementara.');
            }

            Storage::disk('local')->delete($tempPath);

            // Simpan data generasi ke tabel yang sama dengan Tahap 3.
            $image = GeneratedImage::create([
                'prompt_id' => $promptId,
                'prompt' => $theme['background_prompt'],
                'negative_prompt' => $theme['negative_prompt'],
                'model' => 'Stable Diffusion 1.5 + Background Removal',
                'style' => $theme['name'],
                'width' => 512,
                'height' => 768,
                'seed' => $seed,
                'status' => 'processing',
            ]);

            return response()->json([
                'success' => true,
                'message' => 'AI Photobooth sedang memproses foto.',
                'prompt_id' => $promptId,
                'image_id' => $image->id,
                'theme' => $theme['name'],
            ]);

        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memproses AI Photobooth.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Memeriksa background dan menggabungkannya dengan foto pengguna.
     */
    public function status(string $promptId)
    {
        $image = GeneratedImage::where('prompt_id', $promptId)
            ->firstOrFail();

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
                'message' => 'Photobooth gagal diproses.',
            ], 422);
        }

        try {
            $comfyUrl = rtrim(config('services.comfyui.url'), '/');

            $historyResponse = Http::timeout(20)->get(
                $comfyUrl . '/history/' . urlencode($promptId)
            );

            if (!$historyResponse->successful()) {
                throw new \Exception('Gagal memeriksa ComfyUI.');
            }

            $history = $historyResponse->json($promptId);

            if (!$history) {
                return response()->json([
                    'success' => true,
                    'status' => 'processing',
                    'message' => 'Background sedang dibuat.',
                ]);
            }

            $outputs = $history['outputs'] ?? [];
            $backgroundData = null;

            foreach ($outputs as $node) {
                if (!empty($node['images'])) {
                    $backgroundData = $node['images'][0];
                    break;
                }
            }

            if (!$backgroundData) {
                $state = $history['status']['status_str'] ?? '';

                if ($state === 'error') {
                    throw new \Exception('ComfyUI gagal membuat background.');
                }

                return response()->json([
                    'success' => true,
                    'status' => 'processing',
                    'message' => 'Sedang membuat background.',
                ]);
            }

            // Ambil background dari ComfyUI.
            $backgroundResponse = Http::timeout(60)->get(
                $comfyUrl . '/view',
                [
                    'filename' => $backgroundData['filename'],
                    'subfolder' => $backgroundData['subfolder'] ?? '',
                    'type' => $backgroundData['type'] ?? 'output',
                ]
            );

            if (!$backgroundResponse->successful()) {
                throw new \Exception('Gagal mengambil background.');
            }

            $tempDirectory = 'photobooth/temp';

            Storage::disk('local')->makeDirectory($tempDirectory);

            $backgroundPath = Storage::disk('local')->path(
                $tempDirectory . '/' . $promptId . '_background.png'
            );

            $outputPath = Storage::disk('local')->path(
                $tempDirectory . '/' . $promptId . '_result.png'
            );

            file_put_contents(
                $backgroundPath,
                $backgroundResponse->body()
            );

            // Pastikan foto asli tersedia.
            $subjectPath = Storage::disk('local')->path(
                $tempDirectory . '/' . $promptId . '.png'
            );

            if (!file_exists($subjectPath)) {
                throw new \Exception('Foto asli tidak ditemukan.');
            }

            // Jalankan Python background removal + compositing.
            // Jalankan Python background removal + compositing.
            $python = config('services.comfyui.python', 'python');

            $script = base_path('scripts/photobooth_compose.py');

            $process = new Process(
                [
                    $python,
                    $script,
                    $subjectPath,
                    $backgroundPath,
                    $outputPath,
                ],
                null,
                [
                    'SystemRoot'  => getenv('SystemRoot') ?: 'C:\\Windows',
                    'WINDIR'      => getenv('WINDIR') ?: 'C:\\Windows',
                    'TEMP'        => sys_get_temp_dir(),
                    'TMP'         => sys_get_temp_dir(),
                    'USERPROFILE' => getenv('USERPROFILE') ?: 'C:\\Users\\329-PC 15',
                    'HOME'        => getenv('USERPROFILE') ?: 'C:\\Users\\329-PC 15',
                    'PATH'        => getenv('PATH') ?: '',
                ]
            );

            $process->setTimeout(180);
            $process->run();

            if (!$process->isSuccessful()) {
                throw new \Exception(
                    'Proses penggabungan gambar gagal: ' .
                    $process->getErrorOutput()
                );
            }

            if (!file_exists($outputPath)) {
                throw new \Exception('Hasil akhir tidak ditemukan.');
            }

            // Simpan hasil akhir ke galeri publik.
            $filename = Str::uuid() . '.png';
            $finalPath = 'generated/' . $filename;

            Storage::disk('public')->put(
                $finalPath,
                file_get_contents($outputPath)
            );

            // Update data gambar.
            $image->update([
                'filename' => $filename,
                'image_path' => $finalPath,
                'status' => 'completed',
            ]);

            // Hapus file sementara.
            Storage::disk('local')->delete([
                $tempDirectory . '/' . $promptId . '.png',
                $tempDirectory . '/' . $promptId . '_background.png',
                $tempDirectory . '/' . $promptId . '_result.png',
            ]);

            return response()->json([
                'success' => true,
                'status' => 'completed',
                'image' => $image->fresh(),
            ]);

        } catch (\Throwable $e) {
            $image->update(['status' => 'failed']);

            return response()->json([
                'success' => false,
                'status' => 'failed',
                'message' => 'Gagal menyelesaikan Photobooth.',
                'detail' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Workflow Text-to-Image khusus untuk membuat background.
     */
    private function createBackgroundWorkflow(
        string $prompt,
        string $negativePrompt,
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
                    "width" => 512,
                    "height" => 768,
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
                    "filename_prefix" => "nova_photobooth_background",
                    "images" => ["6", 0],
                ],
            ],
        ];
    }
}
