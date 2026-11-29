@props([
    'label' => 'Actions',
    'ariaLabel' => null,
    'align' => 'end',
    'direction' => 'down',
    'buttonClass' => 'btn btn-sm btn-light',
    'menuClass' => '',
    'menuWidth' => null,
    'autoClose' => 'true',
])

<div {{ $attributes->class(['dropup' => $direction === 'up', 'dropdown' => $direction !== 'up']) }}>
    <button type="button" class="{{ $buttonClass }}" data-bs-toggle="dropdown"
            data-bs-auto-close="{{ $autoClose }}" aria-expanded="false"
            @if ($ariaLabel) aria-label="{{ $ariaLabel }}" @endif>{{ $label }}</button>

    <div class="dropdown-menu dropdown-menu-{{ $align }} {{ $menuClass }}"
         @if ($menuWidth) style="min-width: {{ $menuWidth }};" @endif>
        {{ $slot }}
    </div>
</div>