<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\User;
use App\Services\QueueService;
use App\Support\CheckInCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class HospitalToolsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-07 09:00:00');
        Notification::fake();
        $this->seed();
    }

    private function user(string $name): User
    {
        return User::where('email', "$name@mediora.test")->firstOrFail();
    }

    private function ticket(array $attributes = [], string $doctor = 'arya'): Appointment
    {
        return $this->user($doctor)->doctor->appointments()->create($attributes + [
            'patient_id' => $this->user('patient')->id, 'date' => today(), 'number' => 1,
            'status' => 'booked', 'fee' => 150000, 'payment_status' => 'paid',
        ]);
    }

    public function test_patient_has_a_private_scannable_ticket_and_staff_can_check_in_once(): void
    {
        $ticket = $this->ticket();
        $token = CheckInCode::token($ticket);
        $this->actingAs($this->user('patient'))->get('/my-queue')->assertOk()
            ->assertSee($token)->assertSee('data:image/svg+xml;base64,', false);
        $this->post('/desk/check-in', ['token' => $token])->assertForbidden();
        $this->actingAs($this->user('staff'))->get('/desk/check-in')->assertOk()
            ->assertHeader('Permissions-Policy', 'camera=(self), microphone=(), geolocation=()');
        $this->post('/desk/check-in', ['token' => $token])->assertSessionHas('ok');
        $ticket->refresh();
        $this->assertSame('checked_in', $ticket->status);
        $this->assertSame('paid', $ticket->payment_status);
        $this->assertTrue($ticket->checked_in_at->equalTo(now()));
        $firstCheckIn = $ticket->checked_in_at;
        $this->travel(5)->minutes();
        $this->post('/desk/check-in', ['token' => $token])->assertSessionHas('ok');
        $this->assertTrue($ticket->fresh()->checked_in_at->equalTo($firstCheckIn));
        $this->assertDatabaseCount('audit_logs', 1);
    }

    public function test_checkin_rejects_tampered_future_and_cancelled_tickets(): void
    {
        $today = $this->ticket();
        $future = $this->ticket(['date' => today()->addDay()]);
        $cancelled = $this->ticket(['number' => 2, 'status' => 'cancelled']);
        $token = CheckInCode::token($today);
        $invalid = substr($token, 0, -1).($token[-1] === 'a' ? 'b' : 'a');
        $this->actingAs($this->user('admin'));
        foreach ([$invalid, CheckInCode::token($future), CheckInCode::token($cancelled)] as $code) {
            $this->post('/desk/check-in', ['token' => $code])->assertSessionHasErrors('token');
        }
        $this->assertSame('booked', $today->fresh()->status);
        $this->assertSame('booked', $future->fresh()->status);
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_manual_checkin_and_call_record_real_wait(): void
    {
        $ticket = $this->ticket();
        $this->actingAs($this->user('staff'))->post("/desk/appointments/{$ticket->id}", [
            'status' => 'checked_in', 'payment_status' => 'paid',
        ])->assertSessionHas('ok');
        $this->travel(12)->minutes();
        $this->actingAs($this->user('arya'))->postJson('/doctor/next')->assertOk();
        $ticket->refresh();
        $this->assertSame('in_consultation', $ticket->status);
        $this->assertEquals(12, $ticket->checked_in_at->diffInMinutes($ticket->called_at));
    }

    public function test_public_display_updates_without_exposing_patient_information(): void
    {
        $current = $this->ticket(['status' => 'in_consultation', 'complaint' => 'Private medical detail']);
        $this->ticket(['number' => 2, 'status' => 'checked_in']);
        $this->ticket(['number' => 3, 'status' => 'cancelled']);
        $this->ticket(['number' => 4, 'date' => today()->addDay()]);
        $this->get('/queue-display')->assertOk()->assertSee('A-001')->assertSee('A-002')->assertDontSee('Pasien Demo');
        $response = $this->getJson('/queue-display/data')->assertOk();
        $queue = collect($response->json('queues'))->firstWhere('key', $current->doctor_id);
        $this->assertSame('A-001', $queue['serving']);
        $this->assertSame(['A-002'], $queue['upcoming']);
        $this->assertSame(1, $queue['waiting']);
        $response->assertDontSee('patient_id')->assertDontSee('Private medical detail')->assertDontSee('patient@mediora.test');
        $current->update(['status' => 'completed']);
        app(QueueService::class)->callNext($current->doctor);
        $queue = collect($this->getJson('/queue-display/data')->json('queues'))->firstWhere('key', $current->doctor_id);
        $this->assertSame('A-002', $queue['serving']);
    }

    public function test_analytics_filters_dates_and_uses_only_measured_waits(): void
    {
        $this->ticket(['status' => 'completed', 'checked_in_at' => now()->subMinutes(20), 'called_at' => now()->subMinutes(10)]);
        $this->ticket(['number' => 2, 'status' => 'cancelled', 'payment_status' => 'refunded']);
        $this->ticket(['number' => 3, 'status' => 'completed', 'fee' => 200000]);
        $this->ticket(['number' => 1, 'date' => today()->subDay(), 'status' => 'completed']);
        $this->actingAs($this->user('staff'))->get('/admin/analytics')->assertForbidden();
        $this->actingAs($this->user('admin'))->get('/admin/analytics?from=2026-12-07&to=2026-12-07')
            ->assertOk()->assertViewHas('total', 3)->assertViewHas('completed', 2)
            ->assertViewHas('cancelled', 1)->assertViewHas('revenue', 350000)
            ->assertViewHas('averageWait', 10.0)->assertViewHas('waitSamples', 1)
            ->assertViewHas('cancellationRate', fn ($rate) => abs($rate - 100 / 3) < 0.01)
            ->assertSee('Hospital analytics');
        $this->get('/admin/analytics?from=2026-12-06&to=2026-12-06')->assertOk()
            ->assertViewHas('averageWait', null)->assertViewHas('waitSamples', 0);
        $this->get('/admin/analytics?from=2026-12-07&to=2026-12-06')->assertSessionHasErrors('from');
    }
}
