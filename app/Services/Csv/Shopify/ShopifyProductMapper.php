<?php

declare(strict_types=1);

namespace App\Services\Csv\Shopify;

use App\DTOs\ProductData;

final class ShopifyProductMapper
{
    public function toProductInput(
        ProductData $productData
    ): array {
        return [
            'handle' =>
                $productData->handle,

            'title' =>
                $productData->title,

            'descriptionHtml' =>
                $productData->bodyHtml,

            'vendor' =>
                $productData->vendor,

            'productType' =>
                $productData->productType,

            'tags' =>
                $this->mapTags(
                    $productData->tags
                ),
        ];
    }

    private function mapTags(
        ?string $tags
    ): array {
        if (
            $tags === null
            || trim($tags) === ''
        ) {
            return [];
        }

        return collect(
            explode(',', $tags)
        )
            ->map(
                static fn (string $tag): string =>
                    trim($tag)
            )
            ->filter()
            ->unique()
            ->values()
            ->all();
    }
}