{{--
    Validation errors plus the session "status" and "error" messages set by the CRUD controllers
    and by feedbackAndClose(). Put it once in the admin layout: <x-sprintflow::messages />
--}}
<x-sprintflow::validation-errors {{ $attributes->class('mb-3') }} />

@if (session('status'))
    @if(\Composer\InstalledVersions::isInstalled('livewire/flux'))
        <flux:callout variant="success" icon="check-circle" {{ $attributes->class('mb-3') }}>
            <flux:callout.heading>{!! nl2br(e(session('status'))) !!}</flux:callout.heading>
        </flux:callout>
    @else
        <div {{ $attributes->class('mb-3 rounded-md border border-green-300 bg-green-50 p-4 text-sm text-green-700') }} role="status">
            {!! nl2br(e(session('status'))) !!}
        </div>
    @endif
@elseif (session('error'))
    @if(\Composer\InstalledVersions::isInstalled('livewire/flux'))
        <flux:callout variant="danger" icon="x-circle" {{ $attributes->class('mb-3') }}>
            <flux:callout.heading>{!! nl2br(e(session('error'))) !!}</flux:callout.heading>
        </flux:callout>
    @else
        <div {{ $attributes->class('mb-3 rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-700') }} role="alert">
            {!! nl2br(e(session('error'))) !!}
        </div>
    @endif
@endif
