<?php

declare(strict_types=1);

namespace App\Services\Wea\TrainingOpportunities;

/**
 * Constants of GET /api/wea/opportunities/formazione (spec 0464): the legacy defaults and the
 * legacy "fasi" an opportunity status is rebuilt into, since qnet-2 derives the status of an
 * opportunity from its offers instead of storing a phase.
 */
final class TrainingOpportunityCatalogue
{
    public const int DEFAULT_PER_PAGE = 50;

    public const int MAX_PER_PAGE = 100;

    /** Legacy `service_categories.id` of "FOR_Iscritti GOL (solo iscritti)" = `product_categories.old_id`. */
    public const int LEARNER_CATEGORY_OLD_ID = 114;

    /** `opportunity_user.position` of the manager the legacy keeps in `opportunities.assigned_to`. */
    public const int ASSIGNED_MANAGER_POSITION = 1;

    /** Legacy app timezone: the learner `created_at` is written with this offset. */
    public const string LEGACY_TIMEZONE = 'Europe/Rome';

    /** Legacy `fases.status` values (OpportunityOrOrderStatusesEnum). */
    public const string FASE_PENDING = 'pending';

    public const string FASE_CLOSED = 'closed';

    /** Phase of an opportunity without offers, and of an offer still open. */
    public const int FASE_NEW = 1;

    /**
     * Legacy `fases` rows (id, title, status, position) as the legacy API serializes them.
     *
     * @var array<int, array{id: int, title: string, status: ?string, position: int}>
     */
    public const array FASES = [
        1 => ['id' => 1, 'title' => 'Nuova', 'status' => null, 'position' => 0],
        4 => ['id' => 4, 'title' => 'Offerta Inviata', 'status' => self::FASE_PENDING, 'position' => 2],
        5 => ['id' => 5, 'title' => 'Attesa Pro-forma', 'status' => self::FASE_CLOSED, 'position' => 6],
        6 => ['id' => 6, 'title' => 'Persa', 'status' => null, 'position' => 10000],
        7 => ['id' => 7, 'title' => 'Accettato ', 'status' => self::FASE_CLOSED, 'position' => 5],
    ];

    /**
     * Phase of an offer workflow-status group; the opportunity takes the most advanced one of its
     * offers, in the order of the keys (lost only when every offer is lost).
     *
     * @var array<string, int>
     */
    public const array GROUP_FASE = [
        'closed_won' => 7,
        'validated' => 5,
        'pending' => 4,
        'open' => 1,
        'closed_lost' => 6,
    ];
}
