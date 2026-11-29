@if (session(\App\Support\Messages::FLASH_SUCCESS))
    <div class="alert alert-success alert-dismissible fade show" role="alert">
        {{ session(\App\Support\Messages::FLASH_SUCCESS) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if (session(\App\Support\Messages::FLASH_ERROR))
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        {{ session(\App\Support\Messages::FLASH_ERROR) }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif