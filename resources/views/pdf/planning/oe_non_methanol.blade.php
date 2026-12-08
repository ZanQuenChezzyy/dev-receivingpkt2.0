<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>OE Non-Methanol {{ $prNumber }}</title>
    <style>
        @page { margin: 22px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8.5px; color: #000000; }
        .frame { border: 1px solid #000000; padding: 14px 16px; }
        .title { text-align: center; font-size: 11px; font-weight: bold; text-decoration: underline; }
        .subtitle { text-align: center; font-size: 9px; font-weight: bold; font-style: italic; margin-top: 2px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 0.7px solid #000000; padding: 3px 4px; }
        .bg-green { background-color: #a9d08e; font-weight: bold; text-align: center; }
        .bg-yellow { background-color: #ffff00; font-weight: bold; text-align: center; }
        .bg-grey { background-color: #c0c0c0; font-weight: bold; text-align: center; }
        .bg-blue { background-color: #333399; color: #ffffff; text-align: center; }
        .bg-amber { background-color: #ffcc00; text-align: center; }
        .bg-orange { background-color: #ff9900; text-align: center; }
        .num { text-align: right; }
        .center { text-align: center; }
        .notes { margin-top: 12px; font-size: 7.8px; line-height: 1.5; }
        .notes td { border: none; padding: 1px 3px; }
        .closing { margin-top: 16px; font-size: 9.5px; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="title">ESTIMASI HARGA PR NO. {{ $prNumber }}</div>
        <div class="subtitle">PERHITUNGAN ESTIMASI HARGA BERDASARKAN PRESENT VALUE</div>

        <table>
            <tr>
                <td colspan="2" class="bg-green">CIF :</td>
                <td class="bg-yellow">{{ $first && $first->cif_percent !== null ? number_format((float) $first->cif_percent, 2, '.', ',').'%' : '-' }}</td>
                <td colspan="2" class="center"><strong>{{ $first?->material_name ?? '-' }}</strong></td>
                <td class="center"><strong>{{ $first?->purchasing_group ?? '' }}</strong></td>
                <td colspan="7" style="border:none;"></td>
            </tr>
            <tr class="bg-grey">
                <th>NO.</th>
                <th>MAT. CODE</th>
                <th>QTY ORDER</th>
                <th>LAST PO</th>
                <th>LAST PO PRICE</th>
                <th>TGL PO</th>
                <th>TGL EST.</th>
                <th>ETA</th>
                <th>N</th>
                <th>PV</th>
                <th>PV x LAST PO</th>
                <th>PEMBULATAN HARGA</th>
                <th>TOTAL HARGA</th>
            </tr>
            @foreach ($items as $idx => $r)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="bg-blue">{{ $r->material_code }}</td>
                    <td class="bg-blue num">{{ number_format((float) $r->quantity, 0, '.', ',') }}</td>
                    <td class="center">{{ $r->last_po_no ?: '-' }}</td>
                    <td class="num">Rp {{ $r->last_po_price_idr !== null ? number_format((float) $r->last_po_price_idr, 0, '.', ',') : '-' }}</td>
                    <td class="center">{{ $r->last_po_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="bg-amber">{{ $r->estimation_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="bg-orange">{{ $r->eta_date?->format('d/m/Y') ?? '-' }}</td>
                    <td class="center">{{ $r->n_years !== null ? number_format((float) $r->n_years, 6, '.', ',') : '-' }}</td>
                    <td class="center">{{ $r->pv_factor !== null ? number_format((float) $r->pv_factor, 7, '.', ',') : '-' }}</td>
                    <td class="num">{{ $r->calculated_unit_price_idr !== null ? number_format((float) $r->calculated_unit_price_idr, 2, '.', ',') : '-' }}</td>
                    <td class="bg-blue num">Rp {{ number_format((float) $r->final_unit_price_idr, 0, '.', ',') }}</td>
                    <td class="num">Rp {{ number_format((float) $r->total_oe_idr, 2, '.', ',') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="12" style="border:none; text-align:right; font-weight:bold; padding-top:8px;">TOTAL ESTIMASI HARGA PR :</td>
                <td style="border:none; text-align:right; font-weight:bold; padding-top:8px;">Rp {{ number_format($grandTotal, 2, '.', ',') }}</td>
            </tr>
        </table>

        <table class="notes">
            <tr><td colspan="3">Keterangan :</td></tr>
            <tr><td width="18%">- CIF</td><td width="2%">:</td><td>Compound Interest Factor {{ $first && $first->cif_percent !== null ? number_format((float) $first->cif_percent, 2, ',', '.') : '-' }} % berdasarkan Tingkat Indeks Harga Konsumen Bank Indonesia (www.bi.go.id)</td></tr>
            <tr><td>- LAST PO</td><td>:</td><td>Referensi Sumber Harga/PO terakhir/Harga Pembanding</td></tr>
            <tr><td>- LAST PRICE</td><td>:</td><td>Harga Satuan Berdasarkan Referensi Last PO</td></tr>
            <tr><td>- TGL PO</td><td>:</td><td>Tanggal PO terbit pada pembelian sebelumnya</td></tr>
            <tr><td>- TGL EST</td><td>:</td><td>Tanggal Estimasi PR ini dibuat</td></tr>
            <tr><td>- KONDISI PENYERAHAN</td><td>:</td><td>DDP Bontang</td></tr>
        </table>

        <div class="closing">
            Demikian Owner Estimate ini dibuat dan disetujui sebagai dasar proses lebih lanjut.
        </div>
    </div>
</body>
</html>
