<?php

use App\Models\Address;
use App\Models\City;
use App\Models\Country;
use App\Models\EmploymentProfile;
use App\Models\Lead;
use App\Models\OperationalSite;
use Database\Seeders\QualificaOperationalSitesAlignmentSeeder as AlignmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

/**
 * The Sedi operative are aligned to the official list: addresses rewritten,
 * named duplicates merged, removals deleted only when unused, new sites
 * created with a numbered alias.
 */
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $italy = Country::factory()->create(['iso2' => 'IT']);
    $cities = collect(['Gaeta', 'Pomezia', 'Rome'])->map(
        fn (string $name): City => City::factory()->create(['name' => $name, 'country_id' => $italy->id]),
    );

    $sites = array_merge(
        array_map(fn (array $row): array => [$row[0], $row[1]], AlignmentSeeder::ADDRESSES),
        array_merge(...AlignmentSeeder::MERGES),
        AlignmentSeeder::REMOVALS,
        array_map(fn (array $row): array => [$row[0], $row[1]], AlignmentSeeder::RENAMES),
    );
    foreach ($sites as [$id, $alias]) {
        if (! OperationalSite::query()->whereKey($id)->exists()) {
            OperationalSite::factory()->withAddress($cities->last())->create(['id' => $id, 'alias' => $alias]);
        }
    }
});

function alignmentPivotSites(int $profileId): array
{
    return DB::table('employment_profile_operational_site')->where('employment_profile_id', $profileId)
        ->orderBy('operational_site_id')->pluck('operational_site_id')->all();
}

it('rewrites the addresses of the official list', function (): void {
    $this->seed(AlignmentSeeder::class);

    $address = OperationalSite::query()->find(65)->addresses()->first();

    expect($address->line1)->toBe('Via Mons. Alfio Amabile Androver, 25')
        ->and($address->postal_code)->toBe('71015')
        ->and(OperationalSite::query()->find(36)->addresses()->first()->line1)->toBe('Via Aldo Moro, 48');
});

it('moves the records of a named duplicate to the kept site and deletes it', function (): void {
    $lead = Lead::factory()->create(['operational_site_id' => 63]);
    $shared = EmploymentProfile::factory()->create();
    $onlyDuplicate = EmploymentProfile::factory()->create();
    $shared->operationalSites()->attach([62, 63]);
    $onlyDuplicate->operationalSites()->attach([63]);

    $this->seed(AlignmentSeeder::class);

    expect($lead->fresh()->operational_site_id)->toBe(62)
        ->and(alignmentPivotSites($shared->id))->toBe([62])
        ->and(alignmentPivotSites($onlyDuplicate->id))->toBe([62])
        ->and(OperationalSite::query()->whereKey([63, 57])->exists())->toBeFalse();
});

it('deletes an unused site and deactivates one still in use', function (): void {
    Lead::factory()->create(['operational_site_id' => 60]);

    $this->seed(AlignmentSeeder::class);

    expect(OperationalSite::query()->whereKey(3)->exists())->toBeFalse()
        ->and(OperationalSite::query()->find(60)->is_active)->toBeFalse();
});

it('creates the new sites numbering the alias after the existing ones of the city', function (): void {
    $this->seed(AlignmentSeeder::class);

    $aliases = OperationalSite::query()->latest('id')->limit(4)->pluck('alias')->sort()->values()->all();
    $rome = Address::query()->where('line1', 'Via di Affogalasino, 40')->first();

    expect($aliases)->toBe(['Gaeta', 'Pomezia', 'Roma - 5', 'Roma - 6'])
        ->and($rome->postal_code)->toBe('00148')
        ->and($rome->city->name)->toBe('Rome')
        ->and($rome->country_id)->toBe(Country::query()->where('iso2', 'IT')->value('id'));
});

it('numbers the active sites sharing an alias', function (): void {
    $this->seed(AlignmentSeeder::class);

    expect(OperationalSite::query()->whereKey([38, 39])->orderBy('id')->pluck('alias')->all())
        ->toBe(['Messina 1', 'Messina 2']);
});

it('aligns the postal code of a site an earlier run created without it', function (): void {
    $this->seed(AlignmentSeeder::class);
    $pomezia = Address::query()->where('line1', 'Via Orvieto, 4')->first();
    $pomezia->update(['postal_code' => null]);
    $sites = OperationalSite::query()->count();

    $this->seed(AlignmentSeeder::class);

    expect($pomezia->fresh()->postal_code)->toBe('00071')
        ->and(OperationalSite::query()->count())->toBe($sites);
});

it('changes nothing on a second run', function (): void {
    Lead::factory()->create(['operational_site_id' => 60]);

    $this->seed(AlignmentSeeder::class);
    $sites = OperationalSite::query()->orderBy('id')->get(['id', 'alias', 'is_active'])->toArray();
    $this->seed(AlignmentSeeder::class);

    expect(OperationalSite::query()->orderBy('id')->get(['id', 'alias', 'is_active'])->toArray())->toBe($sites);
});

it('stops without changes when an id names another site', function (): void {
    OperationalSite::query()->whereKey(62)->update(['alias' => 'Altra sede']);
    $lead = Lead::factory()->create(['operational_site_id' => 63]);

    expect(fn () => $this->seed(AlignmentSeeder::class))->toThrow(RuntimeException::class);

    expect($lead->fresh()->operational_site_id)->toBe(63)
        ->and(OperationalSite::query()->find(1)->addresses()->first()->line1)->not->toBe('Via Sepano, Lotto 28');
});
