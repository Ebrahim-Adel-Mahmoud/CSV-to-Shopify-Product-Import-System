<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CSV Product Imports</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 40px 20px; }
        .container { max-width: 1100px; margin: auto; }
        h1 { font-size: 28px; margin-bottom: 24px; color: #0f172a; }
        h2 { font-size: 18px; margin-top: 0; margin-bottom: 16px; color: #334155; }
        .card { background: white; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 12px; letter-spacing: 0.5px; padding: 12px 16px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        td { padding: 14px 16px; border-bottom: 1px solid #f1f5f9; vertical-align: middle; }
        tr:hover td { background-color: #f8fafc; }
        .status { display: inline-flex; align-items: center; padding: 4px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; }
        .pending { background: #fef3c7; color: #92400e; }
        .processing { background: #dbeafe; color: #1e40af; }
        .completed { background: #dcfce7; color: #166534; }
        .completed_with_errors { background: #ffedd5; color: #9a3412; }
        .failed { background: #fee2e2; color: #991b1b; }
        .btn { background: #0f172a; color: white; border: none; padding: 10px 18px; border-radius: 6px; font-weight: 500; cursor: pointer; transition: background 0.2s; }
        .btn:hover { background: #1e293b; }
        .btn-link { color: #2563eb; text-decoration: none; font-weight: 500; }
        .btn-link:hover { text-decoration: underline; }
        input[type="file"] { width: 100%; padding: 10px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px; margin-bottom: 16px; cursor: pointer; }
        .progress { width: 100%; height: 6px; background: #e2e8f0; border-radius: 3px; overflow: hidden; margin-bottom: 4px; }
        .progress-bar { height: 100%; background: #2563eb; transition: width 0.3s ease; }
        .alert-success { background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; }
    </style>
</head>
<body>

<div class="container">
    <h1>CSV Product Imports</h1>

    @if(session('success'))
        <div class="card alert-success">
            {{ session('success') }}
        </div>
    @endif

    <div class="card">
        <h2>Upload New CSV</h2>
        <form method="POST" action="{{ route('uploads.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="file" name="file" accept=".csv,text/csv" required>
            @error('file')
                <p style="color: #ef4444; font-size: 14px; margin-top: -8px; margin-bottom: 12px;">{{ $message }}</p>
            @enderror
            <button type="submit" class="btn">Upload & Import</button>
        </form>
    </div>

    <div class="card">
        <h2>Import History</h2>
        <table>
            <thead>
                <tr>
                    <th>File</th>
                    <th>Status</th>
                    <th>Total</th>
                    <th>Processed</th>
                    <th>Success</th>
                    <th>Failed</th>
                    <th>Progress</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            @forelse($uploads as $upload)
               @php
                    $progress = $upload->total_products > 0
                        ? min(100, round(($upload->processed_products / $upload->total_products) * 100))
                        : 0;
                @endphp
                <tr>
                    <td><strong>{{ $upload->file_name }}</strong></td>
                    <td>
                        <span class="status {{ $upload->status->value }}">
                            {{ ucfirst(str_replace('_', ' ', $upload->status->value)) }}
                        </span>
                    </td>
                    <td>{{ number_format($upload->total_products) }}</td>
                    <td>{{ number_format($upload->processed_products) }}</td>
                    <td style="color: #16a34a; font-weight: 600;">{{ number_format($upload->successful_products) }}</td>
                    <td style="color: #dc2626; font-weight: 600;">{{ number_format($upload->failed_products) }}</td>
                    <td style="min-width: 130px;">
                        <div class="progress">
                            <div class="progress-bar" style="width: {{ $progress }}%"></div>
                        </div>
                        <span style="font-size: 12px; color: #64748b;">{{ $progress }}%</span>
                    </td>
                    <td>
                        <a href="{{ route('uploads.show', $upload) }}" class="btn-link">View Details</a>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; color: #94a3b8; padding: 24px;">No imports found yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
        
        @if($uploads->hasPages())
            <div style="margin-top: 20px;">
                {{ $uploads->links() }}
            </div>
        @endif
    </div>
</div>

<script>
    const form = document.querySelector('form');
    const fileInput = document.querySelector('input[type="file"]');

    form.addEventListener('submit', function (event) {
        const file = fileInput.files[0];
        if (!file) {
            event.preventDefault();
            alert('Please select a CSV file.');
            return;
        }

        const maxSize = 10 * 1024 * 1024; // 10MB
        if (file.size > maxSize) {
            event.preventDefault();
            alert('The CSV file cannot exceed 10MB.');
            return;
        }

        const extension = file.name.split('.').pop().toLowerCase();
        if (extension !== 'csv') {
            event.preventDefault();
            alert('Please select a valid CSV file.');
        }
    });
</script>
</body>
</html>