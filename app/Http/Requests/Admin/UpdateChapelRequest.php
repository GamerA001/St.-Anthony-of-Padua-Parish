<?php

namespace App\Http\Requests\Admin;

use App\Models\Chapel;

class UpdateChapelRequest extends StoreChapelRequest
{
    protected $errorBag = 'chapel_update';

    public function authorize(): bool
    {
        $chapel = $this->route('chapel');

        return $chapel instanceof Chapel
            && ($this->user()?->can('update', $chapel) ?? false);
    }
}