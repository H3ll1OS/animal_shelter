<?php

namespace Tests\Feature;

use App\Models\Adoption;
use App\Models\Pet;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdoptionDocumentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_application_owner_or_authorized_administrator_can_access_documents(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'user', 'status' => 'Active']);
        $otherUser = User::factory()->create(['role' => 'user', 'status' => 'Active']);
        $pet = Pet::create(['name' => 'Milo', 'species' => 'Dog', 'size' => 'small', 'gender' => 'Male', 'status' => 'Available']);
        $path = 'adoption-documents/web/'.str_repeat('a', 40).'.pdf';
        Storage::disk('local')->put($path, '%PDF-1.4 test document');
        $adoption = Adoption::create([
            'pet_id' => $pet->id,
            'user_id' => $owner->id,
            'full_name' => $owner->name,
            'email' => $owner->email,
            'phone' => '09170000001',
            'message' => '',
            'document_path' => json_encode([$path]),
            'status' => 'Pending',
        ]);

        $this->actingAs($owner)
            ->get('/account/adoptions/'.$adoption->id.'/documents/0')
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Content-Type', 'application/pdf');

        $this->actingAs($otherUser)
            ->get('/account/adoptions/'.$adoption->id.'/documents/0')
            ->assertNotFound();

        $this->actingAs($otherUser)
            ->get('/account/adoptions/'.$adoption->id.'/documents/1')
            ->assertNotFound();

        $adoption->update(['document_path' => json_encode(['adoption-documents/../private/secret.pdf'])]);
        $this->actingAs($owner)
            ->get('/account/adoptions/'.$adoption->id.'/documents/0')
            ->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin', 'status' => 'Active']);
        $adoption->update(['document_path' => json_encode([$path])]);
        $this->actingAs($admin)
            ->get('/admin/adoptions/'.$adoption->id.'/documents/0')
            ->assertOk();

        $this->assertDatabaseHas('adoptions', ['id' => $adoption->id, 'user_id' => $owner->id]);
    }

    public function test_inactive_administrator_cannot_access_adoption_documents(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin', 'status' => 'Blocked']);
        $pet = Pet::create(['name' => 'Milo', 'species' => 'Dog', 'size' => 'small', 'gender' => 'Male', 'status' => 'Available']);
        $adoption = Adoption::create([
            'pet_id' => $pet->id,
            'user_id' => $owner->id,
            'full_name' => $owner->name,
            'email' => $owner->email,
            'phone' => '09170000001',
            'message' => '',
            'document_path' => json_encode(['adoption-documents/web/'.str_repeat('b', 40).'.pdf']),
            'status' => 'Pending',
        ]);
        Storage::disk('local')->put('adoption-documents/web/'.str_repeat('b', 40).'.pdf', 'test');

        $this->actingAs($admin)->get('/admin/adoptions/'.$adoption->id.'/documents/0')->assertForbidden();
    }

    public function test_legacy_public_adoption_documents_can_be_moved_to_private_storage(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $owner = User::factory()->create();
        $pet = Pet::create(['name' => 'Milo', 'species' => 'Dog', 'size' => 'small', 'gender' => 'Male', 'status' => 'Available']);
        $path = 'adoption-documents/'.str_repeat('c', 40).'.pdf';
        Storage::disk('public')->put($path, '%PDF-1.4 legacy test document');
        Adoption::create([
            'pet_id' => $pet->id,
            'user_id' => $owner->id,
            'full_name' => $owner->name,
            'email' => $owner->email,
            'phone' => '09170000001',
            'message' => '',
            'document_path' => json_encode([$path]),
            'status' => 'Pending',
        ]);

        $this->artisan('adoptions:secure-documents')->assertSuccessful();

        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }
}
