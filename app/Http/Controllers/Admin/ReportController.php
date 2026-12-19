<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Consultation;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\SimplePdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $query = $this->filteredQuery($filters);
        $rows = (clone $query)
            ->with('consultationSlot')
            ->get(['id', 'status', 'dosen_id', 'consultation_slot_id', 'rating']);

        $byStatus = array_fill_keys(array_keys(Consultation::STATUS_LABELS), 0);
        $dosenMap = [];

        foreach ($rows as $row) {
            $byStatus[$row->status] = ($byStatus[$row->status] ?? 0) + 1;

            $lecturerId = $row->assignedLecturerId();
            $key = $lecturerId ? (string) $lecturerId : 'unassigned';
            if (! isset($dosenMap[$key])) {
                $dosenMap[$key] = [
                    'id' => $lecturerId,
                    'counts' => array_fill_keys(array_keys(Consultation::STATUS_LABELS), 0),
                    'total' => 0,
                ];
            }
            $dosenMap[$key]['counts'][$row->status] = ($dosenMap[$key]['counts'][$row->status] ?? 0) + 1;
            $dosenMap[$key]['total']++;
        }

        $dosenIds = collect($dosenMap)->pluck('id')->filter()->values();
        $dosenNames = User::query()->whereIn('id', $dosenIds)->pluck('name', 'id');

        $byDosen = collect($dosenMap)->map(function ($item) use ($dosenNames) {
            $item['name'] = $item['id'] ? ($dosenNames[$item['id']] ?? 'Dosen #'.$item['id']) : 'Belum ditugaskan';

            return $item;
        })->sortByDesc('total')->values();

        $avgRating = $rows->whereNotNull('rating')->avg('rating');
        $satisfaction = $avgRating ? (int) round(($avgRating / 5) * 100) : 0;

        $consultations = (clone $query)
            ->with(['student', 'lecturer', 'consultationSlot.lecturer'])
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $lecturers = User::query()->where('role', User::ROLE_DOSEN)->orderBy('name')->get();

        return view('admin.reports.index', compact(
            'filters',
            'byStatus',
            'byDosen',
            'satisfaction',
            'consultations',
            'lecturers',
        ));
    }

    public function export(Request $request): Response|RedirectResponse
    {
        $format = $request->query('format', 'csv');
        if (! in_array($format, ['csv', 'pdf'], true)) {
            $format = 'csv';
        }

        try {
            $filters = $this->filters($request);
            $consultations = $this->filteredQuery($filters)
                ->with(['student', 'lecturer', 'consultationSlot.lecturer'])
                ->latest()
                ->get();

            $headers = ['ID', 'Tanggal', 'Mahasiswa', 'NIM', 'Dosen', 'Topik', 'Status', 'Rating'];
            $rows = $consultations->map(function (Consultation $c) {
                return [
                    $c->id,
                    $c->created_at?->locale('id')->translatedFormat('d-m-Y H:i') ?? '-',
                    $c->studentName(),
                    $c->studentIdentifier(),
                    $c->assignedLecturer()?->name ?? '-',
                    $c->topic,
                    $c->statusLabel(),
                    $c->rating ? $c->rating.'/5' : '-',
                ];
            })->all();

            $period = $filters['date_from'].' s.d. '.$filters['date_to'];
            ActivityLogger::log('report.exported', strtoupper($format)." laporan konsultasi periode {$period} diekspor oleh admin");

            $filename = 'laporan-konsultasi-'.now()->format('Ymd-His');

            if ($format === 'csv') {
                return response()->streamDownload(function () use ($headers, $rows) {
                    $out = fopen('php://output', 'w');
                    fwrite($out, "\xEF\xBB\xBF");
                    fputcsv($out, $headers);
                    foreach ($rows as $row) {
                        fputcsv($out, $row);
                    }
                    fclose($out);
                }, $filename.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
            }

            $pdf = SimplePdf::make(
                'Laporan Konsultasi KonsulPA',
                "Periode: {$period} | Total: ".count($rows).' konsultasi',
                $headers,
                $rows,
                [30, 78, 120, 68, 120, 254, 62, 46],
            );

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'.pdf"',
            ]);
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Gagal mengekspor laporan. Silakan coba lagi.');
        }
    }

    private function filters(Request $request): array
    {
        $dateFrom = $this->safeDate($request->query('date_from'), now()->startOfMonth()->toDateString());
        $dateTo = $this->safeDate($request->query('date_to'), today()->toDateString());

        if ($dateFrom > $dateTo) {
            [$dateFrom, $dateTo] = [$dateTo, $dateFrom];
        }

        $status = (string) $request->query('status', '');
        if (! array_key_exists($status, Consultation::STATUS_LABELS)) {
            $status = '';
        }

        $dosen = (string) $request->query('dosen_id', '');
        if ($dosen !== 'unassigned' && ! ctype_digit($dosen)) {
            $dosen = '';
        }

        return [
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'status' => $status,
            'dosen_id' => $dosen,
        ];
    }

    private function filteredQuery(array $filters)
    {
        $query = Consultation::query()
            ->whereDate('created_at', '>=', $filters['date_from'])
            ->whereDate('created_at', '<=', $filters['date_to']);

        if ($filters['status'] !== '') {
            $query->where('status', $filters['status']);
        }

        if ($filters['dosen_id'] === 'unassigned') {
            $query->unassignedLecturer();
        } elseif (ctype_digit($filters['dosen_id'])) {
            $query->assignedToLecturer((int) $filters['dosen_id']);
        }

        return $query;
    }

    private function safeDate(mixed $value, string $fallback): string
    {
        if (! is_string($value) || $value === '') {
            return $fallback;
        }

        try {
            return Carbon::parse($value)->toDateString();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
