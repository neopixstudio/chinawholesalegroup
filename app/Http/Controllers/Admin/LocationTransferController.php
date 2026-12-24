<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Country;
use App\Models\State;
use App\Support\CsvExport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV import and export of locations. One file format covers all three
 * levels: country, country_code, state, city — state and city may be blank.
 */
class LocationTransferController extends Controller
{
    public const HEADERS = ['country', 'country_code', 'state', 'city'];

    public function importPage()
    {
        return Inertia::render('admin/locations/Import');
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:10240']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = array_map(fn ($h) => strtolower(trim(preg_replace('/^\xEF\xBB\xBF/', '', $h))), fgetcsv($handle) ?: []);

        if (!in_array('country', $header)) {
            fclose($handle);

            return response()->json(['message' => 'The file must have a header row with at least a "country" column.'], 422);
        }

        $created = ['countries' => 0, 'states' => 0, 'cities' => 0];
        $skipped = 0;
        $line = 1;
        $errors = [];

        DB::transaction(function () use ($handle, $header, &$created, &$skipped, &$line, &$errors) {
            while (($values = fgetcsv($handle)) !== false) {
                $line++;
                if (count(array_filter($values, fn ($v) => trim((string) $v) !== '')) === 0) {
                    continue;
                }

                $row = array_map('trim', array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), '')));

                if (($row['country'] ?? '') === '') {
                    $skipped++;
                    $errors[] = "Line {$line}: country is missing.";
                    continue;
                }

                $country = Country::firstOrCreate(['name' => $row['country']], ['code' => ($row['country_code'] ?? '') ?: null]);
                $created['countries'] += $country->wasRecentlyCreated;

                if (($row['state'] ?? '') === '') {
                    continue;
                }
                $state = State::firstOrCreate(['country_id' => $country->id, 'name' => $row['state']]);
                $created['states'] += $state->wasRecentlyCreated;

                if (($row['city'] ?? '') === '') {
                    continue;
                }
                $city = City::firstOrCreate(['state_id' => $state->id, 'name' => $row['city']]);
                $created['cities'] += $city->wasRecentlyCreated;
            }
        });

        fclose($handle);

        return response()->json([
            'message' => "Imported {$created['countries']} countries, {$created['states']} states and {$created['cities']} cities.",
            'created' => $created,
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 20),
        ]);
    }

    public function template(): StreamedResponse
    {
        return $this->csv('locations-template.csv', [
            ['Bangladesh', 'BD', 'Dhaka', 'Dhaka'],
            ['Bangladesh', 'BD', 'Chattogram', 'Cox\'s Bazar'],
        ]);
    }

    public function exportPage()
    {
        return Inertia::render('admin/locations/Export', [
            'counts' => [
                'countries' => Country::count(),
                'states' => State::count(),
                'cities' => City::count(),
            ],
        ]);
    }

    public function export(): StreamedResponse
    {
        $rows = function () {
            foreach (Country::with('states.cities')->orderBy('name')->lazy() as $country) {
                if ($country->states->isEmpty()) {
                    yield [$country->name, $country->code, '', ''];
                }
                foreach ($country->states->sortBy('name') as $state) {
                    if ($state->cities->isEmpty()) {
                        yield [$country->name, $country->code, $state->name, ''];
                    }
                    foreach ($state->cities->sortBy('name') as $city) {
                        yield [$country->name, $country->code, $state->name, $city->name];
                    }
                }
            }
        };

        return $this->csv('locations-' . now()->format('Y-m-d') . '.csv', $rows());
    }

    private function csv(string $filename, iterable $rows): StreamedResponse
    {
        return CsvExport::download($filename, (function () use ($rows) {
            yield self::HEADERS;
            yield from $rows;
        })());
    }
}
