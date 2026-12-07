<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Formulir TKDN - {{ $pr->folderIdentifier() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.5; }
        .header { border-bottom: 2px solid #F47920; padding-bottom: 10px; margin-bottom: 16px; }
        .company { font-size: 13px; font-weight: bold; color: #0054A6; }
        .title { font-size: 15px; font-weight: bold; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 7px 9px; text-align: left; }
        th { background-color: #fff7ed; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">PT PUPUK KALIMANTAN TIMUR &mdash; DEPARTEMEN PP&amp;P</div>
        <div class="title">FORMULIR PERNYATAAN KEWAJIBAN TKDN (OE &gt; Rp1.000.000.000)</div>
    </div>

    <table>
        <tr>
            <th width="34%">Nomor PR SAP</th>
            <td>{{ $pr->pr_number ?: 'DRAFT ( Pra-PR SAP )' }}</td>
        </tr>
        <tr>
            <th>Judul Pengadaan</th>
            <td>{{ $pr->title }}</td>
        </tr>
        <tr>
            <th>Total Nilai Owner Estimate</th>
            <td>Rp {{ number_format((float) $pr->total_oe_idr, 2, ',', '.') }}</td>
        </tr>
        <tr>
            <th>Jalur Pengadaan</th>
            <td>{{ $pr->procurement_channel === 'PI' ? 'Sentralisasi Pupuk Indonesia (PI)' : 'Internal PKT' }}</td>
        </tr>
        <tr>
            <th>Keterangan Kepatuhan TKDN</th>
            <td>Dokumen ini diterbitkan otomatis sebagai kelengkapan wajib Folder PR untuk pengadaan bernilai di atas Rp1.000.000.000.</td>
        </tr>
    </table>
</body>
</html>
