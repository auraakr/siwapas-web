<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $docs['form_title'] }} {{ $order->code }}</title>
    <style>
        @page { margin: 28px 34px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #111; }
        table { border-collapse: collapse; width: 100%; }
        .head td { vertical-align: middle; }
        .title { text-align: center; font-weight: bold; font-size: 13px; line-height: 1.5; }
        .grid td { border: 1px solid #333; padding: 5px 7px; vertical-align: top; }
        .grid td.label { width: 26%; }
        .grid td.colon { width: 2%; text-align: center; }
        .box { display: inline-block; width: 10px; height: 10px; border: 1px solid #111; text-align: center; font-size: 9px; line-height: 10px; margin-right: 5px; vertical-align: middle; }
        .options td { border: 0; padding: 2px 4px; width: 50%; }
        .notes { border: 1px solid #333; border-top: 0; padding: 7px 10px; }
        .notes ul { margin: 4px 0 0 0; padding-left: 14px; }
        .notes li { margin-bottom: 2px; }
        .sign td { text-align: center; vertical-align: top; width: 50%; padding-top: 6px; }
        .line { margin-top: 44px; text-align: left; padding: 0 28px; line-height: 1.9; }
        .meta { margin-top: 10px; font-size: 8px; color: #555; text-align: right; }
        .dots { color: #555; }
    </style>
</head>
<body>
    <table class="head">
        <tr>
            <td style="width: 25%;"></td>
            <td class="title">{{ $docs['form_title'] }}<br>{{ $docs['form_subtitle'] }}</td>
            <td style="width: 25%; text-align: right;"><img src="{{ $logo }}" style="height: 42px;" alt=""></td>
        </tr>
    </table>

    <table class="grid" style="margin-top: 14px;">
        <tr><td class="label">Nama Group / Komunitas</td><td class="colon">:</td><td>{{ $order->customer_group }}</td></tr>
        <tr><td class="label">Nama Penanggung Jawab</td><td class="colon">:</td><td>{{ $order->customer_name }}</td></tr>
        <tr><td class="label">Nomor WA Aktif</td><td class="colon">:</td><td>{{ $order->customer_phone }}</td></tr>
        <tr><td class="label" style="height: 28px;">Alamat</td><td class="colon">:</td><td>{{ $order->customer_address }}</td></tr>
        <tr><td class="label">Jumlah Rombongan</td><td class="colon">:</td><td>{{ $reservation->guests }} orang</td></tr>
        <tr><td class="label">Jenis Acara</td><td class="colon">:</td><td>{{ $reservation->activity }}</td></tr>
        <tr><td class="label">Tanggal Acara</td><td class="colon">:</td><td>{{ $eventDate }}</td></tr>
        <tr>
            <td class="label">Jenis Booking</td>
            <td class="colon">:</td>
            <td>
                <table class="options">
                    @foreach ($facilities->chunk(2) as $pair)
                        <tr>
                            @foreach ($pair as $facility)
                                <td>
                                    <span class="box">{{ $facility['checked'] ? 'X' : '' }}</span>
                                    {{ mb_strtoupper($facility['name']) }}@if ($facility['price'] !== '') ({{ $facility['price'] }})@endif
                                </td>
                            @endforeach
                            @if ($pair->count() === 1)
                                <td></td>
                            @endif
                        </tr>
                    @endforeach
                </table>
            </td>
        </tr>
        <tr>
            <td class="label">Waktu</td>
            <td class="colon">:</td>
            <td>
                <table class="options"><tr>
                    <td>MASUK JAM : {{ $enterTime }}</td>
                    <td>KELUAR JAM : {{ $exitTime }}</td>
                </tr></table>
            </td>
        </tr>
        <tr><td class="label">Fasilitas lainnya</td><td class="colon">:</td><td>{{ $reservation->other_facilities }}</td></tr>
        <tr>
            <td class="label">Pembayaran</td>
            <td class="colon">:</td>
            <td>
                <span class="box">{{ $preference === \App\Domain\Payment\Enums\PaymentPreference::Cash ? 'X' : '' }}</span> CASH
                &nbsp;&nbsp;&nbsp;
                <span class="box">{{ $preference === \App\Domain\Payment\Enums\PaymentPreference::Transfer ? 'X' : '' }}</span> TRANSFER
            </td>
        </tr>
    </table>

    @if (count($terms) > 0)
        <div class="notes">
            CATATAN &amp; TATA TERTIB :
            <ul>
                @foreach ($terms as $line)
                    <li>{{ $line }}</li>
                @endforeach
            </ul>

            <table class="sign" style="margin-top: 12px;">
                <tr>
                    <td></td>
                    <td style="text-align: center;">Pasirnanjung, <span class="dots">..............................</span></td>
                </tr>
                <tr>
                    <td>{{ $docs['officer_title'] }},
                        <div class="line">Nama&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: {{ $docs['officer_name'] ?? '' }}<span class="dots">{{ $docs['officer_name'] ? '' : '..............................' }}</span><br>
                            Jabatan : {{ $docs['officer_position'] ?? '' }}<span class="dots">{{ $docs['officer_position'] ? '' : '..............................' }}</span></div>
                    </td>
                    <td>{{ $docs['renter_title'] }}
                        <div class="line">Nama&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: <span class="dots">..............................</span><br>
                            Jabatan : <span class="dots">..............................</span></div>
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <div class="meta">Kode pesanan {{ $order->code }} · dicetak {{ $printedAt }} WIB</div>
</body>
</html>
