<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\ImportStatus;
use App\Models\ImportRecord;
use App\Models\Upload;
use App\Services\Csv\CsvValidator;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ProcessCsvChunkJob implements ShouldQueue
{
    use Batchable;
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Upload $upload,
        public array $rows,
    ) {
    }

    public function handle(
        CsvValidator $validator
    ): void {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $productJobs = [];

        foreach ($this->rows as $index => $row) {
            $rowNumber = $row['row_number']
                ?? ($index + 2);

            try {
                $validatedRow =
                    $validator->validateRow($row);

                // ✅ تعديل هنا: $this->upload->uuid بدل $this->upload->id
                ImportRecord::updateOrCreate(
                    [
                        'upload_id'  => $this->upload->uuid,
                        'row_number' => $rowNumber,
                    ],
                    [
                        'status' => ImportStatus::PENDING,
                    ]
                );

                $productJobs[] =
                    new ProcessProductImportJob(
                        upload: $this->upload,
                        rowNumber: $rowNumber,
                        data: $validatedRow,
                    );

            } catch (Throwable $exception) {
                $this->createFailedRecord(
                    rowNumber: $rowNumber,
                    exception: $exception,
                );
            }
        }

        if (
            $productJobs !== []
            && $this->batch() !== null
        ) {
            $this->batch()->add(
                $productJobs
            );

            return;
        }
    }

    private function createFailedRecord(
        int $rowNumber,
        Throwable $exception,
    ): void {
        // ✅ تعديل هنا برضه: $this->upload->uuid بدل getKey()
        $record =
            ImportRecord::updateOrCreate(
                [
                    'upload_id'  => $this->upload->uuid,
                    'row_number' => $rowNumber,
                ],
                [
                    'status'        => ImportStatus::FAILED,
                    'error_message' => $exception->getMessage(),
                    'processed_at'  => now(),
                ]
            );

        $this->upload
            ->errorLogs()
            ->create([
                'import_record_id' => $record->id,
                'level'            => 'error',
                'exception'        => $exception::class,
                'message'          => $exception->getMessage(),
                'context'          => [
                    'row_number' => $rowNumber,
                ],
            ]);
    }
}