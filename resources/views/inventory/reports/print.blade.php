<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Reporte {{ $type }}</title>
    <style nonce="{{ request()->attributes->get('cspNonce') }}">
        body{font:12px Arial;color:#173b30;margin:26px}
        header{display:flex;align-items:center;gap:18px;border-bottom:3px solid #176b4a;padding-bottom:12px;margin-bottom:18px}
        header img{width:82px}
        h1{margin:0;font-size:20px}
        h2{font-size:15px;margin:22px 0 10px}
        table{width:100%;border-collapse:collapse;margin-top:12px}
        thead{display:table-header-group}
        th{background:#e7f1eb;color:#123b2c}
        td,th{border:1px solid #b9c9c0;padding:7px;text-align:left;vertical-align:top}
        tr:nth-child(even){background:#f6f9f7}
        button{padding:9px 16px}
        .process-grid,.charts{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}
        .process,.chart{break-inside:avoid;border:1px solid #b9c9c0;border-radius:8px;padding:12px}
        .process h2,.chart h2{margin:0 0 8px}
        .process p{margin:6px 0;color:#52675e;line-height:1.45}
        .process-result{color:#173b30!important;font-weight:bold}
        .donut-wrap{display:flex;align-items:center;gap:14px}
        .donut{width:150px;max-width:45%;height:auto;flex:none}
        .donut-track,.donut-segment{fill:none;stroke-width:28}
        .donut-track{stroke:#e7f1eb}
        .donut-segment{stroke-linecap:butt}
        .donut-total{font-size:24px;font-weight:bold;fill:#173b30;text-anchor:middle}
        .donut-caption{font-size:10px;fill:#52675e;text-anchor:middle}
        .legend{list-style:none;padding:0;margin:0;display:grid;gap:7px}
        .legend li{display:flex;align-items:center;gap:7px}
        .legend i{width:10px;height:10px;border-radius:50%;flex:none}
        .chart-row{display:grid;grid-template-columns:minmax(90px,1fr) 2fr auto;align-items:center;gap:8px;margin:9px 0}
        .chart-label{overflow-wrap:anywhere}
        .bar{height:12px;background:#e7f1eb;border-radius:99px;overflow:hidden}
        .bar i{display:block;height:100%;background:#176b4a}
        .chart-progress{display:block;width:100%;height:12px;padding:0;border:0;border-radius:99px;appearance:none;background:#e7f1eb}
        .chart-progress::-webkit-progress-bar{background:#e7f1eb;border-radius:99px}
        .chart-progress::-webkit-progress-value,.chart-progress::-moz-progress-bar{background:#176b4a;border-radius:99px}
        .report-swatch{display:inline-block;width:10px;height:10px;border-radius:50%;flex:none}
        .report-swatch-0{background:#176b4a}.report-swatch-1{background:#e0a12f}.report-swatch-2{background:#758b80}
        .report-swatch-3{background:#b24b44}.report-swatch-4{background:#487a9b}.report-swatch-5{background:#8e6e9e}
        .line-swatch-0{background:#176b4a}.line-swatch-1{background:#d08b20}.line-swatch-2{background:#b24b44}
        .chart-value{white-space:nowrap}
        .chart-detail{display:block;color:#52675e;font-size:10px}
        .line-chart{width:100%;height:auto}
        .line-grid{stroke:#dbe7e0;stroke-width:1}
        .line-axis-label{font-size:10px;fill:#52675e;text-anchor:middle}
        .line-path{fill:none;stroke-width:3;stroke-linecap:round;stroke-linejoin:round}
        .line-dot{stroke:#fff;stroke-width:1.5}
        .list-section{margin-top:24px}
        .list-section h2{margin-top:0}
        .empty{color:#52675e}
        @media print{
            button{display:none}
            body{margin:12mm}
            .list-section{break-before:page}
            *{-webkit-print-color-adjust:exact;print-color-adjust:exact}
        }
        @media(max-width:700px){.process-grid,.charts{grid-template-columns:1fr}.donut-wrap{justify-content:center}}
    </style>
</head>
<body>
    <header>
        <img src="{{ asset('inventory/logo.png') }}" alt="">
        <div>
            <h1>Alcaldía de Carrizal</h1>
            <b>{{ $type === 'general' ? 'Informe General de Inventario y Operaciones' : 'Reporte: '.ucfirst($type) }}</b><br>
            Generado: {{ $generatedAt->format('d/m/Y H:i') }}
        </div>
    </header>
    <button type="button" data-print-report>Imprimir / Guardar como PDF</button>
    <script nonce="{{ request()->attributes->get('cspNonce') }}">
        document.querySelector('[data-print-report]')?.addEventListener('click', () => window.print());
    </script>

    @if($type === 'general')
        <p>Periodo operativo: {{ $generalLineChart['year'] }}. El inventario refleja el estado actual al momento de generar este informe.</p>
        <h2>Procesos y resultados</h2>
        <div class="process-grid">
            @foreach($generalProcesses as $process)
                <section class="process">
                    <h2>{{ $process['title'] }}</h2>
                    <p>{{ $process['description'] }}</p>
                    <p class="process-result">{{ $process['result'] }}</p>
                </section>
            @endforeach
        </div>

        <h2>Gráficos de gestión</h2>
        <div class="charts">
            @php
                $donutColors = ['#176b4a', '#e0a12f', '#758b80', '#b24b44', '#487a9b', '#8e6e9e'];
                $donutTotal = max(1, (int) collect($generalDonut)->sum('value'));
                $donutCircumference = 439.82;
                $donutOffset = 0;
            @endphp
            <section class="chart">
                <h2>Distribución de unidades</h2>
                <div class="donut-wrap">
                    <svg class="donut" viewBox="0 0 200 200" role="img" aria-label="Distribución de unidades por estado">
                        <circle class="donut-track" cx="100" cy="100" r="70" />
                        @foreach($generalDonut as $item)
                            @php
                                $segmentLength = $item['value'] * $donutCircumference / $donutTotal;
                                $segmentOffset = $donutOffset;
                                $donutOffset += $segmentLength;
                            @endphp
                            @if($item['value'] > 0)
                                <circle class="donut-segment" cx="100" cy="100" r="70"
                                    stroke="{{ $donutColors[$loop->index % count($donutColors)] }}"
                                    stroke-dasharray="{{ $segmentLength }} {{ $donutCircumference - $segmentLength }}"
                                    stroke-dashoffset="{{ -$segmentOffset }}" transform="rotate(-90 100 100)" />
                            @endif
                        @endforeach
                        <text class="donut-total" x="100" y="98">{{ number_format(array_sum(array_column($generalDonut, 'value'))) }}</text>
                        <text class="donut-caption" x="100" y="116">unidades</text>
                    </svg>
                    <ul class="legend">
                        @foreach($generalDonut as $item)
                            <li><i class="report-swatch report-swatch-{{ $loop->index % count($donutColors) }}"></i>{{ $item['label'] }}: <b>{{ number_format($item['value']) }}</b></li>
                        @endforeach
                    </ul>
                </div>
            </section>

            @foreach($generalCharts as $chart)
                @php
                    $maxValue = max(1, (int) collect($chart['items'])->max('value'));
                @endphp
                <section class="chart">
                    <h2>{{ $chart['title'] }}</h2>
                    @forelse($chart['items'] as $item)
                        <div class="chart-row">
                            <span class="chart-label">{{ $item['label'] }}</span>
                            <span class="bar" aria-hidden="true"><progress class="progress-fill chart-progress" max="{{ $maxValue }}" value="{{ $item['value'] }}"></progress></span>
                            <span class="chart-value">
                                <b>{{ $item['value'] }}</b> {{ $chart['measure'] }}
                                <small class="chart-detail">{{ $item['detail'] }}</small>
                            </span>
                        </div>
                    @empty
                        <p class="empty">Sin registros.</p>
                    @endforelse
                </section>
            @endforeach

            @php
                $lineColors = ['#176b4a', '#d08b20', '#b24b44'];
                $lineMax = max(1, (int) collect($generalLineChart['series'])->flatMap(fn ($series) => $series['values'])->max());
            @endphp
            <section class="chart">
                <h2>Actividad mensual de {{ $generalLineChart['year'] }}</h2>
                <svg class="line-chart" viewBox="0 0 800 250" role="img" aria-label="Actividad mensual por proceso durante {{ $generalLineChart['year'] }}">
                    @foreach([40, 77.5, 115, 152.5, 190] as $gridY)
                        <line class="line-grid" x1="45" y1="{{ $gridY }}" x2="755" y2="{{ $gridY }}" />
                    @endforeach
                    @foreach($generalLineChart['labels'] as $index => $label)
                        <text class="line-axis-label" x="{{ 45 + $index * (710 / 11) }}" y="218">{{ $label }}</text>
                    @endforeach
                    @foreach($generalLineChart['series'] as $seriesIndex => $series)
                        @php
                            $points = collect($series['values'])->values()->map(function ($value, $index) use ($lineMax) {
                                $x = 45 + $index * (710 / 11);
                                $y = 190 - ($value / $lineMax * 150);
                                return $x.','.$y;
                            })->implode(' ');
                        @endphp
                        <polyline class="line-path" points="{{ $points }}" stroke="{{ $lineColors[$seriesIndex % count($lineColors)] }}" />
                        @foreach($series['values'] as $index => $value)
                            @php
                                $pointX = 45 + $index * (710 / 11);
                                $pointY = 190 - ($value / $lineMax * 150);
                            @endphp
                            <circle class="line-dot" cx="{{ $pointX }}" cy="{{ $pointY }}" r="3.5" fill="{{ $lineColors[$seriesIndex % count($lineColors)] }}" />
                        @endforeach
                    @endforeach
                </svg>
                <ul class="legend">
                    @foreach($generalLineChart['series'] as $seriesIndex => $series)
                        <li><i class="report-swatch line-swatch-{{ $seriesIndex % count($lineColors) }}"></i>{{ $series['label'] }}</li>
                    @endforeach
                </ul>
            </section>
        </div>

        @foreach($generalLists as $list)
            <section class="list-section" id="{{ $list['id'] }}">
                <h2>{{ $list['title'] }}</h2>
                <table>
                    <thead><tr>@foreach($list['headers'] as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse($list['rows'] as $row)
                            <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($list['headers']) }}" class="empty">Sin registros para mostrar.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </section>
        @endforeach
    @else
        <table>
            <thead><tr>@foreach($headers as $header)<th>{{ $header }}</th>@endforeach</tr></thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                @empty
                    <tr><td colspan="{{ count($headers) }}" class="empty">Sin registros.</td></tr>
                @endforelse
            </tbody>
        </table>
    @endif
</body>
</html>
