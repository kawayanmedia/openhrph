<?php

namespace App\Livewire\Portal;

use App\Models\Document;
use App\Sectors\Catalogues\DocumentCatalogue;
use App\Services\Documents\DocumentService;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Requirements extends Component
{
    use WithFileUploads;

    public string $title = 'My Requirements';

    public $employee;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $requirements = [];

    /**
     * @var array<string, TemporaryUploadedFile>
     */
    public array $uploads = [];

    public $documents;

    public function mount(): void
    {
        $this->employee = portal_user()?->employee;

        abort_unless($this->employee !== null, 403);

        $this->load();
    }

    public function upload(string $code, DocumentService $documents): void
    {
        $this->validate([
            'uploads.'.$code => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $requirement = collect($this->requirements)->firstWhere('code', $code);

        abort_if($requirement === null, 404);

        $document = $this->documents->get($code);

        if ($document === null) {
            $document = Document::create([
                'company_id' => $this->employee->company_id,
                'owner_type' => $this->employee->getMorphClass(),
                'owner_id' => $this->employee->getKey(),
                'title' => (string) ($requirement['name'] ?? $code),
                'category' => $this->categoryFor($code),
                'classification' => Document::CLASSIFICATION_INTERNAL,
                'document_number' => $code,
                'issued_at' => now()->toDateString(),
                'status' => Document::STATUS_ACTIVE,
                'uploaded_by' => portal_user()?->getKey(),
            ]);
        }

        $documents->storeVersion($document, $this->uploads[$code], portal_user(), 'Uploaded from the employee portal');

        unset($this->uploads[$code]);

        $this->load();

        session()->flash('status', ($requirement['name'] ?? $code).' uploaded.');
    }

    protected function load(): void
    {
        $this->requirements = DocumentCatalogue::requirements();

        $this->documents = Document::query()
            ->with('versions')
            ->where('owner_type', $this->employee->getMorphClass())
            ->where('owner_id', $this->employee->getKey())
            ->whereNotNull('document_number')
            ->get()
            ->keyBy('document_number');
    }

    protected function categoryFor(string $code): string
    {
        return match ($code) {
            'CONTRACT' => Document::CATEGORY_CONTRACT,
            'PDS', 'SALN', 'SERVICE_RECORD', 'APPOINTMENT', 'ELIGIBILITY', 'BIR_2316',
            'SSS_NUMBER', 'PHILHEALTH_NUMBER', 'HDMF_NUMBER' => Document::CATEGORY_GOVERNMENT,
            default => Document::CATEGORY_OTHER,
        };
    }

    public function render()
    {
        return view('livewire.portal.requirements')
            ->title($this->title)
            ->layout('layouts.portal');
    }
}
