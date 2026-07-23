<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Import Details #{{ $upload->id }}</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f8fafc; color: #1e293b; margin: 0; padding: 40px 20px; }
        .container { max-width: 1000px; margin: auto; }
        .back-link { display: inline-block; color: #2563eb; text-decoration: none; margin-bottom: 16px; font-weight: 500; }
        .back-link:hover { text-decoration: underline; }
        .card { background: white; padding: 24px; border-radius: 12px; margin-bottom: 24px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05); }
        .meta-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-top: 16px; }
        .meta-item label { display: block; font-size: 12px; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 4px; }
        .meta-item span { font-size: 16px; font-weight: 600; color: #0f172a; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { background: #f8fafc; color: #64748b; font-weight: 600; text-transform: uppercase; font-size: 12px; padding: 12px 16px; text-align: left; border-bottom: 1px solid #e2e8f0; }
        td { padding: 12px 16px; border-bottom: 1px solid #f1f5f9; }
        .status-badge { display: inline-block; padding: 2px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .status-pending { background: #fef3c7; color: #92400e; }
        .status-successful { background: #dcfce7; color: #166534; }
        .status-failed { background: #fee2e2; color: #991b1b; }
        .error-card { background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 16px; margin-bottom: 12px; color: #991b1b; }
        .error-card strong { display: block; margin-bottom: 4px; font-family: monospace; }
    </style>
</head>
<body>

<div class="container">
    <a href="{{ route('uploads.index') }}" class="back-link">← Back to Imports List</a>

    <div class="card">
        <h1 style="margin: 0; font-size: 24px;">Import #{{ $upload->id }}</h1>
        <div class="meta-grid">
            <div class="meta-item">
                <label>File Name</label>
                <span>{{ $upload->file_name }}</span>
            </div>
            <div class="meta-item">
                <label>Status</label>
                <span>{{ ucfirst(str_replace('_', ' ', $upload->status->value)) }}</span>
            </div>
            <div class="meta-item">
                <label>Total Products</label>
                <span>{{ number_format($upload->total_products) }}</span>
            </div>
        </div>
    </div>

    <div class="card">
        <h2 style="margin-top:0;">Import Records</h2>
        <table>
            <thead>
                <tr>
                    <th style="width: 100px;">Row #</th>
                    <th style="width: 140px;">Status</th>
                    <th>Error Details</th>
                </tr>
            </thead>
            <tbody>
            @forelse($upload->importRecords as $record)
                <tr>
                    <td><strong>#{{ $record->row_number }}</strong></td>
                    <td>
                        <span class="status-badge status-{{ $record->status->value }}">
                            {{ ucfirst($record->status->value) }}
                        </span>
                    </td>
                    <td style="color: #64748b;">
                        {{ $record->error_message ?? '-' }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="3" style="text-align: center; color: #94a3b8; padding: 20px;">No records processed yet.</td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @if($upload->errorLogs->isNotEmpty())
        <div class="card">
            <h2 style="margin-top:0; color: #991b1b;">System Error Logs</h2>
            @foreach($upload->errorLogs as $log)
                <div class="error-card">
                    <strong>{{ $log->exception }}</strong>
                    <p style="margin: 0; font-size: 14px;">{{ $log->message }}</p>
                </div>
            @endforeach
        </div>
    @endif
</div>

</body>
</html>