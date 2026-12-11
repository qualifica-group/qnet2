<?php

namespace Database\Seeders;

use App\Models\BusinessFunction;
use App\Models\EmploymentProductLine;
use App\Models\EmploymentProfile;
use App\Models\OperationalSite;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\QualificaCatalog\DepartmentRoleCatalogue;
use Database\Seeders\QualificaCatalog\TenderCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * One-shot giving every commercial of the Via Sepano 28 headquarters the
 * "Gare" assignment scope (user decision 2026-12-09):
 * `php artisan db:seed --class=QualificaFrattamaggioreTenderScopeSeeder --force`.
 *
 * - Who: active users with a reparto-commerciale or reparto-commerciale-senior
 *   role and FRATTAMAGGIORE 1 (HQ) among their Sedi, physical or remote.
 * - What: one "Gare" function row on every category, new and [OLD], at 10%;
 *   the existing rows are scaled down proportionally to the remaining 90%, so
 *   the set still adds up to 100 as the user form demands (spec 0346).
 *
 * A profile that already has the row, or covers every category, is left
 * alone, so a re-run changes nothing. QualificaAssignmentScopeResetSeeder
 * rebuilds the scopes from the roster and would drop this row.
 */
class QualificaFrattamaggioreTenderScopeSeeder extends Seeder
{
    public const string SITE_ALIAS = 'FRATTAMAGGIORE 1 (HQ)';

    public const array ROLES = [
        DepartmentRoleCatalogue::COMMERCIAL,
        DepartmentRoleCatalogue::COMMERCIAL.DepartmentRoleCatalogue::SENIOR_SUFFIX,
    ];

    public const int TENDER_SHARE = 10;

    public function run(): void
    {
        $site = OperationalSite::query()->where('alias', self::SITE_ALIAS)->first();
        $function = BusinessFunction::query()->where('name', TenderCatalogue::BUSINESS_FUNCTION)->first();

        if ($site === null || $function === null) {
            $this->command?->warn('Sede "'.self::SITE_ALIAS.'" o funzione "'.TenderCatalogue::BUSINESS_FUNCTION.'" assente: nulla da fare.');

            return;
        }

        $added = [];

        DB::transaction(function () use ($site, $function, &$added): void {
            foreach ($this->commercialProfiles($site) as $employment) {
                if ($this->addTenderLine($employment, $function)) {
                    $added[] = $employment->user->name;
                }
            }
        });

        $this->command?->info(sprintf('Ambito Gare aggiunto a %d commerciali: %s', count($added), implode(', ', $added)));
    }

    /**
     * @return Collection<int, EmploymentProfile>
     */
    private function commercialProfiles(OperationalSite $site): Collection
    {
        $roles = Role::query()->whereIn('name', self::ROLES)->pluck('name')->all();

        if ($roles === []) {
            return collect();
        }

        return EmploymentProfile::query()
            ->with('user:id,name')
            ->where('covers_all_product_categories', false)
            ->whereHas('operationalSites', fn (Builder $query) => $query->whereKey($site->id))
            ->whereHas('user', fn (Builder $query) => $query->where('is_active', true)->role($roles))
            ->orderBy('id')
            ->get();
    }

    private function addTenderLine(EmploymentProfile $employment, BusinessFunction $function): bool
    {
        // Step 1: already there, nothing to do.
        $lines = $employment->productLines()->orderBy('id')->get();
        if ($lines->contains(fn (EmploymentProductLine $line): bool => $line->business_function_id === $function->id && $line->product_category_id === null)) {
            return false;
        }

        // Step 2: the existing rows make room for the new one.
        $tenderShare = $lines->isEmpty() ? EmploymentProductLine::SHARE_TOTAL : self::TENDER_SHARE;
        $this->scaleShares($lines, EmploymentProductLine::SHARE_TOTAL - $tenderShare);

        // Step 3: the Gare row on every category, new and old.
        $employment->productLines()->create([
            'business_function_id' => $function->id,
            'product_category_id' => null,
            'covers_current_categories' => true,
            'covers_legacy_categories' => true,
            'share_percentage' => $tenderShare,
        ]);

        return true;
    }

    /**
     * Largest remainder: proportional integer shares adding up to $total,
     * each at least 1 (the form's per-row minimum).
     *
     * @param  Collection<int, EmploymentProductLine>  $lines
     */
    private function scaleShares(Collection $lines, int $total): void
    {
        $current = $lines->sum('share_percentage');
        if ($lines->isEmpty() || $current === 0) {
            return;
        }

        $exact = $lines->mapWithKeys(fn (EmploymentProductLine $line): array => [$line->id => $line->share_percentage * $total / $current]);
        $shares = $exact->map(fn (float $value): int => max(1, (int) floor($value)))->all();
        $missing = $total - array_sum($shares);

        $byRemainder = $exact->sortByDesc(fn (float $value): float => $value - floor($value))->keys();
        foreach ($byRemainder->take(max(0, $missing)) as $id) {
            $shares[$id]++;
        }

        foreach ($lines as $line) {
            $line->update(['share_percentage' => $shares[$line->id]]);
        }
    }
}
