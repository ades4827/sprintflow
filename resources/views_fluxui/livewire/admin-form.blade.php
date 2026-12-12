<form wire:submit.prevent="submit">

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <flux:input label="{{ __('sprintflow::fields.company') }}" wire:model="state.company" />
        <flux:input label="{{ __('sprintflow::fields.name') }}" wire:model="state.name" />
        <flux:input label="{{ __('sprintflow::fields.surname') }}" wire:model="state.surname" />
        <flux:input type="email" label="{{ __('sprintflow::fields.email') }}" wire:model="state.email" />
        @if($model_id)
            <flux:input type="password" viewable label="{{ __('sprintflow::fields.new_password') }}" wire:model="state.password"
                        description="{{ __('sprintflow::fields.new_password_hint') }}" />
        @else
            <flux:input type="password" viewable label="{{ __('sprintflow::fields.password') }}" wire:model="state.password" />
        @endif

        <flux:checkbox.group label="{{ __('sprintflow::fields.roles') }}" wire:model.live="state.roles">
            @foreach($roles as $role)
                <flux:checkbox label="{{ $role['name'] }}" value="{{ $role['id'] }}" wire:key="role-{{ $role['id'] }}" />
            @endforeach
        </flux:checkbox.group>

        <div class="md:col-span-2">
            <flux:checkbox label="{{ __('sprintflow::fields.user_enabled') }}" wire:model="state.is_enabled" />
        </div>
    </div>

    @include('sprintflow::livewire.form-footer', ['entity' => null, 'form_cancel_route' => 'admin.admins.index'])

</form>
