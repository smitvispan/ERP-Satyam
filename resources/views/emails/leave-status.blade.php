<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Satyam Metals Leave Notification</title>
</head>
<body style="margin:0;padding:24px;background:#f3f6f9;font-family:'Segoe UI',Arial,sans-serif;color:#14253a;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:620px;margin:0 auto;background:#ffffff;border:1px solid #d9e2ec;border-radius:10px;overflow:hidden;">
    <tr>
        <td style="background:#102937;color:#ffffff;padding:18px 24px;">
            <table width="100%" cellspacing="0" cellpadding="0">
                <tr>
                    <td style="font-size:18px;font-weight:700;letter-spacing:.6px;">SATYAM METALS</td>
                    <td align="right" style="font-size:12px;color:#8be4d0;font-weight:700;">SMR HR 05</td>
                </tr>
                <tr>
                    <td colspan="2" style="font-size:12px;color:#b8cddb;padding-top:4px;">Leave Management Notification</td>
                </tr>
            </table>
        </td>
    </tr>
    <tr>
        <td style="padding:24px;">
            @php
                $badgeBg = match($status) {
                    'Approved' => '#dcfce7',
                    'Rejected' => '#fee2e2',
                    default => '#fef3c7',
                };
                $badgeColor = match($status) {
                    'Approved' => '#166534',
                    'Rejected' => '#991b1b',
                    default => '#92400e',
                };
                $headline = match($event) {
                    'submitted' => 'New Leave Request Submitted',
                    'approved' => 'Your Leave Request Has Been Approved',
                    'rejected' => 'Your Leave Request Has Been Rejected',
                    default => 'Leave Request Status Update',
                };
            @endphp
            <p style="margin:0 0 8px;font-size:14px;color:#4a6073;">Hello {{ $recipientName }},</p>
            <h2 style="margin:0 0 14px;font-size:20px;color:#102937;">{{ $headline }}</h2>
            <p style="margin:0 0 18px;">
                <span style="display:inline-block;padding:5px 12px;border-radius:20px;background:{{ $badgeBg }};color:{{ $badgeColor }};font-size:12px;font-weight:700;">
                    Status: {{ $status }}
                </span>
            </p>

            <table width="100%" cellspacing="0" cellpadding="8" style="border-collapse:collapse;border:1px solid #d9e2ec;font-size:13px;">
                <tr style="background:#f8fafc;">
                    <td style="border:1px solid #d9e2ec;font-weight:600;width:38%;">Reference No.</td>
                    <td style="border:1px solid #d9e2ec;">{{ $ref }}</td>
                </tr>
                <tr>
                    <td style="border:1px solid #d9e2ec;font-weight:600;">Employee</td>
                    <td style="border:1px solid #d9e2ec;">{{ $employeeName }}</td>
                </tr>
                <tr style="background:#f8fafc;">
                    <td style="border:1px solid #d9e2ec;font-weight:600;">Leave Type</td>
                    <td style="border:1px solid #d9e2ec;">{{ $leaveType }}</td>
                </tr>
                <tr>
                    <td style="border:1px solid #d9e2ec;font-weight:600;">From &ndash; To</td>
                    <td style="border:1px solid #d9e2ec;">{{ date('d-m-Y', strtotime($fromDate)) }} to {{ date('d-m-Y', strtotime($toDate)) }} ({{ $days }} {{ $days === 1 ? 'day' : 'days' }})</td>
                </tr>
                <tr style="background:#f8fafc;">
                    <td style="border:1px solid #d9e2ec;font-weight:600;">Handover / Reliever</td>
                    <td style="border:1px solid #d9e2ec;">{{ $handoverTo ?: '-' }}</td>
                </tr>
                <tr>
                    <td style="border:1px solid #d9e2ec;font-weight:600;">{{ $event === 'submitted' ? 'Submitted By' : 'Decision By' }}</td>
                    <td style="border:1px solid #d9e2ec;">{{ $actorName }}</td>
                </tr>
                @if($notes)
                <tr style="background:#f8fafc;">
                    <td style="border:1px solid #d9e2ec;font-weight:600;">Reason / Notes</td>
                    <td style="border:1px solid #d9e2ec;">{{ $notes }}</td>
                </tr>
                @endif
            </table>

            <p style="margin:22px 0 0;">
                <a href="{{ $actionUrl }}" style="display:inline-block;padding:10px 18px;background:#007765;color:#ffffff;text-decoration:none;border-radius:8px;font-weight:600;font-size:13px;">
                    View Leave Application (SMR HR 05)
                </a>
            </p>
        </td>
    </tr>
    <tr>
        <td style="background:#f8fafc;padding:14px 24px;border-top:1px solid #d9e2ec;font-size:11px;color:#627886;">
            SATYAM METALS &middot; Plot No. 158-160, 162 &amp; 163, SIDC Road, Veraval (Shapar), Rajkot 360024
        </td>
    </tr>
</table>
</body>
</html>
