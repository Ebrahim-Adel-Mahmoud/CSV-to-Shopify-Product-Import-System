<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\ImportStatus;
use App\Models\Upload;
use App\Models\Product;
use App\Models\ErrorLog;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ImportRecord extends Model
{
    use HasFactory;
     protected $fillable = [
        'upload_id',
        'product_id',
        'shopify_product_id',
        'row_number',
        'status',
        'attempts',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ImportStatus::class,
            'processed_at' => 'datetime',
        ];
    }

   
    public function upload(): BelongsTo
    {
        return $this->belongsTo(Upload::class, 'upload_id', 'uuid');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function errorLogs(): HasMany
    {
        return $this->hasMany(ErrorLog::class);
    }
}
