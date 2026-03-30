<?php

namespace App\Livewire\Admin\Applications;

use App\Enums\ApplicationStatus;
use App\Enums\CandidateCategory;
use App\Services\AdminApplicationService;
use Livewire\Component;
use Livewire\WithPagination;

class IndexPage extends Component
{
    use WithPagination;

    public string $search = '';

    public string $category = '';

    public string $status = '';

    public int $perPage = 15;

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategory(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function render(AdminApplicationService $adminApplicationService)
    {
        return view('livewire.admin.applications.index-page', [
            'applications' => $adminApplicationService->list([
                'search' => $this->search,
                'category' => $this->category,
                'status' => $this->status,
                'per_page' => $this->perPage,
            ]),
            'categoryOptions' => CandidateCategory::cases(),
            'statusOptions' => ApplicationStatus::cases(),
        ])->layout('layouts.admin', [
            'title' => 'الطلبات',
        ]);
    }
}
