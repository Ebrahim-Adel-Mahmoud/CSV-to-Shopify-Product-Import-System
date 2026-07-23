<?php

namespace Database\Factories;

use App\Models\ImportRecord;
use App\Models\Upload;
use App\Enums\ImportStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class ImportRecordFactory extends Factory
{
    protected $model = ImportRecord::class;

    public function definition(): array
    {
        return [
            'upload_id' => Upload::factory(),
            'row_number' => $this->faker->numberBetween(1, 100),
            'status' => ImportStatus::PENDING->value,
        ];
    }
}