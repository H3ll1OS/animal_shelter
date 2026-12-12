<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Adoption;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class AccountController extends Controller
{
    public function adoptions(Request $request)
    {
        Adoption::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('status', ['Approved', 'Rejected'])
            ->whereNull('decision_seen_at')
            ->update([
                'decision_seen_at' => now(),
            ]);

        $adoptions = $request->user()
            ->adoptions()
            ->with('pet:id,name,species,breed,image_path,status')
            ->with('payment.latestSubmission')
            ->latest()
            ->get()
            ->map(function ($adoption) {
                return [
                    'id' => $adoption->id,
                    'document_count' => $this->documentCount($adoption->document_path),
                    'status' => $adoption->status,
                    'full_name' => $adoption->full_name,
                    'email' => $adoption->email,
                    'phone' => $adoption->phone,
                    'message' => $adoption->message,
                    'created_at' => optional($adoption->created_at)->toISOString(),
                    'updated_at' => optional($adoption->updated_at)->toISOString(),
                    'decision_seen_at' => optional($adoption->decision_seen_at)->toISOString(),
                    'payment' => $adoption->status === 'Approved' && $adoption->payment ? [
                        'id' => $adoption->payment->id,
                        'amount' => $adoption->payment->amount,
                        'currency' => $adoption->payment->currency,
                        'status' => $adoption->payment->status,
                        'latest_submission' => $adoption->payment->latestSubmission ? [
                            'id' => $adoption->payment->latestSubmission->id,
                            'status' => $adoption->payment->latestSubmission->status,
                            'submitted_at' => optional($adoption->payment->latestSubmission->submitted_at)->toISOString(),
                            'verified_at' => optional($adoption->payment->latestSubmission->verified_at)->toISOString(),
                            'rejected_at' => optional($adoption->payment->latestSubmission->rejected_at)->toISOString(),
                            'rejection_reason' => $adoption->payment->latestSubmission->rejection_reason,
                        ] : null,
                    ] : null,
                    'pet' => $adoption->pet ? [
                        'id' => $adoption->pet->id,
                        'name' => $adoption->pet->name,
                        'species' => $adoption->pet->species,
                        'breed' => $adoption->pet->breed,
                        'image_path' => $adoption->pet->image_path,
                        'status' => $adoption->pet->status,
                    ] : null,
                ];
            })
            ->values();

        return Inertia::render('Frontend/MyAdoptions', [
            'adoptions' => $adoptions,
            'paymentMethod' => config('adoption.payment_method', []),
            'paymentInstructions' => config('adoption.payment_instructions', []),
        ]);
    }

    private function documentCount(?string $documentPath): int
    {
        $paths = json_decode((string) $documentPath, true);

        return is_array($paths) && array_is_list($paths)
            ? count(array_filter($paths, fn ($path) => is_string($path)
                && preg_match('/\\Aadoption-documents\\/(?:web\\/)?[A-Za-z0-9]{40}\\.[A-Za-z0-9]{1,8}\\z/i', $path) === 1))
            : 0;
    }

    public function edit()
    {
        return Inertia::render('Frontend/AccountSettings');
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
            'phone' => ['nullable', 'string', 'max:50'],
            'sms_notifications_enabled' => ['nullable', 'boolean'],
            'date_of_birth' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:1000'],
            'profile_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        if ($request->hasFile('profile_image')) {
            if ($user->profile_image) {
                Storage::disk('public')->delete($user->profile_image);
            }
            $validated['profile_image'] = $request->file('profile_image')->store('profile_images', 'public');
        }

        $phoneChanged = (string) ($user->phone ?? '') !== (string) ($validated['phone'] ?? '');
        if ($request->has('sms_notifications_enabled')) {
            $validated['sms_opted_in_at'] = $request->boolean('sms_notifications_enabled')
                ? ($phoneChanged ? now() : ($user->sms_opted_in_at ?? now()))
                : null;
        } elseif ($phoneChanged) {
            $validated['sms_opted_in_at'] = null;
        }
        unset($validated['sms_notifications_enabled']);

        $user->fill($validated);
        $user->save();

        return redirect()
            ->route('account.settings')
            ->with('status', 'Profile updated successfully.');
    }

    public function editPassword()
    {
        return Inertia::render('Frontend/ChangePassword');
    }

    public function updatePassword(Request $request)
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update([
            'password' => Hash::make($validated['password']),
        ]);

        return redirect()
            ->route('account.password.edit')
            ->with('status', 'Password updated successfully.');
    }
}
