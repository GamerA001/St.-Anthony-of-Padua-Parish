{{-- Warning modal ng disable/enable. Ang form action ay pinupunan ng live_search.js (data-fill-action).
     Vars: $id, $title, $message, $label, $field, $button, $button_class --}}
<x-modal :id="$id" :title="$title">
    <form id="{{ $id }}_form" method="POST" action="" data-lock-on-submit>
        @csrf
        @method('PATCH')
        <div class="alert alert-warning">{{ $message }}</div>
        <label for="{{ $id }}_name" class="form-label small text-muted mb-0">{{ $label }}</label>
        <input type="text" id="{{ $id }}_name" name="{{ $field }}" readonly class="form-control-plaintext fw-semibold">
    </form>

    <x-slot:footer>
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="submit" form="{{ $id }}_form" class="btn {{ $button_class }}">{{ $button }}</button>
    </x-slot:footer>
</x-modal>