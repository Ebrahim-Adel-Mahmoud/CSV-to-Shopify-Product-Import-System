<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\UploadStatus;
use App\Models\Upload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Upload>
 */
final class UploadFactory extends Factory
{
    protected $model = Upload::class;

    public function definition(): array
    {
        return [
            'file_name' =>
                fake()->lexify('products-????.csv'),

            'file_path' =>
                'imports/products.csv',

            'total_products' => 0,

            'processed_products' => 0,

            'successful_products' => 0,

            'failed_products' => 0,

            'status' =>
                UploadStatus::PENDING,

            'started_at' => null,

            'completed_at' => null,

            'uuid' => $this->faker->uuid(),
        ];
    }
}