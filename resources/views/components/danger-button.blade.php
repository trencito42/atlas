<button {{ $attributes->merge(['type' => 'submit', 'class' => 'ec-btn ec-btn-md ec-btn-danger']) }}>
    {{ $slot }}
</button>
