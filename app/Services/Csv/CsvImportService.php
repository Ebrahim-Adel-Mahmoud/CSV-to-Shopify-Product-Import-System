<?php

namespace App\Services\Csv;

use App\Enums\UploadStatus;
use App\Jobs\ProcessCsvChunkJob;
use App\Models\Upload;
use Illuminate\Bus\Batch;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

final class CsvImportService
{
    private const CHUNK_SIZE = 500;

    public function __construct(
        private readonly CsvReader $csvReader,
        private readonly CsvValidator $csvValidator,
    ) {
    }

    public function process(
        Upload $upload
    ): void {
        $this->markAsProcessing($upload);

        try {
            $filePath = Storage::path(
                $upload->file_path
            );

            $headers = $this->csvReader
                ->headers($filePath);

            $this->csvValidator
                ->validateHeaders($headers);

            $jobs = $this->buildChunkJobs(
                upload: $upload,
                filePath: $filePath,
            );

            if ($jobs === []) {
                throw new \RuntimeException(
                    'CSV file does not contain any products.'
                );
            }

            $batch = Bus::batch($jobs)
                ->name(
                    "Product CSV Import #{$upload->id}"
                )
                ->allowFailures()
                ->finally(
                    function (Batch $batch) use ($upload) {
                        $this->finalizeImport(
                            upload: $upload,
                            batch: $batch,
                        );
                    }
                )
                ->dispatch();

            $upload->update([
                'batch_id' => $batch->id,
            ]);

            Log::info(
                'CSV import batch created.',
                [
                    'upload_id' => $upload->id,
                    'batch_id'  => $batch->id,
                ]
            );

        } catch (Throwable $exception) {
            $this->markAsFailed(
                upload: $upload,
                exception: $exception,
            );

            throw $exception;
        }
    }

    private function buildChunkJobs(
        Upload $upload,
        string $filePath,
    ): array {
        $jobs = [];
        $chunk = [];

        foreach (
            $this->csvReader->read($filePath)
            as $row
        ) {
            $chunk[] = $row;

            if (
                count($chunk)
                >= self::CHUNK_SIZE
            ) {
                $jobs[] = new ProcessCsvChunkJob(
                    upload: $upload,
                    rows: $chunk,
                );

                $chunk = [];
            }
        }

        if ($chunk !== []) {
            $jobs[] = new ProcessCsvChunkJob(
                upload: $upload,
                rows: $chunk,
            );
        }

        return $jobs;
    }

    private function markAsProcessing(
        Upload $upload
    ): void {
        $upload->update([
            'status'     => UploadStatus::PROCESSING,
            'started_at' => now(),
        ]);
    }

    private function markAsFailed(
        Upload $upload,
        Throwable $exception
    ): void {
        $upload->update([
            'status'       => UploadStatus::FAILED,
            'completed_at' => now(),
        ]);

        $upload->errorLogs()->create([
            'level'     => 'error',
            'exception' => $exception::class,
            'message'   => $exception->getMessage(),
        ]);
    }

    private function finalizeImport(
        Upload $upload,
        Batch $batch,
    ): void {
        $upload->refresh();

        $successful = $upload
            ->importRecords()
            ->where(
                'status',
                'successful'
            )
            ->count();

        $failed = $upload
            ->importRecords()
            ->where(
                'status',
                'failed'
            )
            ->count();

        $processed = $successful + $failed;

        $status = match (true) {
            $successful === 0 && $failed > 0
                => UploadStatus::FAILED,

            $failed > 0
                => UploadStatus::COMPLETED_WITH_ERRORS,

            default
                => UploadStatus::COMPLETED,
        };

        $upload->update([
            'processed_products'  => $processed,
            'successful_products' => $successful,
            'failed_products'     => $failed,
            'status'              => $status,
            'completed_at'        => now(),
        ]);

        Log::info(
            'CSV import finalized.',
            [
                'upload_id'  => $upload->id,
                'batch_id'   => $batch->id,
                'successful' => $successful,
                'failed'     => $failed,
            ]
        );
    }
}