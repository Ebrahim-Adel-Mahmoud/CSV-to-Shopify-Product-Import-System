<?php

declare(strict_types=1);

namespace App\Services\Csv\Shopify;

use App\DTOs\ProductData;
use App\Exceptions\ShopifyApiException;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ShopifyProductService
{
    public function __construct(
        private readonly ShopifyGraphQLClient $client,

        private readonly ShopifyProductMapper $mapper,
    ) {
    }

    public function import(
        ProductData $productData
    ): Product {
        return DB::transaction(
            function () use ($productData) {

                /*
                 * 1. Check local database first.
                 */
                $localProduct =
                    $this->findLocalProduct(
                        $productData->handle
                    );

                /*
                 * 2. Product already synced.
                 * Update Shopify.
                 */
                if (
                    $localProduct?->shopify_product_id
                ) {
                    return $this->updateExistingProduct(
                        localProduct:
                            $localProduct,

                        productData:
                            $productData,
                    );
                }

                /*
                 * 3. Product exists in Shopify
                 * but is missing locally.
                 */
                $shopifyProduct =
                    $this->client
                        ->findProductByHandle(
                            $productData->handle
                        );

                if (
                    $shopifyProduct !== null
                ) {
                    return $this
                        ->syncExistingShopifyProduct(
                            localProduct:
                                $localProduct,

                            shopifyProduct:
                                $shopifyProduct,

                            productData:
                                $productData,
                        );
                }

                /*
                 * 4. Product doesn't exist
                 * anywhere → Create.
                 */
                return $this->createNewProduct(
                    localProduct:
                        $localProduct,

                    productData:
                        $productData,
                );
            }
        );
    }

    private function findLocalProduct(
        string $handle
    ): ?Product {
        return Product::query()
            ->where(
                'handle',
                $handle
            )
            ->first();
    }

    private function createNewProduct(
        ?Product $localProduct,
        ProductData $productData,
    ): Product {
        $response =
            $this->client->query(
                query:
                    $this->createProductMutation(),

                variables: [
                    'input' =>
                        $this->mapper
                            ->toProductInput(
                                $productData
                            ),
                ],
            );

        $payload =
            data_get(
                $response,
                'data.productCreate'
            );

        $this->ensureNoUserErrors(
            $payload
        );

        $shopifyProduct =
            $payload['product'];

        return $this->saveLocalProduct(
            localProduct:
                $localProduct,

            productData:
                $productData,

            shopifyProduct:
                $shopifyProduct,
        );
    }

    private function updateExistingProduct(
        Product $localProduct,
        ProductData $productData,
    ): Product {
        $response =
            $this->client->query(
                query:
                    $this->updateProductMutation(),

                variables: [
                    'input' =>
                        array_merge(
                            $this->mapper
                                ->toProductInput(
                                    $productData
                                ),

                            [
                                'id' =>
                                    $localProduct
                                        ->shopify_product_id,
                            ],
                        ),
                ],
            );

        $payload =
            data_get(
                $response,
                'data.productUpdate'
            );

        $this->ensureNoUserErrors(
            $payload
        );

        return $this->saveLocalProduct(
            localProduct:
                $localProduct,

            productData:
                $productData,

            shopifyProduct:
                $payload['product'],
        );
    }

    private function syncExistingShopifyProduct(
        ?Product $localProduct,

        array $shopifyProduct,

        ProductData $productData,
    ): Product {
        $response =
            $this->client->query(
                query:
                    $this->updateProductMutation(),

                variables: [
                    'input' =>
                        array_merge(
                            $this->mapper
                                ->toProductInput(
                                    $productData
                                ),

                            [
                                'id' =>
                                    $shopifyProduct['id'],
                            ],
                        ),
                ],
            );

        $payload =
            data_get(
                $response,
                'data.productUpdate'
            );

        $this->ensureNoUserErrors(
            $payload
        );

        return $this->saveLocalProduct(
            localProduct:
                $localProduct,

            productData:
                $productData,

            shopifyProduct:
                $payload['product'],
        );
    }

    private function saveLocalProduct(
        ?Product $localProduct,

        ProductData $productData,

        array $shopifyProduct,
    ): Product {
        $data = [
            'shopify_product_id' =>
                $shopifyProduct['id'],

            'handle' =>
                $shopifyProduct['handle'],

            'title' =>
                $shopifyProduct['title'],

            'body_html' =>
                $productData->bodyHtml,

            'vendor' =>
                $productData->vendor,

            'product_type' =>
                $productData->productType,

            'tags' =>
                $productData->tags,

            'published' =>
                $productData->published,
        ];

        if (
            $localProduct !== null
        ) {
            $localProduct->update(
                $data
            );

            return $localProduct->refresh();
        }

        return Product::create(
            $data
        );
    }

    private function ensureNoUserErrors(?array $payload): void
    {
        if ($payload === null) {
            \Illuminate\Support\Facades\Log::error('Shopify GraphQL Payload was null.');

            throw new RuntimeException('Invalid Shopify GraphQL response.');
        }

        $errors = $payload['userErrors'] ?? [];

        if ($errors === []) {
            return;
        }

        $message = collect($errors)
            ->map(static fn (array $error): string => $error['message'] ?? 'Unknown Shopify error.')
            ->implode('; ');

        // 👈 تسجيل خطأ Shopify الصريح في الـ Log
        \Illuminate\Support\Facades\Log::error('Shopify User Errors', [
            'errors'  => $errors,
            'message' => $message,
        ]);

        throw new ShopifyApiException(
            message: $message,
            statusCode: 422,
            errors: $errors,
            retryable: false,
        );
    }

    private function createProductMutation(): string
    {
        return <<<'GRAPHQL'
        mutation ProductCreate(
            $input: ProductInput!
        ) {
            productCreate(
                input: $input
            ) {
                product {
                    id
                    handle
                    title
                }

                userErrors {
                    field
                    message
                }
            }
        }
        GRAPHQL;
    }

    private function updateProductMutation(): string
    {
        return <<<'GRAPHQL'
        mutation ProductUpdate(
            $input: ProductInput!
        ) {
            productUpdate(
                input: $input
            ) {
                product {
                    id
                    handle
                    title
                }

                userErrors {
                    field
                    message
                }
            }
        }
        GRAPHQL;
    }
}