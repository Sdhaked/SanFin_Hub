<?php

namespace App\Http\Controllers;

use App\Models\Entity;
use App\Models\ExportLog;
use App\Services\ExcelExportService;
use App\Services\PdfService;
use App\Services\ReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports)
    {
        $filters = $this->filters($request);
        $summary = $reports->summary($filters['from'], $filters['to'], $filters['entity_id'], $this->assignedEntityIds());
        $entities = Entity::query()->whereIn('id', $this->assignedEntityIds())->active()->orderBy('name')->get();
        $recentExports = ExportLog::query()
            ->when(auth()->id(), fn ($query, $userId) => $query->where('user_id', $userId))
            ->latest()->limit(10)->get();

        return view('reports.index', compact('filters', 'summary', 'entities', 'recentExports'));
    }

    public function downloadConsolidatedExcel(Request $request, ReportService $reports, ExcelExportService $excel)
    {
        $filters = $this->filters($request);
        $report = $reports->consolidatedMonthly($filters['from'], $filters['to'], $this->assignedEntityIds());
        $spreadsheet = $excel->consolidated($report);

        return $this->export(
            'consolidated', 'xlsx', $filters, $report['transaction_count'], null,
            fn (string $absolutePath) => $excel->save($spreadsheet, $absolutePath),
            'SanFin-Consolidated-'.$filters['from'].'-to-'.$filters['to'].'.xlsx',
        );
    }

    public function downloadIncomeExcel(Request $request, ReportService $reports, ExcelExportService $excel)
    {
        return $this->detailedExcel('income', $request, $reports, $excel);
    }

    public function downloadExpenseExcel(Request $request, ReportService $reports, ExcelExportService $excel)
    {
        return $this->detailedExcel('expense', $request, $reports, $excel);
    }

    public function downloadPdf(Request $request, ReportService $reports, PdfService $pdf)
    {
        $filters = $this->filters($request);
        $summary = $reports->summary($filters['from'], $filters['to'], $filters['entity_id'], $this->assignedEntityIds());
        $entityName = $filters['entity_id'] ? Entity::find($filters['entity_id'])?->name : null;

        return $this->export(
            'summary', 'pdf', $filters, $summary['totals']['transaction_count'], $filters['entity_id'],
            fn (string $absolutePath) => file_put_contents($absolutePath, $pdf->report($summary, $entityName)),
            'SanFin-Report-'.$filters['from'].'-to-'.$filters['to'].'.pdf',
        );
    }

    private function detailedExcel(string $type, Request $request, ReportService $reports, ExcelExportService $excel)
    {
        $filters = $this->filters($request);
        $transactions = $reports->detailedTransactions($type, $filters['from'], $filters['to'], $filters['entity_id'], $this->assignedEntityIds());
        $entityName = $filters['entity_id'] ? Entity::find($filters['entity_id'])?->name : null;
        $spreadsheet = $excel->detailed($type, $transactions, $filters + ['entity_name' => $entityName]);

        return $this->export(
            $type, 'xlsx', $filters, $transactions->count(), $filters['entity_id'],
            fn (string $absolutePath) => $excel->save($spreadsheet, $absolutePath),
            'SanFin-'.ucfirst($type).'-'.$filters['from'].'-to-'.$filters['to'].'.xlsx',
        );
    }

    private function export(
        string $reportType,
        string $format,
        array $filters,
        int $recordCount,
        ?int $entityId,
        callable $writer,
        string $downloadName,
    ) {
        $log = ExportLog::create([
            'user_id' => auth()->id(), 'entity_id' => $entityId, 'report_type' => $reportType,
            'format' => $format, 'period_start' => $filters['from'], 'period_end' => $filters['to'],
            'filters' => $filters, 'status' => 'processing', 'record_count' => $recordCount,
        ]);
        $path = 'exports/'.now()->format('Y/m').'/'.$log->id.'-'.Str::slug(pathinfo($downloadName, PATHINFO_FILENAME)).'.'.$format;

        try {
            Storage::disk('local')->makeDirectory(dirname($path));
            $writer(Storage::disk('local')->path($path));
            $log->update(['status' => 'completed', 'disk' => 'local', 'path' => $path, 'completed_at' => now()]);

            return Storage::disk('local')->download($path, $downloadName, [
                'Content-Type' => $format === 'pdf'
                    ? 'application/pdf'
                    : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ]);
        } catch (Throwable $exception) {
            $log->update(['status' => 'failed', 'error_message' => Str::limit($exception->getMessage(), 2000)]);
            throw $exception;
        }
    }

    private function filters(Request $request): array
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'entity_id' => ['nullable', 'integer', Rule::exists('entities', 'id')->whereIn('id', $this->assignedEntityIds())],
        ]);

        return [
            'from' => CarbonImmutable::parse($validated['from'] ?? now()->startOfYear())->toDateString(),
            'to' => CarbonImmutable::parse($validated['to'] ?? now()->endOfYear())->toDateString(),
            'entity_id' => isset($validated['entity_id']) ? (int) $validated['entity_id'] : null,
        ];
    }
}
