<?php

namespace Tests\Feature\Security;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\SecurityFixtures;
use Tests\TestCase;

class InquiryAuthorizationTest extends TestCase
{
    use RefreshDatabase, SecurityFixtures;

    public static function roles(): array
    {
        return [[null, 302], ['member', 403], ['support', 403], ['admin', 302], ['super_admin', 302]];
    }

    #[DataProvider('roles')]
    public function test_single_and_bulk_deletion_obey_the_same_policy(?string $role, int $status): void
    {
        $single = $this->inquiry();
        $bulk = $this->inquiry();
        if ($role !== null) {
            $this->actingAs($this->account($role));
        }
        $this->delete('/admin/inquiries/'.$single->id)->assertStatus($status);
        $this->delete('/admin/inquiries/bulk-delete', ['selected_inquiries' => [$bulk->id]])->assertStatus($status);
        $allowed = in_array($role, ['admin', 'super_admin'], true);
        $this->assertSame(! $allowed, $single->fresh() !== null);
        $this->assertSame(! $allowed, $bulk->fresh() !== null);
    }

    public static function invalidSelections(): array
    {
        return [[null], [[]], ['1'], [['bad']], [[-1]], [[999999]], [[1, 1]], [[['id' => 1]]], [array_fill(0, 101, 1)]];
    }

    #[DataProvider('invalidSelections')]
    public function test_invalid_bulk_requests_never_delete_records(mixed $selection): void
    {
        $inquiry = $this->inquiry();
        $this->actingAs($this->account())->deleteJson('/admin/inquiries/bulk-delete', ['selected_inquiries' => $selection])->assertUnprocessable();
        $this->assertNotNull($inquiry->fresh());
    }

    public function test_support_can_view_update_and_reply_but_cannot_delete(): void
    {
        $inquiry = $this->inquiry();
        $this->actingAs($this->account(User::ROLE_SUPPORT))->get('/admin/inquiries/'.$inquiry->id)->assertOk();
        $this->patch('/admin/inquiries/'.$inquiry->id.'/status', ['status' => 'in_progress'])->assertSessionHasNoErrors();
        $this->patch('/admin/inquiries/'.$inquiry->id.'/reply', ['reply_subject' => 'Response', 'reply_message' => 'A valid response', 'send_email' => false])->assertSessionHasNoErrors();
        $this->assertSame('replied', $inquiry->fresh()->status);
        $this->deleteJson('/admin/inquiries/'.$inquiry->id)->assertForbidden();
    }
}
