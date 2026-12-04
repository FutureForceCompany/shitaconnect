import { cities as citiesRoute } from '@/routes/reference';

export type City = { name: string; lat: number; lng: number };
export type Region = { region: string; cities: City[] };

let cache: Promise<Region[]> | null = null;

/** Regions and cities of the reference list, fetched once per visit. */
export function loadRegions(): Promise<Region[]> {
    cache ??= fetch(citiesRoute().url, {
        headers: { Accept: 'application/json' },
    })
        .then((response) => (response.ok ? response.json() : []))
        .catch(() => {
            cache = null;

            return [];
        });

    return cache;
}
