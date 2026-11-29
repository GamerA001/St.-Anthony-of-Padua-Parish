{{-- Shared fields ng create at edit modal. Vars: $err (MessageBag), $idp (id prefix) --}}
<div class="mb-3">
    <label for="{{ $idp }}_album_title" class="form-label">Album name</label>
    <input type="text" id="{{ $idp }}_album_title" name="album_title" maxlength="100" required
           value="{{ $err->any() ? old('album_title') : '' }}"
           class="form-control @if ($err->has('album_title')) is-invalid @endif">
    @if ($err->has('album_title'))
        <div class="invalid-feedback">{{ $err->first('album_title') }}</div>
    @endif
</div>

<div class="mb-0">
    <label for="{{ $idp }}_description" class="form-label">Description <span class="text-muted small">(optional)</span></label>
    <textarea id="{{ $idp }}_description" name="description" rows="3" maxlength="200"
              class="form-control @if ($err->has('description')) is-invalid @endif">{{ $err->any() ? old('description') : '' }}</textarea>
    @if ($err->has('description'))
        <div class="invalid-feedback">{{ $err->first('description') }}</div>
    @endif
</div>