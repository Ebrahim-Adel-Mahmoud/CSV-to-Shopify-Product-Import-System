<?php

namespace App\Http\Controllers;

use App\Enums\UploadStatus;
use App\Http\Requests\StoreUploadRequest;
use App\Jobs\ProcessCsvImportJob;
use App\Models\Upload;
use App\Services\Csv\CsvReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class UploadController extends Controller
{
    public function __construct(
        private readonly CsvReader $csvReader
    ) {
    }

    public function index(): View
    {
        $uploads = Upload::query()
            ->latest()
            ->paginate(15);

        return view(
            'uploads.index',
            compact('uploads')
        );
    }

    public function store(
        StoreUploadRequest $request
    ): RedirectResponse {
        $file = $request->file('file');

        $path = $file->store(
            'imports',
            'local'
        );

        $filePath = Storage::path($path);

        $totalRows = 0;
        foreach ($this->csvReader->read($filePath) as $row) {
            $totalRows++;
        }

        $upload = Upload::create([
            'uuid'           => (string) Str::uuid(),
            'file_name'      => $file->getClientOriginalName(),
            'file_path'      => $path,
            'status'         => UploadStatus::PENDING,
            'total_products' => $totalRows,
        ]);

        ProcessCsvImportJob::dispatch(
            upload: $upload
        );

        return redirect()
            ->route('uploads.index')
            ->with(
                'success',
                'CSV file uploaded successfully and queued for processing.'
            );
    }

    public function show(
        Upload $upload
    ): View {
        $upload->load([
            'importRecords' => function ($query) {
                $query->latest();
            },
            'errorLogs' => function ($query) {
                $query->latest();
            },
        ]);

        return view(
            'uploads.show',
            compact('upload')
        );
    }
}