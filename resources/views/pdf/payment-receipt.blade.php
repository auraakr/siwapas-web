<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docs['receipt_title'] }} {{ $number }}</title>
    <style>
        @page { margin: 34px 38px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        .frame { border: 1px solid #333; padding: 14px 18px; }
        .title { text-align: center; font-weight: bold; font-size: 14px; }
        .rows td { padding: 5px 0; vertical-align: top; }
        .rows td.label { width: 28%; }
        .rows td.colon { width: 3%; }
        .amount { display: inline-block; border: 1px solid #333; padding: 7px 26px 7px 10px; font-weight: bold; font-size: 14px; }
        .sign td { text-align: center; width: 50%; vertical-align: top; }
        .line { margin-top: 48px; text-align: left; padding: 0 26px; line-height: 1.9; }
        .dots { color: #555; }
        .foot { margin-top: 14px; border-top: 1px dashed #555; padding-top: 6px; font-size: 9px; }
        .meta { margin-top: 8px; font-size: 8px; color: #555; text-align: right; }
    </style>
</head>
<body>
    <div class="frame">
        <table>
            <tr>
                <td style="width: 25%;"></td>
                <td class="title">{{ $docs['receipt_title'] }}<br>
                    <span style="font-size: 9px; font-weight: normal;">No. {{ $number }}</span></td>
                <td style="width: 25%; text-align: right;"><img src="{{ $logo }}" style="height: 38px;" alt=""></td>
            </tr>
        </table>

        <table class="rows" style="margin-top: 14px;">
            <tr><td class="label">Tanggal</td><td class="colon">:</td><td>{{ $date }}</td></tr>
            <tr><td class="label">Terima dari</td><td class="colon">:</td><td>{{ $order->customer_name }}@if ($order->customer_group) ({{ $order->customer_group }})@endif</td></tr>
            <tr><td class="label">Uang sejumlah</td><td class="colon">:</td><td><em>{{ $inWords }}</em></td></tr>
            <tr>
                <td class="label">Untuk pembayaran</td><td class="colon">:</td>
                <td>{{ $docs['receipt_purpose'] }}: <strong>{{ mb_strtoupper((string) $facility) }}</strong><br>
                    {{ $kind }}<br>
                    Total sewa {{ $total }}@if ($showBalance) · sisa pelunasan {{ $remaining }}@endif
                </td>
            </tr>
            <tr><td class="label">Cara bayar</td><td class="colon">:</td><td><strong>{{ $method }}</strong></td></tr>
        </table>

        <div style="margin-top: 12px;"><span class="amount">{{ $amount }}</span></div>

        <table class="sign" style="margin-top: 14px;">
            <tr>
                <td>{{ $docs['receiver_title'] }},
                    <div class="line">Nama&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $docs['officer_name'] ?? '' }}<span class="dots">{{ $docs['officer_name'] ? '' : '..................' }}</span><br>
                        Jabatan : {{ $docs['officer_position'] ?? '' }}<span class="dots">{{ $docs['officer_position'] ? '' : '..................' }}</span></div>
                </td>
                <td>{{ $docs['payer_title'] }},
                    <div class="line">Nama&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <span class="dots">..................</span><br>
                        Jabatan : <span class="dots">..................</span></div>
                </td>
            </tr>
        </table>

        @if ($contact)
            <div class="foot">Informasi / Saran / Keluhan: <strong>WA : {{ $contact }}</strong></div>
        @endif
    </div>
    <div class="meta">Kode pesanan {{ $order->code }} · dicetak {{ $printedAt }} WIB</div>
</body>
</html>
