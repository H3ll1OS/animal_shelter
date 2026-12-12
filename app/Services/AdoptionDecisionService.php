<?php

namespace App\Services;

use App\Models\Adoption;
use App\Models\Pet;
use App\Notifications\AdoptionApprovedNotification;
use App\Services\Sms\SmsMessageTemplates;
use App\Services\Sms\SmsNotificationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AdoptionDecisionService
{
    public function approve(Adoption $adoption): string
    {
        $result = DB::transaction(function () use ($adoption) {
            $lockedAdoption = Adoption::query()->lockForUpdate()->findOrFail($adoption->id);
            if ($lockedAdoption->status !== 'Pending') {
                return 'not_pending';
            }

            $pet = Pet::query()->lockForUpdate()->findOrFail($lockedAdoption->pet_id);
            if ($pet->status !== 'Available' || $pet->euthanasiaLogs()->exists()) {
                return 'pet_unavailable';
            }

            $lockedAdoption->update([
                'status' => 'Approved',
                'decision_seen_at' => null,
            ]);
            $pet->update(['status' => 'Pending']);
            $lockedAdoption->payment()->firstOrCreate([], [
                'amount' => config('adoption.fee_amount', 500.00),
                'currency' => config('adoption.currency', 'PHP'),
                'status' => 'Unpaid',
            ]);

            return 'approved';
        });

        if ($result === 'approved') {
            $this->queueDecisionNotification($adoption->fresh(['payment']), true);
        }

        return $result;
    }

    public function reject(Adoption $adoption): string
    {
        $result = DB::transaction(function () use ($adoption) {
            $lockedAdoption = Adoption::query()->lockForUpdate()->findOrFail($adoption->id);
            if ($lockedAdoption->status !== 'Pending') {
                return 'not_pending';
            }

            $lockedAdoption->update([
                'status' => 'Rejected',
                'decision_seen_at' => null,
            ]);

            return 'rejected';
        });

        if ($result === 'rejected') {
            $this->queueDecisionNotification($adoption->fresh(), false);
        }

        return $result;
    }

    public function notifyApprovedApplicant(Adoption $adoption): bool
    {
        $adoption->loadMissing('user', 'pet', 'payment');
        $email = $adoption->user?->email ?: $adoption->email;
        if (! filled($email) || in_array(config('mail.default'), ['log', 'array'], true)) {
            return false;
        }

        try {
            Notification::route('mail', $email)->notify(new AdoptionApprovedNotification(
                $adoption->id,
                $adoption->pet?->name ?: 'your pet',
                number_format((float) ($adoption->payment?->amount ?? config('adoption.fee_amount', 500.00)), 2, '.', ','),
            ));

            return true;
        } catch (Throwable $exception) {
            report($exception);

            return false;
        }
    }

    private function queueDecisionNotification(Adoption $adoption, bool $approved): void
    {
        $adoption->loadMissing('user', 'pet', 'payment');
        $user = $adoption->user;
        $status = $approved ? 'approved' : 'rejected';

        app(SmsNotificationService::class)->queue(
            'adoption:'.$adoption->id.':'.$status,
            'adoption.'.$status,
            SmsMessageTemplates::applicationDecision($adoption, $approved),
            $user,
            $user?->phone,
            $adoption,
            $user?->sms_opted_in_at
        );
    }
}
