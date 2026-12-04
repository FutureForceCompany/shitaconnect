<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationType;
use App\Models\Organization;
use App\Support\Morocco;
use App\Support\Present;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Validated practices, pharmacies, laboratories… of a city or region on a map.
 */
class DirectoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $type = OrganizationType::tryFrom((string) $request->query('type'));
        $region = trim((string) $request->query('region'));
        $city = trim((string) $request->query('city'));
        $onDuty = $request->boolean('on_duty');
        $cities = $city !== '' ? [$city] : ($region !== '' ? Morocco::citiesOf($region) : null);

        $organizations = Organization::query()->approved()->withCount('followers')
            ->when($type, fn ($q) => $q->where('type', $type->value))
            ->when($cities !== null, fn ($q) => $q->whereIn('city', $cities))
            ->when($onDuty, fn ($q) => $q->where('on_duty_until', '>=', now()->toDateString()))
            ->orderBy('name')->limit(300)->get();

        return Inertia::render('directory/Index', [
            'organizations' => $organizations->map(fn (Organization $o): array => [
                ...Present::organization($o),
                'address' => $o->address,
                'phone' => $o->phone,
                'latitude' => $o->latitude !== null ? (float) $o->latitude : null,
                'longitude' => $o->longitude !== null ? (float) $o->longitude : null,
                'on_duty' => $o->isOnDuty(),
                'rating' => $o->google_rating !== null ? (float) $o->google_rating : null,
            ])->all(),
            'filters' => ['type' => $type?->value, 'region' => $region, 'city' => $city, 'on_duty' => $onDuty],
            'types' => OrganizationType::options(),
            'regions' => Morocco::regionOptions(),
        ]);
    }
}
