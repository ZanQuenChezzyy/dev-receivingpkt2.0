<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lembar Klarifikasi Pengadaan - {{ $clarification->reference_no ?? ('KL-'.$clarification->id) }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.45; }
        .header { border-bottom: 2px solid #0054A6; padding-bottom: 10px; margin-bottom: 14px; }
        .company { font-size: 13px; font-weight: bold; color: #0054A6; }
        .title { font-size: 15px; font-weight: bold; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; vertical-align: top; }
        th { background-color: #f1f5f9; width: 28%; }
        .sign-grid { width: 100%; margin-top: 22px; border-collapse: collapse; }
        .sign-grid td { border: 1px solid #cbd5e1; padding: 10px; width: 50%; }
        .stamp { font-weight: bold; color: #0054A6; margin-top: 8px; }
    </style>
</head>
<body>
    <div class="header">
        <div class="company">PT PUPUK KALIMANTAN TIMUR &mdash; DEPARTEMEN PP&amp;P</div>
        <div class="title">LEMBAR KLARIFIKASI TEKNIS &amp; BIAYA PENGADAAN</div>
    </div>

    <table>
        <tr>
            <th>Nomor Referensi Klarifikasi</th>
            <td>{{ $clarification->reference_no ?: ('KL-'.$clarification->id) }}</td>
        </tr>
        <tr>
            <th>Nomor PR / MR-SR</th>
            <td>PR: {{ $clarification->pr_number ?: '-' }} &nbsp;|&nbsp; MR/SR: {{ $clarification->mr_sr_number ?: '-' }}</td>
        </tr>
        <tr>
            <th>Unit Kerja Tujuan</th>
            <td>{{ $clarification->requestingUnit?->name ?? '-' }}</td>
        </tr>
        <tr>
            <th>Pokok Klarifikasi</th>
            <td><strong>{{ $clarification->subject }}</strong><br>{{ $clarification->question_notes ?: '-' }}</td>
        </tr>
        <tr>
            <th>Jawaban User Departemen</th>
            <td>{{ $clarification->user_response ?: 'Belum dijawab / dalam proses.' }}</td>
        </tr>
        <tr>
            <th>Kesimpulan Reviewer PP&amp;P</th>
            <td>{{ $clarification->reviewer_conclusion ?: '-' }}</td>
        </tr>
        <tr>
            <th>Tindak Lanjut PR SAP (Drafter)</th>
            <td>{{ $clarification->drafter_sap_notes ?: '-' }}</td>
        </tr>
    </table>

    <table class="sign-grid">
        <tr>
            <td>
                <strong>Tanda Tangan Pengantar AVP Perencanaan</strong>
                @if ($clarification->avp_signed_at)
                    <div class="stamp">DITANDATANGANI DIGITAL</div>
                    <div>Oleh: {{ $clarification->avpSigner?->name ?? 'AVP Perencanaan' }}</div>
                    <div>Waktu: {{ $clarification->avp_signed_at->format('d/m/Y H:i') }} WITA</div>
                @else
                    <div>Menunggu tanda tangan AVP.</div>
                @endif
            </td>
            <td>
                <strong>Paraf Persetujuan Akhir AVP Perencanaan</strong>
                @if ($clarification->avp_initialed_at)
                    <div class="stamp">DIPARAF DIGITAL (VALID)</div>
                    <div>Oleh: {{ $clarification->avpInitialer?->name ?? 'AVP Perencanaan' }}</div>
                    <div>Waktu: {{ $clarification->avp_initialed_at->format('d/m/Y H:i') }} WITA</div>
                @else
                    <div>Menunggu paraf akhir AVP.</div>
                @endif
            </td>
        </tr>
    </table>
</body>
</html>
