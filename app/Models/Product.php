<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\ImportRecord;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Product extends Model
{
    use HasFactory;
    protected $fillable = [
        'shopify_product_id',
        'handle',
        'title',
        'body_html',
        'vendor',
        'product_type',
        'tags',
        'published',
        'raw_data',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'raw_data' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function importRecords(): HasMany
    {
        return $this->hasMany(ImportRecord::class);
    }
}
