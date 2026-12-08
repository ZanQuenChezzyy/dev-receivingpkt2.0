<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Form TKDN {{ $form->form_number }}</title>
    <style>
        @page { margin: 20px 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 7.5px; color: #000000; }
        .outer { border: 1px solid #000000; }
        .head-table { width: 100%; border-collapse: collapse; border-bottom: 1px solid #000000; }
        .head-table td { padding: 6px 8px; vertical-align: middle; }
        .logo-cell { width: 23%; border-right: 1px solid #000000; text-align: center; }
        .logo-cell img { max-width: 170px; height: auto; }
        .doc-title { text-align: center; font-size: 10px; font-weight: bold; text-decoration: underline; }
        .meta-bar { width: 100%; margin-top: 6px; font-size: 7.5px; }
        .info-table { width: 100%; border-collapse: collapse; margin: 8px 0; }
        .info-table td { padding: 2px 8px; }
        .grid-table { width: 100%; border-collapse: collapse; }
        .grid-table th, .grid-table td { border: 0.6px solid #000000; padding: 3px 4px; text-align: center; }
        .grid-table th { background-color: #f1f5f9; font-weight: bold; }
        .num { text-align: right !important; }
        .left { text-align: left !important; }
        .bg-grey { background-color: #aeaeae; }
        .bg-green { background-color: #93c47d; font-weight: bold; }
        .notes-box { padding: 6px 8px 10px; font-size: 7.5px; }
        .notes-text { color: #0000cc; margin-top: 3px; white-space: pre-line; }
    </style>
</head>
<body>
    <div class="outer">
        <table class="head-table">
            <tr>
                <td class="logo-cell">
                    @if ($logoDataUri)
                        <img src="{{ $logoDataUri }}" alt="Logo PKT">
                    @else
                        <strong>PT PUPUK KALIMANTAN TIMUR</strong>
                    @endif
                </td>
                <td>
                    <div class="doc-title">FORMULIR IDENTIFIKASI KEBUTUHAN BARANG</div>
                    <table class="meta-bar">
                        <tr>
                            <td width="55%">No: {{ $form->form_number }}</td>
                            <td width="45%" style="text-align:right;">Tanggal: {{ $form->form_date?->translatedFormat('d F Y') ?? '-' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>
        </table>

        <table class="info-table">
            <tr><td width="22%">Nama Pengadaan</td><td>: {{ $form->procurement_name }}</td></tr>
            <tr><td>Unit Kerja Peminta Barang</td><td>: {{ $form->requesting_unit_name }}</td></tr>
            <tr><td>Estimasi Kebutuhan Barang</td><td>: {{ $form->estimated_need_label ?: '-' }}</td></tr>
            <tr><td>Nomor PR SAP</td><td>: {{ $form->pr_number ?: '-' }}</td></tr>
        </table>

        <table class="grid-table">
            <thead>
                <tr>
                    <th width="3%">No</th>
                    <th width="11%">Jenis Produk</th>
                    <th width="7%">Mat. Code</th>
                    <th width="10%">Manufacture</th>
                    <th width="13%">Spesifikasi</th>
                    <th width="6%">Jumlah</th>
                    <th width="4%">Sat.</th>
                    <th width="10%">Estimasi Nilai (IDR)</th>
                    <th width="8%">Ref Pencatatan</th>
                    <th width="6%">TKDN Barang</th>
                    <th width="4%">BMP</th>
                    <th width="6%">Tgl Cek Database</th>
                    <th width="7%">Kategori</th>
                    <th width="5%">TKDN Min</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $idx => $it)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td class="left">{{ $it['name'] ?? '-' }}</td>
                        <td>{{ $it['code'] ?? '-' }}</td>
                        <td class="left">{{ $it['manuf'] ?? '-' }}</td>
                        <td class="left">{{ $it['spec'] ?? '-' }}</td>
                        <td class="num">{{ number_format((float) ($it['qty'] ?? 0), 0, ',', '.') }}</td>
                        <td>{{ $it['sat'] ?? 'Kg' }}</td>
                        <td class="num">{{ number_format((float) ($it['total'] ?? 0), 0, ',', '.') }}</td>
                        <td>{{ $it['ref'] ?? '-' }}</td>
                        <td>{{ $it['tkdn'] ?? '-' }}</td>
                        <td>{{ $it['bmp'] ?? '-' }}</td>
                        <td>{{ $it['cek'] ?? '-' }}</td>
                        <td>{{ $it['kat'] ?? '-' }}</td>
                        <td>{{ $it['min'] ?? '-' }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td colspan="5" class="bg-grey"></td>
                    <td><strong>Sub Total</strong></td>
                    <td class="bg-grey"></td>
                    <td class="num"><strong>{{ number_format((float) $form->total_value_idr, 0, ',', '.') }}</strong></td>
                    <td colspan="4" class="bg-grey"></td>
                    <td class="bg-green">Wajib TKDN</td>
                    <td><strong>&gt; 1M</strong></td>
                </tr>
            </tbody>
        </table>

        <div class="notes-box">
            <strong>Keterangan :</strong>
            <div class="notes-text">{{ $form->notes ?: 'Identifikasi kebutuhan barang merujuk pada database P3DN Kementerian Perindustrian RI.' }}</div>
        </div>
    </div>
</body>
</html>
