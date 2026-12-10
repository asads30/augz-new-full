<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\Media\WebImage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UploadController extends Controller
{
    /** Картинка из админки → WebP (см. WebImage). og=1 — обложка новости: рядом JPEG для превью в соцсетях. */
    public function image(Request $request): JsonResponse
    {
        $request->validate([
            'image' => ['required', 'mimes:jpeg,jpg,png,gif,webp,svg', 'max:5120'],
        ]);

        return response()->json([
            'url' => WebImage::store($request->file('image'), 'news', $request->boolean('og')),
        ]);
    }
}
