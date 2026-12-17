<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

/**
 * Everything the presenter needs for one page of opportunities, loaded with one query per
 * source (spec 0464 D-9). Every array is keyed by the qnet-2 id of its subject.
 */
final readonly class TrainingOpportunityContext
{
    /**
     * @param  array<int, object>  $registries  registry id => {id, old_id, name}
     * @param  array<int, object>  $learners  registry id => personal data {id, first_name, last_name, tax_code}
     * @param  array<int, array{city: ?string, province: ?string}>  $residences  personal-data id => primary address
     * @param  array<int, array{email: ?string, phone: ?string}>  $contacts  personal-data id => primary channels
     * @param  array<int, list<object>>  $quotes  opportunity id => offers, oldest first
     * @param  array<int, list<string>>  $groups  opportunity id => workflow-status groups of its offers
     * @param  array<int, int>  $assignedUsers  opportunity id => user id of the first manager
     * @param  array<int, object>  $sites  operational site id => {id, old_id, alias, line1}
     * @param  array<int, object>  $businessUnits  company site id => {id, old_id, name}
     */
    public function __construct(
        public array $registries,
        public array $learners,
        public array $residences,
        public array $contacts,
        public array $quotes,
        public array $groups,
        public array $assignedUsers,
        public array $sites,
        public array $businessUnits,
        public PersonDirectory $users,
        public PersonDirectory $referents,
    ) {}
}
