<x-dynamic-component :component="config('sprintflow.admin_pages.layout', 'layouts::admin')" :title="__('sprintflow::view.permissions_summary')">
    <flux:heading size="xl" level="1">{{ __('sprintflow::view.permissions_summary') }}</flux:heading>

    <flux:tab.group class="mt-4">
        <flux:tabs>
            @foreach($guards as $guard_name)
                <flux:tab :name="$guard_name">Guard: {{ $guard_name }}</flux:tab>
            @endforeach
        </flux:tabs>

        @foreach($guards as $guard_name)
            <flux:tab.panel :name="$guard_name" class="box pt-0">
                <flux:table>
                    <flux:table.columns class="bg-white dark:bg-zinc-900">
                        <flux:table.column>{{ __('sprintflow::view.permission') }}</flux:table.column>
                        @foreach($roles->where('guard_name', $guard_name) as $role)
                            <flux:table.column>
                                <div>
                                    <div class="font-normal">{{ __('sprintflow::view.role') }}</div>
                                    <div>{{ $role->readable_name ?? $role->name }}</div>
                                </div>
                            </flux:table.column>
                        @endforeach
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($permissions->where('guard_name', $guard_name) as $permission)
                            <flux:table.row :key="$permission->id">
                                <flux:table.cell>{{ $permission->name }}</flux:table.cell>
                                @foreach($roles->where('guard_name', $guard_name) as $role)
                                    <flux:table.cell>
                                        @if($role->hasPermissionTo($permission->name, $role->guard_name))
                                            <flux:icon.check-circle variant="solid" class="text-green-700" />
                                        @else
                                            <flux:icon.x-circle variant="solid" class="text-red-700" />
                                        @endif
                                    </flux:table.cell>
                                @endforeach
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:tab.panel>
        @endforeach
    </flux:tab.group>
</x-dynamic-component>
