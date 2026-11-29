{{-- Shared fields ng add at edit modal. Vars: $mode (create|edit), $err (MessageBag), $idp (id prefix) --}}
<div class="mb-3">
    <label for="{{ $idp }}_clergy_name" class="form-label">Clergy name</label>
    <input type="text" id="{{ $idp }}_clergy_name" name="clergy_name" maxlength="200" required
           value="{{ $err->any() ? old('clergy_name') : '' }}"
           class="form-control @if ($err->has('clergy_name')) is-invalid @endif">
    @if ($err->has('clergy_name'))
        <div class="invalid-feedback">{{ $err->first('clergy_name') }}</div>
    @endif
</div>

<div class="mb-3">
    <label for="{{ $idp }}_profile_image" class="form-label">Profile image <span class="text-muted small">(optional)</span></label>
    <input type="file" id="{{ $idp }}_profile_image" name="profile_image" accept="image/jpeg,image/png"
           class="form-control @if ($err->has('profile_image')) is-invalid @endif">
    @if ($err->has('profile_image'))
        <div class="invalid-feedback">{{ $err->first('profile_image') }}</div>
    @endif
    <div class="form-text">
        JPG or PNG only, max {{ config('parish.upload.max_file_mb') }} MB.
        @if ($mode === 'edit') Leave empty to keep the current image. @endif
    </div>
</div>

<div class="mb-3">
    <label for="{{ $idp }}_clergy_role" class="form-label">Role</label>
    <input type="text" id="{{ $idp }}_clergy_role" name="clergy_role" maxlength="100" required
           value="{{ $err->any() ? old('clergy_role') : '' }}"
           class="form-control @if ($err->has('clergy_role')) is-invalid @endif">
    @if ($err->has('clergy_role'))
        <div class="invalid-feedback">{{ $err->first('clergy_role') }}</div>
    @endif
</div>

<div class="row">
    <div class="col-12 col-md-6 mb-3">
        <label for="{{ $idp }}_birthdate" class="form-label">Birthday</label>
        <input type="date" id="{{ $idp }}_birthdate" name="birthdate" required
               value="{{ $err->any() ? old('birthdate') : '' }}"
               class="form-control @if ($err->has('birthdate')) is-invalid @endif">
        @if ($err->has('birthdate'))
            <div class="invalid-feedback">{{ $err->first('birthdate') }}</div>
        @endif
    </div>

    <div class="col-12 col-md-6 mb-3">
        <label for="{{ $idp }}_sacerdotal_date" class="form-label">Sacerdotal <span class="text-muted small">(optional)</span></label>
        <input type="date" id="{{ $idp }}_sacerdotal_date" name="sacerdotal_date"
               value="{{ $err->any() ? old('sacerdotal_date') : '' }}"
               class="form-control @if ($err->has('sacerdotal_date')) is-invalid @endif">
        @if ($err->has('sacerdotal_date'))
            <div class="invalid-feedback">{{ $err->first('sacerdotal_date') }}</div>
        @endif
    </div>
</div>

<div class="mb-3">
    <label for="{{ $idp }}_start_at" class="form-label">Start of service</label>
    <input type="date" id="{{ $idp }}_start_at" name="start_at" required
           value="{{ $err->any() ? old('start_at') : '' }}"
           class="form-control @if ($err->has('start_at')) is-invalid @endif">
    @if ($err->has('start_at'))
        <div class="invalid-feedback">{{ $err->first('start_at') }}</div>
    @endif
    @if ($mode === 'create')
        <div class="form-text">End of service is set automatically (3 years after the start).</div>
    @endif
</div>

@if ($mode === 'edit')
    <div class="mb-3">
        <label for="{{ $idp }}_end_at" class="form-label">End of service</label>
        <input type="date" id="{{ $idp }}_end_at" name="end_at"
               value="{{ $err->any() ? old('end_at') : '' }}"
               class="form-control @if ($err->has('end_at')) is-invalid @endif">
        @if ($err->has('end_at'))
            <div class="invalid-feedback">{{ $err->first('end_at') }}</div>
        @endif
        <div class="form-text">
            Changing Start of service recalculates End of service (+3 years) unless you also change End of service.
            Status always follows End of service.
        </div>
    </div>
@endif