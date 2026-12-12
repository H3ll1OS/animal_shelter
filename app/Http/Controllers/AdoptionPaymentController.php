<?php

namespace App\Http\Controllers;

use App\Models\Adoption;
use App\Models\AdoptionPayment;
use App\Models\AdoptionPaymentSubmission;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class AdoptionPaymentController extends Controller
{
    public function store(Request $request, Adoption $adoption)
    {
        abort_unless((int) $request->user()->id === (int) $adoption->user_id, 404);

        $validated = $request->validate([
            'receipt' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);
        $receiptPath = $validated['receipt']->store('adoption-payment-receipts', 'local');
        if (! is_string($receiptPath)) {
            throw new \RuntimeException('The payment receipt could not be stored securely.');
        }

        try {
            $submitted = DB::transaction(function () use ($adoption, $receiptPath) {
                $lockedAdoption = Adoption::query()->lockForUpdate()->findOrFail($adoption->id);
                abort_unless($lockedAdoption->status === 'Approved', 422, 'Payment is available only for approved applications.');

                $payment = AdoptionPayment::query()
                    ->where('adoption_id', $lockedAdoption->id)
                    ->lockForUpdate()
                    ->firstOrFail();
                if (! in_array($payment->status, ['Unpaid', 'Rejected'], true)) {
                    return false;
                }

                $payment->submissions()->create([
                    'receipt_path' => $receiptPath,
                    'status' => 'Pending Verification',
                    'submitted_at' => now(),
                ]);
                $payment->update([
                    'status' => 'Pending Verification',
                    'verified_by' => null,
                    'verified_at' => null,
                    'rejected_at' => null,
                    'rejection_reason' => null,
                ]);

                return true;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($receiptPath);
            throw $exception;
        }

        if (! $submitted) {
            Storage::disk('local')->delete($receiptPath);

            return back()->with('error', 'A receipt is already awaiting verification or this payment has already been verified.');
        }

        return back()->with('success', 'Your payment receipt was submitted for verification.');
    }

    public function applicantReceipt(Request $request, AdoptionPaymentSubmission $submission)
    {
        abort_unless((int) $request->user()->id === (int) $submission->payment->adoption->user_id, 404);

        return $this->receiptResponse($submission);
    }

    public function administratorReceipt(AdoptionPaymentSubmission $submission)
    {
        return $this->receiptResponse($submission);
    }

    public function verify(Request $request, Adoption $adoption)
    {
        $verified = DB::transaction(function () use ($request, $adoption) {
            $lockedAdoption = Adoption::query()->lockForUpdate()->findOrFail($adoption->id);
            abort_unless($lockedAdoption->status === 'Approved', 422, 'Only approved applications can be paid.');

            $pet = Pet::query()->lockForUpdate()->findOrFail($lockedAdoption->pet_id);
            if ($pet->status !== 'Pending' || $pet->euthanasiaLogs()->exists()) {
                return 'pet_unavailable';
            }

            $payment = AdoptionPayment::query()
                ->where('adoption_id', $lockedAdoption->id)
                ->lockForUpdate()
                ->firstOrFail();
            $submission = $payment->submissions()->lockForUpdate()->latest('id')->first();

            if ($payment->status !== 'Pending Verification' || $submission?->status !== 'Pending Verification') {
                return false;
            }

            $verifiedAt = now();
            $payment->update([
                'status' => 'Verified',
                'verified_by' => $request->user()->id,
                'verified_at' => $verifiedAt,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);
            $submission->update([
                'status' => 'Verified',
                'verified_by' => $request->user()->id,
                'verified_at' => $verifiedAt,
                'rejected_at' => null,
                'rejection_reason' => null,
            ]);

            $pet->update(['status' => 'Adopted']);

            return true;
        });

        if ($verified === 'pet_unavailable') {
            return back()->with('error', 'The pet is no longer reserved for this application, so the payment cannot be verified.');
        }

        return $verified
            ? back()->with('success', 'The adoption payment was verified.')
            : back()->with('error', 'Only a pending receipt can be verified.');
    }

    public function reject(Request $request, Adoption $adoption)
    {
        $validated = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:1000'],
        ]);
        $reason = trim($validated['rejection_reason']);

        $rejected = DB::transaction(function () use ($adoption, $reason) {
            $lockedAdoption = Adoption::query()->lockForUpdate()->findOrFail($adoption->id);
            abort_unless($lockedAdoption->status === 'Approved', 422, 'Only approved applications can have a payment reviewed.');

            $payment = AdoptionPayment::query()
                ->where('adoption_id', $lockedAdoption->id)
                ->lockForUpdate()
                ->firstOrFail();
            $submission = $payment->submissions()->lockForUpdate()->latest('id')->first();

            if ($payment->status !== 'Pending Verification' || $submission?->status !== 'Pending Verification') {
                return false;
            }

            $rejectedAt = now();
            $payment->update([
                'status' => 'Rejected',
                'verified_by' => null,
                'verified_at' => null,
                'rejected_at' => $rejectedAt,
                'rejection_reason' => $reason,
            ]);
            $submission->update([
                'status' => 'Rejected',
                'verified_by' => null,
                'verified_at' => null,
                'rejected_at' => $rejectedAt,
                'rejection_reason' => $reason,
            ]);

            return true;
        });

        return $rejected
            ? back()->with('success', 'The receipt was rejected. The applicant may submit a corrected receipt.')
            : back()->with('error', 'Only a pending receipt can be rejected.');
    }

    private function receiptResponse(AdoptionPaymentSubmission $submission)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($submission->receipt_path), 404);

        $mimeType = $disk->mimeType($submission->receipt_path);
        abort_unless(in_array($mimeType, ['image/jpeg', 'image/png', 'application/pdf'], true), 404);
        $extension = match ($mimeType) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            default => 'pdf',
        };

        return $disk->response(
            $submission->receipt_path,
            "adoption-payment-{$submission->id}-receipt.{$extension}",
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'private, no-store',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ],
            'inline'
        );
    }
}
