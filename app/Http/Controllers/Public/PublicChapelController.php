<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Chapel;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class PublicChapelController extends Controller
{
    /**
     * Active na chapel sa active na area lang, naka-group by area.
     */
    public function index(): View
    {
        $chapel_groups = Chapel::publiclyVisible()
            ->with(['area' => fn ($query) => $query->active()->select(['id', 'area_name'])])
            ->orderBy('chapel_name')
            ->orderBy('id')
            ->get([
                'id', 'area_id', 'chapel_thumbnail', 'chapel_name',
                'chapel_address', 'patron_st', 'fiesta', 'est_at',
            ])
            // Proteksyon kung na-disable ang area sa pagitan ng dalawang query.
            ->filter(fn (Chapel $chapel): bool => $chapel->area !== null)
            ->groupBy('area_id')
            ->sortBy(
                fn (Collection $chapels): string => $chapels->first()->area->area_name,
                SORT_NATURAL | SORT_FLAG_CASE
            );

        return view('public.chapels', ['chapel_groups' => $chapel_groups]);
    }
}