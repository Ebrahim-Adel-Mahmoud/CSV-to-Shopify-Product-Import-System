<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Enums\UploadStatus;
use App\Models\Upload;
use App\Services\Csv\CsvImportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ProcessCsvImportJob implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(
        public Upload $upload,
    ) {
    }

    public function handle(
        CsvImportService $csvImportService
    ): void {
        $csvImportService->process(
            $this->upload
        );
    }

    public function backoff(): array
    {
        return [
            10,
            30,
            60,
        ];
    }

    public function failed(
        Throwable $exception
    ): void {
        $this->upload->update([
            'status' =>
                UploadStatus::FAILED,

            'completed_at' =>
                now(),
        ]);

        $this->upload
            ->errorLogs()
            ->create([
                'level' =>
                    'error',

                'exception' =>
                    $exception::class,

                'message' =>
                    $exception->getMessage(),

                'context' => [
                    'upload_id' =>
                        $this->upload->id,
                ],
            ]);
    }
}