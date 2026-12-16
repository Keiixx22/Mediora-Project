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

    /** Booking form fields the patient must now send along with the date. */
    private function form(array $extra = []): array
    {
        return $extra + [
            'date' => '2026-12-07',
            'phone' => '081234567890',
            'address' => 'Jl. Slamet Riyadi 1, Surakarta',
            'complaint' => 'Chest tightness when climbing stairs',
        ];
    }

    public function test_pages_load_for_each_role(): void
    {
        $this->get('/')->assertOk();
        foreach (['patient' => ['/my-queue', '/book/1'], 'arya' => ['/doctor'], 'staff' => ['/desk'], 'admin' => ['/desk', '/admin']] as $who => $urls) {
            foreach ($urls as $url) {
                $this->actingAs($this->user($who))->get($url)->assertOk();
            }
        }
    }

    public function test_roles_are_enforced(): void
    {
        $this->get('/desk')->assertRedirect('/?login=1');
        $this->actingAs($this->user('patient'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('staff'))->get('/admin')->assertForbidden();
    }

    public function test_booking_then_call_next_and_done(): void
    {
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form())->assertRedirect('/my-queue');
        $this->post("/book/{$doctor->id}", $this->form())->assertSessionHasErrors('booking');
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
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form());

        $other = User::create(['name' => 'B', 'email' => 'b@mediora.test', 'password' => 'password']);
        $this->actingAs($other)->post("/book/{$doctor->id}", $this->form(['phone' => '081200000001']))->assertSessionHasErrors('booking');
        $this->assertSame('2026-12-08', Doctor::find($doctor->id)->nextAvailableDate()->toDateString());
    }

    public function test_booking_form_is_prefilled_from_the_account(): void
    {
        $patient = $this->user('patient');
        $patient->update(['phone' => '6281234567890', 'address' => 'Jl. Melati 5']);
        $doctor = $this->user('arya')->doctor;

        $this->actingAs($patient)->get("/book/{$doctor->id}")
            ->assertOk()
            ->assertSee($patient->name)
            ->assertSee($patient->email)
            ->assertSee('6281234567890')
            ->assertSee('Jl. Melati 5');
    }

    public function test_booking_stores_intake_and_updates_the_account(): void
    {
        $patient = $this->user('patient');
        $doctor = $this->user('arya')->doctor;

        $this->actingAs($patient)->post("/book/{$doctor->id}", $this->form([
            'symptom_duration' => '3 days',
            'medical_history' => 'Hypertension',
            'allergies' => 'Penicillin',
            'current_medications' => 'Amlodipine 5 mg',
        ]))->assertRedirect('/my-queue');

        $a = Appointment::sole();
        $this->assertSame('Chest tightness when climbing stairs', $a->complaint);
        $this->assertSame('Penicillin', $a->allergies);
        $this->assertSame('3 days', $a->symptom_duration);
        $this->assertSame('6281234567890', $patient->fresh()->phone);
        $this->assertSame('Jl. Slamet Riyadi 1, Surakarta', $patient->fresh()->address);

        $this->actingAs($this->user('arya'))->get('/doctor/queue-data')
            ->assertJsonPath('appointments.0.allergies', 'Penicillin');
    }

    public function test_booking_requires_complaint_phone_and_address(): void
    {
        $doctor = $this->user('arya')->doctor;

        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", ['date' => '2026-12-07'])
            ->assertSessionHasErrors(['phone', 'address', 'complaint']);
        $this->assertSame(0, Appointment::count());
    }

    public function test_phone_already_used_by_another_account_is_rejected(): void
    {
        $doctor = $this->user('arya')->doctor;
        User::create(['name' => 'X', 'email' => 'x@mediora.test', 'phone' => '6281234567890', 'password' => 'password']);

        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form())
            ->assertSessionHasErrors('phone');
    }

    public function test_queue_page_shows_countdown_to_shift_start(): void
    {
        $doctor = $this->user('arya')->doctor;
        $doctor->update(['shift_start' => '09:00', 'shift_end' => '14:00']);
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form());

        $this->get('/my-queue')->assertOk()
            ->assertSee('data-countdown', false)
            ->assertSee('data-start="2026-12-07T09:00:00+07:00"', false);
    }

    public function test_turn_is_near_message_is_hidden_until_shift_starts(): void
    {
        $doctor = $this->user('arya')->doctor;
        $doctor->update(['shift_start' => '09:00', 'shift_end' => '14:00']);
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form());

        $this->get('/my-queue')->assertSee('data-near-msg hidden>', false);

        $this->travelTo('2026-12-07 10:00:00');
        $this->get('/my-queue')->assertSee('data-near-msg>', false)->assertDontSee('data-near-msg hidden>', false);
    }

    public function test_patient_can_download_own_ticket_as_pdf(): void
    {
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form());
        $a = Appointment::sole();

        $response = $this->get("/appointments/{$a->id}/ticket")->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('mediora-ticket-A-001.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_ticket_is_private_and_not_available_when_cancelled(): void
    {
        $doctor = $this->user('arya')->doctor;
        $patient = $this->user('patient');
        $this->actingAs($patient)->post("/book/{$doctor->id}", $this->form());
        $a = Appointment::sole();

        $other = User::create(['name' => 'B', 'email' => 'b@mediora.test', 'password' => 'password']);
        $this->actingAs($other)->get("/appointments/{$a->id}/ticket")->assertForbidden();

        $a->update(['status' => 'cancelled']);
        $this->actingAs($patient)->get("/appointments/{$a->id}/ticket")->assertNotFound();
    }
}
