<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

final class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'shopify_product_id' =>
                null,

            'handle' =>
                fake()->unique()->slug(),

            'title' =>
                fake()->sentence(3),

            'body_html' =>
                '<p>' .
                fake()->sentence() .
                '</p>',

            'vendor' =>
                fake()->company(),

            'product_type' =>
                'Product',

            'tags' =>
                'test,demo',

            'published' =>
                false,
        ];
    }
}