<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MedioraTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-07 07:00:00'); // a Monday
        Notification::fake();
        $this->seed();
    }

    private function user(string $name): User
    {
        return User::where('email', "$name@mediora.test")->firstOrFail();
    }

    public function test_pages_load_for_each_role(): void
    {
        $this->get('/')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register')->assertOk();
        foreach (['patient' => ['/my-queue', '/book/1'], 'arya' => ['/doctor'], 'staff' => ['/desk'], 'admin' => ['/desk', '/admin']] as $who => $urls) {
            foreach ($urls as $url) {
                $this->actingAs($this->user($who))->get($url)->assertOk();
            }
        }
    }

    public function test_roles_are_enforced(): void
    {
        $this->get('/desk')->assertRedirect('/login');
        $this->actingAs($this->user('patient'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('staff'))->get('/admin')->assertForbidden();
    }

    public function test_booking_then_call_next_and_done(): void
    {
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", ['date' => '2026-12-07'])->assertRedirect('/my-queue');
        $this->post("/book/{$doctor->id}", ['date' => '2026-12-07'])->assertSessionHasErrors('booking');
        $a = Appointment::sole();
        $this->assertSame('A-001', $a->code());
        $this->get('/my-queue')->assertOk()->assertSee('A-001');

        $this->actingAs($this->user('arya'))->post('/doctor/next');
        $this->assertSame('in_consultation', $a->fresh()->status);
        $this->post("/doctor/appointments/{$a->id}", ['status' => 'completed']);
        $this->assertSame('completed', $a->fresh()->status);
    }

    public function test_full_day_rejects_booking_and_offers_next_date(): void
    {
        $doctor = $this->user('arya')->doctor;
        $doctor->update(['shift_start' => '08:00', 'shift_end' => '09:00', 'minutes_per_patient' => 60]);
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", ['date' => '2026-12-07']);

        $other = User::create(['name' => 'B', 'email' => 'b@mediora.test', 'password' => 'password']);
        $this->actingAs($other)->post("/book/{$doctor->id}", ['date' => '2026-12-07'])->assertSessionHasErrors('booking');
        $this->assertSame('2026-12-08', Doctor::find($doctor->id)->nextAvailableDate()->toDateString());
    }
}
