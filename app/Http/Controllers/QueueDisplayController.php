<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;

class QueueDisplayController
{
    public function index()
    {
        return view('pages.queue-display', ['snapshot' => $this->snapshot()]);
    }

    public function data()
    {
        return response()->json($this->snapshot())->header('Cache-Control', 'no-store');
    }

    private function snapshot(): array
    {
        $doctors = Doctor::with('user:id,name', 'department:id,name')->orderBy('prefix')->get();
        $tickets = Appointment::select('doctor_id', 'number', 'status')
            ->whereDate('date', today())
            ->whereIn('status', [...Appointment::WAITING, 'in_consultation'])
            ->orderBy('number')->get()->groupBy('doctor_id');

        return [
            'date' => today()->toDateString(),
            'time' => now()->format('H:i'),
            'queues' => $doctors->map(function (Doctor $doctor) use ($tickets) {
                $queue = $tickets->get($doctor->id, collect());
                $serving = $queue->firstWhere('status', 'in_consultation');
                $waiting = $queue->whereIn('status', Appointment::WAITING);

                return [
                    'doctor' => $doctor->fullName(),
                    'department' => $doctor->department->name,
                    'key' => $doctor->id,
                    'serving' => $serving ? $doctor->queueCode($serving->number) : null,
                    'upcoming' => $waiting->take(3)->map(fn ($ticket) => $doctor->queueCode($ticket->number))->values(),
                    'waiting' => $waiting->count(),
                ];
            })->values(),
        ];
    }
}
