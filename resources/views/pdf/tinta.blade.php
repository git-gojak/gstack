@php($rupiah = fn ($n) => \App\Services\InkRequestService::rupiah($n))
@php($warnaDaftar = \App\Services\InkRequestService::WARNA)
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Pengajuan Tinta</title>
    <style>
        @page { margin: 14mm; size: A4 portrait; }
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Helvetica, Arial, sans-serif; font-size: 10pt; color: #111; }
        h1 { font-size: 15pt; margin: 0 0 2mm; }
        h2 { font-size: 11pt; margin: 6mm 0 2mm; }
        p.sub { margin: 0 0 6mm; color: #555; font-size: 9pt; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 4mm; }
        th, td { border: 0.2mm solid #999; padding: 1.2mm 1.6mm; font-size: 8.5pt; }
        th { background: #eee; text-align: center; }
        td.kiri { text-align: left; }
        td.kanan { text-align: right; }
        tr.total td { font-weight: bold; background: #f5f5f5; }
        .tahap-grid { width: 100%; }
        .tahap-grid td { border: none; vertical-align: top; padding: 0 2mm 4mm 0; }
    </style>
</head>
<body>
    <h1>Pengajuan Tinta</h1>
    <p class="sub">Dibuat {{ now('Asia/Jakarta')->locale('id')->translatedFormat('j F Y, H.i') }} WIB &middot; {{ $printer_terhitung }} dari {{ $printer_aktif }} printer aktif terhitung &middot; Total {{ $total_botol }} botol &middot; {{ $rupiah($total_biaya) }}</p>

    <h2>Rincian per Unit</h2>
    <table>
        <thead>
            <tr>
                <th>Unit</th><th>Tipe</th><th>Printer</th>
                @foreach ($warnaDaftar as $warna)<th>{{ $warna }}</th>@endforeach
                <th>Botol</th><th>Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rincian as $baris)
                <tr>
                    <td class="kiri">{{ $baris['unit'] }}</td>
                    <td>{{ $baris['tipe'] }}</td>
                    <td>{{ $baris['printer'] }}</td>
                    @foreach ($warnaDaftar as $warna)<td>{{ $baris['jumlah'][$warna] }}</td>@endforeach
                    <td>{{ $baris['botol'] }}</td>
                    <td class="kanan">{{ $rupiah($baris['biaya']) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ 5 + count($warnaDaftar) }}">Belum ada data.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rekap per Tipe</h2>
    <table>
        <thead>
            <tr>
                <th>Tipe</th><th>Printer</th>
                @foreach ($warnaDaftar as $warna)<th>{{ $warna }}</th>@endforeach
                <th>Botol</th><th>Biaya</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rekap as $item)
                <tr>
                    <td>{{ $item['tipe'] }}</td>
                    <td>{{ $item['printer'] }}</td>
                    @foreach ($warnaDaftar as $warna)<td>{{ $item['jumlah'][$warna] }}</td>@endforeach
                    <td>{{ $item['botol'] }}</td>
                    <td class="kanan">{{ $rupiah($item['biaya']) }}</td>
                </tr>
            @empty
                <tr><td colspan="{{ 3 + count($warnaDaftar) }}">Belum ada data.</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="2">TOTAL</td>
                @foreach ($warnaDaftar as $warna)<td>{{ array_sum(array_column(array_column($rekap, 'jumlah'), $warna)) }}</td>@endforeach
                <td>{{ $total_botol }}</td>
                <td class="kanan">{{ $rupiah($total_biaya) }}</td>
            </tr>
        </tbody>
    </table>

    <h2>Rencana Pembelian 4 Tahap</h2>
    <table class="tahap-grid">
        <tr>
            @foreach ($tahap as $t)
                <td style="width: {{ 100 / count($tahap) }}%">
                    <table>
                        <thead>
                            <tr><th colspan="{{ 2 + count($warnaDaftar) }}">{{ $t['nama'] }} &mdash; {{ $rupiah($t['biaya']) }} ({{ number_format($t['persen'], 2, ',', '.') }}%)</th></tr>
                            <tr>
                                <th>Tipe</th>
                                @foreach ($warnaDaftar as $warna)<th>{{ $warna }}</th>@endforeach
                                <th>Biaya</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($t['rincian'] as $item)
                                <tr>
                                    <td>{{ $item['tipe'] }}</td>
                                    @foreach ($warnaDaftar as $warna)<td>{{ $item['jumlah'][$warna] }}</td>@endforeach
                                    <td class="kanan">{{ $rupiah($item['biaya']) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="{{ 2 + count($warnaDaftar) }}">Belum ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </td>
            @endforeach
        </tr>
    </table>

    @if (! empty($tidak_terhitung))
        <h2>Printer Tidak Terhitung</h2>
        <table>
            <thead>
                <tr><th>Unit</th><th>Serial</th><th>Jenis Tinta</th><th>Alasan</th></tr>
            </thead>
            <tbody>
                @foreach ($tidak_terhitung as $item)
                    <tr>
                        <td class="kiri">{{ $item['unit'] }}</td>
                        <td>{{ $item['serial'] }}</td>
                        <td>{{ $item['tinta'] }}</td>
                        <td class="kiri">{{ $item['alasan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
