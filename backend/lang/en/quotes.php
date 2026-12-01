<?php

return [
    'company_site_mismatch' => 'The selected company site does not belong to the selected company.',
    'layout_module_mismatch' => 'The selected layout does not belong to the Quotes module.',
    'layout_inactive' => 'The selected layout is inactive.',
    'no_layout_available' => 'No layout is available to generate the document: create or activate a default layout for Quotes.',
    'offer_line_required' => 'The offer must contain at least one product line.',
    'offer_line_required_for_status' => 'You cannot move the offer to this status without at least one product line.',
    'offer_line_required_to_validate_contract' => 'You cannot validate the contract without at least one product line on the offer.',
    // Spec 0404, C-D2.
    'contact_transfer_required_for_contract' => 'This category requires a transfer before the contract is validated: use Transfer contact or Transfer to another registry, then validate.',
    // Spec 0404, B-D6.
    'registry_transfer' => [
        'same_registry' => 'The offer already belongs to this registry.',
        'contracted' => "The offer's contract has already been worked on (status changed, validated, data filled in, documents, renewals or work orders): its registry can no longer change.",
    ],
    // Spec 0442, D-3: an offer under contract keeps at least one product.
    'contract_requires_product' => 'The offer has a contract: at least one product must remain.',
    // Spec 0360, D-4: a REVENUE row assigned to a work order is frozen.
    'line_removal_blocked_by_work_order' => 'The line :product is assigned to work order :code: delete the work order first.',
    'line_locked_by_work_order' => 'The line is assigned to work order :code and cannot be changed.',
    // Spec 0142, D-5: keyed by App\Enums\ProductUsage value.
    'product_not_usable' => [
        'SALE' => 'The selected product is not sellable.',
        'COST' => 'The selected product cannot be used as a cost.',
    ],
    // Spec 0144, D-4/D-5: a cost line's product-line allocation.
    'cost_line_offer_line_id_invalid' => 'The selected product line does not belong to this offer.',
    'cost_line_offer_line_index_invalid' => 'The selected product line was not found among the submitted rows.',
    // Spec 0308, D-3.
    'commission_recalculation' => [
        'closed' => 'The commissions of a closed quote cannot be recalculated.',
    ],
    // Spec 0320, D-5.
    'supplier_required' => 'The supplier is required for this product.',
    'supplier_not_of_product' => "The selected supplier is not one of the product's suppliers.",
];
