<?php

namespace Ades4827\Sprintflow\Views\Components;

use Ades4827\Sprintflow\Helpers\ColorHelper;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Outputs a <style> block with the CSS variables --color-{name}-{shade} (50-900)
 * generated from the colors in "sprintflow.theme.colors".
 *
 * Put <x-sf::theme-colors /> in the <head>, then map the variables in the Tailwind theme,
 * e.g. @theme { --color-primary-500: var(--color-primary-500); }.
 */
class ThemeColors extends Component
{
    /**
     * @var array<string, array<int, string>> Shades by color name, each shade as "r g b".
     */
    public array $palettes = [];

    public function __construct()
    {
        foreach (config('sprintflow.theme.colors', []) as $name => $color) {
            if (empty($color['hex'])) {
                continue;
            }

            $this->palettes[$name] = ColorHelper::generateShades($color['hex'], (int) ($color['base_shade'] ?? 500));
        }
    }

    public function shouldRender(): bool
    {
        return $this->palettes !== [];
    }

    public function render(): View|Closure|string
    {
        return view('sprintflow::components.theme-colors');
    }
}
