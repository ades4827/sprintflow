<div class="modal-edit">
    <div class="modal-header">
        <h2 class="font-medium text-base mr-auto">
            {{ $modal_title }}
        </h2>
        @if(\Composer\InstalledVersions::isInstalled('livewire/flux'))
            <flux:tooltip :content="__('sprintflow::view.close')">
                <a wire:click="$dispatch('closeModal')" class="btn btn-sm mr-1">
                    <flux:icon.x-mark />
                </a>
            </flux:tooltip>
        @else
            <button type="button" wire:click="$dispatch('closeModal')" class="btn btn-sm mr-1" title="{{ __('sprintflow::view.close') }}">
                &times;
            </button>
        @endif
    </div>
    <div class="modal-body">
        @livewire($livewire_component, $component_params)
    </div>
</div>
