@php use App\Reports\ReportExport; @endphp
<style>
    body { font-size: 8pt; color: #1f2937; }
    h1 { font-size: 15pt; color: #0f766e; margin: 0 0 2mm; }
    h2 { font-size: 10pt; margin: 6mm 0 2mm; }
    .muted { color: #6b7280; }
    table { width: 100%; border-collapse: collapse; }
    table.data th { background-color: #e6f4f1; text-align: left; padding: 1.5mm 2mm; border-bottom: 0.3mm solid #0d9488; }
    table.data td { padding: 1.2mm 2mm; border-bottom: 0.1mm solid #e5e7eb; vertical-align: top; }
    table.data .num { text-align: right; }
</style>

<div class="muted">{{ $company }}</div>
<h1>{{ $title }}</h1>
@foreach ($details as [$label, $value])
    <div><span class="muted">{{ $label }}:</span> {{ $value }}</div>
@endforeach

<h2>Summary</h2>
<table class="data">
    <thead>
        <tr>
            <th>Figure</th>
            <th class="num">{{ $comparison ? 'This period' : 'Value' }}</th>
            @if ($comparison)
                <th class="num">Previous period</th>
                <th class="num">Change</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @foreach ($summary as $tile)
            <tr>
                <td>{{ ReportExport::heading($tile) }}</td>
                <td class="num">{{ ReportExport::display($tile['value'], $tile['format']) }}</td>
                @if ($comparison)
                    <td class="num">{{ isset($tile['previous']) ? ReportExport::display($tile['previous'], $tile['format']) : '—' }}</td>
                    <td class="num">{{ isset($tile['previous']) ? ReportExport::displayChange($tile) : '—' }}</td>
                @endif
            </tr>
        @endforeach
    </tbody>
</table>

@foreach ($tables as $table)
    <h2>{{ $table['title'] }}</h2>
    <table class="data">
        <thead>
            <tr>
                @foreach ($table['columns'] as $column)
                    <th @class(['num' => ReportExport::isNumeric($column['format'])])>{{ ReportExport::heading($column) }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse (collect($table['rows'])->take($limit) as $row)
                <tr>
                    @foreach ($table['columns'] as $column)
                        <td @class(['num' => ReportExport::isNumeric($column['format'])])>{{ ReportExport::display($row[$column['key']] ?? null, $column['format']) }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($table['columns']) }}" class="muted">No data for this selection.</td></tr>
            @endforelse
        </tbody>
    </table>
    @if (count($table['rows']) > $limit)
        <p class="muted">Showing the first {{ number_format($limit) }} of {{ number_format(count($table['rows'])) }} rows. Export to CSV or Excel for all of them.</p>
    @endif
@endforeach
