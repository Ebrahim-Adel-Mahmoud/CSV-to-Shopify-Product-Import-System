<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Enums\ImportStatus;
use App\Models\Upload;
use App\Models\Product;
use App\Models\ErrorLog;


class ErrorLog extends Model
{
    protected $fillable = [
        'upload_id',
        'import_record_id',
        'level',
        'exception',
        'message',
        'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }

    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class);
    }

    public function importRecord(): BelongsTo
    {
        return $this->belongsTo(ImportRecord::class);
    }
}
