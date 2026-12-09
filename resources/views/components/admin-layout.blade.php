{{-- Legacy <x-admin-layout> pages render inside the Admin CP layout. --}}
@include('admin.layouts.app', ['slot' => $slot, 'header' => $header ?? null])
