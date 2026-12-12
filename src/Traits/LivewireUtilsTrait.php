<?php

namespace Ades4827\Sprintflow\Traits;

use Exception;
use Flux\Flux;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

/**
 * Shared helpers for admin Livewire components.
 *
 * Provides:
 * - confirm dialogs before running a component method (confirm(), confirmCallback());
 * - permission checks that abort with 403 (checkPermission());
 * - feedback after an action, as a Flux toast or a redirect (feedbackAndClose(), feedbackAndContinue());
 * - the view of the installed UI kit for package components (uiKitView()).
 *
 * Usually added once to a base component of the project (e.g. App\Livewire\DefaultComponent).
 */
trait LivewireUtilsTrait
{
    use AuthorizesRequests;

    /**
     * Ask the user to confirm, then call $callback on this component with $argv.
     *
     * Dispatches the browser event "confirm" with component_id, callback and argv.
     * The host app must listen to it (confirm modal or SweetAlert) and, on confirmation,
     * call the callback on the component with the given arguments.
     *
     * Blade: wire:click="confirm('removeItem')" or wire:click="confirm('archive', {{ $row->id }})"
     *
     * @param  string  $callback  Name of the public method to call after the confirmation.
     * @param  mixed  ...$argv  Arguments passed to the callback.
     */
    public function confirm($callback, ...$argv)
    {
        $this->dispatch('confirm', component_id: $this->getId(), callback: $callback, argv: $argv);
    }

    /**
     * Same as confirm(), with a custom dialog.
     *
     * @param  string  $callback  Name of the public method to call after the confirmation.
     * @param  array{title?: string, text?: string, icon?: string, btnconfirm?: string, btncancel?: string, swal_params?: array}  $options  Dialog texts; swal_params is passed as it is to SweetAlert.
     * @param  mixed  ...$argv  Arguments passed to the callback.
     *
     * @throws Exception When $options is not an array.
     */
    public function confirmCallback($callback, $options, ...$argv)
    {
        if(!is_array($options)) {
            throw new Exception('Options must be an array');
        }
        $swal_params = null;
        $title = null;
        $text = null;
        $icon = null;
        $btnconfirm = null;
        $btncancel = null;
        if (isset($options['swal_params'])) {
            $swal_params = $options['swal_params'];
        }
        if (isset($options['title'])) {
            $title = $options['title'];
        }
        if (isset($options['text'])) {
            $text = $options['text'];
        }
        if (isset($options['icon'])) {
            $icon = $options['icon'];
        }
        if (isset($options['btnconfirm'])) {
            $btnconfirm = $options['btnconfirm'];
        }
        if (isset($options['btncancel'])) {
            $btncancel = $options['btncancel'];
        }
        $this->dispatch('confirm', component_id: $this->getId(), callback: $callback, argv: $argv,
            swal_params: $swal_params, title: $title, text: $text, icon: $icon, btnconfirm: $btnconfirm, btncancel: $btncancel);
    }

    /**
     * Abort with 403 unless the logged-in user has the permission.
     *
     * Call it in mount() for the "view" permission and again in the action
     * (e.g. "create" or "update" in submit()), because Livewire actions are separate requests.
     *
     * Example: $this->checkPermission('posts.update');
     *
     * @param  string  $permission  Permission name, e.g. "posts.update".
     * @param  string|null  $guard  Auth guard to read the user from; null uses the default guard.
     */
    protected function checkPermission($permission, $guard = null)
    {
        /*if($guard==null) {
            $available_guards = array_keys(config('auth.guards'));
            if(in_array('admin', $available_guards)) {
                $guard = 'admin';
            }
        }*/

        $user = auth()->guard($guard)->user();
        if (!$user || !$user->can($permission)) {
            abort(403, 'User without "'.$permission.'" permission');
        }
    }

    /**
     * Give feedback after an action and leave the form (requires Flux).
     *
     * - In a modal: shows a toast, closes the modal ("closeModal") and dispatches "modelSaved"
     *   so tables listening to it can refresh.
     * - In a page: redirects to $options['route_name'] with the message in the session "status".
     *
     * Example: return $this->feedbackAndClose('Post salvato', $this->is_modal, ['route_name' => 'admin.posts.index']);
     *
     * @param  string  $message  Text of the toast or of the session status.
     * @param  bool|null  $is_modal  True when the component is rendered inside a modal.
     * @param  array{route_name?: string, route_parameters?: array, type?: string}  $options  route_name is required outside a modal; type is the toast variant (default "success").
     * @return \Illuminate\Http\RedirectResponse|\Livewire\Features\SupportRedirects\Redirector|null
     *
     * @throws \RuntimeException When called outside a modal without route_name.
     */
    public function feedbackAndClose(string $message = '', ?bool $is_modal = false, array $options = [])
    {
        return $this->returnFlux(true, $message, $is_modal, $options);
    }

    /**
     * Give feedback after an action and stay on the form (requires Flux).
     *
     * Shows a toast. In a modal it also dispatches "modelSaved", but the modal stays open.
     *
     * Example: $this->feedbackAndContinue('Salvato', false, ['type' => 'warning']);
     *
     * @param  string  $message  Text of the toast.
     * @param  bool|null  $is_modal  True when the component is rendered inside a modal.
     * @param  array{type?: string}  $options  type is the toast variant (default "success").
     * @return null
     */
    public function feedbackAndContinue(string $message = '', ?bool $is_modal = false, array $options = [])
    {
        return $this->returnFlux(false, $message, $is_modal, $options);
    }

    /**
     * Shared implementation of feedbackAndClose() and feedbackAndContinue().
     *
     * @param  bool  $close  True to close the modal or redirect, false to stay on the form.
     * @param  array{route_name?: string, route_parameters?: array, type?: string}  $options
     */
    private function returnFlux(bool $close, string $message = '', ?bool $is_modal = false, array $options = [])
    {
        // feedback type
        $type = 'success';
        if (isset($options['type'])) {
            $type = $options['type'];
        }

        // if is modal
        if ($is_modal) {
            Flux::toast(text: $message, heading: '', variant: $type);

            if ($close) {
                $this->dispatch('closeModal');
            }
            $this->dispatch('modelSaved');
            return null;
        }

        if($close) {
            if (isset($options['route_name'])) {
                $route_name = $options['route_name'];
            } else {
                throw new \RuntimeException('Route name is required');
            }

            // route_parameters
            $route_parameters = [];
            if (isset($options['route_parameters'])) {
                $route_parameters = $options['route_parameters'];
            }

            // redirect to page
            return redirect()->route($route_name, $route_parameters)->with('status', $message);
        }

        Flux::toast(text: $message, heading: '', variant: $type);
    }

    /**
     * Legacy feedback for WireUI and Yajra datatables.
     *
     * - With $route_name: redirects there, with the message in the session "status".
     * - Without $route_name (modal): dispatches "livewire-alert", closes the modal
     *   (unless 'notCloseModal' is in $options) and refreshes the datatable in $options['table_to_refresh'].
     *   Without table_to_refresh it stops with dd().
     *
     * @param  string  $message  Text of the alert or of the session status.
     * @param  string|null  $route_name  Route to redirect to; null when in a modal.
     * @param  array  $options  ['notCloseModal', 'table_to_refresh' => '#table_id', 'route_parameters' => [...], 'type' => 'success']
     */
    #[\Deprecated('use feedbackAndClose or feedbackAndContinue with Flux')]
    public function return($message, $route_name = null, array $options = [])
    {
        // if is modal
        if ($route_name == null) {
            // type
            $type = 'success';
            if (isset($options['type'])) {
                $type = $options['type'];
            }

            $this->dispatch('livewire-alert', type: $type, title: '', message: $message);

            if (! in_array('notCloseModal', $options)) {
                $this->dispatch('closeModal');
            }
            if (isset($options['table_to_refresh'])) {
                $this->dispatch('eventRefresh-datatable', table_selector: $options['table_to_refresh']);
            } else {
                dd('Missing table_to_refresh option');
            }

            return null;
        }
        // route_parameters
        $route_parameters = [];
        if (isset($options['route_parameters'])) {
            $route_parameters = $options['route_parameters'];
        }

        // rediret to page
        if ($message != '') {
            return redirect()->route($route_name, $route_parameters)->with('status', $message);
        }

        return redirect()->route($route_name, $route_parameters);
    }

    /**
     * All rows of a model as select options.
     *
     * @param  class-string<\Illuminate\Database\Eloquent\Model>  $model  Model with "id" and "name" columns.
     * @return array<int, array{id: int|string, name: string}>
     */
    private function model_to_options(string $model) {
        $options = [];
        foreach ($model::pluck('name', 'id') as $id => $name) {
            $options[] = [
                'id' => $id,
                'name' => $name,
            ];
        }
        return $options;
    }

    /**
     * Resolve a package view for the installed UI kit: Flux first, then WireUI.
     *
     * Example: uiKitView('livewire.admin-form') returns 'sprintflow_fluxui::livewire.admin-form' when Flux is installed.
     *
     * @param  string  $view  View name relative to the views_fluxui / views_wireui folders.
     *
     * @throws \RuntimeException When neither livewire/flux nor wireui/wireui is installed.
     */
    protected function uiKitView(string $view): string
    {
        if (\Composer\InstalledVersions::isInstalled('livewire/flux')) {
            return 'sprintflow_fluxui::'.$view;
        }

        if (\Composer\InstalledVersions::isInstalled('wireui/wireui')) {
            return 'sprintflow_wireui::'.$view;
        }

        throw new \RuntimeException("The view [{$view}] needs livewire/flux or wireui/wireui.");
    }
}
