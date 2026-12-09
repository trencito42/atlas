<?php

namespace App\Platform\Extensions;

/**
 * The extension points core code offers to modules. Core never references a
 * module class; it asks the registry instead.
 *
 *  - Data contributions:  contribute('server.show', fn (Server $s) => [...])
 *                         collect('server.show', $server)  → merged arrays
 *  - Validation rules:    rules('server.form') (same mechanism, merged)
 *  - View slots:          slot('server.form.fields', 'sourcebans::server-fields')
 *
 *                         Blade: extensionSlot directive ('server.form.fields', ['server' => $server])
 *  - Navigation:          nav('admin', ['label' => ..., 'route' => ..., 'icon' => ...])
 *
 * Contributions are registered by enabled modules during boot, so a disabled
 * module simply contributes nothing.
 */
class ExtensionRegistry
{
    /** @var array<string,list<array{0:int,1:callable}>> */
    private array $contributors = [];

    /** @var array<string,list<array{priority:int,view:string,data:array}>> */
    private array $slots = [];

    /** @var array<string,list<array>> */
    private array $nav = [];

    public function contribute(string $point, callable $contributor, int $priority = 100): void
    {
        $this->contributors[$point][] = [$priority, $contributor];
    }

    /**
     * Calls every contributor of $point and merges the arrays they return.
     * A failing contributor is logged and skipped so one module cannot take
     * down a core page.
     */
    public function collect(string $point, mixed ...$args): array
    {
        $result = [];
        $items = $this->contributors[$point] ?? [];
        usort($items, fn ($a, $b) => $a[0] <=> $b[0]);

        foreach ($items as [, $contributor]) {
            try {
                $value = $contributor(...$args);
            } catch (\Throwable $e) {
                report($e);

                continue;
            }
            if (is_array($value)) {
                $result = array_merge($result, $value);
            }
        }

        return $result;
    }

    public function hasContributors(string $point): bool
    {
        return ! empty($this->contributors[$point]);
    }

    public function slot(string $name, string $view, array $data = [], int $priority = 100): void
    {
        $this->slots[$name][] = ['priority' => $priority, 'view' => $view, 'data' => $data];
    }

    /** @return list<array{priority:int,view:string,data:array}> */
    public function slotViews(string $name): array
    {
        $views = $this->slots[$name] ?? [];
        usort($views, fn ($a, $b) => $a['priority'] <=> $b['priority']);

        return $views;
    }

    public function renderSlot(string $name, array $data = []): string
    {
        $html = '';
        foreach ($this->slotViews($name) as $slot) {
            try {
                $html .= view($slot['view'], array_merge($slot['data'], $data))->render();
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $html;
    }

    /**
     * @param  array{label:string,route:string,icon?:string,permission?:string,match?:string,priority?:int}  $item
     */
    public function nav(string $menu, array $item): void
    {
        $this->nav[$menu][] = $item + ['priority' => 100, 'icon' => null, 'permission' => null, 'match' => null];
    }

    /** @return list<array> */
    public function navItems(string $menu): array
    {
        $items = $this->nav[$menu] ?? [];
        usort($items, fn ($a, $b) => $a['priority'] <=> $b['priority']);

        return $items;
    }
}
