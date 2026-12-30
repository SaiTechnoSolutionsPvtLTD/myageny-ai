<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Data Reallocation Notice</title>
</head>
<body style="margin:0;padding:0;background:#f8fafc;font-family:Arial,Helvetica,sans-serif;color:#1e293b;">
    <div style="max-width:620px;margin:28px auto;background:#ffffff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;">
        <div style="background:#fe5f04;padding:20px 24px;color:#ffffff;">
            <div style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;opacity:.9;">
                Hierarchy Reallocation Notice
            </div>
            <h2 style="margin:6px 0 0;font-size:20px;font-weight:700;">
                {{ $allocatedCount }} {{ $dataType === 'leads' ? 'Leads' : 'Projects' }} Allocated to You
            </h2>
        </div>

        <div style="padding:24px;">
            <p style="margin:0 0 14px;font-size:14px;line-height:1.6;">
                Hi <strong>{{ $hierarchyUser->name }}</strong>,
            </p>
            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;">
                <strong>{{ $deactivatedUser->name }}</strong> ({{ $deactivatedUser->email }}) has been deactivated{{ $performedBy ? ' by ' . $performedBy->name : '' }}.
                As their hierarchy manager, all <strong>{{ $allocatedCount }}</strong> assigned
                <strong>{{ $dataType === 'leads' ? 'leads' : 'projects' }}</strong> have been automatically reallocated to you.
            </p>

            @if(!empty($itemSummaries))
                <div style="margin:16px 0;padding:14px 16px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
                    <div style="font-size:12px;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:8px;">
                        Summary of Reallocated {{ $dataType === 'leads' ? 'Leads' : 'Projects' }} (up to 20 shown)
                    </div>
                    <ul style="margin:0;padding-left:18px;font-size:13px;line-height:1.7;color:#334155;">
                        @foreach($itemSummaries as $summary)
                            <li>{{ $summary }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <p style="margin:18px 0 0;font-size:13px;color:#64748b;line-height:1.5;">
                Please log in to the portal to review and manage these {{ $dataType === 'leads' ? 'leads' : 'projects' }}.
            </p>
        </div>
    </div>
</body>
</html>
