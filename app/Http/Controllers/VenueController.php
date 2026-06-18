<?php

namespace App\Http\Controllers;

use App\Http\Resources\SchemeVersionResource;
use App\Http\Resources\VenueResource;
use App\Models\Venue;
use App\Services\SchemeVersionSelector;
use Illuminate\Http\Request;

class VenueController extends Controller
{
    public function index()
    {
        return VenueResource::collection(Venue::query()->orderBy('name')->get());
    }

    public function schemeVersions(Request $request, Venue $venue, SchemeVersionSelector $selector)
    {
        $status = $request->get('status', 'published');

        $versions = $selector->publishedVersionsForVenue($venue);

        if ($status !== 'published') {
            $versions = $venue->schemeTemplates()
                ->with(['versions' => fn ($query) => $query->where('status', $status)->with('template')->orderBy('name')])
                ->get()
                ->flatMap(fn ($template) => $template->versions);
        }

        return SchemeVersionResource::collection($versions);
    }
}
