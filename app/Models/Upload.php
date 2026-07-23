<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Enums\UploadStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;

class Upload extends Model
{
    use HasFactory, HasUuids;

    protected $primaryKey = 'uuid';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'uuid',
        'file_name',
        'file_path',
        'total_products',
        'processed_products',
        'successful_products',
        'failed_products',
        'status',
        'batch_id',
        'started_at',
        'completed_at',
    ];

    /**
     * تحديد الأعمدة التي يتم توليد UUID لها تلقائياً عبر Trait
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected function casts(): array
    {
        return [
            'status' => UploadStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function importRecords(): HasMany
    {
        return $this->hasMany(ImportRecord::class, 'upload_id', 'uuid');
    }

    public function errorLogs(): HasMany
    {
        return $this->hasMany(ErrorLog::class, 'upload_id', 'uuid');
    }
}