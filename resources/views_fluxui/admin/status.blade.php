<x-dynamic-component :component="config('sprintflow.admin_pages.layout', 'layouts::admin')" :title="__('sprintflow::view.status')">
    <flux:heading size="xl" level="1">{{ __('sprintflow::view.status') }}</flux:heading>

    @php
        $format_bytes = function (?int $bytes): string {
            if ($bytes === null) {
                return 'n/a';
            }
            $units = ['B', 'KB', 'MB', 'GB', 'TB'];
            $i = $bytes > 0 ? min((int) floor(log($bytes, 1024)), count($units) - 1) : 0;

            return round($bytes / (1024 ** $i), 2).' '.$units[$i];
        };
        $format_uptime = function (int $seconds): string {
            $days = intdiv($seconds, 86400);
            $hours = intdiv($seconds % 86400, 3600);
            $minutes = intdiv($seconds % 3600, 60);

            return ($days ? $days.'d ' : '').$hours.'h '.$minutes.'m';
        };
    @endphp

    @if($debug_in_production)
        <flux:callout variant="danger" icon="exclamation-triangle" class="mt-5">
            <flux:callout.heading>Debug mode is enabled in production</flux:callout.heading>
            <flux:callout.text>APP_DEBUG=true exposes stack traces, configuration and environment values to visitors. Set APP_DEBUG=false.</flux:callout.text>
        </flux:callout>
    @endif

    @if($application['maintenance'])
        <flux:callout variant="warning" icon="wrench-screwdriver" class="mt-5">
            <flux:callout.heading>The application is in maintenance mode</flux:callout.heading>
        </flux:callout>
    @endif

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 mt-5 text-sm">
    	<div class="box py-10 text-center min-w-0">
            <flux:icon.computer-desktop class="text-primary-500 mx-auto size-12" />
            <div class="font-medium text-base mt-3">Software</div>
            @isset($artifact_version['version'])<div class="text-slate-500 mt-2 w-3/4 mx-auto">{{ $artifact_version['version'] }}</div>@endisset
            @isset($artifact_version['commit'])<div class="text-slate-500 mt-1 w-3/4 mx-auto"><span class="font-medium">Commit</span> {{ $artifact_version['commit'] }}</div>@endisset
            @isset($artifact_version['buildDate'])<div class="text-slate-500 mt-1 w-3/4 mx-auto"><span class="font-medium">Release Date</span> {{ \Illuminate\Support\Carbon::parse($artifact_version['buildDate'])->format('d/m/Y H:i') }}</div>@endisset
        </div>

        <div class="box py-10 text-center min-w-0">
            <flux:icon.code-bracket class="text-primary-500 mx-auto size-12" />
            <div class="font-medium text-base mt-3">Laravel</div>
            <div class="text-slate-500 mt-2 w-3/4 mx-auto">v{{ Illuminate\Foundation\Application::VERSION }}</div>
            <div class="text-slate-500 mt-2 w-3/4 mx-auto"><span class="font-medium">Environment</span> {{ config('app.env') }}</div>
            @php
                $pending_migrations = $application['pending_migrations'];
                $app_checks = [
                    ['icon' => 'cog-6-tooth', 'ok' => $application['config_cached'], 'label' => $application['config_cached'] ? 'Config cached' : 'Config not cached'],
                    ['icon' => 'map', 'ok' => $application['routes_cached'], 'label' => $application['routes_cached'] ? 'Routes cached' : 'Routes not cached'],
                    ['icon' => 'bolt', 'ok' => $application['events_cached'], 'label' => $application['events_cached'] ? 'Events cached' : 'Events not cached'],
                    ['icon' => 'wrench-screwdriver', 'ok' => ! $application['maintenance'], 'label' => $application['maintenance'] ? 'Maintenance mode on' : 'Maintenance mode off'],
                    ['icon' => 'bug-ant', 'ok' => ! $debug_in_production, 'label' => $debug_in_production ? 'Debug on in production' : (config('app.debug') ? 'Debug on' : 'Debug off')],
                    ['icon' => 'circle-stack', 'ok' => $pending_migrations === [], 'label' => match (true) {
                        $application['migrations_error'] !== null => 'Migrations: '.$application['migrations_error'],
                        $pending_migrations === [] => 'No pending migrations',
                        default => count($pending_migrations).' pending migrations: '.implode(', ', $pending_migrations),
                    }],
                ];
            @endphp
            <div class="flex flex-wrap justify-center gap-2 sm:gap-3 mt-4 px-3">
                @foreach($app_checks as $check)
                    <flux:tooltip :content="$check['label']">
                        <flux:icon :icon="$check['icon']" variant="mini" @class(['text-slate-500' => $check['ok'], 'text-red-600' => ! $check['ok']]) />
                    </flux:tooltip>
                @endforeach
            </div>
        </div>

        <div class="box py-10 text-center min-w-0">
            <flux:icon.cube class="text-primary-500 mx-auto size-12" />
            <div class="font-medium text-center text-base mt-3">Packages</div>
            <div class="text-slate-500 mt-2 w-3/4 mx-auto"><span class="font-medium">Livewire</span> v{{ \Composer\InstalledVersions::getVersion('livewire/livewire') }}</div>
            <div class="text-slate-500 mt-1 w-3/4 mx-auto"><span class="font-medium">Sprintflow</span> v{{ \Composer\InstalledVersions::getVersion('ades4827/sprintflow') }}</div>
        </div>

        <div class="col-span-2 lg:col-span-4">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">

                <div class="box py-10 text-center">
                    <flux:icon.circle-stack class="text-primary-500 mx-auto size-12" />
                    <div class="font-medium text-center text-base mt-3">Database</div>
                    <div class="text-slate-500 mt-2 w-3/4 text-center mx-auto">{{ $database['driver'] }} {{ $database['version'] }}</div>
                    @if($database['error'])
                        <div class="text-red-600 mt-1 w-3/4 text-center mx-auto break-words">{{ $database['error'] }}</div>
                    @else
                        @if($database['size'])
                            <div class="text-slate-500 mt-1 w-3/4 text-center mx-auto"><span class="font-medium">Size</span> {{ $format_bytes($database['size']) }}</div>
                        @endif
                        <div class="text-slate-500 mt-1 w-3/4 text-center mx-auto"><span class="font-medium">Latency</span> {{ $database['latency_ms'] }} ms</div>
                    @endif
                </div>

                <div class="box lg:col-span-3 grid grid-cols-1 lg:grid-cols-4">
                    <div class="py-10 text-center lg:border-r border-b lg:border-b-0 border-slate-200/60">
                        <flux:icon.command-line class="text-primary-500 mx-auto size-12" />
                        <div class="font-medium text-center text-base mt-3">PHP</div>
                        <div class="text-slate-500 mt-2 w-3/4 text-center mx-auto">v{{ PHP_VERSION }}</div>
                    </div>

                    <div class="lg:col-span-2 lg:border-r border-b lg:border-b-0 border-slate-200/60">
                        <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                            <h2 class="font-medium text-base mr-auto">Configuration</h2>
                        </div>
                        <div class="p-5">
                            @php
                                $php_vars = [
                                    'Memory limit' => ini_get('memory_limit'),
                                    'Upload max filesize' => ini_get('upload_max_filesize'),
                                    'Post max size' => ini_get('post_max_size'),
                                    'Max file uploads' => ini_get('max_file_uploads'),
                                    'Max input vars' => ini_get('max_input_vars'),
                                    'Max execution time' => ini_get('max_execution_time'),
                                    'Short open tag' => ini_get('short_open_tag')?'On':'Off',
                                    'Error reporting' => ini_get('error_reporting'),
                                ];
                            @endphp
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @foreach($php_vars as $name => $value)
                                    <div>
                                        <span class="text-slate-500">{{$name}}:</span> {{$value}}
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                            <h2 class="font-medium text-base mr-auto">Extensions</h2>
                        </div>
                        <div class="p-5">
                            @php
                                $php_extensions = [
                                    'openssl' => extension_loaded('openssl'),
                                    'pdo' => extension_loaded('pdo'),
                                    'mbstring' => extension_loaded('mbstring'),
                                    'tokenizer' => extension_loaded('tokenizer'),
                                    'xml' => extension_loaded('xml'),
                                    'gd' => extension_loaded('gd'),
                                    'imagick' => extension_loaded('imagick'),
                                ];
                            @endphp
                            <div class="grid grid-cols-2 gap-x-4 gap-y-2">
                                @foreach($php_extensions as $name => $value)
                                    <div>
                                        @if($value)
                                            <flux:icon.check-circle variant="mini" class="inline text-green-600" />
                                        @else
                                            <flux:icon.x-circle variant="mini" class="inline text-red-600" />
                                        @endif
                                        <span class="text-slate-500">{{$name}}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-2 lg:col-span-1">
            <div class="box">
                <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                    <h2 class="font-medium text-base mr-auto">Storage</h2>
                </div>
                <div class="p-5">
                    @if($storage['disk_total'])
                        @php
                            $disk_used_percent = round(100 - $storage['disk_free'] / $storage['disk_total'] * 100);
                        @endphp
                        <div class="text-slate-500">Disk space <div class="inline text-xs text-slate-400 mt-1">({{ $disk_used_percent }}% used)</div></div>
                        <div class="mt-1.5">
                            <span class="text-lg">{{ $format_bytes($storage['disk_free']) }}</span>
                            <span class="text-slate-500">free of {{ $format_bytes($storage['disk_total']) }}</span>
                        </div>
                        <div class="mt-2 h-2 w-full rounded-full bg-slate-200 dark:bg-zinc-700">
                            <div @class([
                                'h-2 rounded-full',
                                'bg-green-600' => $disk_used_percent < 80,
                                'bg-amber-500' => $disk_used_percent >= 80 && $disk_used_percent < 90,
                                'bg-red-600' => $disk_used_percent >= 90,
                            ]) style="width: {{ $disk_used_percent }}%"></div>
                        </div>
                    @endif
                    <div class="grid gap-2 mt-4">
                        @foreach($storage['writable'] as $path => $value)
                            <div>
                                @if($value)
                                    <flux:icon.check-circle variant="mini" class="inline text-green-600" />
                                @else
                                    <flux:icon.x-circle variant="mini" class="inline text-red-600" />
                                @endif
                                <span class="text-slate-500">{{ $path }} writable</span>
                            </div>
                        @endforeach
                        @foreach($storage['links'] as $path => $value)
                            <div>
                                @if($value)
                                    <flux:icon.check-circle variant="mini" class="inline text-green-600" />
                                @else
                                    <flux:icon.x-circle variant="mini" class="inline text-red-600" />
                                @endif
                                <span class="text-slate-500">{{ $path }} link</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="col-span-2 lg:col-span-2">
            <div class="box">
                <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                    <h2 class="font-medium text-base mr-auto">Server Environment</h2>
                </div>
                <div class="p-5">
                    @php
                        $os = is_readable('/etc/os-release') ? parse_ini_file('/etc/os-release') : [];
                        $php_vars = [
                            'IP'              => Request::server('SERVER_ADDR') ?? gethostbyname(gethostname()),
                            'Hostname'        => gethostname(),
                            'Server Software' => Request::server('SERVER_SOFTWARE', 'CLI'),
                            'Server OS'       => $os['PRETTY_NAME'] ?? PHP_OS_FAMILY,
                            'Kernel'          => sprintf('%s (%s)', php_uname('r'), php_uname('m')),
                            'Kernel Extended' => php_uname(),
                        ];
                    @endphp
                    <div class="grid grid-cols-1 gap-2">
                        @foreach($php_vars as $name => $value)
                            <div>
                                <span class="text-slate-500">{{$name}}:</span> {{$value}}
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        @if($load)
            <div class="col-span-2 lg:col-span-1">
                <div class="box">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                        <h2 class="font-medium text-base mr-auto">Server Load</h2>
                    </div>
                    <div class="p-5">
                        <div class="grid grid-cols-3 gap-6">
                            <div class="col-span-1">
                                <div class="text-slate-500">1 minute</div>
                                <div class="mt-1.5 flex items-center">
                                    <div class="text-lg">{{ round($load[0], 2) }}</div>
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="text-slate-500">5 minute</div>
                                <div class="mt-1.5 flex items-center">
                                    <div class="text-lg">{{ round($load[1], 2) }}</div>
                                </div>
                            </div>
                            <div class="col-span-1">
                                <div class="text-slate-500">15 minute</div>
                                <div class="mt-1.5 flex items-center">
                                    <div class="text-lg">{{ round($load[2], 2) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        <div class="col-span-2 lg:col-span-1">
            <div class="box">
                <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                    <h2 class="font-medium text-base mr-auto">Debug</h2>
                </div>
                <div class="p-5">
                    <div class="grid grid-cols-2 lg:col-span-1 gap-6">
                        <div class="col-span-1">
                            <div class="text-slate-500">Monitor Size</div>
                            <div class="mt-1.5 flex items-center">
                                <div class="text-lg monitor-size">loading...</div>
                            </div>
                        </div>
                        <div class="col-span-1">
                            <div class="text-slate-500">Window Size</div>
                            <div class="mt-1.5 flex items-center">
                                <div class="text-lg window-size">loading...</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if($redis)
            <div class="col-span-2 lg:col-span-1">
                <div class="box">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                        <h2 class="font-medium text-base mr-auto">Redis</h2>
                    </div>
                    <div class="p-5 grid gap-2">
                        <div>
                            @if($redis['ping'])
                                <flux:icon.check-circle variant="mini" class="inline text-green-600" />
                                <span class="text-slate-500">Ping:</span> PONG ({{ $redis['latency_ms'] }} ms)
                            @else
                                <flux:icon.x-circle variant="mini" class="inline text-red-600" />
                                <span class="text-slate-500">Ping:</span> <span class="break-words">{{ $redis['error'] ?? 'no response' }}</span>
                            @endif
                        </div>
                        @if($redis['version'])
                            <div><span class="text-slate-500">Version:</span> {{ $redis['version'] }}</div>
                        @endif
                        <div><span class="text-slate-500">Used by:</span> {{ implode(', ', $redis['used_by']) }}</div>
                    </div>
                </div>
            </div>
        @endif

        @if($system)
            <div class="col-span-2 lg:col-span-1">
                <div class="box">
                    <div class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60">
                        <h2 class="font-medium text-base mr-auto">System</h2>
                    </div>
                    <div class="p-5 grid gap-2">
                        @if($system['uptime'])
                            <div><span class="text-slate-500">Uptime:</span> {{ $format_uptime($system['uptime']) }}</div>
                        @endif
                        @if($system['memory_total'])
                            <div>
                                <span class="text-slate-500">Memory:</span>
                                {{ $format_bytes($system['memory_available']) }} available of {{ $format_bytes($system['memory_total']) }}
                            </div>
                        @endif
                        @if($system['cpu_cores'])
                            <div><span class="text-slate-500">CPU cores:</span> {{ $system['cpu_cores'] }}</div>
                            @if($load)
                                <div><span class="text-slate-500">Load per core (1 min):</span> {{ round($load[0] / $system['cpu_cores'], 2) }}</div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        @endif
    </div>

    @push('scripts')
        <script>
            window.onload = (event) => {
                document.querySelector('.monitor-size').textContent = window.screen.width + 'x' + window.screen.height;
                document.querySelector('.window-size').textContent = window.innerWidth + 'x' + window.innerHeight;

                window.addEventListener('resize', (event) => {
                    document.querySelector('.window-size').textContent = window.innerWidth + 'x' + window.innerHeight;
                });
            };
        </script>
    @endpush
</x-dynamic-component>
