<!DOCTYPE html>
<html>
<head>
    <meta content="text/html; charset=UTF-8" http-equiv="content-type">
    <style type="text/css">
        @page {
            size: 210mm 330mm portrait;
            margin: 10mm 10mm;
        }

        body, * {
            font-family: 'Tahoma', sans-serif !important;
        }

        body {
            font-size: 7pt;
            color: #1e293b;
            margin: 0;
            padding: 0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        .font-bold { font-weight: 700; }
        .uppercase { text-transform: uppercase; }

        /* PKT Branding */
        .pkt-blue { color: #0054A6; }
        .pkt-orange { color: #F26522; }
        .bg-pkt-blue { background-color: #0054A6; }
        .bg-pkt-orange { background-color: #F26522; }

        .document-title {
            font-size: 16pt;
            font-weight: bold;
            color: #1e293b;
            line-height: 1.2;
        }

        .document-subtitle {
            font-size: 7pt;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .info-label {
            font-size: 5.5pt;
            color: #64748b;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 3px;
        }

        .info-value {
            font-size: 8.5pt;
            font-weight: 700;
            color: #1e293b;
        }

        .header-divider {
            border-bottom: 2px solid #e2e8f0;
            margin-bottom: 12px;
            padding-bottom: 12px;
        }

        /* Destination Box */
        .destination-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #F26522; /* PKT Orange Accent */
            padding: 6px 10px;
        }

        /* Data Table */
        .data-table {
            margin-top: 15px;
        }

        .data-table th {
            background-color: #0054A6; /* PKT Blue */
            color: #ffffff;
            font-weight: 700;
            font-size: 6pt;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 6pt 4pt;
            border: 1px solid #004080;
            vertical-align: middle;
        }

        .data-table td {
            padding: 5pt 4pt;
            border: 1px solid #cbd5e1;
            color: #334155;
            vertical-align: middle;
            font-size: 6.5pt;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f1f5f9; /* Slate 100 for zebra */
        }
    </style>
    <title>Transmittal {{ $transmittal->transmittal_no }}</title>
</head>
<body>
    <!-- Top Branding Line -->
    <table style="width: 100%; height: 6px; margin-bottom: 15px;" cellpadding="0" cellspacing="0">
        <tr>
            <td style="background-color: #0054A6; width: 75%; height: 6px;"></td>
            <td style="background-color: #F26522; width: 25%; height: 6px;"></td>
        </tr>
    </table>

    <div class="header-divider">
        @php
            $transmittalQrBase64 = null;
            try {
                if (class_exists(\SimpleSoftwareIO\QrCode\Facades\QrCode::class) && filled($transmittal->transmittal_no)) {
                    $transmittalQrBase64 = 'data:image/svg+xml;base64,'.base64_encode(
                        \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')->size(64)->margin(0)->generate((string) $transmittal->transmittal_no)
                    );
                }
            } catch (\Throwable) {
                $transmittalQrBase64 = null;
            }
        @endphp
        <table>
            <tr>
                <td style="width: 58%; vertical-align: bottom;">
                    <div class="document-title">TRANSMITTAL PENGIRIMAN GUDANG</div>
                    <div class="document-subtitle">Dokumen Pengiriman Barang Receiving Ke Gudang Penyimpanan</div>
                    <div style="margin-top: 4px; font-size: 8pt; font-weight: 700; color: #0054A6;">NO. TRANSMITTAL: {{ $transmittal->transmittal_no }}</div>
                </td>
                <td style="width: 27%; vertical-align: bottom; text-align: right; padding-right: 8px;">
                    <div class="info-label">TANGGAL CETAK</div>
                    <div class="info-value">{{ now()->translatedFormat('d F Y, H:i') }}</div>
                </td>
                <td style="width: 15%; vertical-align: bottom; text-align: right;">
                    @if ($transmittalQrBase64)
                        <img src="{{ $transmittalQrBase64 }}" alt="QR {{ $transmittal->transmittal_no }}" style="width: 56px; height: 56px;" />
                        <div style="font-size: 5pt; color: #64748b; margin-top: 2px;">SCAN TERIMA GUDANG</div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <table style="margin-bottom: 15px;">
        <tr>
            <td style="width: 30%; vertical-align: top;">
                <div class="info-label">DIKIRIM OLEH</div>
                <div class="info-value">{{ $transmittal->destination->pic->name ?? '-' }}</div>
            </td>
            <td style="width: 30%; vertical-align: top;">
                <div class="info-label">DITERIMA OLEH</div>
                <div class="info-value">-</div>
            </td>
            <td style="width: 40%; vertical-align: top;">
                <div class="destination-box text-right">
                    <div class="info-label">TUJUAN RECEIVING</div>
                    @php
                        $dest = strtoupper($transmittal->destination->name ?? '-');
                        if ($dest === 'ISTEK') $dest = 'INSPEKSI TEKNIK 2';
                    @endphp
                    <div class="info-value pkt-orange">{{ $dest }}</div>
                </div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th class="text-center" style="width: 3%; white-space: nowrap;">NO.</th>
                <th class="text-center" style="width: 8%;">TGL KIRIM</th>
                <th class="text-center" style="width: 9%;">NO. PO</th>
                <th class="text-center" style="width: 5%;">ITEM</th>
                <th class="text-center" style="width: 9%;">MATERIAL</th>
                <th class="text-left" style="width: 25%;">DESCRIPTION</th>
                <th class="text-center" style="width: 6%;">QTY RCV</th>
                <th class="text-center" style="width: 5%;">UOI</th>
                <th class="text-center" style="width: 15%;">GUDANG TUJUAN</th>
                <th class="text-center" style="width: 15%;">PENYIMPANAN 3P01</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($transmittal->items as $index => $item)
                @php
                    $detail = $item->detail;
                    $batchItem = $item->batchItem;
                    $poNo = filled($batchItem?->po_number)
                        ? $batchItem->po_number
                        : (optional($detail?->purchaseOrderIssued)->purchase_order_no ?? '-');
                    $storeArea = optional($detail?->locationReceiving)->name ?? '-';
                    if ($storeArea == '-' || empty($storeArea)) {
                        $storeArea = 'FLOOR-E';
                    }
                    $itemNo = filled($batchItem?->item_no) ? $batchItem->item_no : ($detail->item_no ?? '-');
                    $matCode = filled($batchItem?->material_code) ? $batchItem->material_code : ($detail->material_code ?? '-');
                    $desc = filled($batchItem?->description) ? $batchItem->description : ($detail->description ?? '-');
                    $qty = $batchItem?->quantity !== null ? $batchItem->quantity : ($detail?->quantity ?? null);
                    $uoi = filled($batchItem?->uom) ? $batchItem->uom : ($detail->uoi ?? ($batchItem->uoi ?? '-'));
                @endphp
                <tr>
                    <td class="text-center font-bold" style="color: #475569;">{{ $index + 1 }}</td>
                    <td class="text-center">{{ $transmittal->tanggal->format('d/m/Y') }}</td>
                    <td class="text-center font-bold">{{ $poNo }}</td>
                    <td class="text-center">{{ $itemNo }}</td>
                    <td class="text-center">{{ $matCode }}</td>
                    <td class="text-left">{{ preg_replace('/\s+/', ' ', trim($desc)) }}</td>
                    <td class="text-center font-bold">{{ $qty !== null ? rtrim(rtrim(number_format((float) $qty, 3, ',', '.'), '0'), ',') : '-' }}</td>
                    <td class="text-center">{{ $uoi }}</td>
                    @php
                        $destCol = strtoupper($transmittal->destination->name ?? '-');
                        if ($destCol === 'ISTEK') $destCol = 'INSPEKSI TEKNIK 2';
                    @endphp
                    <td class="text-center" style="color: #475569;">{{ $destCol }}</td>
                    <td class="text-center" style="color: #475569;">{{ strtoupper($storeArea) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>
