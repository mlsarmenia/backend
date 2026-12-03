<?php

namespace App\Http\Controllers;

use App\Models\Estate;
use App\Scopes\EstateScope;
use App\Services\PublicEstateDetailsService;
use Illuminate\Contracts\View\View;

class PublicEstateController extends Controller
{
    public function show(int $estate, PublicEstateDetailsService $detailsService): View
    {
        $estate = Estate::withoutGlobalScope(EstateScope::class)
            ->whereKey($estate)
            ->where('is_published', true)
            ->firstOrFail();

        return view('estates.show', $detailsService->viewData($estate));
    }
}
