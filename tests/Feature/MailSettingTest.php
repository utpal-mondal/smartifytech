<?php

namespace Tests\Feature;

use App\Mail\ContactFormSubmitted;
use App\Mail\RegistrationSuccess;
use App\Models\MailLog;
use App\Models\User;
use App\Services\MailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MailSettingTest extends TestCase
{
    use RefreshDatabase;

    private array $contact = [
        'name' => 'Test', 'email' => 'visitor@example.com', 'phone' => '1234567',
        'subject' => 'Hello', 'message' => 'Hi',
    ];

    private function breakSmtp(): void
    {
        // Nothing listens on port 1, so the connection is refused immediately.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
    }

    private function registration(): array
    {
        $data = array_fill_keys([
            'company_name', 'phone', 'type_of_business', 'legal_entity', 'ceo_name', 'invoice_address',
            'company_reg_no', 'vat_reg_no', 'bank_name', 'iban', 'bank_address', 'swift', 'country_of_bank',
            'account_holder', 'bank_phone', 'trader1_name', 'trader1_phone',
        ], 'test');
        foreach (['company_incorporation_cert', 'vat_cert', 'completed_refs', 'bank_details_cert', 'utility_bill_copy', 'director_id_doc'] as $field) {
            $data[$field] = UploadedFile::fake()->create("$field.pdf", 1, 'application/pdf');
        }

        return $data + [
            'email' => 'partner@example.com', 'partner_type' => 'client', 'trader1_email' => 'trader@example.com',
            'num_employees' => 5, 'date_registration' => '2020-01-01', 'email_orders' => 'yes', 'phone_orders' => 'no',
            'telephone_orders' => 'no', 'whatsapp_orders' => 'no', 'agree_terms' => 'yes',
        ];
    }

    private function user(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user;
    }

    public function test_contact_mail_is_sent_when_on(): void
    {
        Mail::fake();
        $this->post('/contact', $this->contact)->assertSessionHas('success');
        Mail::assertSent(ContactFormSubmitted::class);
        $this->assertDatabaseCount('mail_logs', 0);
    }

    public function test_contact_succeeds_and_logs_when_smtp_fails(): void
    {
        $this->breakSmtp();
        $this->post('/contact', $this->contact)->assertRedirect(route('contact'))
            ->assertSessionHas('success')->assertSessionMissing('error');
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseHas('mail_logs', ['type' => 'Contact form', 'status' => MailLog::FAILED]);
    }

    public function test_contact_does_not_send_when_off(): void
    {
        Mail::fake();
        app(MailService::class)->setEnabled(false);
        $this->post('/contact', $this->contact)->assertSessionHas('success');
        Mail::assertNothingSent();
        $this->assertDatabaseCount('contacts', 1);
        $this->assertDatabaseHas('mail_logs', ['status' => MailLog::SKIPPED]);
    }

    public function test_registration_mail_is_sent_when_on(): void
    {
        Storage::fake('public');
        Mail::fake();
        $this->post('/register', $this->registration())->assertRedirect('/')
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'email has been sent'));
        Mail::assertSent(RegistrationSuccess::class);
    }

    public function test_registration_succeeds_and_logs_when_smtp_fails(): void
    {
        Storage::fake('public');
        $this->breakSmtp();
        $this->post('/register', $this->registration())->assertRedirect('/')
            ->assertSessionHas('success', fn ($m) => ! str_contains($m, 'email has been sent'));
        $this->assertDatabaseCount('registrations', 1);
        $this->assertDatabaseHas('mail_logs', ['type' => 'Registration', 'status' => MailLog::FAILED]);
    }

    public function test_password_reset_shows_no_error_when_smtp_fails(): void
    {
        $this->breakSmtp();
        $user = $this->user('superadmin');
        $this->post('/password/email', ['email' => $user->email])->assertRedirect()
            ->assertSessionHas('status')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('mail_logs', ['type' => 'Password reset', 'status' => MailLog::FAILED]);
    }

    public function test_superadmin_can_toggle_mail_and_see_the_log(): void
    {
        MailLog::create(['type' => 'Contact form', 'recipient' => 'a@example.com', 'status' => 'failed', 'error' => 'SMTP <b>broke</b>']);
        $this->actingAs($this->user('superadmin'));

        $this->get('/admin/mail-settings')->assertOk()->assertSee('SMTP <b>broke</b>')->assertSee('Turn mail off');
        $this->post('/admin/mail-settings', ['enabled' => 0])->assertRedirect(route('admin.mail-settings'));
        $this->assertFalse(app(MailService::class)->isEnabled());
        $this->get('/admin/mail-settings')->assertSee('Turn mail on');
        $this->post('/admin/mail-settings', ['enabled' => 1]);
        $this->assertTrue(app(MailService::class)->isEnabled());
    }

    public function test_others_cannot_open_mail_settings(): void
    {
        $this->get('/admin/mail-settings')->assertRedirect();
        $this->actingAs($this->user('user'));
        $this->get('/admin/mail-settings')->assertForbidden();
        $this->post('/admin/mail-settings', ['enabled' => 0])->assertForbidden();
    }
}
