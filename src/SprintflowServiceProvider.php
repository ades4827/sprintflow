<?php

namespace Ades4827\Sprintflow;

use Ades4827\Sprintflow\Commands\CacheTest;
use Ades4827\Sprintflow\Commands\CommandPicker;
use Ades4827\Sprintflow\Commands\PermissionRefresh;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;

class SprintflowServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     */
    public function boot()
    {
        Route::macro('crud', function (string $model, string $controller, array $options = []) {
            $model = new $model();
            // define names
            $model_slug = $model->getClassSlug();
            $section_slug = $model->getClassSlug(true);
            $section_slug_url = str_replace('_', '-', $section_slug);

            $name_prefix = '';
            if (isset($options['name_prefix'])) {
                $name_prefix = $options['name_prefix'];
            }
            static::get($section_slug_url, "$controller@index")->name("{$name_prefix}{$section_slug}.index");
            static::get($section_slug_url."/create", "$controller@create")->name("{$name_prefix}{$section_slug}.create");
            static::get($section_slug_url."/{".$model_slug."}/edit", "$controller@edit")->withTrashed()->name("{$name_prefix}{$section_slug}.edit");
            static::get($section_slug_url."/{deleted_".$model_slug."}/restore", "$controller@restore")->withTrashed()->name("{$name_prefix}{$section_slug}.restore");
            static::get($section_slug_url."/{".$model_slug."}/delete", "$controller@destroy")->name("{$name_prefix}{$section_slug}.delete");

            if(config('sprintflow.crud.has_show', false)) {
                static::get($section_slug_url."/{".$model_slug."}/view", "$controller@show")->withTrashed()->name("{$name_prefix}{$section_slug}.view");
            }
            if(config('sprintflow.crud.method', 'livewire') === 'datatable') {
                static::get($section_slug_url."/datatable", "$controller@datatable")->name("{$name_prefix}{$section_slug}.datatable");
                static::post($section_slug_url."/{".$model_slug."}/status", "$controller@changeStatus")->name("{$name_prefix}{$section_slug}.changeStatus");
            }
        });

        if (config('sprintflow.crud.bind_route_models', true)) {
            $this->bindCrudRouteModels();
        }

        /*
         * Optional methods to load your package assets
         */
        $this->loadTranslationsFrom(__DIR__.'/../lang', 'sprintflow');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'sprintflow');

        if(\Composer\InstalledVersions::isInstalled('livewire/flux')) {
            $this->loadViewsFrom(__DIR__.'/../resources/views_fluxui', 'sprintflow_fluxui');
        }
        if(\Composer\InstalledVersions::isInstalled('wireui/wireui')) {
            $this->loadViewsFrom(__DIR__.'/../resources/views_wireui', 'sprintflow_wireui');
        }

        // $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        if(config('sprintflow.medias.inject_route', false)) {
            $this->loadRoutesFrom(__DIR__.'/routes.php');
        }

        Blade::componentNamespace('Ades4827\\Sprintflow\\Views\\Components', 'sf');

        Livewire::component('sf.settings', \Ades4827\Sprintflow\Livewire\Settings::class);
        Livewire::component('sf.admin-form', \Ades4827\Sprintflow\Livewire\AdminForm::class);
        Livewire::component('sf.user-edit-password', \Ades4827\Sprintflow\Livewire\UserEditPassword::class);
        Livewire::component('sf.user-form', \Ades4827\Sprintflow\Livewire\UserForm::class);
        if (\Composer\InstalledVersions::isInstalled('wire-elements/modal')) {
            Livewire::component('sf.modal-edit', \Ades4827\Sprintflow\Livewire\ModalEdit::class);
        }

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/sprintflow.php' => config_path('sprintflow.php'),
            ], 'sprintflow-config');

            // Publishing the views.
            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/sprintflow'),
            ], 'sprintflow-views');

            // Publishing assets.
            /*$this->publishes([
                __DIR__.'/../resources/assets' => public_path('vendor/sprintflow'),
            ], 'sprintflow-assets');*/

            // Publishing the translation files.
            $this->publishes([
                __DIR__.'/../lang' => $this->app->langPath('vendor/sprintflow'),
            ], 'sprintflow-lang');

            // Registering package commands.
            $this->commands([
                PermissionRefresh::class,
                CommandPicker::class,
                CacheTest::class,
            ]);
        }
    }

    /**
     * Register the application services.
     */
    public function register()
    {
        // Automatically apply the package configuration
        $this->mergeConfigFrom(__DIR__.'/../config/sprintflow.php', 'sprintflow');

        // Register the main class to use with the facade
        $this->app->singleton('sprintflow', function () {
            return new Sprintflow;
        });
    }

    /**
     * Bind the route parameters used by Route::crud() for every model in "sprintflow.crud_entity":
     * {model_slug} resolves an active model, {deleted_model_slug} also a soft-deleted one.
     */
    protected function bindCrudRouteModels(): void
    {
        foreach (config('sprintflow.crud_entity', []) as $model => $controller) {
            if (! method_exists($model, 'classSlug')) {
                continue;
            }

            Route::bind($model::classSlug(), fn ($id) => $model::findOrFail($id));

            Route::bind('deleted_'.$model::classSlug(), function ($id) use ($model) {
                $query = $model::query();
                if (method_exists($model, 'bootSoftDeletes')) {
                    $query->withTrashed();
                }

                return $query->where('id', $id)->firstOrFail();
            });
        }
    }
}
