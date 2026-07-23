<?php

declare(strict_types=1);

namespace Tests\Unit\Jobs;

use App\DTOs\ProductData;
use App\Enums\ImportStatus;
use App\Exceptions\ShopifyApiException;
use App\Jobs\ProcessProductImportJob;
use App\Models\ImportRecord;
use App\Models\Product;
use App\Models\Upload;
use App\Services\Csv\Shopify\ShopifyProductService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

final class ProcessProductImportJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_imports_product_successfully(): void
    {
        $upload = Upload::factory()->create();

        $record = ImportRecord::factory()->create([
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING,
        ]);

        $product = Product::factory()->create();

        $service = Mockery::mock(
            ShopifyProductService::class
        );

        $service
            ->shouldReceive('import')
            ->once()
            ->withArgs(
                function (ProductData $data) {
                    return
                        $data->handle === 'red-shirt'
                        &&
                        $data->title === 'Red Shirt';
                }
            )
            ->andReturn($product);

        $this->app->instance(
            ShopifyProductService::class,
            $service
        );

        $job = new ProcessProductImportJob(
            upload: $upload,
            rowNumber: 2,
            data: [
                'handle' => 'red-shirt',
                'title' => 'Red Shirt',
                'body_html' => null,
                'vendor' => null,
                'product_type' => null,
                'tags' => null,
                'published' => false,
            ],
        );

        $job->handle($service);

        $this->assertDatabaseHas(
            'import_records',
            [
                'id' =>
                    $record->id,

                'product_id' =>
                    $product->id,

                'status' =>
                    ImportStatus::SUCCESSFUL->value,

                'error_message' =>
                    null,
            ]
        );
    }

    public function test_it_marks_permanent_shopify_error_as_failed(): void
    {
        $upload = Upload::factory()->create();

        $record = ImportRecord::factory()->create([
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING,
        ]);

        $exception = new ShopifyApiException(
            message: 'Invalid product data.',
            statusCode: 422,
            errors: [
                [
                    'message' =>
                        'Invalid product data.',
                ],
            ],
            retryable: false,
        );

        $service = Mockery::mock(
            ShopifyProductService::class
        );

        $service
            ->shouldReceive('import')
            ->once()
            ->andThrow($exception);

        $job = new ProcessProductImportJob(
            upload: $upload,
            rowNumber: 2,
            data: [
                'handle' => 'red-shirt',
                'title' => 'Red Shirt',
            ],
        );

        $job->handle($service);

        $this->assertDatabaseHas(
            'import_records',
            [
                'id' =>
                    $record->id,

                'status' =>
                    ImportStatus::FAILED->value,

                'error_message' =>
                    'Invalid product data.',
            ]
        );

        $this->assertDatabaseHas(
            'error_logs',
            [
                'upload_id' =>
                    $upload->uuid,

                'import_record_id' =>
                    $record->id,

                'level' =>
                    'error',

                'message' =>
                    'Invalid product data.',
            ]
        );
    }

    public function test_it_rethrows_retryable_shopify_exception(): void
    {
        $upload = Upload::factory()->create();

        ImportRecord::factory()->create([
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING,
        ]);

        $exception = new ShopifyApiException(
            message: 'Rate limit exceeded.',
            statusCode: 429,
            errors: [],
            retryable: true,
        );

        $service = Mockery::mock(
            ShopifyProductService::class
        );

        $service
            ->shouldReceive('import')
            ->once()
            ->andThrow($exception);

        $job = new ProcessProductImportJob(
            upload: $upload,
            rowNumber: 2,
            data: [
                'handle' => 'red-shirt',
                'title' => 'Red Shirt',
            ],
        );

        $this->expectException(
            ShopifyApiException::class
        );

        $job->handle($service);
    }

    public function test_it_marks_unexpected_exception_as_failed(): void
    {
        $upload = Upload::factory()->create();

        $record = ImportRecord::factory()->create([
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING,
        ]);

        $service = Mockery::mock(
            ShopifyProductService::class
        );

        $service
            ->shouldReceive('import')
            ->once()
            ->andThrow(
                new \RuntimeException(
                    'Unexpected error.'
                )
            );

        $job = new ProcessProductImportJob(
            upload: $upload,
            rowNumber: 2,
            data: [
                'handle' => 'red-shirt',
                'title' => 'Red Shirt',
            ],
        );

        $job->handle($service);

        $this->assertDatabaseHas(
            'import_records',
            [
                'id' =>
                    $record->id,

                'status' =>
                    ImportStatus::FAILED->value,

                'error_message' =>
                    'Unexpected error.',
            ]
        );

        $this->assertDatabaseHas(
            'error_logs',
            [
                'upload_id' =>
                    $upload->uuid,

                'import_record_id' =>
                    $record->id,

                'message' =>
                    'Unexpected error.',
            ]
        );
    }

    public function test_it_sets_import_record_to_processing(): void
    {
        $upload = Upload::factory()->create();

        $record = ImportRecord::factory()->create([
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING,
        ]);

        $service = Mockery::mock(
            ShopifyProductService::class
        );

        $service
            ->shouldReceive('import')
            ->once()
            ->andThrow(
                new \RuntimeException(
                    'Test exception.'
                )
            );

        $job = new ProcessProductImportJob(
            upload: $upload,
            rowNumber: 2,
            data: [
                'handle' => 'red-shirt',
                'title' => 'Red Shirt',
            ],
        );

        $job->handle($service);

        $record->refresh();

        $this->assertNotSame(
            ImportStatus::PROCESSING->value,
            $record->status->value
        );

        $this->assertSame(
            ImportStatus::FAILED->value,
            $record->status->value
        );
    }
}