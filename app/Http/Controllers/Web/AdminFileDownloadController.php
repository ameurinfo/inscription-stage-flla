<?php

namespace App\Http\Controllers\Web;

use App\Models\ApplicationFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminFileDownloadController
{
    public function __invoke(ApplicationFile $file): StreamedResponse
    {
        return Storage::disk(config('mobility.uploads.disk'))->download(
            $file->storage_path,
            $file->original_name,
            [
                'Content-Type' => $file->mime_type,
            ],
        );
    }
}
