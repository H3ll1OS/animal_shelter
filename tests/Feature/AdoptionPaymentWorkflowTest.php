<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\AdoptionPaymentSubmission;
use App\Models\Pet;
use App\Models\User;
use App\Notifications\AdoptionApprovedNotification;
use App\Services\AdoptionDecisionService;
use App\Services\Reports\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AdoptionPaymentWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_applications_are_free_and_only_approval_creates_the_fee(): void
    {
        $admin = $this->admin();
        [$adoption, $pet] = $this->application();

        $this->assertDatabaseMissing('adoption_payments', ['adoption_id' => $adoption->id]);
        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/reject")
            ->assertRedirect(route('admin.adoptions.index'));
        $this->assertDatabaseMissing('adoption_payments', ['adoption_id' => $adoption->id]);

        [$approved, $approvedPet] = $this->application();
        $this->actingAs($admin)->post("/admin/adoptions/{$approved->id}/approve")
            ->assertSessionHas('success');

        $this->assertDatabaseHas('adoption_payments', [
            'adoption_id' => $approved->id,
            'amount' => '500.00',
            'currency' => 'PHP',
            'status' => 'Unpaid',
        ]);
        $this->assertSame('Available', $pet->fresh()->status);
        $this->assertSame('Pending', $approvedPet->fresh()->status);
        $this->assertSame('Approved', $approved->fresh()->status);
    }

    public function test_approval_notifies_the_applicant_that_the_fee_is_due(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $admin = $this->admin();
        [$adoption] = $this->application();

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/approve");

        Notification::assertSentOnDemand(AdoptionApprovedNotification::class);
    }

    public function test_approved_applicant_sees_the_configured_gcash_destination_and_payment_reference(): void
    {
        config([
            'adoption.payment_method' => [
                'name' => 'GCash',
                'account_name' => 'Animal Shelter',
                'account_number' => '09091114456',
            ],
        ]);
        [$adoption] = $this->approvedApplication();

        $this->actingAs($adoption->user)
            ->get('/account/adoptions')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Frontend/MyAdoptions')
                ->where('paymentMethod.account_name', 'Animal Shelter')
                ->where('paymentMethod.account_number', '09091114456')
                ->where('adoptions.0.payment.status', 'Unpaid'));
    }

    public function test_applicant_receipt_is_private_and_duplicate_pending_submissions_are_blocked(): void
    {
        Storage::fake('local');
        [$adoption] = $this->approvedApplication();
        $owner = $adoption->user;
        $receipt = UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf');

        $this->actingAs($owner)->post("/account/adoptions/{$adoption->id}/payment", ['receipt' => $receipt])
            ->assertSessionHas('success');
        $payment = $adoption->payment()->firstOrFail();
        $submission = $payment->latestSubmission;

        $this->assertSame('Pending Verification', $payment->fresh()->status);
        Storage::disk('local')->assertExists($submission->receipt_path);
        $this->assertDatabaseHas('adoption_payment_submissions', [
            'adoption_payment_id' => $payment->id,
            'status' => 'Pending Verification',
        ]);

        $this->actingAs($owner)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('second.pdf', 100, 'application/pdf'),
            'status' => 'Verified',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('adoption_payment_submissions', 1);
        $this->assertSame('Pending Verification', $payment->fresh()->status);

        $otherUser = User::factory()->create(['role' => 'user', 'status' => 'Active']);
        $this->actingAs($otherUser)
            ->get("/account/adoption-payment-submissions/{$submission->id}/receipt")
            ->assertNotFound();
        $this->actingAs($otherUser)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('other.pdf', 100, 'application/pdf'),
        ])->assertNotFound();
    }

    public function test_receipt_cannot_be_submitted_before_approval(): void
    {
        Storage::fake('local');
        [$adoption] = $this->application();

        $this->actingAs($adoption->user)
            ->post("/account/adoptions/{$adoption->id}/payment", [
                'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
            ])->assertUnprocessable();

        $this->assertDatabaseMissing('adoption_payments', ['adoption_id' => $adoption->id]);
        $this->assertDatabaseCount('adoption_payment_submissions', 0);
    }

    public function test_receipts_must_use_an_allowed_file_type_and_size(): void
    {
        Storage::fake('local');
        [$adoption] = $this->approvedApplication();

        $this->actingAs($adoption->user)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('receipt.txt', 10, 'text/plain'),
        ])->assertSessionHasErrors('receipt');
        $this->actingAs($adoption->user)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('large.pdf', 5121, 'application/pdf'),
        ])->assertSessionHasErrors('receipt');

        $this->assertDatabaseCount('adoption_payment_submissions', 0);
        $this->assertSame('Unpaid', $adoption->payment->fresh()->status);
    }

    public function test_admin_verification_is_one_time_and_finalizes_the_pet(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        [$adoption, $pet] = $this->approvedApplication();
        $submission = $this->submitReceipt($adoption);
        $this->actingAs($admin)
            ->get("/admin/adoption-payment-submissions/{$submission->id}/receipt")
            ->assertOk();

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/verify")
            ->assertSessionHas('success');

        $this->assertSame('Verified', $adoption->payment->fresh()->status);
        $this->assertSame($admin->id, $adoption->payment->fresh()->verified_by);
        $this->assertNotNull($adoption->payment->fresh()->verified_at);
        $this->assertSame('Verified', $submission->fresh()->status);
        $this->assertSame('Adopted', $pet->fresh()->status);
        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/verify")
            ->assertSessionHas('error');
    }

    public function test_unpaid_application_cannot_be_marked_verified_without_a_receipt(): void
    {
        $admin = $this->admin();
        [$adoption] = $this->approvedApplication();

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/verify")
            ->assertSessionHas('error');

        $this->assertSame('Unpaid', $adoption->payment->fresh()->status);
        $this->assertNull($adoption->payment->fresh()->verified_at);
    }

    public function test_admin_pet_updates_cannot_release_or_finalize_an_unpaid_approved_adoption(): void
    {
        $admin = $this->admin();
        [$adoption, $pet] = $this->approvedApplication();
        $data = [
            'name' => $pet->name,
            'species' => $pet->species,
            'age' => $pet->age ?? 0,
            'gender' => $pet->gender,
            'size' => $pet->size,
            'status' => 'Adopted',
            'date_received' => now()->toDateString(),
        ];

        $this->actingAs($admin)->put("/admin/pets/{$pet->id}", $data)
            ->assertSessionHasErrors('status');
        $this->assertSame('Pending', $pet->fresh()->status);

        $token = $admin->issueApiToken();
        $this->withToken($token)->putJson("/api/mobile/pets/{$pet->id}", [
            ...$data,
            'status' => 'Available',
        ])->assertUnprocessable();
        $this->assertSame('Pending', $pet->fresh()->status);
        $this->assertSame('Unpaid', $adoption->payment->fresh()->status);
    }

    public function test_rejected_receipt_keeps_history_and_allows_corrected_resubmission(): void
    {
        Storage::fake('local');
        $admin = $this->admin();
        [$adoption] = $this->approvedApplication();
        $firstSubmission = $this->submitReceipt($adoption);

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/reject")
            ->assertSessionHasErrors('rejection_reason');
        $this->assertSame('Pending Verification', $adoption->payment->fresh()->status);

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/reject", [
            'rejection_reason' => 'Receipt amount is not visible.',
        ])->assertSessionHas('success');

        $this->assertSame('Rejected', $firstSubmission->fresh()->status);
        $this->assertSame('Receipt amount is not visible.', $firstSubmission->fresh()->rejection_reason);
        $this->actingAs($adoption->user)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('corrected.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('adoption_payment_submissions', 2);
        $this->assertSame('Rejected', $firstSubmission->fresh()->status);
        $this->assertSame('Pending Verification', $adoption->payment->fresh()->status);
        $this->assertSame('Pending Verification', $adoption->payment->latestSubmission->status);
    }

    public function test_admin_without_adoption_edit_permission_cannot_review_payments(): void
    {
        $admin = $this->admin();
        [$adoption] = $this->approvedApplication();
        $this->submitReceipt($adoption);

        $permission = \App\Models\Permission::query()
            ->where('module', 'adoptions')->where('action', 'edit')->firstOrFail();
        $role = \App\Models\Role::query()->where('key', 'admin')->firstOrFail();
        $role->permissions()->detach($permission->id);

        $this->actingAs($admin)->post("/admin/adoptions/{$adoption->id}/payment/verify")
            ->assertForbidden();
        $this->assertSame('Pending Verification', $adoption->payment->fresh()->status);
    }

    public function test_only_verified_adoption_payments_are_counted_as_collections(): void
    {
        [$verified] = $this->approvedApplication();
        $verifiedPayment = $verified->payment()->firstOrFail();
        $verifiedPayment->update([
            'status' => 'Verified',
            'verified_at' => now()->subDays(2),
        ]);

        [$pending] = $this->approvedApplication();
        $pendingPayment = $pending->payment()->firstOrFail();
        $pendingPayment->update(['status' => 'Pending Verification']);
        $pendingPayment->submissions()->create([
            'receipt_path' => 'adoption-payment-receipts/pending.pdf',
            'status' => 'Pending Verification',
            'submitted_at' => now()->subDay(),
        ]);

        [$rejected] = $this->approvedApplication();
        $rejectedPayment = $rejected->payment()->firstOrFail();
        $rejectedPayment->update(['status' => 'Rejected', 'rejected_at' => now()]);
        $rejectedPayment->submissions()->create([
            'receipt_path' => 'adoption-payment-receipts/rejected.pdf',
            'status' => 'Rejected',
            'submitted_at' => now()->subDays(3),
            'rejected_at' => now(),
            'rejection_reason' => 'Unreadable',
        ]);

        $this->approvedApplication();

        $report = app(ReportService::class)->build([
            'period' => 'custom',
            'start_date' => now()->subWeek()->toDateString(),
            'end_date' => now()->toDateString(),
        ]);

        $this->assertSame(1, $report['summary']['paid_adoption_applications']);
        $this->assertSame(1, $report['summary']['unpaid_adoption_applications']);
        $this->assertSame(1, $report['summary']['pending_adoption_payment_verifications']);
        $this->assertSame(1, $report['summary']['rejected_adoption_payment_submissions']);
        $this->assertSame(500.0, $report['summary']['verified_adoption_fee_collections']);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'status' => 'Active']);
    }

    private function application(): array
    {
        $user = User::factory()->create(['role' => 'user', 'status' => 'Active']);
        $pet = Pet::create([
            'name' => 'Milo',
            'species' => 'Dog',
            'size' => 'small',
            'gender' => 'Male',
            'status' => 'Available',
        ]);
        $adoption = Adoption::create([
            'pet_id' => $pet->id,
            'user_id' => $user->id,
            'full_name' => $user->name,
            'email' => $user->email,
            'phone' => '09170000001',
            'message' => '',
            'document_path' => '[]',
            'status' => 'Pending',
        ]);

        return [$adoption, $pet];
    }

    private function approvedApplication(): array
    {
        [$adoption, $pet] = $this->application();
        $this->assertSame('approved', app(AdoptionDecisionService::class)->approve($adoption));

        return [$adoption->fresh(), $pet];
    }

    private function submitReceipt(Adoption $adoption): AdoptionPaymentSubmission
    {
        Storage::fake('local');
        $this->actingAs($adoption->user)->post("/account/adoptions/{$adoption->id}/payment", [
            'receipt' => UploadedFile::fake()->create('receipt.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        return $adoption->payment()->firstOrFail()->latestSubmission;
    }
}
