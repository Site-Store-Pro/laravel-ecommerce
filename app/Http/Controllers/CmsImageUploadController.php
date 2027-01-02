<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CmsImageUploadController extends Controller
{
    public function upload(Request $request)
    {
        $user = auth()->user();
        abort_unless($user && ($user->isAdmin() || $user->isOrderProcessor()), 403);

        $request->validate([
            'file' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:5120',
        ]);

        $uploaded = $request->file('file');

        if (! $uploaded) {
            return response()->json(['error' => 'No file received by server.'], 400);
        }

        try {
            // Derive extension strictly from validated MIME type (never client filename)
            $extension = $uploaded->extension() ?: 'jpg';
            $filename  = bin2hex(random_bytes(16)) . '.' . $extension;

            // Ensure the target directory exists on the real filesystem
            $realDir = storage_path('app/public/cms_inline');
            if (! is_dir($realDir)) {
                @mkdir($realDir, 0775, true);
            }

            // Store via Laravel's Storage facade (works in tests with Storage::fake too)
            $path = $uploaded->storeAs('cms_inline', $filename, ['disk' => 'public']);

            if ($path === false || $path === '') {
                Log::error('TinyMCE upload: storeAs returned false/empty', [
                    'dir'        => $realDir,
                    'dir_exists' => is_dir($realDir),
                    'writable'   => is_writable($realDir),
                ]);
                return response()->json([
                    'error' => 'File could not be saved.',
                ], 500);
            }

            Log::info('TinyMCE image upload success', ['path' => $path]);

            return response()->json([
                'location' => '/storage/' . $path,
            ]);

        } catch (\Throwable $e) {
            Log::error('TinyMCE upload exception', [
                'message' => $e->getMessage(),
                'file'    => $e->getFile(),
                'line'    => $e->getLine(),
            ]);
            return response()->json([
                'error' => 'Unable to process image upload.',
            ], 500);
        }
    }
}
