<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Clergy;
use Illuminate\Contracts\View\View;

class PublicClergyController extends Controller
{
    /**
     * Active lang (scope), at public na columns lang ang kinukuha.
     */
    public function index(): View
    {
        $clergies = Clergy::active()
            ->orderBy('clergy_name')
            ->orderBy('id')
            ->get(['id', 'clergy_name', 'clergy_role', 'profile_image']);

        return view('public.clergies', ['clergies' => $clergies]);
    }
}