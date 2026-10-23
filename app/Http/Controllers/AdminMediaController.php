<?php

namespace App\Http\Controllers;

use App\Models\MediaAsset;
use App\Services\AdminAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminMediaController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => 'nullable|string|max:200',
            'per_page' => 'nullable|integer|min:1|max:100',
            'page' => 'nullable|integer|min:1',
        ]);
        $query = MediaAsset::query();
        if (!empty($validated['search'])) {
            $search = trim($validated['search']);
            $query->where('original_name', 'like', "%{$search}%");
        }
        $assets = $query->orderBy('created_at', 'desc')->paginate($validated['per_page'] ?? 20);
        $data = collect($assets->items())->map(fn ($asset) => [
            'id' => (string) $asset->_id,
            'original_name' => $asset->original_name,
            'mime_type' => $asset->mime_type,
            'size' => $asset->size,
            'usage' => $asset->usage,
            'created_at' => $asset->created_at,
        ]);

        return response()->json([
            'data' => $data,
            'total' => $assets->total(),
            'page' => $assets->currentPage(),
            'pages' => $assets->lastPage(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,webp,pdf,docx|max:10240',
            'usage' => 'nullable|string|max:200',
        ]);
        $file = $validated['file'];
        $path = $file->store('admin-media', 'local');
        if (!$path) {
            return response()->json(['message' => 'Unable to save uploaded file.'], 500);
        }

        $asset = MediaAsset::create([
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'stored_path' => $path,
            'mime_type' => $file->getMimeType(),
            'size' => $file->getSize(),
            'usage' => $validated['usage'] ?? null,
            'uploaded_by' => (string) $request->user()->_id,
        ]);
        AdminAuditLogger::record($request, 'media.uploaded', 'media_asset', (string) $asset->_id, [
            'mime_type' => $asset->mime_type,
            'size' => $asset->size,
        ]);

        return response()->json([
            'data' => [
                'id' => (string) $asset->_id,
                'original_name' => $asset->original_name,
                'mime_type' => $asset->mime_type,
                'size' => $asset->size,
                'usage' => $asset->usage,
            ],
        ], 201);
    }

    public function download(string $id)
    {
        $asset = MediaAsset::find($id);
        if (!$asset || !Storage::disk('local')->exists($asset->stored_path)) {
            return response()->json(['message' => 'Media asset not found'], 404);
        }

        return Storage::disk('local')->download(
            $asset->stored_path,
            $asset->original_name,
            ['Content-Type' => $asset->mime_type, 'X-Content-Type-Options' => 'nosniff']
        );
    }

    public function destroy(Request $request, string $id)
    {
        $asset = MediaAsset::find($id);
        if (!$asset) {
            return response()->json(['message' => 'Media asset not found'], 404);
        }
        Storage::disk('local')->delete($asset->stored_path);
        $asset->delete();
        AdminAuditLogger::record($request, 'media.deleted', 'media_asset', $id);

        return response()->json(['message' => 'Media asset deleted.']);
    }
}
