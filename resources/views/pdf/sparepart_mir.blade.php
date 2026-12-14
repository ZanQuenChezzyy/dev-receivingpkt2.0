<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>MIR {{ $issue->mir_number }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #0f172a; margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        .header-bar { height: 5px; background: #059669; margin-bottom: 10px; }
        .title { font-size: 13pt; font-weight: bold; color: #0f172a; }
        .subtitle { font-size: 8pt; color: #475569; margin-top: 2px; }
        .meta-table td { padding: 3px 6px; font-size: 8.5pt; vertical-align: top; }
        .meta-label { color: #64748b; width: 18%; font-weight: bold; }
        .items-table { margin-top: 12px; }
        .items-table th { background: #0054A6; color: #fff; font-size: 8pt; padding: 6px 5px; border: 1px solid #003e7d; text-align: left; }
        .items-table td { padding: 5px; border: 1px solid #cbd5e1; font-size: 8.5pt; vertical-align: top; }
        .neg-banner { margin-top: 10px; padding: 7px 10px; background: #fef2f2; border: 1px solid #ef4444; color: #991b1b; font-size: 8.5pt; font-weight: bold; }
        .neg-cell { color: #b91c1c; font-weight: bold; }
        .sign-table { margin-top: 24px; }
        .sign-table td { width: 33.3%; text-align: center; vertical-align: top; padding: 8px; }
        .sign-box { height: 52px; border-bottom: 1px solid #94a3b8; margin: 8px 16px; }
    </style>
</head>
<body>
    <div class="header-bar"></div>

    <table>
        <tr>
            <td style="width: 68%;">
                <div class="title">MATERIAL ISSUE REQUEST (MIR) GUDANG SPAREPART</div>
                <div class="subtitle">Unit Pergudangan Sparepart · Departemen PP&amp;P PT Pupuk Kalimantan Timur</div>
            </td>
            <td style="width: 32%; text-align: right;">
                <div style="font-weight: bold; font-size: 10pt; color: #059669;">{{ $issue->mir_number }}</div>
                <div style="font-size: 8pt; color: #475569;">Kategori: {{ strtoupper($issue->issue_type) }}</div>
                <div style="font-size: 8pt; color: #475569;">Tanggal: {{ ($issue->requested_at ?? $issue->created_at)?->format('d/m/Y H:i') }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table" style="margin-top: 10px; border: 1px solid #e2e8f0; background: #f8fafc;">
        <tr>
            <td class="meta-label">Gudang / SLoc</td>
            <td>{{ $issue->warehouse?->storage_location }} — {{ $issue->warehouse?->name }} ({{ $issue->warehouse?->group_name }})</td>
            <td class="meta-label">No. Reservasi</td>
            <td>{{ $issue->reservation_no ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Pemohon (NPK)</td>
            <td>{{ $issue->requester_name ?: '-' }} ({{ $issue->requester_npk ?: '-' }})</td>
            <td class="meta-label">Unit Kerja</td>
            <td>{{ $issue->unit_kerja ?: '-' }}</td>
        </tr>
        <tr>
            <td class="meta-label">Pabrik / Area</td>
            <td>{{ trim(($issue->pabrik ?: '-').' / '.($issue->area ?: '-')) }}</td>
            <td class="meta-label">Equipment / Planner</td>
            <td>{{ trim(($issue->equipment_no ?: '-').' / '.($issue->planner_name ?: '-')) }}</td>
        </tr>
        <tr>
            <td class="meta-label">Inspect Reservasi</td>
            <td>{{ $issue->inspect_reservasi ? 'Sudah Dicek ('.$issue->reservasiInspector?->name.')' : 'Belum Dicek' }}</td>
            <td class="meta-label">Inspect CI</td>
            <td>{{ $issue->inspect_ci ? 'Sudah Dicek ('.$issue->ciInspector?->name.')' : 'Belum Dicek' }}</td>
        </tr>
    </table>

    @if ($issue->has_negative_stock_override)
        <div class="neg-banner">
            PERINGATAN AUDIT BOH NEGATIF: Pengambilan ini melebihi saldo BOH tercatat pada sistem saat transaksi dibuat. Harap segera selesaikan rekonsiliasi posting SAP.
        </div>
    @endif

    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%; text-align: center;">No</th>
                <th style="width: 15%;">Kode Material</th>
                <th style="width: 34%;">Deskripsi</th>
                <th style="width: 10%;">Bin</th>
                <th style="width: 10%; text-align: right;">Qty Ambil</th>
                <th style="width: 6%; text-align: center;">UoM</th>
                <th style="width: 10%; text-align: right;">BOH Awal</th>
                <th style="width: 10%; text-align: right;">Sisa BOH</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($issue->items as $idx => $item)
                <tr>
                    <td style="text-align: center;">{{ $idx + 1 }}</td>
                    <td style="font-family: monospace; font-weight: bold;">{{ $item->material_code_sap }}</td>
                    <td>{{ $item->description }}</td>
                    <td>{{ $item->bin_lokasi ?: '-' }}</td>
                    <td style="text-align: right; font-weight: bold;">{{ number_format((float) $item->qty_issued, 2, ',', '.') }}</td>
                    <td style="text-align: center;">{{ $item->uom }}</td>
                    <td style="text-align: right;">{{ $item->boh_before !== null ? number_format((float) $item->boh_before, 2, ',', '.') : '-' }}</td>
                    <td style="text-align: right;" class="{{ $item->is_negative_stock_override ? 'neg-cell' : '' }}">
                        {{ $item->boh_after !== null ? number_format((float) $item->boh_after, 2, ',', '.') : '-' }}
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                <div>Pemohon / Pengambil</div>
                <div class="sign-box"></div>
                <div style="font-weight: bold;">{{ $issue->requester_name ?: '........................' }}</div>
                <div style="font-size: 8pt; color: #64748b;">NPK: {{ $issue->requester_npk ?: '-' }}</div>
            </td>
            <td>
                <div>Petugas Inspect Reservasi</div>
                <div class="sign-box"></div>
                <div style="font-weight: bold;">{{ $issue->reservasiInspector?->name ?: '........................' }}</div>
            </td>
            <td>
                <div>Petugas Gudang (Inspect CI)</div>
                <div class="sign-box"></div>
                <div style="font-weight: bold;">{{ $issue->ciInspector?->name ?: '........................' }}</div>
            </td>
        </tr>
    </table>
</body>
</html>
