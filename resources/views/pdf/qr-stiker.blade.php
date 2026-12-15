<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Stiker QR</title>
    <style>
        @page { margin: 0; size: A4 portrait; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #ffffff; font-family: Helvetica, Arial, sans-serif; }

        .halaman {
            position: relative;
            width: {{ $atur['margin_kiri'] * 2 + $atur['kolom'] * $atur['lebar'] + ($atur['kolom'] - 1) * $atur['celah_x'] }}mm;
            height: 297mm;
            page-break-after: always;
        }
        .halaman:last-child { page-break-after: auto; }

        .stiker {
            position: absolute;
            width: {{ $atur['lebar'] }}mm;
            height: {{ $atur['tinggi'] }}mm;
            border: 0.2mm dashed #999999;
            text-align: center;
            overflow: hidden;
            padding-top: 0.6mm;
        }
        .stiker img {
            width: {{ $atur['lebar'] - 2 }}mm;
            height: {{ $atur['lebar'] - 2 }}mm;
            display: block;
            margin: 0 auto;
        }
        .stiker .serial {
            margin-top: 0.3mm;
            font-size: 7pt;
            font-weight: bold;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
        }
        .stiker .label {
            font-size: 6pt;
            font-weight: bold;
            line-height: 1.15;
            white-space: nowrap;
            overflow: hidden;
            padding: 0 0.5mm;
        }
    </style>
</head>
<body>
    @foreach ($halaman as $isiHalaman)
        <div class="halaman">
            @foreach ($isiHalaman as $posisi => $item)
                @php
                    $kol = $posisi % $atur['kolom'];
                    $baris = intdiv($posisi, $atur['kolom']);
                    $x = $atur['margin_kiri'] + $kol * ($atur['lebar'] + $atur['celah_x']);
                    $y = $atur['margin_atas'] + $baris * ($atur['tinggi'] + $atur['celah_y']);
                @endphp
                <div class="stiker" style="left: {{ $x }}mm; top: {{ $y }}mm;">
                    <img src="{{ $item['qr'] }}" alt="QR {{ $item['serial'] }}">
                    <div class="serial">{{ $item['serial'] }}</div>
                    <div class="label">{{ $item['label'] }}</div>
                </div>
            @endforeach
        </div>
    @endforeach
</body>
</html>
