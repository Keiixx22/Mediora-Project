<?php

namespace Tests\Feature;

use App\Jobs\SendWhatsAppAlert;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\ConsultationResult;
use App\Notifications\QueueMessage;
use App\Services\QueueService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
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

    public function test_hospital_landing_connects_patients_to_booking_and_staff_to_the_display(): void
    {
        $doctor = $this->user('arya')->doctor;
        $this->get(route('landing'))->assertOk()
            ->assertSee('href="#directory"', false)
            ->assertSee(route('doctors.show', $doctor))
            ->assertSee(route('book', $doctor))
            ->assertSee(route('queue'))
            ->assertSee('id="login-modal"', false);

        $this->actingAs($this->user('patient'))->get(route('landing'))->assertOk()
            ->assertSee(route('book', $doctor))
            ->assertSee(route('profile'))
            ->assertSee(route('queue'))
            ->assertDontSee('id="login-modal"', false);

        $this->actingAs($this->user('staff'))->get(route('landing'))->assertOk()
            ->assertSee(route('queue-display'))
            ->assertDontSee(route('queue'))
            ->assertDontSee(route('book', $doctor));
    }

    public function test_whatsapp_requires_a_token_and_explicit_booking_consent(): void
    {
        Queue::fake();
        $this->actingAs($this->user('patient'))->get('/book/1')->assertDontSee('name="whatsapp"', false);
        config(['mediora.fonnte_token' => 'test-token']);
        $this->get('/book/1')->assertSee('name="whatsapp"', false);
        $this->post('/book/1', $this->form())->assertRedirect('/my-queue');
        Queue::assertNothingPushed();
    }

    public function test_whatsapp_confirmation_reminder_and_cancellation(): void
    {
        config(['mediora.fonnte_token' => 'test-token']);
        Queue::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form([
            'whatsapp' => '1', 'date' => '2026-12-08',
        ]))->assertRedirect('/my-queue');
        $ticket = Appointment::sole();
        $queue = app(QueueService::class);
        Queue::assertPushed(SendWhatsAppAlert::class, fn ($job) => $job->event === 'reminder'
            && $job->delay->equalTo('2026-12-08 07:00'));
        $jobs = Queue::pushed(SendWhatsAppAlert::class);
        $jobs->firstWhere('event', 'confirmed')->handle($queue);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'test-token')
            && $request['target'] === '6281234567890'
            && str_contains($request['message'], 'A-001')
            && ! str_contains($request['message'], 'Chest'));
        $this->travelTo('2026-12-08 07:00:00');
        $jobs->firstWhere('event', 'reminder')->handle($queue);
        Http::assertSent(fn ($request) => str_contains($request['message'], '08:00 WIB'));
        $queue->cancel($ticket);
        $jobs->firstWhere('event', 'reminder')->handle($queue);
        Queue::pushed(SendWhatsAppAlert::class)->firstWhere('event', 'cancelled')->handle($queue);
        Http::assertSentCount(3);
    }

    public function test_whatsapp_queue_alerts_follow_live_positions_once(): void
    {
        config(['mediora.fonnte_token' => 'test-token']);
        Queue::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $queue = app(QueueService::class);
        $doctor = $this->user('arya')->doctor;
        foreach (range(1, 4) as $i) {
            $patient = User::create(['name' => "Test $i", 'email' => "test$i@example.test", 'password' => 'test']);
            $queue->book($doctor, $patient, today());
        }
        $this->actingAs($this->user('patient'))->post("/book/{$doctor->id}", $this->form(['whatsapp' => '1']))->assertRedirect('/my-queue');
        Queue::assertPushed(SendWhatsAppAlert::class, 1);
        $this->travelTo('2026-12-07 08:00:00');
        for ($i = 1; $i <= 4; $i++) {
            $queue->callNext($doctor)->update(['status' => 'completed']);
            $queue->sendAlerts($doctor);
            $queue->sendAlerts($doctor);
            if ($i === 1) {
                Queue::pushed(SendWhatsAppAlert::class)->firstWhere('event', 'near')->handle($queue);
                Http::assertSent(fn ($request) => str_contains($request['message'], 'ahead of you: 3'));
            }
        }
        Queue::pushed(SendWhatsAppAlert::class)->firstWhere('event', 'next')->handle($queue);
        $ticket = $queue->callNext($doctor);
        $jobs = Queue::pushed(SendWhatsAppAlert::class);
        $this->assertSame(['confirmed', 'near', 'next', 'called'], $jobs->pluck('event')->all());
        $jobs->firstWhere('event', 'next')->handle($queue);
        $jobs->firstWhere('event', 'called')->handle($queue);
        $ticket->patient->update(['phone' => '6281234567899']);
        $jobs->firstWhere('event', 'called')->handle($queue);
        Http::assertSentCount(3);
    }

    public function test_fonnte_rejection_fails_the_job_but_preserves_the_booking(): void
    {
        config(['mediora.fonnte_token' => 'test-token']);
        Queue::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => false])]);
        $this->actingAs($this->user('patient'))->post('/book/1', $this->form(['whatsapp' => '1']))
            ->assertRedirect('/my-queue');
        $this->assertSame('booked', Appointment::sole()->status);
        $this->expectExceptionMessage('Fonnte rejected');
        Queue::pushed(SendWhatsAppAlert::class)->firstWhere('event', 'confirmed')->handle(app(QueueService::class));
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

    public function test_only_a_doctor_assigned_to_the_patient_can_read_their_history(): void
    {
        $patient = $this->user('patient');
        $doctor = $this->user('arya')->doctor;
        $doctor->appointments()->create([
            'patient_id' => $patient->id, 'date' => today(), 'number' => 1,
            'status' => 'completed', 'fee' => 0, 'diagnosis' => 'Confidential demo diagnosis',
        ]);

        $this->actingAs($this->user('nadia'))->get("/doctor/patients/{$patient->id}")->assertForbidden();
        $this->actingAs($this->user('arya'))->get("/doctor/patients/{$patient->id}")
            ->assertOk()->assertSee('Confidential demo diagnosis');
    }

    public function test_doctor_can_save_and_edit_leave_reason(): void
    {
        $doctor = $this->user('arya');
        $this->actingAs($doctor)->post('/doctor/leave', ['date' => '2026-12-08', 'reason' => 'Conference'])
            ->assertSessionHasNoErrors();
        $this->get('/doctor/settings')->assertOk()->assertSee('Conference');
        $this->post('/doctor/leave', ['date' => '2026-12-08', 'reason' => 'Family event'])
            ->assertSessionHasNoErrors();
        $this->assertSame('Family event', $doctor->doctor->leaves()->sole()->reason);
    }

    public function test_failed_walkin_does_not_create_a_patient_and_can_be_retried(): void
    {
        $doctor = $this->user('arya')->doctor;
        $data = ['doctor_id' => $doctor->id, 'name' => 'Walk-in', 'email' => 'Walkin@example.test'];
        $this->actingAs($this->user('staff'))->post('/desk/walk-in', $data + ['date' => '2026-12-13'])
            ->assertSessionHasErrors('booking');
        $this->assertDatabaseMissing('users', ['email' => 'walkin@example.test']);
        $this->assertDatabaseCount('appointments', 0);
        $this->post('/desk/walk-in', $data + ['date' => '2026-12-14'])->assertSessionHasNoErrors();
        $this->assertSame('walkin@example.test', Appointment::sole()->patient->email);
    }

    public function test_patient_in_consultation_has_no_patients_ahead_and_zero_wait(): void
    {
        $patient = $this->user('patient');
        $doctor = $this->user('arya')->doctor;
        $ticket = $doctor->appointments()->create([
            'patient_id' => $patient->id, 'date' => today(), 'number' => 1, 'status' => 'in_consultation', 'fee' => 0,
        ]);
        $this->actingAs($patient)->getJson("/appointments/{$ticket->id}/status")
            ->assertOk()->assertJson(['serving' => 'A-001', 'ahead' => 0, 'wait' => 0]);
    }

    public function test_queue_alerts_wait_until_shift_opens_and_are_only_sent_once(): void
    {
        config(['mediora.fonnte_token' => 'test-token']);
        Queue::fake();
        Http::fake(['https://api.fonnte.com/send' => Http::response(['status' => true])]);
        $patient = $this->user('patient');
        $doctor = $this->user('arya')->doctor;
        $this->actingAs($patient)->post("/book/{$doctor->id}", $this->form(['whatsapp' => '1']))
            ->assertRedirect('/my-queue');
        Notification::assertSentToTimes($patient, QueueMessage::class, 1);
        Queue::assertNotPushed(SendWhatsAppAlert::class, fn ($job) => $job->event === 'next');
        $ticket = Appointment::sole();
        $this->assertNull($ticket->next_alerted_at);
        (new SendWhatsAppAlert($ticket->id, 'next'))->handle(app(QueueService::class));
        Http::assertNothingSent();

        $this->travelTo('2026-12-07 08:00:00');
        $this->assertSame(0, $this->artisan('queue:shift-alerts'));
        $this->assertSame(0, $this->artisan('queue:shift-alerts'));
        Notification::assertSentToTimes($patient, QueueMessage::class, 2);
        Queue::assertPushed(SendWhatsAppAlert::class, fn ($job) => $job->event === 'next');
        $this->assertSame(1, Queue::pushed(SendWhatsAppAlert::class)->where('event', 'next')->count());
        $this->assertNotNull($ticket->fresh()->next_alerted_at);
        Queue::pushed(SendWhatsAppAlert::class)->firstWhere('event', 'next')->handle(app(QueueService::class));
        Http::assertSentCount(1);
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
