<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PetController extends Controller
{
    /**
     * Display a listing of the pets.
     */
    public function index()
    {
        $pets = Pet::latest()->paginate(15);

        return Inertia::render('Admin/Pets/Index', ['pets' => $pets]);
    }

    /**
     * Show the form for creating a new pet.
     */
    public function create()
    {
        return Inertia::render('Admin/Pets/Create');
    }

    /**
     * Store a newly created pet in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'species' => ['required', Rule::in(['Dog', 'Cat', 'Rabbit', 'Bird', 'Other'])],
            'breed' => 'nullable|string|max:255',
            'age' => 'required|integer|min:0',
            'gender' => ['required', Rule::in(['Male', 'Female', 'Unknown'])],
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['Available', 'Adopted', 'Sick', 'Fostered', 'Euthanized'])],
            'date_received' => 'required|date',
            'image' => 'nullable|image|max:2048',
        ]);

        $data = collect($validated)->except('image')->all();

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('pets', 'public');
        }

        Pet::create($data);

        return redirect()->route('admin.pets.index')->with('success', 'New pet added successfully!');
    }

    /**
     * Display the specified pet.
     */
    public function show(Pet $pet)
    {
        $pet->load('healthRecords');

        return Inertia::render('Admin/Pets/Show', ['pet' => $pet]);
    }

    /**
     * Show the form for editing the specified pet.
     */
    public function edit(Pet $pet)
    {
        return Inertia::render('Admin/Pets/Edit', ['pet' => $pet]);
    }

    public function update(Request $request, Pet $pet)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'species' => ['required', Rule::in(['Dog', 'Cat', 'Rabbit', 'Bird', 'Other'])],
            'breed' => 'nullable|string|max:255',
            'age' => 'required|integer|min:0',
            'gender' => ['required', Rule::in(['Male', 'Female', 'Unknown'])],
            'description' => 'nullable|string',
            'status' => ['required', Rule::in(['Available', 'Adopted', 'Pending', 'Sick', 'Fostered', 'Euthanized'])],
            'date_received' => 'required|date',
            'image' => 'nullable|image|max:2048',
        ]);

        $data = collect($validated)->except('image')->all();
        $newImagePath = null;

        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('pets', 'public');
            if (! is_string($newImagePath)) {
                throw new \RuntimeException('The pet image could not be stored.');
            }
            $data['image_path'] = $newImagePath;
        }

        $updated = DB::transaction(function () use ($pet, $data, $validated) {
            $lockedPet = Pet::query()->lockForUpdate()->findOrFail($pet->id);
            if ($lockedPet->euthanasiaLogs()->exists() && $validated['status'] !== 'Euthanized') {
                return 'euthanized';
            }
            if (in_array($validated['status'], ['Available', 'Adopted'], true)
                && $lockedPet->hasApprovedAdoptionAwaitingPayment()) {
                return 'payment_pending';
            }

            $lockedPet->update($data);

            return $lockedPet;
        });

        if (! $updated instanceof Pet) {
            if ($newImagePath !== null) {
                Storage::disk('public')->delete($newImagePath);
            }

            $message = $updated === 'euthanized'
                ? 'A pet with a euthanasia record must remain marked as Euthanized.'
                : 'This pet has an approved adoption awaiting payment verification and cannot be released or finalized manually.';

            return back()->withErrors(['status' => $message]);
        }

        if ($newImagePath !== null && $pet->image_path) {
            Storage::disk('public')->delete($pet->image_path);
        }

        return redirect()->route('admin.pets.index')->with('success', $updated->name.' updated successfully!');
    }

    /**
     * Remove the specified pet from storage.
     */
    public function destroy(Pet $pet)
    {
        if ($pet->adoptions()->exists() || $pet->healthRecords()->exists() || $pet->vaccineSchedules()->withTrashed()->exists()
            || $pet->euthanasiaLogs()->exists() || $pet->postAdoptionVisits()->exists()) {
            return redirect()->route('admin.pets.index')->with('error', 'This pet has linked adoption or health history and cannot be deleted.');
        }

        if ($pet->image_path) {
            Storage::disk('public')->delete($pet->image_path);
        }

        $pet->delete();

        return redirect()->route('admin.pets.index')->with('error', $pet->name.' record and all associated data deleted.');
    }
}
