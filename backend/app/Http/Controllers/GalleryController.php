<?php

namespace App\Http\Controllers;

use App\Models\GeneratedImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    /**
     * Menampilkan galeri dan riwayat.
     */
    public function index(Request $request)
    {
        $query = GeneratedImage::query();

        // My Images hanya menampilkan gambar selesai.
        if ($request->query('scope') !== 'history') {
            $query->where('status', 'completed');
        }

        // Pencarian berdasarkan prompt.
        if ($request->filled('q')) {
            $search = $request->query('q');

            $query->where('prompt', 'like', "%{$search}%");
        }

        // Filter gambar favorit.
        if ($request->boolean('favorites')) {
            $query->where('is_favorite', true);
        }

        $images = $query
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return response()->json([
            'success' => true,
            'data' => $images,
        ]);
    }

    /**
     * Detail satu gambar.
     */
    public function show(int $id)
    {
        $image = GeneratedImage::findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => $image,
        ]);
    }

    /**
     * Mengubah status favorit.
     */
    public function toggleFavorite(int $id)
    {
        $image = GeneratedImage::findOrFail($id);

        $image->update([
            'is_favorite' => !$image->is_favorite,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Status favorit diperbarui.',
            'data' => $image->fresh(),
        ]);
    }

    /**
     * Menghapus gambar dan file penyimpanannya.
     */
    public function destroy(int $id)
    {
        $image = GeneratedImage::findOrFail($id);

        if ($image->image_path) {
            Storage::disk('public')->delete($image->image_path);
        }

        $image->delete();

        return response()->json([
            'success' => true,
            'message' => 'Gambar berhasil dihapus.',
        ]);
    }

    public function download(int $id)
    {
        $image = GeneratedImage::findOrFail($id);

        if (!$image->image_path ||
            !Storage::disk('public')->exists($image->image_path)) {
            return response()->json([
                'message' => 'File gambar tidak ditemukan.'
            ], 404);
        }

        return Storage::disk('public')->download(
            $image->image_path,
            $image->filename
        );
    }
}
