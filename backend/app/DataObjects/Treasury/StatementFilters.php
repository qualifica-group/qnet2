<?php

declare(strict_types=1);

namespace App\DataObjects\Treasury;

use Carbon\CarbonImmutable;

/** Validated parameters of an account statement (spec 0360). */
final readonly class StatementFilters
{
    /**
     * @param  array<int, string>  $types
     */
    public function __construct(
        public CarbonImmutable $dateFrom,
        public CarbonImmutable $dateTo,
        public array $types = [],
        public ?int $registryId = null,
        public ?string $search = null,
        public ?bool $reconciled = null,
    ) {}

    /**
     * The filters as stored in an export run's state (spec 0465): the same values, dates as `Y-m-d`.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'date_from' => $this->dateFrom->toDateString(),
            'date_to' => $this->dateTo->toDateString(),
            'types' => $this->types,
            'registry_id' => $this->registryId,
            'search' => $this->search,
            'reconciled' => $this->reconciled,
        ];
    }

    /**
     * @param  array<string, mixed>  $data  the output of toArray()
     */
    public static function fromArray(array $data): self
    {
        return new self(
            dateFrom: CarbonImmutable::parse($data['date_from']),
            dateTo: CarbonImmutable::parse($data['date_to']),
            types: $data['types'],
            registryId: $data['registry_id'],
            search: $data['search'],
            reconciled: $data['reconciled'],
        );
    }

    public function isFiltered(): bool
    {
        return $this->types !== [] || $this->registryId !== null || $this->search !== null || $this->reconciled !== null;
    }
}
