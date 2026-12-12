<x-dynamic-component :component="config('sprintflow.admin_pages.layout', 'layouts::admin')" :title="__('sprintflow::view.settings')">
    <flux:heading size="xl" level="1">{{ __('sprintflow::view.settings') }}</flux:heading>

    <div class="form-box mt-5">
        <livewire:sf.settings />
    </div>
</x-dynamic-component>
