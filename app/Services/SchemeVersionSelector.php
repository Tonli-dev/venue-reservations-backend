<?php

namespace App\Services;

use App\Models\SchemeVersion;
use App\Models\Venue;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SchemeVersionSelector
{
    public function defaultForVenueAndDate(Venue $venue, string $date): ?SchemeVersion
    {
        $eventDate = Carbon::parse($date);

        $rules = $venue->schemeRules()
            ->with('schemeVersion.template')
            ->orderByDesc('priority')
            ->get();

        $matchingRule = $rules->first(fn ($rule) => $rule->matchesDate($eventDate));

        if ($matchingRule) {
            return $matchingRule->schemeVersion;
        }

        return $this->publishedVersionsForVenue($venue)->first();
    }

    public function publishedVersionsForVenue(Venue $venue): Collection
    {
        return SchemeVersion::query()
            ->whereHas('template', fn ($query) => $query->where('venue_id', $venue->id))
            ->where('status', 'published')
            ->with('template')
            ->orderBy('name')
            ->get();
    }
}
