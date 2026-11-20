<?php

namespace Tests\Feature\Security;

use App\Http\Middleware\VerifyCsrfToken;
use App\Mail\NewInquiryMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class InquiryAndDiagnosticsTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    private function payload(): array
    {
        return ['name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Request', 'message' => 'Please contact me.'];
    }

    public function test_valid_contact_is_saved_and_notification_is_faked(): void
    {
        $this->post('/contact', $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inquiries', 1);
        Mail::assertSent(NewInquiryMail::class, fn ($mail) => $mail->hasTo('admin@example.test'));
    }

    public function test_invalid_and_header_injection_requests_are_rejected(): void
    {
        $this->postJson('/contact', array_merge($this->payload(), ['email' => 'invalid', 'message' => str_repeat('x', 5001)]))
            ->assertUnprocessable()->assertJsonValidationErrors(['email', 'message']);
        $this->postJson('/contact', array_merge($this->payload(), ['subject' => "Request\r\nBcc: victim@example.test"]))
            ->assertUnprocessable()->assertJsonValidationErrors('subject');
        $this->assertDatabaseCount('inquiries', 0);
        Mail::assertNothingSent();
    }

    public function test_email_addresses_with_control_characters_are_rejected_in_public_and_password_flows(): void
    {
        foreach (["visitor\r\n@example.test", "\"visitor\r\n\"@example.test", "visitor\x00@example.test"] as $email) {
            $this->postJson('/contact', array_merge($this->payload(), ['email' => $email]))->assertUnprocessable()->assertJsonValidationErrors('email');
            $this->postJson('/forgot-password', ['email' => $email])->assertUnprocessable()->assertJsonValidationErrors('email');
        }
        $this->assertDatabaseCount('inquiries', 0);
        Mail::assertNothingSent();
    }

    public function test_reply_to_legacy_unsafe_email_is_saved_but_never_sent(): void
    {
        $inquiry = $this->inquiry(['email' => "visitor\r\n@example.test"]);
        $this->actingAs($this->account())->patch('/admin/inquiries/'.$inquiry->id.'/reply', [
            'reply_message' => 'A safe saved reply', 'send_email' => true,
        ])->assertSessionHas('error');
        $this->assertSame('A safe saved reply', $inquiry->fresh()->reply_message);
        $this->assertFalse($inquiry->fresh()->reply_sent);
        Mail::assertNothingSent();
    }

    public function test_public_inquiries_are_limited_to_ten_per_minute(): void
    {
        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->post('/contact', $this->payload())->assertSessionHasNoErrors();
        }
        $this->postJson('/contact', $this->payload())->assertTooManyRequests();
        $this->assertDatabaseCount('inquiries', 10);
        Mail::assertSent(NewInquiryMail::class, 10);
    }

    public function test_product_inquiries_require_an_active_product(): void
    {
        $product = $this->product(['is_active' => false]);
        $this->postJson('/inquiry/product/'.$product->slug, $this->payload())->assertNotFound();
        $this->assertDatabaseCount('inquiries', 0);
        $product->update(['is_active' => true]);
        $this->post('/inquiry/product/'.$product->slug, $this->payload())->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inquiries', ['product_id' => $product->id, 'type' => 'product']);
    }

    public function test_csrf_is_required_for_contact_and_authenticated_bulk_deletion(): void
    {
        $this->app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends VerifyCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        });
        $this->withSession(['_token' => 'isolated-test-csrf-token']);
        $this->post('/contact', $this->payload())->assertStatus(419);
        $inquiry = $this->inquiry();
        $this->actingAs($this->account())->delete('/admin/inquiries/bulk-delete', ['selected_inquiries' => [$inquiry->id]])->assertStatus(419);
        $this->assertNotNull($inquiry->fresh());
        $this->post('/contact', array_merge($this->payload(), ['_token' => 'isolated-test-csrf-token']))->assertRedirect();
        Mail::assertSent(NewInquiryMail::class, 1);
    }

    public function test_mail_failure_is_saved_without_provider_details_or_customer_data_in_logs(): void
    {
        Log::spy();
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('sensitive-provider-error@example.test'));
        $this->post('/contact', $this->payload())->assertSessionHas('success');
        $this->assertDatabaseHas('inquiries', ['notify_sent' => false, 'notify_error' => 'Mail delivery failed.']);
        Log::shouldHaveReceived('error')->once()->withArgs(fn ($message) => ! str_contains($message, 'sensitive-provider-error') && ! str_contains($message, 'visitor@example.test'));
    }

    public function test_diagnostic_mail_errors_do_not_expose_provider_exception_details(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('sensitive-provider-credential'));
        $this->actingAs($this->account(User::ROLE_SUPER_ADMIN))->post('/admin/test-email/send')
            ->assertSessionHas('error', fn ($message) => ! str_contains($message, 'sensitive-provider-credential'));
    }

    public function test_diagnostic_page_does_not_contain_smtp_credentials(): void
    {
        config(['mail.mailers.smtp.username' => 'sensitive-smtp-user', 'mail.mailers.smtp.password' => 'sensitive-smtp-password', 'mail.mailers.smtp.host' => 'private-smtp-host']);
        $this->actingAs($this->account(User::ROLE_SUPER_ADMIN))->get('/admin/test-email')->assertOk()
            ->assertDontSee('sensitive-smtp-user')->assertDontSee('sensitive-smtp-password')->assertDontSee('private-smtp-host');
        $this->get('/admin/system-health')->assertOk()->assertDontSee('sensitive-smtp-user')->assertDontSee('sensitive-smtp-password');
    }

    public function test_security_and_private_cache_headers_are_present(): void
    {
        $this->get('/login')->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_database_exception_logging_omits_sql_bindings_and_provider_details(): void
    {
        Log::spy();
        report(new \Illuminate\Database\QueryException('sqlite', 'insert into inquiries (message) values (?)', ['private-customer-message'], new \PDOException('private-database-detail')));
        Log::shouldHaveReceived('error')->once()->withArgs(function ($message, $context) {
            $log = json_encode([$message, $context]);

            return ! str_contains($log, 'private-customer-message') && ! str_contains($log, 'private-database-detail') && ! str_contains($log, 'insert into');
        });
    }

    public function test_inquiry_html_is_escaped_in_the_admin_view_and_mail(): void
    {
        $inquiry = $this->inquiry(['message' => '<script>alert(1)</script>']);
        $this->actingAs($this->account())->get('/admin/inquiries/'.$inquiry->id)->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
        $html = (new NewInquiryMail($inquiry))->render();
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
    }
}
