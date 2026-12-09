<?php

use App\Models\BusinessFunction;
use App\Models\EmploymentProductLine;
use App\Models\EmploymentProfile;
use App\Models\OperationalSite;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\QualificaCatalog\DepartmentRoleCatalogue;
use Database\Seeders\QualificaCatalog\TenderCatalogue;
use Database\Seeders\QualificaFrattamaggioreTenderScopeSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->site = OperationalSite::factory()->create(['alias' => QualificaFrattamaggioreTenderScopeSeeder::SITE_ALIAS]);
    $this->otherSite = OperationalSite::factory()->create();
    $this->tenders = BusinessFunction::factory()->create(['name' => TenderCatalogue::BUSINESS_FUNCTION]);
    $this->commercial = BusinessFunction::factory()->create();
    foreach (QualificaFrattamaggioreTenderScopeSeeder::ROLES as $role) {
        Role::findOrCreate($role, 'web');
    }

    $this->profile = function (array $shares, ?OperationalSite $site = null, ?string $role = DepartmentRoleCatalogue::COMMERCIAL, bool $active = true): EmploymentProfile {
        $user = User::factory()->create(['is_active' => $active]);
        if ($role !== null) {
            $user->assignRole($role);
        }
        $employment = EmploymentProfile::factory()->for($user)->create();
        $employment->operationalSites()->attach($site ?? $this->site, ['is_primary' => true]);
        foreach ($shares as $share) {
            EmploymentProductLine::factory()->for($employment)->create([
                'business_function_id' => $this->commercial->id,
                'product_category_id' => null,
                'share_percentage' => $share,
            ]);
        }

        return $employment;
    };
});

/**
 * @return list<array{0: int, 1: int}>
 */
function tenderScopeRowsOf(EmploymentProfile $employment): array
{
    return $employment->productLines()->orderBy('id')->get()
        ->map(fn (EmploymentProductLine $line): array => [$line->business_function_id, $line->share_percentage])
        ->all();
}

it('adds the Gare row at 10% and scales the existing rows to 90%', function () {
    $even = ($this->profile)([50, 50]);
    $uneven = ($this->profile)([14, 14, 15, 14, 15, 14, 14]);

    $this->seed(QualificaFrattamaggioreTenderScopeSeeder::class);

    $gare = $this->tenders->id;
    $comm = $this->commercial->id;
    expect(tenderScopeRowsOf($even))->toBe([[$comm, 45], [$comm, 45], [$gare, 10]])
        ->and(collect(tenderScopeRowsOf($uneven))->sum(1))->toBe(100)
        ->and(collect(tenderScopeRowsOf($uneven))->last())->toBe([$gare, 10]);
});

it('gives the Gare row 100% to a commercial with no scope', function () {
    $empty = ($this->profile)([], role: DepartmentRoleCatalogue::COMMERCIAL.DepartmentRoleCatalogue::SENIOR_SUFFIX);

    $this->seed(QualificaFrattamaggioreTenderScopeSeeder::class);

    expect(tenderScopeRowsOf($empty))->toBe([[$this->tenders->id, 100]]);
});

it('leaves out other sites, other roles and inactive users', function () {
    $elsewhere = ($this->profile)([100], $this->otherSite);
    $noRole = ($this->profile)([100], role: null);
    $inactive = ($this->profile)([100], active: false);

    $this->seed(QualificaFrattamaggioreTenderScopeSeeder::class);

    foreach ([$elsewhere, $noRole, $inactive] as $employment) {
        expect(tenderScopeRowsOf($employment))->toBe([[$this->commercial->id, 100]]);
    }
});

it('changes nothing on a re-run', function () {
    $employment = ($this->profile)([50, 50]);

    $this->seed(QualificaFrattamaggioreTenderScopeSeeder::class);
    $this->seed(QualificaFrattamaggioreTenderScopeSeeder::class);

    expect(tenderScopeRowsOf($employment))->toBe([[$this->commercial->id, 45], [$this->commercial->id, 45], [$this->tenders->id, 10]]);
});
