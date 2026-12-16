<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Assignment date (task 428419)
    |--------------------------------------------------------------------------
    |
    | `work_orders.assignment_date` is set to today when a Responsabile is
    | added to the commessa (spec 0438), as the legacy did for its "Data di
    | assegnazione" (`orderisos.data_inizio_lavorazione`). "Today" is the
    | office's day, not the UTC one of the application clock.
    |
    */

    'assignment_date_timezone' => 'Europe/Rome',

    // The earliest date accepted: a year like 0024 is a typo (user decision 2026-11-30).
    'assignment_date_min' => '1900-01-01',

    /*
    |--------------------------------------------------------------------------
    | Cost VAT rate (user decision 2026-11-24)
    |--------------------------------------------------------------------------
    |
    | Costs carry no VAT, as in the legacy: offer cost lines and work order
    | costs start on this 0% rate (looked up by name, its id differs per
    | environment), and `costs:clear-vat` moves the existing ones onto it.
    |
    */

    'cost_vat_rate_name' => env('COST_VAT_RATE_NAME', 'IVA al 0%'),

    /*
    |--------------------------------------------------------------------------
    | ISO payment check (spec 0463 D-6)
    |--------------------------------------------------------------------------
    |
    | When a row event of this table field fires on a work order (the "Avviso"
    | of the ISO inspections), this responsible of the work order's site is
    | told to check the customer, as the legacy VerificaPagamentoIso did. The
    | field's own notification is left as it is.
    |
    */

    'inspection_customer_check' => [
        'field' => 'orderiso_verificas',
        'site_responsible' => 'accounting_manager_id',
    ],

];
