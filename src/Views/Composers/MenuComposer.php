<?php

namespace Ades4827\Sprintflow\Views\Composers;

use Illuminate\View\View;

/**
 * Shares the menus in "sprintflow.menus" with a view and finds the active entry for the current route.
 *
 * Register it on the layout that renders the menu:
 * View::composer('*app.sidebar', \Ades4827\Sprintflow\Views\Composers\MenuComposer::class);
 *
 * Each menu is a [class, method] callable returning entries like:
 * [
 *     'posts' => ['title' => 'Posts', 'icon' => 'table-cells', 'route_name' => 'admin.posts.index', 'params' => [], 'permission' => 'posts.view'],
 *     'settings' => ['title' => 'Admin', 'permission' => 'settings.menu', 'sub_menu' => [ ...entries... ]],
 * ]
 *
 * Shared variables: one per menu (the config key, e.g. $admin_menu), $first_level_active_index,
 * $second_level_active_index and $page_name (current route name).
 */
class MenuComposer
{
    public function compose(View $view): void
    {
        if (is_null(request()->route())) {
            return;
        }

        $pageName = request()->route()->getName();
        $activeMenu = ['first_level_active_index' => '', 'second_level_active_index' => ''];

        foreach (config('sprintflow.menus', []) as $variableName => $menuProvider) {
            $menu = call_user_func($menuProvider);
            $view->with($variableName, $menu);

            if ($activeMenu['first_level_active_index'] === '') {
                $activeMenu = $this->activeMenu($menu, $pageName);
            }
        }

        $view->with('first_level_active_index', $activeMenu['first_level_active_index']);
        $view->with('second_level_active_index', $activeMenu['second_level_active_index']);
        $view->with('page_name', $pageName);
    }

    /**
     * Find the first and second level keys whose route_name matches the current route.
     *
     * When the route has an "area" parameter, a sub menu entry matches only if its params.area is the same.
     *
     * @return array{first_level_active_index: string, second_level_active_index: string}
     */
    public function activeMenu(array $menuTree, ?string $pageName): array
    {
        $firstLevelActiveIndex = '';
        $secondLevelActiveIndex = '';

        foreach ($menuTree as $menuKey => $menu) {
            if (isset($menu['route_name']) && $menu['route_name'] == $pageName) {
                $firstLevelActiveIndex = $menuKey;
            }

            if (isset($menu['sub_menu'])) {
                foreach ($menu['sub_menu'] as $subMenuKey => $subMenu) {
                    if (isset($subMenu['route_name']) && $subMenu['route_name'] == $pageName) {
                        if (request()->route('area') && isset($subMenu['params']['area']) && $subMenu['params']['area'] == request()->route('area')) {
                            $firstLevelActiveIndex = $menuKey;
                            $secondLevelActiveIndex = $subMenuKey;
                        } elseif (! request()->route('area')) {
                            $firstLevelActiveIndex = $menuKey;
                            $secondLevelActiveIndex = $subMenuKey;
                        }
                    }
                }
            }
        }

        return [
            'first_level_active_index' => $firstLevelActiveIndex,
            'second_level_active_index' => $secondLevelActiveIndex,
        ];
    }
}
