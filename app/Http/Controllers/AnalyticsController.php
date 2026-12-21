<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class AnalyticsController
{
    public function __invoke(Request $request)
    {
        $filters = $request->validate([
            'from' => 'nullable|date_format:Y-m-d|before_or_equal:today',
            'to' => 'nullable|date_format:Y-m-d|before_or_equal:today',
        ]);
        $from = Carbon::parse($filters['from'] ?? today()->subDays(6))->startOfDay();
        $to = Carbon::parse($filters['to'] ?? today())->startOfDay();
        if ($to->lt($from) || $from->diffInDays($to) > 89) {
            throw ValidationException::withMessages(['from' => 'Choose a date range of up to 90 days.']);
        }

        $appointments = Appointment::query()->whereDate('date', '>=', $from)->whereDate('date', '<=', $to);
        $totals = (clone $appointments)->selectRaw(
            "COUNT(*) as total, SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
             SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
             SUM(CASE WHEN payment_status = 'paid' AND status != 'cancelled' THEN fee ELSE 0 END) as revenue"
        )->first();
        $waits = (clone $appointments)->whereNotNull('checked_in_at')->whereNotNull('called_at')
            ->whereColumn('called_at', '>=', 'checked_in_at')
            ->whereNotIn('status', ['cancelled', 'no_show'])
            ->get(['checked_in_at', 'called_at'])
            ->map(fn ($appointment) => $appointment->checked_in_at->diffInMinutes($appointment->called_at));

        $daily = (clone $appointments)->selectRaw('DATE(date) as day, COUNT(*) as total')
            ->groupBy('day')->pluck('total', 'day');
        $days = collect();
        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $days->push(['date' => $day->format('d M'), 'total' => (int) $daily->get($day->toDateString(), 0)]);
        }
        $departments = (clone $appointments)->join('doctors', 'doctors.id', '=', 'appointments.doctor_id')
            ->join('departments', 'departments.id', '=', 'doctors.department_id')
            ->where('appointments.status', '!=', 'cancelled')
            ->selectRaw('departments.name, COUNT(*) as total')->groupBy('departments.id', 'departments.name')
            ->orderByDesc('total')->orderBy('departments.name')->get();

        return view('pages.analytics', [
            'from' => $from, 'to' => $to, 'days' => $days, 'departments' => $departments,
            'total' => (int) $totals->total, 'completed' => (int) $totals->completed,
            'cancelled' => (int) $totals->cancelled, 'revenue' => (int) $totals->revenue,
            'cancellationRate' => $totals->total ? $totals->cancelled / $totals->total * 100 : 0,
            'averageWait' => $waits->isEmpty() ? null : round($waits->avg(), 1),
            'waitSamples' => $waits->count(),
        ]);
    }
}
