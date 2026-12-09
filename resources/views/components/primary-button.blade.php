<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-ink']) }}>
    {{ $slot }}
</button>
