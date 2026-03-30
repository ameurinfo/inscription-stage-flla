<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationFile extends Model
{
    protected $fillable = [
        'application_id',
        'file_type',
        'original_name',
        'storage_path',
        'mime_type',
        'size_bytes',
        'uploaded_by_type',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
