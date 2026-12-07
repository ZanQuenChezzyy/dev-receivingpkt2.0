<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Owner Estimate (OE) - {{ $pr->folderIdentifier() }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.45; }
        .header { border-bottom: 2px solid #0054A6; padding-bottom: 10px; margin-bottom: 16px; }
        .company { font-size: 13px; font-weight: bold; color: #0054A6; }
        .title { font-size: 15px; font-weight: bold; margin-top: 4px; }
        .meta-table { width: 100%; margin-bottom: 14px; border-collapse: collapse; }
        .meta-table td { padding: 3px 4px; vertical-align: top; }
        .items-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        .items-table th, .items-table td { border: 1px solid #cbd5e1; padding: 6px 8px; }
        .items-table th { background-color: #f1f5f9; text-align: left; font-weight: bold; }
        .text-right { text-align: right; }
        .footer { margin-top: 28px; font-size: 10px; color: #475569; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">PT PUPUK KALIMANTAN TIMUR &mdash; DEPARTEMEN PP&amp;P</div>
        <div class="title">DOKUMEN OWNER ESTIMATE (OE) PERENCANAAN NON-SPAREPART &amp; JASA</div>
    </div>

    <table class="meta-table">
        <tr>
            <td width="24%"><strong>Nomor PR SAP</strong></td>
            <td width="26%">: {{ $pr->pr_number ?: 'DRAFT ( Pra-PR SAP )' }}</td>
            <td width="24%"><strong>Jalur Pengadaan</strong></td>
            <td width="26%">: {{ $pr->procurement_channel === 'PI' ? 'Sentralisasi Pupuk Indonesia (PI)' : 'Internal PKT' }}</td>
        </tr>
        <tr>
            <td><strong>Judul Pengadaan</strong></td>
            <td>: {{ $pr->title }}</td>
            <td><strong>Format Kalkulasi OE</strong></td>
            <td>: {{ $pr->oe_format === 'import_mp' ? 'Impor (Harga Pasar/Kontrak x Kurs BI)' : 'Non-Impor (Present Value CIF)' }}</td>
        </tr>
        <tr>
            <td><strong>PIC Drafter</strong></td>
            <td>: {{ $pr->pic?->name ?? '-' }}</td>
            <td><strong>Tanggal Cetak</strong></td>
            <td>: {{ now()->format('d/m/Y H:i') }} WITA</td>
        </tr>
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th width="6%">No</th>
                <th width="16%">Kode SAP</th>
                <th width="34%">Nama Material / Jasa</th>
                <th width="14%" class="text-right">Kuantitas</th>
                <th width="14%" class="text-right">Harga Satuan (Rp)</th>
                <th width="16%" class="text-right">Subtotal OE (Rp)</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pr->items as $idx => $item)
                <tr>
                    <td>{{ $idx + 1 }}</td>
                    <td>{{ $item->material_code ?: '-' }}</td>
                    <td>{{ $item->material_name }}</td>
                    <td class="text-right">{{ number_format((float) $item->quantity, 0, ',', '.') }} {{ $item->uom }}</td>
                    <td class="text-right">{{ number_format((float) $item->unit_price_idr, 2, ',', '.') }}</td>
                    <td class="text-right">{{ number_format((float) $item->subtotal_idr, 2, ',', '.') }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6">Belum ada rincian item material.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <th colspan="5" class="text-right">TOTAL OWNER ESTIMATE (IDR)</th>
                <th class="text-right">{{ number_format((float) $pr->total_oe_idr, 2, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Status Kewajiban Formulir TKDN: <strong>{{ $pr->requires_tkdn ? 'WAJIB (> Rp1.000.000.000)' : 'Tidak Wajib (<= Rp1.000.000.000)' }}</strong>
    </div>
</body>
</html>
