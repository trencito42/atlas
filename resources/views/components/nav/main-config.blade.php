@php
    // Core site navigation items (shared by desktop + mobile)
    $mainNav = [
        [ 'label' => 'Servers', 'icon' => 'dns', 'route' => 'servers.index', 'pattern' => 'servers.*' ],
        [ 'label' => 'Forums', 'icon' => 'forum', 'route' => 'forums.index', 'pattern' => 'forums.*' ],
        [ 'label' => 'Members', 'icon' => 'group', 'route' => 'members.index', 'pattern' => 'members.*' ],
    ];
    if(Route::has('dashboard')) {
        // Insert dashboard after forums for logged in users only (handled when rendering)
        array_splice($mainNav, 2, 0, [[ 'label' => 'Dashboard', 'icon' => 'space_dashboard', 'route' => 'dashboard', 'pattern' => 'dashboard', 'auth' => 'only' ]]);
    }
@endphp