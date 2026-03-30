<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ApplicationFile;
use Illuminate\Support\Facades\Storage;

class ApplicationFileController extends Controller
{
    public function download(ApplicationFile $file)
    {
        return Storage::disk(config('mobility.uploads.disk'))->download($file->storage_path, $file->original_name);
    }
}
