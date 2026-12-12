<?php

namespace Ades4827\Sprintflow\Livewire\Tables;

use Ades4827\Sprintflow\Livewire\Concerns\HasSearchableOptions;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Base component for paginated, sortable and filterable tables.
 *
 * Extend it, implement query() and either columns() (to use the generic view)
 * or render() with a custom view. Add Livewire\WithoutUrlPagination in the
 * subclass to keep the page number out of the URL.
 */
abstract class Table extends Component
{
    // https://fly.io/laravel-bytes/reusable-dynamic-tables-with-laravel-livewire/

    use HasSearchableOptions,WithPagination;

    public int $perPage = 10;

    public int $page = 1;

    public string $sortBy = '';

    public string $sortDirection = 'asc';

    /**
     * Filter values, bound with wire:model="filters.*". Changing one resets the page.
     */
    public array $filters = [
        'search' => null,
    ];

    /**
     * Search texts of the searchable selects (see HasSearchableOptions), bound with wire:model="search.*".
     */
    public array $search = [];

    /**
     * Rows to show, before sorting and pagination.
     */
    abstract public function query(): Builder;

    /**
     * Columns for the generic view "sprintflow::livewire.table.table".
     * Tables with their own render() view can leave it empty.
     *
     * @return array<int, Column>
     */
    public function columns(): array
    {
        return [];
    }

    #[Computed]
    public function data()
    {
        return $this
            ->query()
            ->when($this->sortBy !== '', function ($query) {
                $query->orderBy($this->sortBy, $this->sortDirection);
            })
            ->paginate($this->perPage);
    }

    /**
     * Sort by $key, toggling the direction when it is already the sort key.
     */
    public function sort($key): void
    {
        $this->resetPage();

        if ($this->sortBy === $key) {
            $direction = $this->sortDirection === 'asc' ? 'desc' : 'asc';
            $this->sortDirection = $direction;

            return;
        }

        $this->sortBy = $key;
        $this->sortDirection = 'asc';
    }

    public function updatingFilters()
    {
        $this->resetPage();
    }

    /**
     * Re-render the table when a form saves a model (feedbackAndClose/feedbackAndContinue in a modal).
     */
    #[On('modelSaved')]
    public function onModelSaved(): void
    {
        //
    }

    public function render()
    {
        return view('sprintflow::livewire.table.table');
    }
}
