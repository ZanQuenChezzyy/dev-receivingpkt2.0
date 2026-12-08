<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>OE Methanol {{ $prNumber }}</title>
    <style>
        @page { margin: 24px 26px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 8px; color: #000000; }
        .frame { border: 1.5px double #000000; padding: 14px 16px; }
        .title { text-align: center; font-size: 10.5px; font-weight: bold; text-decoration: underline; }
        .subtitle { text-align: center; font-size: 8.5px; font-weight: bold; font-style: italic; margin-top: 2px; margin-bottom: 10px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 0.7px solid #000000; padding: 3px 4px; }
        .bg-grey { background-color: #c0c0c0; font-weight: bold; text-align: center; }
        .bg-yellow { background-color: #ffff00; font-weight: bold; text-align: center; }
        .bg-blue { background-color: #333399; color: #ffffff; text-align: center; }
        .num { text-align: right; }
        .center { text-align: center; }
        .notes { margin-top: 10px; font-size: 7.5px; line-height: 1.45; }
        .notes td { border: none; padding: 1px 3px; }
        .closing { margin-top: 14px; font-size: 9px; }
    </style>
</head>
<body>
    <div class="frame">
        <div class="title">ESTIMASI HARGA PR NO {{ $prNumber }}</div>
        <div class="subtitle">PERHITUNGAN ESTIMASI HARGA BERDASARKAN PRESENT VALUE</div>

        <table>
            <tr>
                <td colspan="2" class="bg-grey">CIF :</td>
                <td class="bg-yellow">-</td>
                <td colspan="9" style="border:none;"><strong>METHANOL</strong></td>
            </tr>
            <tr class="bg-grey">
                <th>NO.</th>
                <th>MAT. CODE</th>
                <th>QTY ORDER (KG)</th>
                <th>METHANEX METHANOL PRICE (MT)</th>
                <th>MARGIN</th>
                <th>HEDGING</th>
                <th>TOTAL PRICE</th>
                <th>KURS USD-IDR</th>
                <th>OE PER UNIT (MT) (IDR)</th>
                <th>OE PER UNIT (KG)</th>
                <th>PEMBULATAN HARGA</th>
                <th>TOTAL HARGA</th>
            </tr>
            @foreach ($items as $idx => $r)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td class="bg-blue">{{ $r->material_code }}</td>
                    <td class="bg-blue num">{{ number_format((float) $r->quantity, 0, ',', '.') }}</td>
                    <td class="num">USD {{ number_format((float) $r->methanex_price_usd, 2, ',', '.') }}</td>
                    <td class="num">$ {{ number_format((float) $r->margin_usd, 2, ',', '.') }}</td>
                    <td class="num">$ {{ number_format((float) $r->hedging_usd, 2, ',', '.') }}</td>
                    <td class="num">$ {{ number_format((float) $r->total_usd, 2, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $r->usd_idr_rate, 2, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $r->oe_per_mt_idr, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $r->oe_per_kg_idr, 0, ',', '.') }}</td>
                    <td class="bg-blue num">Rp {{ number_format((float) $r->final_unit_price_idr, 0, ',', '.') }}</td>
                    <td class="num">Rp {{ number_format((float) $r->total_oe_idr, 2, ',', '.') }}</td>
                </tr>
            @endforeach
            <tr>
                <td colspan="11" style="border:none; text-align:right; font-weight:bold; padding-top:8px;">TOTAL ESTIMASI HARGA PR :</td>
                <td style="border:none; text-align:right; font-weight:bold; padding-top:8px;">Rp {{ number_format($grandTotal, 2, ',', '.') }}</td>
            </tr>
        </table>

        <table class="notes">
            <tr><td colspan="3">Keterangan :</td></tr>
            <tr><td width="20%">- METHANEX PRICE</td><td width="2%">:</td><td>METHANEX METHANOL PRICE periode {{ $first?->methanex_period ?? '-' }}</td></tr>
            <tr><td>- MARGIN</td><td>:</td><td>Keuntungan vendor 1-15% dari Total harga methanol (USD {{ $first ? number_format((float) $first->methanex_price_usd, 0, ',', '.') : '-' }})</td></tr>
            <tr><td>- HEDGING</td><td>:</td><td>Hedging sebesar 1-4% dari harga methanol</td></tr>
            <tr><td>- KURS USD-IDR</td><td>:</td><td>Kurs Bank Indonesia tanggal {{ $first?->estimation_date?->translatedFormat('d F Y') ?? '-' }}</td></tr>
            <tr><td>- KONDISI PENYERAHAN</td><td>:</td><td>FOB/Ex Tank Bontang</td></tr>
        </table>

        <div class="closing">
            Demikian Owner Estimate ini dibuat dan disetujui sebagai dasar proses lebih lanjut.
        </div>
    </div>
</body>
</html>
