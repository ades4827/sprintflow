<?php

namespace Ades4827\Sprintflow\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/**
 * Ready-made admin pages (Flux views): permissions summary, settings and system status.
 *
 * Register the routes inside the admin auth group:
 * Route::get('/permission-list', [AdminPageController::class, 'permission_list'])->name('admin.permission_list');
 * Route::get('/settings', [AdminPageController::class, 'settings'])->name('admin.settings');
 * Route::get('/status', [AdminPageController::class, 'status'])->name('admin.status');
 *
 * The views use the layout component in "sprintflow.admin_pages.layout" (default "layouts::admin").
 */
class AdminPageController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:settings.permission_list')->only(['permission_list']);
        $this->middleware('permission:settings.settings')->only(['settings']);
        $this->middleware('permission:settings.status')->only(['status']);
    }

    /**
     * Matrix of permissions by role, one tab per guard. The "admin" role is excluded (it has every permission).
     */
    public function permission_list(Request $request): View
    {
        $roleModel = config('permission.models.role');
        $permissionModel = config('permission.models.permission');

        $roles = $roleModel::with('permissions')->where('name', '!=', 'admin')->get();

        $guards = $roles->pluck('guard_name')->unique()->values()->all();

        $permissions = $permissionModel::whereHas('roles', function ($query) {
            $query->where('name', '!=', 'admin');
        })->orderBy('guard_name')->orderBy('name')->get();

        return view('sprintflow_fluxui::admin.permission-list', compact('guards', 'roles', 'permissions'));
    }

    /**
     * Page with the <livewire:sf.settings /> form.
     */
    public function settings(Request $request): View
    {
        return view('sprintflow_fluxui::admin.settings');
    }

    /**
     * Versions, PHP configuration, server, load, database, Redis, storage and application health information.
     *
     * Reads the optional base_path('version.json') with "version", "commit" and "buildDate" written by the deploy.
     */
    public function status(Request $request): View
    {
        try {
            $artifact_version = json_decode(
                file_get_contents(base_path('version.json')),
                true,
                flags: JSON_THROW_ON_ERROR
            );
        } catch (Throwable $e) {
            $artifact_version = null;
        }

        $load = function_exists('sys_getloadavg') ? (sys_getloadavg() ?: null) : null;
        $debug_in_production = config('app.debug') && app()->isProduction();
        $application = $this->applicationInfo();
        $database = $this->databaseInfo();
        $redis = $this->redisInfo();
        $storage = $this->storageInfo();
        $system = $this->systemInfo();

        return view('sprintflow_fluxui::admin.status', compact(
            'load', 'artifact_version', 'debug_in_production', 'application', 'database', 'redis', 'storage', 'system'
        ));
    }

    /**
     * Laravel caches, maintenance mode and pending migrations.
     *
     * @return array{config_cached: bool, routes_cached: bool, events_cached: bool, maintenance: bool, pending_migrations: string[]|null, migrations_error: string|null}
     */
    protected function applicationInfo(): array
    {
        $info = [
            'config_cached' => app()->configurationIsCached(),
            'routes_cached' => app()->routesAreCached(),
            'events_cached' => app()->eventsAreCached(),
            'maintenance' => app()->isDownForMaintenance(),
            'pending_migrations' => null,
            'migrations_error' => null,
        ];

        try {
            $migrator = app('migrator');

            if (! $migrator->repositoryExists()) {
                $info['migrations_error'] = 'Migrations table not found';

                return $info;
            }

            // Same paths used by "php artisan migrate": package paths plus database/migrations.
            $files = $migrator->getMigrationFiles(array_merge($migrator->paths(), [database_path('migrations')]));
            $ran = $migrator->getRepository()->getRan();

            $info['pending_migrations'] = array_values(array_diff(array_keys($files), $ran));
        } catch (Throwable $e) {
            $info['migrations_error'] = $e->getMessage();
        }

        return $info;
    }

    /**
     * Driver, server version, size and latency of the default connection.
     *
     * @return array{driver: string, version: string|null, size: int|null, latency_ms: float|null, error: string|null}
     */
    protected function databaseInfo(): array
    {
        $info = [
            'driver' => (string) config('database.default'),
            'version' => null,
            'size' => null,
            'latency_ms' => null,
            'error' => null,
        ];

        try {
            $connection = DB::connection();
            $info['driver'] = $connection->getDriverName();

            // Open the connection first, so the latency measures only the query round trip.
            $connection->getPdo();
            $start = hrtime(true);
            $connection->select('select 1');
            $info['latency_ms'] = round((hrtime(true) - $start) / 1e6, 2);

            // PDO server version: works for mysql, mariadb, pgsql, sqlite and sqlsrv.
            $info['version'] = $connection->getServerVersion();
        } catch (Throwable $e) {
            $info['error'] = $e->getMessage();

            return $info;
        }

        try {
            $database = $connection->getConfig('database');

            if ($info['driver'] === 'sqlite' && is_string($database) && $database !== ':memory:' && is_file($database)) {
                $info['size'] = filesize($database) ?: null;
            } else {
                $info['size'] = (int) collect($connection->getSchemaBuilder()->getTables())->sum('size') ?: null;
            }
        } catch (Throwable $e) {
            // Size is optional: some servers do not allow reading the table statistics.
        }

        return $info;
    }

    /**
     * Redis ping and version, only when cache, session, queue or broadcasting use it.
     *
     * @return array{used_by: string[], ping: bool, latency_ms: float|null, version: string|null, error: string|null}|null
     */
    protected function redisInfo(): ?array
    {
        $used_by = array_keys(array_filter([
            'cache' => config('cache.stores.'.config('cache.default').'.driver') === 'redis',
            'session' => config('session.driver') === 'redis',
            'queue' => config('queue.connections.'.config('queue.default').'.driver') === 'redis',
            'broadcasting' => config('broadcasting.connections.'.config('broadcasting.default').'.driver') === 'redis',
        ]));

        if ($used_by === []) {
            return null;
        }

        $info = [
            'used_by' => $used_by,
            'ping' => false,
            'latency_ms' => null,
            'version' => null,
            'error' => null,
        ];

        try {
            $connection = Redis::connection();

            $start = hrtime(true);
            $pong = $connection->ping();
            $info['latency_ms'] = round((hrtime(true) - $start) / 1e6, 2);
            // phpredis returns true or "+PONG", predis a Status object with "PONG".
            $info['ping'] = $pong === true || str_contains(strtoupper((string) $pong), 'PONG');

            $server = $connection->info('server');
            // phpredis returns a flat array, predis groups by section.
            $info['version'] = $server['redis_version'] ?? $server['Server']['redis_version'] ?? null;
        } catch (Throwable $e) {
            $info['error'] = $e->getMessage();
        }

        return $info;
    }

    /**
     * Disk space of the storage folder, writable folders and public storage links.
     *
     * @return array{disk_free: int|null, disk_total: int|null, writable: array<string, bool>, links: array<string, bool>}
     */
    protected function storageInfo(): array
    {
        $free = function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;
        $total = function_exists('disk_total_space') ? @disk_total_space(storage_path()) : false;

        $writable = [];
        foreach ([storage_path(), storage_path('framework'), storage_path('logs'), base_path('bootstrap/cache')] as $path) {
            $writable[$this->relativePath($path)] = is_dir($path) && is_writable($path);
        }

        $links = [];
        foreach (array_keys(config('filesystems.links', [public_path('storage') => storage_path('app/public')])) as $link) {
            // file_exists() follows the link: a broken link counts as missing. Also true for Windows junctions.
            $links[$this->relativePath($link)] = file_exists($link);
        }

        return [
            'disk_free' => $free === false ? null : (int) $free,
            'disk_total' => $total === false ? null : (int) $total,
            'writable' => $writable,
            'links' => $links,
        ];
    }

    /**
     * Uptime, memory and CPU cores. Uptime and memory are read from /proc (Linux only).
     *
     * @return array{uptime: int|null, memory_total: int|null, memory_available: int|null, cpu_cores: int|null}|null
     */
    protected function systemInfo(): ?array
    {
        $info = [
            'uptime' => null,
            'memory_total' => null,
            'memory_available' => null,
            'cpu_cores' => null,
        ];

        if (@is_readable('/proc/uptime') && ($uptime = @file_get_contents('/proc/uptime')) !== false) {
            $info['uptime'] = (int) explode(' ', trim($uptime))[0];
        }

        if (@is_readable('/proc/meminfo') && ($meminfo = @file_get_contents('/proc/meminfo')) !== false) {
            // Values are in kB.
            if (preg_match('/^MemTotal:\s+(\d+)/m', $meminfo, $m)) {
                $info['memory_total'] = (int) $m[1] * 1024;
            }
            if (preg_match('/^MemAvailable:\s+(\d+)/m', $meminfo, $m)) {
                $info['memory_available'] = (int) $m[1] * 1024;
            }
        }

        if (@is_readable('/proc/cpuinfo') && ($cpuinfo = @file_get_contents('/proc/cpuinfo')) !== false) {
            $info['cpu_cores'] = preg_match_all('/^processor\s*:/m', $cpuinfo) ?: null;
        } elseif (is_numeric(getenv('NUMBER_OF_PROCESSORS'))) {
            // Windows.
            $info['cpu_cores'] = (int) getenv('NUMBER_OF_PROCESSORS');
        }

        return array_filter($info) === [] ? null : $info;
    }

    protected function relativePath(string $path): string
    {
        return ltrim(str_replace('\\', '/', str_replace(base_path(), '', $path)), '/');
    }
}
