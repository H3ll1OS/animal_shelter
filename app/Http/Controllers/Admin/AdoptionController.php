<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Adoption;
use App\Services\AdoptionDecisionService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdoptionController extends Controller
{
    public function index(Request $request)
    {
        Adoption::query()
            ->whereNull('admin_seen_at')
            ->update(['admin_seen_at' => now()]);

        $filters = $request->validate([
            'payment_status' => ['nullable', 'in:Unpaid,Pending Verification,Verified,Rejected'],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $filters = array_merge(['payment_status' => '', 'search' => ''], $filters);
        $query = Adoption::query()->with(['pet', 'user', 'payment.latestSubmission']);

        if ($filters['payment_status'] !== '') {
            $query->whereHas('payment', fn ($payments) => $payments->where('status', $filters['payment_status']));
        }
        if ($filters['search'] !== '') {
            $terms = preg_split('/\s+/', trim($filters['search'])) ?: [];
            foreach ($terms as $term) {
                $query->where(function ($applications) use ($term) {
                    $applications->where('full_name', 'like', '%'.$term.'%')
                        ->orWhere('email', 'like', '%'.$term.'%')
                        ->orWhereHas('pet', fn ($pets) => $pets->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('payment', function ($payments) use ($term) {
                            $payments->where('status', 'like', '%'.$term.'%');
                            if (ctype_digit($term)) {
                                $payments->orWhere('id', (int) $term);
                            }
                        });
                    if (ctype_digit($term)) {
                        $applications->orWhere('id', (int) $term);
                    }
                });
            }
        }

        $applications = $query->latest()->paginate(15)->withQueryString();
        $applications->through(function (Adoption $adoption) {
            $adoption->document_count = count($this->documentPaths($adoption));
            $adoption->makeHidden('document_path');

            return $adoption;
        });

        return Inertia::render('Admin/Adoptions/Index', [
            'applications' => $applications,
            'filters' => $filters,
        ]);
    }

    public function show(Adoption $adoption)
    {
        if ($adoption->admin_seen_at === null) {
            $adoption->update(['admin_seen_at' => now()]);
        }

        $adoption->load('pet', 'user', 'payment.latestSubmission.verifier', 'payment.verifier');
        $adoption->document_count = count($this->documentPaths($adoption));
        $adoption->makeHidden('document_path');

        return Inertia::render('Admin/Adoptions/Show', [
            'adoption' => $adoption,
        ]);
    }

    /**
     * Approves an adoption application and updates the pet status (if needed).
     */
    public function approve(Adoption $adoption, AdoptionDecisionService $decisions)
    {
        $result = $decisions->approve($adoption);
        if ($result !== 'approved') {
            $message = $result === 'pet_unavailable'
                ? 'This pet is no longer available for adoption.'
                : 'Only pending applications can be approved.';

            return back()->with('error', $message);
        }

        $adoption->loadMissing('payment');
        $fee = number_format((float) ($adoption->payment?->amount ?? config('adoption.fee_amount', 500.00)), 2, '.', ',');
        $response = redirect()->route('admin.adoptions.index')
            ->with('success', 'Application #'.$adoption->id.' approved. The ₱'.$fee.' fee is now payable and the pet is reserved pending payment verification.');
        if (! $decisions->notifyApprovedApplicant($adoption)) {
            $response->with('warning', 'Approval email was not sent. Configure Laravel mail delivery; the applicant can still view payment instructions in their account.');
        }

        return $response;
    }

    /**
     * Rejects an adoption application.
     */
    public function reject(Adoption $adoption, AdoptionDecisionService $decisions)
    {
        if ($decisions->reject($adoption) !== 'rejected') {
            return back()->with('error', 'Only pending applications can be rejected.');
        }

        return redirect()->route('admin.adoptions.index')
            ->with('error', 'Application #'.$adoption->id.' has been rejected.');
    }

    private function documentPaths(Adoption $adoption): array
    {
        $paths = json_decode((string) $adoption->document_path, true);

        return is_array($paths) && array_is_list($paths)
            ? array_values(array_filter($paths, fn ($path) => is_string($path)
                && preg_match('/\\Aadoption-documents\\/(?:web\\/)?[A-Za-z0-9]{40}\\.[A-Za-z0-9]{1,8}\\z/i', $path) === 1))
            : [];
    }
}
