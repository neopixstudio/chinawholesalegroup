<?php

namespace App\Reports;

use App\Models\Setting;
use App\Support\Company;
use App\Support\CsvExport;
use DateTimeImmutable;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Mpdf\Mpdf;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\Response;

/** A report as a CSV, Excel or PDF download. */
class ReportExport
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    /** Longer tables are cut short in the PDF, which says so; CSV and Excel have every row. */
    public const PDF_ROWS = 1000;

    private array $data;

    public function __construct(private Report $report, private ReportContext $context)
    {
        $this->data = $report->compared($context);
    }

    public function download(string $format): Response
    {
        return match ($format) {
            'csv' => CsvExport::download($this->filename('csv'), $this->csvRows()),
            'xlsx' => $this->xlsx(),
            'pdf' => response($this->pdf(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="' . $this->filename('pdf') . '"',
            ]),
        };
    }

    private function filename(string $extension): string
    {
        $to = $this->context->to->toDateString();

        return $this->report::$slug . '-report' . match (true) {
            $this->report::$asOf => "-as-of-{$to}",
            $this->report::$dateRange => '-' . $this->context->from->toDateString() . "-to-{$to}",
            default => '-' . now()->toDateString(),
        } . ".{$extension}";
    }

    /** What the report covers, as [label, value] rows. */
    private function details(): array
    {
        $rows = [];
        if ($this->report::$asOf) {
            $rows[] = ['As of', $this->context->to->toDateString()];
        } elseif ($this->report::$dateRange) {
            $rows[] = ['Period', $this->context->from->toDateString() . ' to ' . $this->context->to->toDateString()];
            $rows[] = ['Compared with', $this->data['comparison']['from'] . ' to ' . $this->data['comparison']['to']];
        }
        foreach ($this->report->filters() as $name => [$label, $options]) {
            if ($value = $this->context->filter($name)) {
                $rows[] = [$label, $options[$value]];
            }
        }
        $rows[] = ['Generated', now()->format('Y-m-d H:i')];

        return $rows;
    }

    private function summaryHeadings(): array
    {
        return $this->data['comparison'] ? ['Summary', 'This period', 'Previous period', 'Change', 'Change unit'] : ['Summary'];
    }

    private function csvRows(): iterable
    {
        yield [$this->report::$title];
        yield from $this->details();
        yield [];

        yield $this->summaryHeadings();
        foreach ($this->data['summary'] as $tile) {
            yield [
                self::heading($tile),
                self::plain($tile['value'], $tile['format']),
                ...(isset($tile['previous']) ? [self::plain($tile['previous'], $tile['format']), $tile['change'], self::changeUnit($tile['changeFormat'])] : []),
            ];
        }

        foreach ($this->data['tables'] as $table) {
            yield [];
            yield [$table['title']];
            yield array_map(self::heading(...), $table['columns']);
            foreach ($table['rows'] as $row) {
                yield array_map(fn ($column) => self::plain($row[$column['key']] ?? null, $column['format']), $table['columns']);
            }
        }
    }

    /** A Summary sheet, then one sheet per table. */
    private function xlsx(): Response
    {
        $path = tempnam(sys_get_temp_dir(), 'report');
        $writer = new Writer;
        $writer->openToFile($path);

        $bold = (new Style)->withFontBold(true);
        $head = $bold->withBackgroundColor('E6F4F1');
        $headings = fn (array $labels) => new Row(array_map(fn ($label) => new Cell\StringCell($label, $head), $labels));

        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Summary');
        $sheet->setColumnWidth(34, 1);
        $sheet->setColumnWidth(24, 2, 3, 4, 5);

        $writer->addRow(new Row([new Cell\StringCell($this->report::$title, $bold->withFontSize(14))]));
        foreach ($this->details() as [$label, $value]) {
            $writer->addRow(new Row([new Cell\StringCell($label, $bold), new Cell\StringCell($value, null)]));
        }
        $writer->addRow(new Row([]));
        $writer->addRow($headings($this->summaryHeadings()));
        foreach ($this->data['summary'] as $tile) {
            $cells = [new Cell\StringCell(self::heading($tile), null), self::cell($tile['value'], $tile['format'])];
            if (isset($tile['previous'])) {
                array_push($cells, self::cell($tile['previous'], $tile['format']), self::cell($tile['change'], 'number'), self::cell(self::changeUnit($tile['changeFormat']), 'text'));
            }
            $writer->addRow(new Row($cells));
        }

        $names = ['summary'];
        foreach ($this->data['tables'] as $table) {
            $sheet = $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName($name = self::sheetName($table['title'], $names));
            $names[] = Str::lower($name);
            $sheet->setSheetView(new SheetView(freezeRow: 2));
            foreach ($table['columns'] as $i => $column) {
                $sheet->setColumnWidth($column['format'] === 'text' ? 30 : 18, $i + 1);
            }

            $writer->addRow($headings(array_map(self::heading(...), $table['columns'])));
            foreach ($table['rows'] as $row) {
                $writer->addRow(new Row(array_map(fn ($column) => self::cell($row[$column['key']] ?? null, $column['format']), $table['columns'])));
            }
        }
        $writer->close();

        return response()->download($path, $this->filename('xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    private function pdf(): string
    {
        $temp = storage_path('framework/cache/mpdf');
        File::ensureDirectoryExists($temp);
        // mPDF refuses HTML longer than this limit, which a full table passes.
        ini_set('pcre.backtrack_limit', '10000000');
        // A full table takes about 150 MB, more than PHP's default allowance.
        if (($memory = ini_parse_quantity(ini_get('memory_limit'))) > 0 && $memory < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }

        $columns = collect($this->data['tables'])->max(fn ($table) => count($table['columns'])) ?? 0;
        $pdf = new Mpdf([
            'tempDir' => $temp,
            'format' => $columns > 6 ? 'A4-L' : 'A4',
            'default_font' => 'dejavusans',
            'margin_left' => 12, 'margin_right' => 12, 'margin_top' => 12, 'margin_bottom' => 16,
            // Pick fonts that have the letters for Bangla and Chinese text.
            'autoScriptToLang' => true,
            'autoLangToFont' => true,
        ]);
        $pdf->SetTitle($this->report::$title);
        $pdf->SetHTMLFooter('<div style="font-size:7pt;color:#6b7280;text-align:right">Page {PAGENO} of {nbpg}</div>');
        $pdf->WriteHTML(view('admin.reports.pdf', [
            'company' => Company::get('company_legal_name') ?: Setting::get('site_name', config('app.name')),
            'title' => $this->report::$title,
            'details' => $this->details(),
            'summary' => $this->data['summary'],
            'comparison' => $this->data['comparison'],
            'tables' => $this->data['tables'],
            'limit' => self::PDF_ROWS,
        ])->render());

        return $pdf->Output('', 'S');
    }

    /** A value as printed in the PDF. */
    public static function display(mixed $value, string $format): string
    {
        $value = self::plain($value, $format);

        return match (true) {
            $value === null || $value === '' => '—',
            $format === 'money' => number_format($value, 2),
            $format === 'percent' => round($value, 1) . '%',
            $format === 'number' && is_numeric($value) => rtrim(rtrim(number_format((float) $value, 2), '0'), '.'),
            default => (string) $value,
        };
    }

    public static function displayChange(array $tile): string
    {
        if (! $tile['change']) {
            return 'No change';
        }

        $unit = self::changeUnit($tile['changeFormat']);

        return ($tile['change'] > 0 ? '+' : '−') . self::display(abs($tile['change']), 'number') . ($unit === '%' ? '%' : rtrim(" {$unit}"));
    }

    public static function isNumeric(string $format): bool
    {
        return in_array($format, ['number', 'money', 'percent'], true);
    }

    /** A tile or column label with its unit. */
    public static function heading(array $item): string
    {
        return $item['label'] . match ($item['format']) {
            'money' => ' (BDT)',
            'percent' => ' (%)',
            default => '',
        };
    }

    private static function changeUnit(string $format): string
    {
        return match ($format) {
            'percent' => '%',
            'points' => 'points',
            'money' => 'BDT',
            default => '',
        };
    }

    /** Numbers stay numeric so spreadsheets can sum them. */
    private static function plain(mixed $value, string $format): mixed
    {
        return match ($format) {
            'money', 'percent' => $value === null ? '' : round((float) $value, 2),
            'badge' => match ($value) {
                null => '',
                'rto' => 'RTO',
                default => ucfirst(str_replace('_', ' ', $value)),
            },
            default => $value,
        };
    }

    /** Text is always written as text: a name starting with "=" must not become a formula. */
    private static function cell(mixed $value, string $format): Cell
    {
        $value = self::plain($value, $format);

        if ($value === null || $value === '') {
            return new Cell\EmptyCell(null, null);
        }
        if (self::isNumeric($format) && is_numeric($value)) {
            return new Cell\NumericCell($value + 0, self::style($format !== 'money' && floor($value) == $value ? '#,##0' : '#,##0.00'));
        }
        if ($format === 'date' && $date = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value)) {
            return new Cell\DateTimeCell($date, self::style('yyyy-mm-dd'));
        }

        return new Cell\StringCell((string) $value, null);
    }

    /** One object per number format: the writer looks up every cell's style. */
    private static function style(string $format): Style
    {
        static $styles = [];

        return $styles[$format] ??= (new Style)->withFormat($format);
    }

    /** Excel allows 31 characters, not these symbols, and no two sheets alike. */
    private static function sheetName(string $title, array $taken): string
    {
        $base = trim(preg_replace('/[\\\\\/?*:\[\]]+/', ' ', $title), " '") ?: 'Table';
        $name = trim(mb_substr($base, 0, 31));
        for ($n = 2; in_array(Str::lower($name), $taken, true); $n++) {
            $name = trim(mb_substr($base, 0, 27)) . " {$n}";
        }

        return $name;
    }
}
