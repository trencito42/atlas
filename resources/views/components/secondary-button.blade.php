<button {{ $attributes->merge(['type' => 'button', 'class' => 'ec-btn ec-btn-md ec-btn-secondary']) }}>
    {{ $slot }}
</button>
