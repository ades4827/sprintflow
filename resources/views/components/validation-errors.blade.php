@props(['errors' => $errors ?? null])

@if ($errors && $errors->any())
    @if(\Composer\InstalledVersions::isInstalled('livewire/flux'))
        <flux:callout variant="danger" icon="x-circle" {{ $attributes }}>
            <flux:callout.heading>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </flux:callout.heading>
        </flux:callout>
    @else
        <div {{ $attributes->class('rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-700') }} role="alert">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
@endif
