<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn border border-ink-200 bg-white text-ink-800 hover:bg-ink-50']) }}>
    {{ $slot }}
</button>
