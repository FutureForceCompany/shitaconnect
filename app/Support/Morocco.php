<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Reference list of regions and cities. Cities are stored by name on
 * members, pages, offers and events; this list is what forms accept.
 */
class Morocco
{
    /**
     * The twelve regions and their main cities, with the approximate
     * coordinates of each city centre (used to centre maps).
     *
     * @var array<string, array<string, array{float, float}>>
     */
    public const REGIONS = [
        'Tanger-Tétouan-Al Hoceïma' => [
            'Tanger' => [35.76, -5.83], 'Tétouan' => [35.57, -5.37], 'Al Hoceïma' => [35.25, -3.93], 'Larache' => [35.19, -6.16],
            'Ksar El Kébir' => [35.00, -5.90], 'Chefchaouen' => [35.17, -5.27], 'Fnideq' => [35.85, -5.36], 'M’diq' => [35.68, -5.32],
            'Martil' => [35.62, -5.28], 'Asilah' => [35.47, -6.03], 'Ouezzane' => [34.80, -5.58],
        ],
        'L’Oriental' => [
            'Oujda' => [34.68, -1.91], 'Nador' => [35.17, -2.93], 'Berkane' => [34.92, -2.32], 'Taourirt' => [34.41, -2.90],
            'Guercif' => [34.23, -3.35], 'Jerada' => [34.31, -2.16], 'Figuig' => [32.11, -1.23], 'Driouch' => [34.98, -3.38], 'Saïdia' => [35.09, -2.24],
        ],
        'Fès-Meknès' => [
            'Fès' => [34.03, -5.00], 'Meknès' => [33.89, -5.55], 'Taza' => [34.21, -4.01], 'Sefrou' => [33.83, -4.83], 'Ifrane' => [33.53, -5.11],
            'Azrou' => [33.44, -5.22], 'El Hajeb' => [33.69, -5.37], 'Taounate' => [34.54, -4.64], 'Boulemane' => [33.36, -4.73], 'Moulay Yacoub' => [34.09, -5.18],
        ],
        'Rabat-Salé-Kénitra' => [
            'Rabat' => [34.02, -6.84], 'Salé' => [34.05, -6.80], 'Kénitra' => [34.26, -6.58], 'Témara' => [33.93, -6.91], 'Skhirat' => [33.85, -7.03],
            'Khémisset' => [33.82, -6.07], 'Tiflet' => [33.89, -6.31], 'Sidi Kacem' => [34.22, -5.71], 'Sidi Slimane' => [34.26, -5.93],
        ],
        'Béni Mellal-Khénifra' => [
            'Béni Mellal' => [32.34, -6.36], 'Khénifra' => [32.94, -5.67], 'Khouribga' => [32.88, -6.91], 'Fquih Ben Salah' => [32.50, -6.69],
            'Azilal' => [31.96, -6.57], 'Kasba Tadla' => [32.60, -6.27], 'Oued Zem' => [32.86, -6.57],
        ],
        'Casablanca-Settat' => [
            'Casablanca' => [33.57, -7.59], 'Mohammedia' => [33.69, -7.38], 'El Jadida' => [33.25, -8.51], 'Settat' => [33.00, -7.62],
            'Berrechid' => [33.27, -7.59], 'Benslimane' => [33.61, -7.12], 'Bouskoura' => [33.45, -7.65], 'Médiouna' => [33.45, -7.52],
            'Nouaceur' => [33.37, -7.57], 'Sidi Bennour' => [32.65, -8.43], 'Azemmour' => [33.29, -8.34], 'Bouznika' => [33.79, -7.16],
        ],
        'Marrakech-Safi' => [
            'Marrakech' => [31.63, -8.00], 'Safi' => [32.30, -9.24], 'Essaouira' => [31.51, -9.77], 'El Kelaâ des Sraghna' => [32.05, -7.41],
            'Ben Guerir' => [32.24, -7.95], 'Youssoufia' => [32.25, -8.53], 'Chichaoua' => [31.54, -8.77], 'Tahannaout' => [31.35, -7.95],
        ],
        'Drâa-Tafilalet' => [
            'Errachidia' => [31.93, -4.43], 'Ouarzazate' => [30.92, -6.91], 'Zagora' => [30.33, -5.84], 'Tinghir' => [31.51, -5.53],
            'Midelt' => [32.68, -4.73], 'Erfoud' => [31.43, -4.23],
        ],
        'Souss-Massa' => [
            'Agadir' => [30.42, -9.60], 'Inezgane' => [30.36, -9.54], 'Aït Melloul' => [30.33, -9.50], 'Taroudant' => [30.47, -8.88],
            'Tiznit' => [29.70, -9.73], 'Biougra' => [30.21, -9.37], 'Tata' => [29.74, -7.97],
        ],
        'Guelmim-Oued Noun' => [
            'Guelmim' => [28.99, -10.06], 'Tan-Tan' => [28.44, -11.10], 'Sidi Ifni' => [29.38, -10.17], 'Assa' => [28.61, -9.43],
        ],
        'Laâyoune-Sakia El Hamra' => [
            'Laâyoune' => [27.15, -13.20], 'Boujdour' => [26.13, -14.48], 'Tarfaya' => [27.94, -12.93], 'Es-Semara' => [26.74, -11.67],
        ],
        'Dakhla-Oued Ed-Dahab' => [
            'Dakhla' => [23.69, -15.94], 'Aousserd' => [22.55, -14.33],
        ],
    ];

    /**
     * Regions with their cities, as stored (the Shita team can add cities
     * in the table without a release).
     *
     * @return list<array{region: string, cities: list<array{name: string, lat: float, lng: float}>}>
     */
    public static function regions(): array
    {
        /** @var list<array{region: string, cities: list<array{name: string, lat: float, lng: float}>}> */
        return Cache::remember('reference.cities', 3600, self::load(...));
    }

    /**
     * @return list<array{region: string, cities: list<array{name: string, lat: float, lng: float}>}>
     */
    private static function load(): array
    {
        $regions = [];

        foreach (DB::table('regions')->orderBy('id')->get() as $region) {
            $cities = [];

            foreach (DB::table('cities')->where('region_id', $region->id)->orderBy('name')->get() as $city) {
                $cities[] = ['name' => (string) $city->name, 'lat' => (float) $city->latitude, 'lng' => (float) $city->longitude];
            }

            $regions[] = ['region' => (string) $region->name, 'cities' => $cities];
        }

        return $regions;
    }

    /**
     * @return list<string>
     */
    public static function citiesOf(string $region): array
    {
        foreach (self::regions() as $entry) {
            if ($entry['region'] === $region) {
                return array_column($entry['cities'], 'name');
            }
        }

        return [];
    }

    /**
     * @return list<array{value: string, label: string}>
     */
    public static function regionOptions(): array
    {
        return array_map(fn (array $entry): array => ['value' => $entry['region'], 'label' => $entry['region']], self::regions());
    }
}
