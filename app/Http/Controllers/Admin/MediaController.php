<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Support\Media;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Image uploads for the article editor.
 *
 * The file is validated by MIME type and size, stored on the public disk and
 * returned as an absolute URL the editor can insert immediately.
 */
class MediaController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $this->authorize('create', Article::class);

        $request->validate([
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [], ['file' => 'تصویر']);

        $path = $request->file('file')->store('articles/'.now()->format('Y/m'), 'public');

        return response()->json([
            'url' => Media::url($path),
            'path' => $path,
        ]);
    }
}
