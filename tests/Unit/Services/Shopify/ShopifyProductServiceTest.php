<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Shopify;

use App\DTOs\ProductData;
use App\Exceptions\ShopifyApiException;
use App\Models\Product;
use App\Services\Csv\Shopify\ShopifyGraphQLClient;
use App\Services\Csv\Shopify\ShopifyProductMapper;
use App\Services\Csv\Shopify\ShopifyProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ShopifyProductServiceTest extends TestCase
{
    use RefreshDatabase;

    private ShopifyProductService $service;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set(
            'services.shopify.store_domain',
            'test-store.myshopify.com'
        );

        config()->set(
            'services.shopify.api_version',
            '2026-01'
        );

        config()->set(
            'services.shopify.access_token',
            'test-access-token'
        );

        $this->service =
            app(ShopifyProductService::class);
    }

    private function productData(): ProductData
    {
        return new ProductData(
            handle: 'red-shirt',
            title: 'Red Shirt',
            bodyHtml: '<p>Red Shirt</p>',
            vendor: 'Test Vendor',
            productType: 'Clothing',
            tags: 'red,shirt',
            published: true,
        );
    }

    public function test_it_creates_new_product_when_product_does_not_exist(): void
    {
        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::sequence()
                    ->push([
                        'data' => [
                            'products' => [
                                'nodes' => [],
                            ],
                        ],
                    ], 200)
                    ->push([
                        'data' => [
                            'productCreate' => [
                                'product' => [
                                    'id' =>
                                        'gid://shopify/Product/123',

                                    'handle' =>
                                        'red-shirt',

                                    'title' =>
                                        'Red Shirt',
                                ],

                                'userErrors' => [],
                            ],
                        ],
                    ], 200),
        ]);

        $product =
            $this->service->import(
                $this->productData()
            );

        $this->assertDatabaseHas(
            'products',
            [
                'handle' =>
                    'red-shirt',

                'title' =>
                    'Red Shirt',

                'shopify_product_id' =>
                    'gid://shopify/Product/123',
            ]
        );

        $this->assertSame(
            'red-shirt',
            $product->handle
        );
    }

    public function test_it_updates_existing_local_product(): void
    {
        $localProduct =
            Product::factory()->create([
                'handle' =>
                    'red-shirt',

                'title' =>
                    'Old Title',

                'shopify_product_id' =>
                    'gid://shopify/Product/123',
            ]);

        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::response([
                    'data' => [
                        'productUpdate' => [
                            'product' => [
                                'id' =>
                                    'gid://shopify/Product/123',

                                'handle' =>
                                    'red-shirt',

                                'title' =>
                                    'Red Shirt',
                            ],

                            'userErrors' => [],
                        ],
                    ],
                ], 200),
        ]);

        $product =
            $this->service->import(
                $this->productData()
            );

        $this->assertSame(
            $localProduct->id,
            $product->id
        );

        $this->assertDatabaseHas(
            'products',
            [
                'id' =>
                    $localProduct->id,

                'title' =>
                    'Red Shirt',
            ]
        );

        $this->assertDatabaseCount(
            'products',
            1
        );
    }

    public function test_it_syncs_existing_shopify_product(): void
    {
        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::sequence()
                    ->push([
                        'data' => [
                            'products' => [
                                'nodes' => [
                                    [
                                        'id' =>
                                            'gid://shopify/Product/123',

                                        'handle' =>
                                            'red-shirt',

                                        'title' =>
                                            'Old Title',
                                    ],
                                ],
                            ],
                        ],
                    ], 200)
                    ->push([
                        'data' => [
                            'productUpdate' => [
                                'product' => [
                                    'id' =>
                                        'gid://shopify/Product/123',

                                    'handle' =>
                                        'red-shirt',

                                    'title' =>
                                        'Red Shirt',
                                ],

                                'userErrors' => [],
                            ],
                        ],
                    ], 200),
        ]);

        $product =
            $this->service->import(
                $this->productData()
            );

        $this->assertDatabaseHas(
            'products',
            [
                'handle' =>
                    'red-shirt',

                'shopify_product_id' =>
                    'gid://shopify/Product/123',
            ]
        );

        $this->assertSame(
            'gid://shopify/Product/123',
            $product->shopify_product_id
        );
    }

    public function test_it_does_not_create_duplicate_local_products(): void
    {
        Product::factory()->create([
            'handle' =>
                'red-shirt',

            'shopify_product_id' =>
                'gid://shopify/Product/123',
        ]);

        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::response([
                    'data' => [
                        'productUpdate' => [
                            'product' => [
                                'id' =>
                                    'gid://shopify/Product/123',

                                'handle' =>
                                    'red-shirt',

                                'title' =>
                                    'Red Shirt',
                            ],

                            'userErrors' => [],
                        ],
                    ],
                ], 200),
        ]);

        $this->service->import(
            $this->productData()
        );

        $this->assertDatabaseCount(
            'products',
            1
        );
    }

    public function test_it_throws_permanent_exception_for_shopify_user_errors(): void
    {
        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::sequence()
                    ->push([
                        'data' => [
                            'products' => [
                                'nodes' => [],
                            ],
                        ],
                    ], 200)
                    ->push([
                        'data' => [
                            'productCreate' => [
                                'product' => null,

                                'userErrors' => [
                                    [
                                        'field' => [
                                            'title',
                                        ],

                                        'message' =>
                                            'Title is invalid.',
                                    ],
                                ],
                            ],
                        ],
                    ], 200),
        ]);

        $this->expectException(
            ShopifyApiException::class
        );

        try {
            $this->service->import(
                $this->productData()
            );
        } catch (
            ShopifyApiException $exception
        ) {
            $this->assertFalse(
                $exception->isRetryable()
            );

            $this->assertSame(
                422,
                $exception->statusCode
            );

            throw $exception;
        }
    }

    public function test_it_propagates_retryable_429_exception(): void
    {
        Http::fake([
            'https://test-store.myshopify.com/*'
                => Http::sequence()
                    ->push([
                        'data' => [
                            'products' => [
                                'nodes' => [],
                            ],
                        ],
                    ], 200)
                    ->push([
                        'errors' => [
                            [
                                'message' =>
                                    'Rate limit exceeded.',
                            ],
                        ],
                    ], 429),
        ]);

        $this->expectException(
            ShopifyApiException::class
        );

        try {
            $this->service->import(
                $this->productData()
            );
        } catch (
            ShopifyApiException $exception
        ) {
            $this->assertTrue(
                $exception->isRetryable()
            );

            $this->assertSame(
                429,
                $exception->statusCode
            );

            throw $exception;
        }
    }
}