<?php

namespace Tests\Unit\Jobs;

use App\DTOs\ProductData;
use App\Enums\ImportStatus;
use App\Jobs\ProcessCsvChunkJob;
use App\Jobs\ProcessProductImportJob;
use App\Models\ImportRecord;
use App\Models\Upload;
use App\Services\Csv\CsvValidator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProcessCsvChunkJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_pending_import_records_and_prepares_jobs_for_valid_rows(): void
    {
        Bus::fake();

        $upload = Upload::factory()->create();

        $rows = [
            [
                '_row_number' => 2,
                'Title' => 'Test Product',
                'Handle' => 'test-product',
                'Body (HTML)' => 'Description',
                'Vendor' => 'Vendor Name',
                'Type' => 'Type',
                'Tags' => 'tag1, tag2',
                'Published' => 'true',
            ],
        ];

        $validator = Mockery::mock(CsvValidator::class);
        $validator->shouldReceive('validateRow')
            ->once()
            ->with($rows[0])
            ->andReturn([
                'handle' => 'test-product',
                'title' => 'Test Product',
                'bodyHtml' => 'Description',
                'vendor' => 'Vendor Name',
                'productType' => 'Type',
                'tags' => 'tag1, tag2',
                'published' => true,
            ]);

        $job = new ProcessCsvChunkJob($upload, $rows);
        $job->handle($validator);

        // Assert Import Record Created as Pending
        $this->assertDatabaseHas('import_records', [
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::PENDING->value,
        ]);
    }

    public function test_it_creates_failed_record_and_error_log_when_validation_fails(): void
    {
        $upload = Upload::factory()->create();

        $rows = [
            [
                '_row_number' => 2,
                'Title' => '', // Invalid
                'Handle' => '',
            ],
        ];

        $validator = Mockery::mock(CsvValidator::class);
        $validator->shouldReceive('validateRow')
            ->once()
            ->with($rows[0])
            ->andThrow(new RuntimeException('Invalid row data'));

        $job = new ProcessCsvChunkJob($upload, $rows);
        $job->handle($validator);

        // Assert Import Record Created as Failed
        $this->assertDatabaseHas('import_records', [
            'upload_id' => $upload->uuid,
            'row_number' => 2,
            'status' => ImportStatus::FAILED->value,
            'error_message' => 'Invalid row data',
        ]);

        // Assert Error Log Created
        $this->assertDatabaseHas('error_logs', [
            'upload_id' => $upload->uuid,
            'level' => 'error',
            'message' => 'Invalid row data',
        ]);
    }

    public function test_it_stops_processing_if_batch_is_cancelled(): void
    {
        $upload = Upload::factory()->create();
        $rows = [
            ['_row_number' => 1, 'Title' => 'Test Product'],
        ];

        $validator = Mockery::mock(CsvValidator::class);
        $validator->shouldNotReceive('validateRow');

        $job = new ProcessCsvChunkJob($upload, $rows);

        // 1. Mock the Batch object
        $batch = Mockery::mock(\Illuminate\Bus\Batch::class);
        $batch->shouldReceive('cancelled')->andReturn(true);

        // 2. Mock BatchRepository and bind it to Laravel Container
        $batchRepository = Mockery::mock(\Illuminate\Bus\BatchRepository::class);
        $batchRepository->shouldReceive('find')->with('fake-batch-id')->andReturn($batch);
        $this->app->instance(\Illuminate\Bus\BatchRepository::class, $batchRepository);

        // 3. Set batchId on the Job
        $job->batchId = 'fake-batch-id';

        // 4. Run handle
        $job->handle($validator);

        $this->assertDatabaseCount('import_records', 0);
    }
}