<?php

declare(strict_types=1);

namespace App\Services\Wea\Orders\Blocks\Support;

/**
 * The labels the legacy `OrderController::statoPaymentCase` / `statoCertificatoCase`
 * (and the intervista CASE) write, spaces and typos included: WeA matches on them
 * as text (spec 0464, D-3).
 */
final class LegacyOrderLabels
{
    /** Keyed by the legacy `stato_pagamento` number, which is `work_order_payment_statuses.old_id`. */
    public const array PAYMENT_STATUS = [
        1 => 'Verde ( Omaggio )',
        2 => 'Verde ( Omaggio si può consegnare )',
        3 => 'Verde ( Saldato si può consegnare )',
        4 => 'Giallo ( Iniziare la lavorazione )',
        5 => 'Arancione ( Pagato solo acconto )',
        6 => 'Blu ( Accordi sul pagamento si può consegnare )',
        7 => 'Giallo Rosso ( Insoluto anno precedente )',
        8 => 'Giallo Rosso ( Insoluto altro standard )',
        9 => 'Rosso ( Insoluto )',
        10 => 'Arancione ( Saldo dell acconto )',
    ];

    /** Keyed by the `stato_certificato` option value. */
    public const array CERTIFICATE_STATE = [
        1 => 'Prima Emissione',
        2 => 'I Sorveglianza',
        3 => 'II Sorveglianza',
        4 => 'III Sorveglianza',
        5 => 'IV Sorveglianza',
        6 => 'V Sorveglianza',
        7 => 'Ricertificazione',
    ];

    /** Keyed by the `intervista_in_sede` option value. */
    public const array INTERVIEW_PLACE = [
        1 => 'On Site',
        0 => 'Off Site',
    ];

    public const string YES = 'Si';

    public const string NO = 'No';
}
