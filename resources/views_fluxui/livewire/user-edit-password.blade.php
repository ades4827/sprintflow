<form wire:submit.prevent="submit">

    <flux:text>{{ __('sprintflow::fields.new_password_hint') }}</flux:text>
    <div class="grid grid-cols-1 gap-4 mt-4">
        <flux:input type="password" viewable label="{{ __('sprintflow::fields.current_password') }}" wire:model="state.current_password" />

        <flux:input type="password" viewable label="{{ __('sprintflow::fields.new_password') }}" wire:model="state.password" />
        <flux:input type="password" viewable label="{{ __('sprintflow::fields.repeat_password') }}" wire:model="state.password_confirmation"
                    description="{{ __('sprintflow::fields.repeat_password_hint') }}" />
    </div>

    @include('sprintflow::livewire.form-footer', ['entity' => null])

</form>
