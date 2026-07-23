<?php

declare(strict_types=1);

namespace App\Services\Csv\Shopify;

use App\Exceptions\ShopifyApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class ShopifyGraphQLClient
{
    public function query(
        string $query,
        array $variables = [],
    ): array {
        try {
            $response = Http::baseUrl(
                sprintf(
                    'https://%s/admin/api/%s/graphql.json',
                    config('services.shopify.store_domain'),
                    config('services.shopify.api_version'),
                )
            )
                ->withHeaders([
                    // 👈 تم تعديل المفتاح إلى admin_access_token ليطابق config/services.php
                    'X-Shopify-Access-Token' => config('services.shopify.admin_access_token'),
                    'Content-Type'           => 'application/json',
                    'Accept'                 => 'application/json',
                ])
                ->timeout(30)
                ->post('', [
                    'query'     => $query,
                    'variables' => $variables,
                ]);

            return $this->handleResponse($response);
        } catch (ConnectionException $exception) {
            throw new ShopifyApiException(
                message: 'Unable to connect to Shopify.',
                statusCode: 503,
                errors: [
                    'message' => $exception->getMessage(),
                ],
                retryable: true,
            );
        }
    }

    public function findProductByHandle(
        string $handle
    ): ?array {
        $response = $this->query(
            query: <<<'GRAPHQL'
            query FindProductByHandle(
                $query: String!
            ) {
                products(
                    first: 1
                    query: $query
                ) {
                    nodes {
                        id
                        handle
                        title
                        descriptionHtml
                        vendor
                        productType
                        tags
                    }
                }
            }
            GRAPHQL,
            variables: [
                'query' => sprintf('handle:%s', $handle),
            ],
        );

        return data_get($response, 'data.products.nodes.0');
    }

    private function handleResponse(
        Response $response
    ): array {
        $body = $response->json();

        // 1. التعامل مع الـ Rate Limit (429)
        if ($response->status() === 429) {
            Log::warning('Shopify API Rate Limit Exceeded', ['response' => $body]);

            throw new ShopifyApiException(
                message: 'Shopify API rate limit exceeded.',
                statusCode: 429,
                errors: $body ?? [],
                retryable: true,
            );
        }

        // 2. التعامل مع مشاكل السيرفر (5xx)
        if ($response->serverError()) {
            Log::error('Shopify API Server Error', ['status' => $response->status(), 'response' => $body]);

            throw new ShopifyApiException(
                message: 'Shopify server error: ' . $response->status(),
                statusCode: $response->status(),
                errors: $body ?? [],
                retryable: true,
            );
        }

        if ($response->failed()) {
            $errorMessage = $body['errors'] 
                ?? $body['message'] 
                ?? sprintf('Shopify API request failed with status %d', $response->status());

            if (is_array($errorMessage)) {
                $errorMessage = json_encode($errorMessage, JSON_UNESCAPED_UNICODE);
            }

            Log::error('Shopify API Client Failed', [
                'status'  => $response->status(),
                'message' => $errorMessage,
                'body'    => $body,
            ]);

            throw new ShopifyApiException(
                message: (string) $errorMessage,
                statusCode: $response->status(),
                errors: is_array($body) ? $body : ['body' => $body],
                retryable: false,
            );
        }

        $data = $body;

        // 4. التعامل مع أخطاء الـ GraphQL تحت الكي 'errors'
        if (isset($data['errors']) && $data['errors'] !== []) {
            $graphqlErrorMessage = collect($data['errors'])
                ->pluck('message')
                ->implode('; ');

            Log::error('Shopify GraphQL Errors Returned', [
                'errors' => $data['errors'],
            ]);

            throw new ShopifyApiException(
                message: 'GraphQL Error: ' . $graphqlErrorMessage,
                statusCode: 422,
                errors: $data['errors'],
                retryable: false,
            );
        }

        return $data;
    }
}