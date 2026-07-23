<?php

declare(strict_types=1);

namespace App\Jobs;

use App\DTOs\ProductData;
use App\Enums\ImportStatus;
use App\Exceptions\ShopifyApiException;
use App\Models\ImportRecord;
use App\Models\Upload;
use App\Services\Csv\Shopify\ShopifyProductService;
use Illuminate\Bus\Batchable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

final class ProcessProductImportJob implements ShouldQueue
{
    use Batchable, Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public function __construct(
        public Upload $upload,  
        public int $rowNumber,
        public array $data,
    ) {
    }

    public function backoff(): array
    {
        return [
            10,
            30,
            60,
        ];
    }

    public function handle(ShopifyProductService $shopifyProductService): void
    {
        // ✅ تعديل هنا: $this->upload->uuid بدل id
        $importRecord = ImportRecord::firstOrCreate(
            [
                'upload_id'  => $this->upload->uuid,
                'row_number' => $this->rowNumber,
            ],
            [
                'status' => ImportStatus::PROCESSING,
            ]
        );

        $importRecord->update([
            'status' => ImportStatus::PROCESSING,
        ]);

        try {
            $productData = ProductData::fromArray($this->data);

            $product = $shopifyProductService->import($productData);

            $importRecord->update([
                'product_id'    => $product->id,
                'status'        => ImportStatus::SUCCESSFUL,
                'error_message' => null,
            ]);
        } catch (ShopifyApiException $exception) {
            if ($exception->isRetryable()) {
                throw $exception;
            }

            $this->markAsFailed($importRecord, $exception);
        } catch (Throwable $exception) {
            $this->markAsFailed($importRecord, $exception);
        }
    }

    private function markAsFailed(ImportRecord $importRecord, Throwable $exception): void
    {
        $importRecord->update([
            'status'        => ImportStatus::FAILED,
            'error_message' => $exception->getMessage(),
        ]);

        $this->upload->errorLogs()->create([
            'import_record_id' => $importRecord->id,
            'level'            => 'error',
            'exception'        => $exception::class,
            'message'          => $exception->getMessage(),
            'context'          => [
                'row_number' => $this->rowNumber,
                'handle'     => $this->data['handle'] ?? null,
            ],
        ]);
    }

    public function failed(Throwable $exception): void
    {
        // ✅ تعديل هنا أيضاً: $this->upload->uuid بدل id
        $importRecord = ImportRecord::where('upload_id', $this->upload->uuid)
            ->where('row_number', $this->rowNumber)
            ->first();

        if ($importRecord) {
            $this->markAsFailed($importRecord, $exception);
        }
    }
}