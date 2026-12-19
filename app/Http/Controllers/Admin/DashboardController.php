<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Consultation;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $range = (int) $request->query('range', 7);
        if (! in_array($range, [7, 30], true)) {
            $range = 7;
        }

        $totalUsers = User::query()->count();
        $totalConsultations = Consultation::query()->count();
        $todayConsultations = Consultation::query()->whereDate('created_at', today())->count();

        // Tingkat kepuasan = rata-rata rating (1-5) yang dikonversi ke persen.
        $avgRating = Consultation::query()->whereNotNull('rating')->avg('rating');
        $satisfaction = $avgRating ? (int) round(($avgRating / 5) * 100) : 0;

        [$labels, $values] = $this->chartData($range);

        $slaHours = Setting::slaHours();
        $overdueCount = Consultation::query()->overdue()->count();
        $overdueConsultations = Consultation::query()
            ->overdue()
            ->with(['student', 'lecturer', 'consultationSlot.lecturer'])
            ->oldest('created_at')
            ->limit(3)
            ->get();

        $recentLogs = ActivityLog::query()->with('user')->latest()->limit(3)->get();

        return view('admin.dashboard', compact(
            'range',
            'totalUsers',
            'totalConsultations',
            'todayConsultations',
            'satisfaction',
            'labels',
            'values',
            'slaHours',
            'overdueCount',
            'overdueConsultations',
            'recentLogs',
        ));
    }

    /**
     * Data grafik Statistik Konsultasi.
     * - 7 hari: Senin s.d. Minggu pada minggu berjalan.
     * - 30 hari: 6 kelompok interval 5 hari ke belakang.
     */
    private function chartData(int $range): array
    {
        $labels = [];
        $values = [];

        if ($range === 7) {
            $dayNames = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];
            $start = Carbon::now()->startOfWeek(Carbon::MONDAY);

            for ($i = 0; $i < 7; $i++) {
                $date = $start->copy()->addDays($i);
                $labels[] = $dayNames[$i];
                $values[] = Consultation::query()->whereDate('created_at', $date->toDateString())->count();
            }

            return [$labels, $values];
        }

        $start = Carbon::today()->subDays(29);
        for ($bucket = 0; $bucket < 6; $bucket++) {
            $bucketStart = $start->copy()->addDays($bucket * 5)->startOfDay();
            $bucketEnd = $bucketStart->copy()->addDays(4)->endOfDay();

            $labels[] = $bucketStart->locale('id')->translatedFormat('j M');
            $values[] = Consultation::query()
                ->whereBetween('created_at', [$bucketStart, $bucketEnd])
                ->count();
        }

        return [$labels, $values];
    }
}
