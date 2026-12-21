<?php

namespace App\Http\Controllers;

use App\Support\CandidatePhoto;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class CandidatePhotoController extends Controller
{
    public function show(string $file): BinaryFileResponse
    {
        $path = CandidatePhoto::absolutePath(CandidatePhoto::DIRECTORY.'/'.$file);

        abort_unless($path !== null && is_file($path), 404);

        $mime = match (pathinfo($path, PATHINFO_EXTENSION)) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        return response()->file($path, [
            'Content-Type' => $mime,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
