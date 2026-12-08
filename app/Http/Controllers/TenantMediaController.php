<?php

namespace App\Http\Controllers;

use App\Support\Tenancy;
use Illuminate\Support\Facades\Storage;

class TenantMediaController extends Controller
{
    public function __invoke(string $folder, string $filename)
    {
        abort_unless(Tenancy::current(), 404);

        $disk = Storage::disk('public');
        $path = $folder.'/'.$filename;
        abort_unless($disk->exists($path), 404);

        $mime = match (strtolower(pathinfo($filename, PATHINFO_EXTENSION))) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
        };

        return $disk->response($path, $filename, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }
}
