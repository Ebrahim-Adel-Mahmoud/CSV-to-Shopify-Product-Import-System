<?php

declare(strict_types=1);

namespace Tests\Unit\Services\Shopify;

use App\Exceptions\ShopifyApiException;
use App\Services\Csv\Shopify\ShopifyGraphQLClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class ShopifyGraphQLClientTest extends TestCase
{
    private ShopifyGraphQLClient $client;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.shopify.store_domain' => 'laravel-import-test.myshopify.com',
            'services.shopify.api_version' => '2026-01',
            'services.shopify.access_token' => 'test-shopify-access-token',
        ]);

        $this->client = new ShopifyGraphQLClient();
    }

   public function test_it_executes_graphql_query_successfully(): void
{
    Http::fake([
        'https://laravel-import-test.myshopify.com/*' => Http::response([
            'data' => [
                'products' => [
                    'nodes' => [],
                ],
            ],
        ], 200),
    ]);

    $response = $this->client->query(
        query: 'query { products { nodes { id } } }'
    );

    $this->assertSame(
        [],
        data_get(
            $response,
            'data.products.nodes'
        )
    );

    Http::assertSent(function ($request) {
        dump([
        'url' => $request->url(),
        'headers' => $request->headers(),
        'token' => $request->header('X-Shopify-Access-Token'),
    ]);

    return true;
    });
}

    public function test_it_finds_product_by_handle(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'data' => [
                    'products' => [
                        'nodes' => [
                            [
                                'id' => 'gid://shopify/Product/123',
                                'handle' => 'red-shirt',
                                'title' => 'Red Shirt',
                                'descriptionHtml' => '<p>Red Shirt</p>',
                                'vendor' => 'Test Vendor',
                                'productType' => 'Clothing',
                                'tags' => [
                                    'red',
                                    'shirt',
                                ],
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $product = $this->client->findProductByHandle('red-shirt');

        $this->assertNotNull($product);

        $this->assertSame(
            'gid://shopify/Product/123',
            $product['id']
        );

        $this->assertSame(
            'red-shirt',
            $product['handle']
        );

        $this->assertSame(
            'Red Shirt',
            $product['title']
        );
    }

    public function test_it_returns_null_when_product_does_not_exist(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'data' => [
                    'products' => [
                        'nodes' => [],
                    ],
                ],
            ], 200),
        ]);

        $product = $this->client->findProductByHandle('not-found');

        $this->assertNull($product);
    }

    public function test_429_is_retryable(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'errors' => [
                    'Rate limit exceeded',
                ],
            ], 429),
        ]);

        $this->expectException(ShopifyApiException::class);

        try {
            $this->client->query(
                query: 'query { shop { name } }'
            );
        } catch (ShopifyApiException $exception) {
            $this->assertSame(429, $exception->statusCode);
            $this->assertTrue($exception->isRetryable());

            throw $exception;
        }
    }

    public function test_500_is_retryable(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'error' => 'Internal Server Error',
            ], 500),
        ]);

        $this->expectException(ShopifyApiException::class);

        try {
            $this->client->query(
                query: 'query { shop { name } }'
            );
        } catch (ShopifyApiException $exception) {
            $this->assertSame(500, $exception->statusCode);
            $this->assertTrue($exception->isRetryable());

            throw $exception;
        }
    }

    public function test_422_is_not_retryable(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'errors' => [
                    'Invalid request',
                ],
            ], 422),
        ]);

        $this->expectException(ShopifyApiException::class);

        try {
            $this->client->query(
                query: 'query { shop { name } }'
            );
        } catch (ShopifyApiException $exception) {
            $this->assertSame(422, $exception->statusCode);
            $this->assertFalse($exception->isRetryable());

            throw $exception;
        }
    }

    public function test_graphql_errors_are_not_retryable(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => Http::response([
                'errors' => [
                    [
                        'message' => 'GraphQL query error',
                    ],
                ],
            ], 200),
        ]);

        $this->expectException(ShopifyApiException::class);

        try {
            $this->client->query(
                query: 'invalid graphql'
            );
        } catch (ShopifyApiException $exception) {
            $this->assertSame(422, $exception->statusCode);
            $this->assertFalse($exception->isRetryable());
            $this->assertNotEmpty($exception->errors);

            throw $exception;
        }
    }

    public function test_connection_exception_is_retryable(): void
    {
        Http::fake([
            'https://laravel-import-test.myshopify.com/*' => function () {
                throw new ConnectionException(
                    'Connection timeout'
                );
            },
        ]);

        $this->expectException(ShopifyApiException::class);

        try {
            $this->client->query(
                query: 'query { shop { name } }'
            );
        } catch (ShopifyApiException $exception) {
            $this->assertSame(503, $exception->statusCode);
            $this->assertTrue($exception->isRetryable());

            throw $exception;
        }
    }
}