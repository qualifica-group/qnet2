<?php

return [
    'import' => [
        'errors' => [
            'unreadable_file' => 'The file cannot be read: use an xlsx, csv or txt file.',
            'empty_file' => 'The file is empty: it needs the header and at least one row.',
            'missing_columns' => 'Columns missing from the file: :columns.',
            'too_many_rows' => 'The file exceeds the limit of :max rows.',
        ],
        'issues' => [
            'invalid_id' => 'User ID missing or not valid.',
            'duplicate_id' => 'User ID repeated in the file.',
            'user_not_found' => 'No user with this ID.',
            'name_mismatch' => 'The name does not match: in QNet this ID is :name.',
            'missing_tax_code' => 'Tax code missing.',
            'duplicate_tax_code' => 'Tax code repeated in the file.',
            'invalid_tax_code' => 'Tax code not valid.',
            'taken_tax_code' => 'Tax code already used by another user.',
            'forbidden' => 'You cannot edit the tax code of this user.',
            'no_card' => 'The user has no personal data: fill them in on the record.',
        ],
    ],
];
