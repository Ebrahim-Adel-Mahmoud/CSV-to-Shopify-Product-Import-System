<?php

namespace Tests\Feature;

use App\Enums\UploadStatus;
use App\Jobs\ProcessCsvImportJob;
use App\Models\Upload;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class UploadCsvTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_csv_file(): void
    {
        Queue::fake();

        $file = UploadedFile::fake()->createWithContent(
            'products.csv',
            "handle,title,description,vendor,product_type,tags\n" .
            "red-shirt,Red Shirt,Red Shirt description,Test Vendor,Clothing,\"red,shirt\"\n"
        );

        $response = $this->post(
            route('uploads.store'),
            [
                'file' => $file,
            ]
        );

        $response
            ->assertRedirect(
                route('uploads.index')
            )
            ->assertSessionHas(
                'success'
            );

        $this->assertDatabaseHas(
            'uploads',
            [
                'file_name' => 'products.csv',
                'status' => UploadStatus::PENDING->value,
            ]
        );

        Queue::assertPushed(
            ProcessCsvImportJob::class
        );
    }

    public function test_upload_requires_a_file(): void
    {
        $response = $this->post(
            route('uploads.store')
        );

        $response
            ->assertSessionHasErrors([
                'file',
            ]);

        $this->assertDatabaseCount(
            'uploads',
            0
        );
    }

    public function test_upload_rejects_non_csv_files(): void
    {
        $file = UploadedFile::fake()->create(
            'products.pdf',
            100,
            'application/pdf'
        );

        $response = $this->post(
            route('uploads.store'),
            [
                'file' => $file,
            ]
        );

        $response->assertSessionHasErrors([
            'file',
        ]);

        $this->assertDatabaseCount(
            'uploads',
            0
        );
    }

    public function test_upload_rejects_files_larger_than_10mb(): void
    {
        $file = UploadedFile::fake()->create(
            'products.csv',
            11000,
            'text/csv'
        );

        $response = $this->post(
            route('uploads.store'),
            [
                'file' => $file,
            ]
        );

        $response->assertSessionHasErrors([
            'file',
        ]);
    }
}
