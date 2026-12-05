<?php

use App\Livewire\Portal\Profile as PortalProfile;
use App\Livewire\Portal\Requirements as PortalRequirements;
use App\Models\Company;
use App\Models\Employee;
use App\Models\User;
use App\Sectors\Catalogues\DocumentCatalogue;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->company = Company::factory()->create(['name' => 'Records Portal Co']);

    app(TenantContext::class)->set($this->company->id);

    $this->employee = Employee::factory()->create([
        'company_id' => $this->company->id,
        'first_name' => 'Ana',
        'last_name' => 'Cruz',
    ]);

    $this->user = User::factory()->forCompany($this->company)->create([
        'employee_id' => $this->employee->id,
        'name' => 'Ana Cruz',
        'email' => 'ana.records@example.com',
    ]);
});

it('lets an employee update safe contact information', function (): void {
    Livewire::actingAs($this->user, 'portal')
        ->test(PortalProfile::class)
        ->set('res_address', '123 Rizal Street, Makati')
        ->set('emergency_contact', 'Maria Cruz')
        ->set('emergency_contact_no', '0917 000 0000')
        ->call('save')
        ->assertHasNoErrors();

    $this->employee->refresh();

    expect($this->employee->res_address)->toBe('123 Rizal Street, Makati')
        ->and($this->employee->emergency_contact)->toBe('Maria Cruz')
        ->and($this->employee->emergency_contact_no)->toBe('0917 000 0000');
});

it('shows the profile page with official details read-only', function (): void {
    $this->actingAs($this->user, 'portal')
        ->get('/portal/profile')
        ->assertOk()
        ->assertSee('Contact information')
        ->assertSee('Official details');
});

it('uploads a sector requirement as a versioned employee document', function (): void {
    Storage::fake('public');

    $code = (string) DocumentCatalogue::requirements()[0]['code'];
    $name = (string) DocumentCatalogue::requirements()[0]['name'];

    Livewire::actingAs($this->user, 'portal')
        ->test(PortalRequirements::class)
        ->set('uploads.'.$code, UploadedFile::fake()->create('requirement.pdf', 100, 'application/pdf'))
        ->call('upload', $code)
        ->assertHasNoErrors();

    $this->assertDatabaseHas('documents', [
        'company_id' => $this->company->id,
        'owner_id' => $this->employee->id,
        'title' => $name,
        'document_number' => $code,
    ]);

    $this->assertDatabaseHas('document_versions', [
        'company_id' => $this->company->id,
        'file_name' => 'requirement.pdf',
    ]);
});

it('renders the requirements page with the sector checklist', function (): void {
    $this->actingAs($this->user, 'portal')
        ->get('/portal/requirements')
        ->assertOk()
        ->assertSee('Employee requirements');
});
