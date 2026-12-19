@php
    $width = 680;
    $height = 260;
    $padL = 42;
    $padR = 14;
    $padT = 14;
    $padB = 34;

    $dataMax = count($values) ? max($values) : 0;
    // Skala minimum 0-150 (kelipatan 50) sesuai desain; bertambah bila data lebih besar.
    $max = max(150, (int) ceil($dataMax / 50) * 50);
    $ticks = range(0, $max, 50);

    $plotW = $width - $padL - $padR;
    $plotH = $height - $padT - $padB;
    $count = count($values);
    $bottomY = $padT + $plotH;

    $points = [];
    foreach ($values as $i => $value) {
        $x = $count > 1 ? $padL + $i * ($plotW / ($count - 1)) : $padL + $plotW / 2;
        $y = $max > 0 ? $padT + $plotH - ($value / $max) * $plotH : $bottomY;
        $points[] = ['x' => round($x, 2), 'y' => round($y, 2), 'value' => $value, 'label' => $labels[$i] ?? ''];
    }

    $first = $points[0] ?? ['x' => $padL, 'y' => $bottomY];
    $last = $points[$count - 1] ?? ['x' => $padL + $plotW, 'y' => $bottomY];

    $linePoints = collect($points)->map(fn ($p) => $p['x'].','.$p['y'])->implode(' ');
    $areaPath = 'M '.$first['x'].' '.$bottomY;
    foreach ($points as $p) {
        $areaPath .= ' L '.$p['x'].' '.$p['y'];
    }
    $areaPath .= ' L '.$last['x'].' '.$bottomY.' L '.$first['x'].' '.$bottomY.' Z';
@endphp

<svg class="chart-svg" viewBox="0 0 {{ $width }} {{ $height }}" role="img" aria-label="Grafik statistik konsultasi">
    <defs>
        <linearGradient id="chartAreaGradient" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" stop-color="#14B8A6" stop-opacity=".30"/>
            <stop offset="100%" stop-color="#14B8A6" stop-opacity=".03"/>
        </linearGradient>
    </defs>

    {{-- Gridline horizontal + label sumbu Y --}}
    @foreach ($ticks as $tick)
        @php $gy = $padT + $plotH - ($tick / $max) * $plotH; @endphp
        <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $width - $padR }}" y2="{{ $gy }}"
              stroke="#E2E8F0" stroke-width="1"/>
        <text x="{{ $padL - 10 }}" y="{{ $gy + 3.5 }}" text-anchor="end"
              font-size="10.5" fill="#64748B" font-family="Inter, sans-serif">{{ $tick }}</text>
    @endforeach

    {{-- Area fill & garis --}}
    <path d="{{ $areaPath }}" fill="url(#chartAreaGradient)"/>
    <polyline points="{{ $linePoints }}" fill="none" stroke="#14B8A6" stroke-width="2.6"
              stroke-linecap="round" stroke-linejoin="round"/>

    {{-- Titik data + label sumbu X --}}
    @foreach ($points as $point)
        <g>
            <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="4.4" fill="#FFFFFF"
                    stroke="#14B8A6" stroke-width="2.6"/>
            <title>{{ $point['label'] }}: {{ $point['value'] }} konsultasi</title>
        </g>
        <text x="{{ $point['x'] }}" y="{{ $height - 10 }}" text-anchor="middle"
              font-size="10.5" fill="#64748B" font-family="Inter, sans-serif">{{ $point['label'] }}</text>
    @endforeach
</svg>
