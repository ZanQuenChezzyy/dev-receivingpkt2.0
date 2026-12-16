<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Label Barcode Stok Gudang Sparepart</title>
    <style>
        @page {
            size: 3in 2in landscape;
            margin: 0;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            padding: 3.5pt 5pt 3.5pt 8pt;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 6.8pt;
            color: #000000;
            line-height: 1.08;
        }
        .label-page {
            width: 100%;
            page-break-inside: avoid;
        }
        .label-page ~ .label-page {
            page-break-before: always;
        }
        .card {
            width: 100%;
            border: 1.2pt solid #000000;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .card td {
            vertical-align: middle;
        }

        /* 1. Header Bar Hitam Khas Pergudangan Sparepart */
        .hdr-row td {
            background-color: #000000;
            color: #ffffff;
            padding: 2pt 4pt;
            border-bottom: 1pt solid #000000;
        }
        .sloc-pill {
            display: inline-block;
            background-color: #ffffff;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
            font-size: 8.2pt;
            padding: 0.8pt 3.5pt;
            letter-spacing: 0.4pt;
        }
        .wh-title {
            font-size: 6.6pt;
            font-weight: bold;
            letter-spacing: 0.25pt;
            padding-left: 3pt;
        }
        .logo-box {
            display: inline-block;
            background-color: #ffffff;
            padding: 0.8pt 2.5pt;
        }
        .logo-img {
            height: 8.5pt;
            display: block;
        }

        /* 2. Identitas Utama: Kode Material SAP Besar + Kotak BIN/RAK */
        .id-row td {
            border-bottom: 1pt solid #000000;
            padding: 2pt 4pt 1.5pt 4pt;
            vertical-align: middle;
        }
        .micro-lbl {
            font-size: 4.8pt;
            font-weight: bold;
            letter-spacing: 0.4pt;
            text-transform: uppercase;
            color: #222222;
            line-height: 1;
        }
        .mat-code {
            font-family: "Courier New", Courier, monospace;
            font-size: 15pt;
            font-weight: bold;
            letter-spacing: 0.7pt;
            line-height: 1.02;
            margin-top: 1pt;
        }
        .bin-cell {
            border-left: 1.2pt solid #000000;
            background-color: #efefef;
            text-align: center;
            padding: 2pt 3pt !important;
        }
        .bin-code {
            font-family: "Courier New", Courier, monospace;
            font-size: 10.5pt;
            font-weight: bold;
            line-height: 1.05;
            margin-top: 1pt;
            word-break: break-all;
        }

        /* 3. Deskripsi Material (Padat & Rapi) */
        .desc-row td {
            border-bottom: 0.8pt solid #000000;
            padding: 2pt 4pt;
            height: 17pt;
            vertical-align: top;
        }
        .desc-text {
            font-size: 6.8pt;
            font-weight: bold;
            line-height: 1.12;
            margin-top: 0.8pt;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        /* 4. Grid Spesifikasi SAP 4 Kolom */
        .spec-row td {
            border-bottom: 0.9pt dashed #000000;
            border-right: 0.7pt solid #000000;
            padding: 1.5pt 3pt;
            text-align: center;
            vertical-align: middle;
            background-color: #fafafa;
        }
        .spec-row td:last-child {
            border-right: none;
        }
        .spec-val {
            font-family: "Courier New", Courier, monospace;
            font-size: 7pt;
            font-weight: bold;
            margin-top: 0.8pt;
            white-space: nowrap;
        }

        /* 5. Zona Scan Penuh: Barcode 1D Lebar + QR Code */
        .scan-row td {
            padding: 2.5pt 4pt 2pt 4pt;
            vertical-align: middle;
        }
        .barcode-wrap {
            text-align: center;
        }
        .barcode-img {
            width: 100%;
            height: 27pt;
            display: block;
            margin: 0 auto;
        }
        .barcode-caption {
            font-family: "Courier New", Courier, monospace;
            font-size: 6.2pt;
            font-weight: bold;
            letter-spacing: 1.2pt;
            margin-top: 1pt;
        }
        .qr-cell {
            border-left: 0.8pt dotted #000000;
            text-align: center;
            padding: 2pt 2pt !important;
        }
        .qr-img {
            width: 30pt;
            height: 30pt;
            display: block;
            margin: 0 auto;
        }
        .qr-lbl {
            font-size: 4.5pt;
            font-weight: bold;
            letter-spacing: 0.35pt;
            margin-top: 0.8pt;
        }

        /* 6. Footer Bar Hitam Penutup */
        .meta-row td {
            border-top: 1pt solid #000000;
            background-color: #000000;
            color: #ffffff;
            padding: 1.8pt 4pt;
            font-size: 5.6pt;
            font-weight: bold;
            letter-spacing: 0.2pt;
        }
    </style>
</head>
<body>
    @foreach ($labels as $item)
        <div class="label-page">
            <table class="card">
                <!-- DOMPDF Layout Lock: 4 kolom (20% + 26% + 28% + 26% = 100%) -->
                <tr style="height: 0;">
                    <td style="width: 20%; height: 0; padding: 0; border: none;"></td>
                    <td style="width: 26%; height: 0; padding: 0; border: none;"></td>
                    <td style="width: 28%; height: 0; padding: 0; border: none;"></td>
                    <td style="width: 26%; height: 0; padding: 0; border: none;"></td>
                </tr>

                <!-- 1. Header Hitam: SLoc + Nama Gudang + Logo PKT -->
                <tr class="hdr-row">
                    <td colspan="3" style="white-space: nowrap; overflow: hidden;">
                        <span class="sloc-pill">{{ $item['sloc'] }}</span>
                        <span class="wh-title">{{ mb_substr($item['warehouse_name'], 0, 26) }}</span>
                    </td>
                    <td style="text-align: right;">
                        @if ($logo !== '')
                            <span class="logo-box">
                                <img src="{{ $logo }}" alt="PKT" class="logo-img">
                            </span>
                        @else
                            <span style="font-size: 6.5pt; font-weight: bold;">PKT</span>
                        @endif
                    </td>
                </tr>

                <!-- 2. Kode Material SAP Besar + Kotak BIN / Lokasi Rak -->
                <tr class="id-row">
                    <td colspan="2">
                        <div class="micro-lbl">KODE MATERIAL SAP</div>
                        <div class="mat-code">{{ $item['material_code'] }}</div>
                    </td>
                    <td colspan="2" class="bin-cell">
                        <div class="micro-lbl">BIN / LOKASI RAK</div>
                        <div class="bin-code">{{ $item['bin_lokasi'] }}</div>
                    </td>
                </tr>

                <!-- 3. Deskripsi Material -->
                <tr class="desc-row">
                    <td colspan="4">
                        <div class="micro-lbl">DESKRIPSI MATERIAL</div>
                        <div class="desc-text">{{ $item['description'] }}</div>
                    </td>
                </tr>

                <!-- 4. Grid Spesifikasi SAP R15 (4 Kolom Rapi) -->
                <tr class="spec-row">
                    <td>
                        <div class="micro-lbl">UOM</div>
                        <div class="spec-val">{{ $item['uom'] }}</div>
                    </td>
                    <td>
                        <div class="micro-lbl">MRP / ABC</div>
                        <div class="spec-val">{{ $item['mrp_abc'] }}</div>
                    </td>
                    <td>
                        <div class="micro-lbl">MIN / MAX</div>
                        <div class="spec-val">{{ $item['min_max'] }}</div>
                    </td>
                    <td>
                        @if ($showBoh)
                            <div class="micro-lbl">SALDO BOH</div>
                            <div class="spec-val">{{ $item['qty_boh'] }}</div>
                        @else
                            <div class="micro-lbl">MAT. GROUP</div>
                            <div class="spec-val">{{ $item['material_group'] }}</div>
                        @endif
                    </td>
                </tr>

                <!-- 5. Zona Scan Penuh: Barcode 1D Code 128 + QR Code -->
                <tr class="scan-row">
                    <td colspan="3" class="barcode-wrap">
                        <img src="{{ $item['barcode'] }}" alt="{{ $item['material_code'] }}" class="barcode-img">
                        <div class="barcode-caption">* {{ $item['material_code'] }} *</div>
                    </td>
                    <td class="qr-cell">
                        <img src="{{ $item['qr'] }}" alt="QR {{ $item['material_code'] }}" class="qr-img">
                        <div class="qr-lbl">SCAN SAP</div>
                    </td>
                </tr>

                <!-- 6. Footer Hitam Penutup -->
                <tr class="meta-row">
                    <td colspan="3">
                        PERGUDANGAN SPAREPART &middot; {{ $item['material_type'] }}
                        @if ($item['purchasing_group'] !== '-')
                            &middot; {{ $item['purchasing_group'] }}
                        @endif
                        @if ($item['valuation_type'])
                            &middot; {{ $item['valuation_type'] }}
                        @endif
                    </td>
                    <td style="text-align: right;">
                        {{ $printedAt }}
                    </td>
                </tr>
            </table>
        </div>
    @endforeach
</body>
</html>
