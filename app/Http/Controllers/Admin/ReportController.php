<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Reports\ReportContext;
use App\Reports\ReportExport;
use App\Reports\ReportRegistry;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController extends Controller
{
    /** Tables longer than this are cut short on screen; the CSV and Excel exports have every row. */
    public const DISPLAY_ROWS = 1000;

    public function show(Request $request, string $slug)
    {
        $report = ReportRegistry::find($slug);
        $context = ReportContext::fromRequest($request, $report);
        $data = $report->compared($context);

        foreach ($data['tables'] as &$table) {
            $rows = collect($table['rows']);
            $table['total'] = $rows->count();
            $table['rows'] = $rows->take(self::DISPLAY_ROWS)->values();
        }

        return Inertia::render('admin/reports/Show', [
            'report' => $report->meta(),
            'query' => [
                'from' => $context->from->toDateString(),
                'to' => $context->to->toDateString(),
                'group' => $context->group,
                ...$context->filters,
            ],
            'groups' => ReportContext::GROUPS,
            'data' => $data,
        ]);
    }

    public function export(Request $request, string $slug)
    {
        $report = ReportRegistry::find($slug);
        $format = $request->input('format', 'csv');
        abort_unless(in_array($format, ReportExport::FORMATS, true), 404);

        $context = ReportContext::fromRequest($request, $report);

        return (new ReportExport($report, $context))->download($format);
    }
}
