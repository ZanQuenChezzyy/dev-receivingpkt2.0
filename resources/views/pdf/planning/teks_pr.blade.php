<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Teks PR SAP - {{ $pr->folderIdentifier() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.5; }
        .header { border-bottom: 2px solid #0054A6; padding-bottom: 10px; margin-bottom: 16px; }
        .company { font-size: 13px; font-weight: bold; color: #0054A6; }
        .title { font-size: 15px; font-weight: bold; margin-top: 4px; }
        .box { border: 1px solid #cbd5e1; padding: 12px; background-color: #ffffff; margin-top: 12px; white-space: pre-line; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">PT PUPUK KALIMANTAN TIMUR &mdash; DEPARTEMEN PP&amp;P</div>
        <div class="title">DOKUMEN TEKS PURCHASE REQUISITION (PR SAP)</div>
    </div>

    <p><strong>Nomor PR SAP:</strong> {{ $pr->pr_number ?: 'DRAFT ( Pra-PR SAP )' }}</p>
    <p><strong>Judul Pengadaan:</strong> {{ $pr->title }}</p>
    <p><strong>Target Kedatangan (ETA):</strong> {{ $pr->target_eta_date?->format('d/m/Y') ?? '-' }}</p>

    <div class="box">{{ $pr->pr_sap_text ?: '-' }}</div>
</body>
</html>
