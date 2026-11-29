{{-- Shared fields ng add at edit modal. Vars: $mode (create|edit), $err (MessageBag), $idp (id prefix), $areas_list --}}
@foreach ([
    'chapel_name' => ['Chapel name', 100],
    'chapel_coordinator' => ['Chapel coordinator', 150],
    'chapel_address' => ['Chapel address', 150],
    'patron_st' => ['Patron saint', 150],
    'fiesta' => ['Fiesta', 100],
] as $name => [$label, $max])
    <div class="mb-3">
        <label for="{{ $idp }}_{{ $name }}" class="form-label">{{ $label }}</label>
        <input type="text" id="{{ $idp }}_{{ $name }}" name="{{ $name }}" maxlength="{{ $max }}" required
               value="{{ $err->any() ? old($name) : '' }}"
               class="form-control @if ($err->has($name)) is-invalid @endif">
        @if ($err->has($name))
            <div class="invalid-feedback">{{ $err->first($name) }}</div>
        @endif
    </div>
@endforeach

<div class="mb-3">
    <label for="{{ $idp }}_chapel_thumbnail" class="form-label">Chapel thumbnail <span class="text-muted small">(optional)</span></label>
    <input type="file" id="{{ $idp }}_chapel_thumbnail" name="chapel_thumbnail" accept="image/jpeg,image/png"
           class="form-control @if ($err->has('chapel_thumbnail')) is-invalid @endif">
    @if ($err->has('chapel_thumbnail'))
        <div class="invalid-feedback">{{ $err->first('chapel_thumbnail') }}</div>
    @endif
    <div class="form-text">
        JPG or PNG only, max {{ config('parish.upload.max_file_mb') }} MB.
        @if ($mode === 'edit') Leave empty to keep the current image. @endif
    </div>
</div>

<div class="mb-3">
    <label for="{{ $idp }}_est_at" class="form-label">Establish at <span class="text-muted small">(optional)</span></label>
    <input type="date" id="{{ $idp }}_est_at" name="est_at"
           value="{{ $err->any() ? old('est_at') : '' }}"
           class="form-control @if ($err->has('est_at')) is-invalid @endif">
    @if ($err->has('est_at'))
        <div class="invalid-feedback">{{ $err->first('est_at') }}</div>
    @endif
</div>

<div class="mb-0">
    <label for="{{ $idp }}_area_id" class="form-label">Area name</label>
    <select id="{{ $idp }}_area_id" name="area_id" required
            class="form-select @if ($err->has('area_id')) is-invalid @endif">
        @if ($areas_list->isEmpty())
            <option value="">There's no area found.</option>
        @else
            <option value="">-- Select area --</option>
            @foreach ($areas_list as $area_option)
                <option value="{{ $area_option->id }}" @selected($err->any() && (int) old('area_id') === (int) $area_option->id)>
                    {{ $area_option->area_name }}{{ $area_option->status === 'disabled' ? ' (disabled)' : '' }}
                </option>
            @endforeach
        @endif
    </select>
    @if ($err->has('area_id'))
        <div class="invalid-feedback">{{ $err->first('area_id') }}</div>
    @endif
</div>