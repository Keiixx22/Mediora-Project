<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\ConsultationResult;
use App\Services\QueueService;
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
        // Reload the database's default patient role before the role middleware runs.
        $this->actingAs($other->refresh())->post("/book/{$doctor->id}", $this->form(['phone' => '081200000001']))->assertSessionHasErrors('booking');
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

    public function test_availability_skips_leave_and_ignores_cancelled_slots_in_two_queries(): void
    {
        $doctor = $this->user('arya')->doctor;
        $doctor->update(['shift_start' => '08:00', 'shift_end' => '09:00', 'minutes_per_patient' => 60]);
        $doctor->leaves()->create(['date' => today()]);
        $doctor->appointments()->create([
            'patient_id' => $this->user('patient')->id, 'date' => today()->addDay(),
            'number' => 1, 'status' => 'cancelled', 'fee' => 0,
        ]);

        $this->expectsDatabaseQueryCount(2);
        $this->assertSame('2026-12-08', $doctor->nextAvailableDate()?->toDateString());
    }

    public function test_queue_positions_are_batched_and_isolated_by_day(): void
    {
        $doctor = $this->user('arya')->doctor;
        $patient = $this->user('patient');
        $other = User::create(['name' => 'Other', 'email' => 'other@example.test', 'password' => 'password']);
        foreach (['in_consultation', 'cancelled', 'checked_in'] as $index => $status) {
            $doctor->appointments()->create([
                'patient_id' => $other->id, 'date' => today(), 'number' => $index + 1, 'status' => $status, 'fee' => 0,
            ]);
        }
        foreach ([today(), today()->addDay()] as $day) {
            $doctor->appointments()->create([
                'patient_id' => $patient->id, 'date' => $day, 'number' => 4, 'status' => 'booked', 'fee' => 0,
            ]);
        }
        $tickets = $patient->appointments()->with('doctor')->orderBy('date')->get();
        $this->actingAs($patient)->get('/my-queue')->assertOk()->assertSee('data-f="serving">A-001', false);
        $this->getJson("/appointments/{$tickets[0]->id}/status")->assertOk()
            ->assertJson(['serving' => 'A-001', 'ahead' => 2, 'wait' => 60]);
        $this->actingAs($other->refresh())->getJson("/appointments/{$tickets[0]->id}/status")->assertForbidden();

        $this->expectsDatabaseQueryCount(1);
        $positions = app(QueueService::class)->positions($tickets);
        $this->assertSame([2, 0], $positions->pluck('ahead')->all());
        $this->assertSame(['A-001', '-'], $positions->pluck('serving')->all());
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

    private const RECORD = [
        'consultation_notes' => 'Mild chest pain on exertion',
        'diagnosis' => 'Stable angina',
        'prescription' => 'Aspirin 80 mg once daily',
    ];

    /** Patient books today, doctor calls them in. Leaves the doctor logged in. */
    private function startVisit(): Appointment
    {
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form());
        $a = Appointment::sole();
        $this->actingAs($this->user('arya'))->post('/doctor/next');

        return $a;
    }

    public function test_result_is_emailed_when_visit_is_marked_done(): void
    {
        $a = $this->startVisit();
        $patient = $this->user('patient');

        $this->post("/doctor/appointments/{$a->id}/notes", self::RECORD);
        Notification::assertNotSentTo($patient, ConsultationResult::class); // visit not finished yet

        $this->post("/doctor/appointments/{$a->id}", ['status' => 'completed']);
        Notification::assertSentTo($patient, ConsultationResult::class, fn ($n) => $n->updated === false);
        $this->assertNotNull($a->fresh()->result_sent_at);
    }

    public function test_notes_saved_after_done_are_emailed_and_later_edits_are_marked_updated(): void
    {
        $a = $this->startVisit();
        $patient = $this->user('patient');

        $this->post("/doctor/appointments/{$a->id}", ['status' => 'completed']);
        Notification::assertNotSentTo($patient, ConsultationResult::class); // nothing written yet

        $this->post("/doctor/appointments/{$a->id}/notes", self::RECORD);
        Notification::assertSentToTimes($patient, ConsultationResult::class, 1);

        $this->post("/doctor/appointments/{$a->id}/notes", ['diagnosis' => 'Stable angina, controlled'] + self::RECORD);
        Notification::assertSentToTimes($patient, ConsultationResult::class, 2);
        Notification::assertSentTo($patient, ConsultationResult::class, fn ($n) => $n->updated === true);
    }

    public function test_patient_sees_result_only_after_visit_is_done(): void
    {
        $a = $this->startVisit();
        $this->post("/doctor/appointments/{$a->id}/notes", self::RECORD);

        $this->actingAs($this->user('patient'))->get('/my-queue')->assertOk()->assertDontSee('Stable angina');

        $this->actingAs($this->user('arya'))->post("/doctor/appointments/{$a->id}", ['status' => 'completed']);
        $this->actingAs($this->user('patient'))->get('/my-queue')->assertOk()
            ->assertSee('Stable angina')
            ->assertSee('Aspirin 80 mg once daily')
            ->assertSee("/appointments/{$a->id}/result", false);
    }

    public function test_result_pdf_download_is_private_and_needs_a_finished_visit(): void
    {
        $a = $this->startVisit();
        $this->post("/doctor/appointments/{$a->id}/notes", self::RECORD);

        $this->actingAs($this->user('patient'))->get("/appointments/{$a->id}/result")->assertNotFound(); // not done yet

        $this->actingAs($this->user('arya'))->post("/doctor/appointments/{$a->id}", ['status' => 'completed']);

        $response = $this->actingAs($this->user('patient'))->get("/appointments/{$a->id}/result")->assertOk();
        $this->assertStringContainsString('application/pdf', $response->headers->get('content-type'));
        $this->assertStringContainsString('mediora-result-A-001.pdf', $response->headers->get('content-disposition'));
        $this->assertStringStartsWith('%PDF', $response->getContent());

        $other = User::create(['name' => 'B', 'email' => 'b@mediora.test', 'password' => 'password']);
        $this->actingAs($other)->get("/appointments/{$a->id}/result")->assertForbidden();
    }

    public function test_result_email_carries_the_pdf_attachment(): void
    {
        $a = $this->startVisit();
        $a->update(self::RECORD + ['status' => 'completed']);
        $patient = $this->user('patient');

        $mail = (new ConsultationResult($a->fresh()))->toMail($patient);

        $this->assertCount(1, $mail->rawAttachments);
        $this->assertSame('mediora-result-A-001.pdf', $mail->rawAttachments[0]['name']);
        $this->assertStringStartsWith('%PDF', $mail->rawAttachments[0]['data']);
    }

    public function test_doctor_sees_intake_form_of_upcoming_bookings(): void
    {
        $doctor = $this->user('arya')->doctor;
        $date = collect(range(1, 14))->map(fn ($i) => today()->addDays($i))->first(fn ($d) => $doctor->worksOn($d));

        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form([
            'date' => $date->toDateString(),
            'allergies' => 'Penicillin',
        ]))->assertRedirect('/my-queue');

        $this->actingAs($this->user('arya'))->get('/doctor')->assertOk()
            ->assertSee('Chest tightness when climbing stairs')
            ->assertSee('Penicillin');
    }
}
