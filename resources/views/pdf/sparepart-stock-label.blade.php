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
            padding: 10px 6px 4px 22px;
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8px;
            color: #000000;
            line-height: 1.15;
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
            border: 1.4px solid #000000;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .card td {
            vertical-align: middle;
        }

        /* Header Bar Hitam Khas Pergudangan Sparepart */
        .hdr-row td {
            background-color: #000000;
            color: #ffffff;
            padding: 3px 5px;
            border-bottom: 1.2px solid #000000;
        }
        .sloc-pill {
            display: inline-block;
            background-color: #ffffff;
            color: #000000;
            font-family: "Courier New", Courier, monospace;
            font-weight: bold;
            font-size: 9px;
            padding: 1px 4px;
            letter-spacing: 0.4px;
        }
        .wh-title {
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 0.3px;
            padding-left: 4px;
        }
        .logo-box {
            display: inline-block;
            background-color: #ffffff;
            padding: 1px 3px;
        }
        .logo-img {
            height: 10px;
            display: block;
        }

        /* Baris Identitas: Kode Material SAP Besar + Kotak BIN/Rak */
        .id-row td {
            border-bottom: 1px solid #000000;
            padding: 3px 5px;
            vertical-align: top;
        }
        .micro-lbl {
            font-size: 6px;
            font-weight: bold;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            color: #222222;
        }
        .mat-code {
            font-family: "Courier New", Courier, monospace;
            font-size: 16px;
            font-weight: bold;
            letter-spacing: 0.8px;
            line-height: 1.05;
            margin-top: 1px;
        }
        .bin-cell {
            border-left: 1.2px solid #000000;
            text-align: center;
            background-color: #f2f2f2;
        }
        .bin-code {
            font-family: "Courier New", Courier, monospace;
            font-size: 11px;
            font-weight: bold;
            line-height: 1.1;
            margin-top: 2px;
            word-break: break-all;
        }

        /* Baris Deskripsi Material */
        .desc-row td {
            border-bottom: 1px dashed #000000;
            padding: 3px 5px;
            height: 22px;
            vertical-align: top;
        }
        .desc-text {
            font-size: 7.5px;
            font-weight: bold;
            line-height: 1.15;
            word-break: break-word;
            overflow-wrap: break-word;
        }

        /* Zona Scan: Barcode 1D Code 128 + QR Code Samping */
        .scan-row td {
            padding: 4px 5px 3px 5px;
            vertical-align: middle;
        }
        .barcode-wrap {
            text-align: center;
        }
        .barcode-img {
            width: 100%;
            max-width: 182px;
            height: 34px;
            display: block;
            margin: 0 auto;
        }
        .barcode-caption {
            font-family: "Courier New", Courier, monospace;
            font-size: 7.5px;
            font-weight: bold;
            letter-spacing: 1.4px;
            margin-top: 1px;
        }
        .qr-cell {
            border-left: 1px dotted #000000;
            text-align: center;
            padding: 3px 2px !important;
        }
        .qr-img {
            width: 36px;
            height: 36px;
            display: block;
            margin: 0 auto;
        }

        /* Strip Metadata Bawah */
        .meta-row td {
            border-top: 1px solid #000000;
            background-color: #000000;
            color: #ffffff;
            padding: 2px 5px;
            font-size: 6.5px;
            font-weight: bold;
        }
    </style>
</head>
<body>
    @foreach ($labels as $item)
        <div class="label-page">
            <table class="card">
                <!-- DOMPDF Layout Lock (Total 100%) -->
                <tr style="height: 0;">
                    <td style="width: 63%; height: 0; padding: 0; border: none;"></td>
                    <td style="width: 15%; height: 0; padding: 0; border: none;"></td>
                    <td style="width: 22%; height: 0; padding: 0; border: none;"></td>
                </tr>

                <!-- 1. Header Hitam: SLoc + Nama Gudang + Logo PKT -->
                <tr class="hdr-row">
                    <td colspan="2" style="white-space: nowrap; overflow: hidden;">
                        <span class="sloc-pill">{{ $item['sloc'] }}</span>
                        <span class="wh-title">{{ mb_substr($item['warehouse_name'], 0, 24) }}</span>
                    </td>
                    <td style="text-align: right;">
                        @if ($logo !== '')
                            <span class="logo-box">
                                <img src="{{ $logo }}" alt="PKT" class="logo-img">
                            </span>
                        @else
                            <span style="font-size: 7px; font-weight: bold;">PKT</span>
                        @endif
                    </td>
                </tr>

                <!-- 2. Kode Material SAP Besar + Kotak BIN / Lokasi Rak -->
                <tr class="id-row">
                    <td>
                        <div class="micro-lbl">KODE MATERIAL SAP</div>
                        <div class="mat-code">{{ $item['material_code'] }}</div>
                    </td>
                    <td colspan="2" class="bin-cell">
                        <div class="micro-lbl">BIN / RAK</div>
                        <div class="bin-code">{{ $item['bin_lokasi'] }}</div>
                    </td>
                </tr>

                <!-- 3. Deskripsi Material -->
                <tr class="desc-row">
                    <td colspan="3">
                        <div class="desc-text">{{ $item['description'] }}</div>
                    </td>
                </tr>

                <!-- 4. Barcode 1D Code 128 + QR Code Material -->
                <tr class="scan-row">
                    <td colspan="2" class="barcode-wrap">
                        <img src="{{ $item['barcode'] }}" alt="{{ $item['material_code'] }}" class="barcode-img">
                        <div class="barcode-caption">{{ $item['material_code'] }} &middot; {{ $item['uom'] }}</div>
                    </td>
                    <td class="qr-cell">
                        <img src="{{ $item['qr'] }}" alt="QR {{ $item['material_code'] }}" class="qr-img">
                    </td>
                </tr>

                <!-- 5. Footer Metadata Gudang -->
                <tr class="meta-row">
                    <td colspan="2">
                        {{ $item['mrp_abc'] }}
                        @if ($item['material_group'] !== '-')
                            &nbsp;|&nbsp;GRP {{ $item['material_group'] }}
                        @endif
                        @if ($item['valuation_type'])
                            &nbsp;|&nbsp;{{ $item['valuation_type'] }}
                        @endif
                        @if ($showBoh)
                            &nbsp;|&nbsp;BOH: {{ $item['qty_boh'] }} {{ $item['uom'] }}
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
