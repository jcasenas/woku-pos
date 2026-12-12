<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportRequest;
use App\Models\AuditLog;
use App\Models\Report;
use App\Models\User;
use App\Services\ReportService;
use App\Services\ReportXlsx;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports)
    {
    }

    public function index(ReportRequest $request): View
    {
        $filters = $request->filters();
        $user = $request->user();

        // Create a unique cache key based on the filters
        $cacheKey = 'report.' . md5(json_encode($filters));

        return view('reports.index', [
            'filters' => $filters,
            // Cache the heavy calculation for 5 minutes
            'report' => Cache::remember($cacheKey, 300, function () use ($filters) {
                return $this->reports->make($filters);
            }),
            'staff' => $user->isCashier() ? collect() : User::visibleTo($user)->where('role', 'cashier')->orderBy('name')->get(),
            'history' => Report::with('generatedBy')
                ->when($user->isCashier(), fn ($query) => $query->where('generated_by', $user->user_id))
                ->latest('generated_at')
                ->limit(10)
                ->get(),
        ]);
    }

    /**
     * Builds the file for the filters currently on screen, keeps a copy in
     * storage, logs it in `reports`, and sends it to the browser.
     */
    public function export(ReportRequest $request, string $format): StreamedResponse
    {
        $filters = $request->filters();
        $user = $request->user();

        // Cashiers get PDF only; Excel is for admins
        abort_if($format === 'xlsx' && $user->isCashier(), 403);

        $report = $this->reports->make($filters);
        [$from, $to] = $this->reports->range($filters['report'], $filters['period'], $filters['date']);
        $type = $this->reports->logType($filters);
        $generatedAt = now();

        $content = $format === 'pdf'
            ? Pdf::loadView('reports.pdf', [
                'report' => $report,
                'generatedBy' => $user->name,
                'generatedByPosition' => $user->position ?: ucfirst($user->role),
                'generatedAt' => $generatedAt,
            ])->setPaper('a4')->output()
            : ReportXlsx::build($report, $user->name, $generatedAt->format('M j, Y g:i A'));

        $filename = "woku-{$type}_{$from->format('Ymd')}-{$to->format('Ymd')}_{$generatedAt->format('His')}.{$format}";
        $path = "reports/{$filename}";

        Storage::disk('local')->put($path, $content);

        Report::create([
            'generated_by' => $user->user_id,
            'report_type' => $type,
            'period_start' => $from->toDateString(),
            'period_end' => $to->toDateString(),
            'file_path' => $path,
            'generated_at' => $generatedAt,
        ]);

        AuditLog::record($user->user_id, 'report.exported', strtoupper($format).' export: '.$report['title'].' ('.$report['subtitle'].')');

        return Storage::disk('local')->download($path, $filename);
    }

    /**
     * Re-download a file that was exported earlier.
     */
    public function download(Report $report): StreamedResponse
    {
        $user = auth()->user();

        abort_if($user->isCashier() && $report->generated_by !== $user->user_id, 403);
        abort_unless(Storage::disk('local')->exists($report->file_path), 404, 'That file is no longer on this computer.');

        return Storage::disk('local')->download($report->file_path, basename($report->file_path));
    }
}