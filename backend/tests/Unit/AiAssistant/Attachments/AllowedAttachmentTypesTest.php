<?php

use App\Services\AiAssistant\Attachments\AllowedAttachmentTypes;
use App\Services\AiAssistant\Catalog\ModelInput;
use App\Services\AiAssistant\Settings\AiOperatingParameters;
use Tests\TestCase;

uses(TestCase::class);

it('always allows sheets and CSV, even for a text-only model', function () {
    $types = AllowedAttachmentTypes::for([ModelInput::Text], new AiOperatingParameters);

    expect($types->accepts())->toBeTrue()
        ->and($types->extensions())->toBe(['xlsx', 'xls', 'csv'])
        ->and($types->mimes())->not->toContain('application/pdf')
        ->and($types->allows('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'xlsx'))->toBeTrue()
        ->and($types->allows('application/vnd.ms-excel', 'xls'))->toBeTrue()
        ->and($types->allows('text/plain', 'CSV'))->toBeTrue()
        ->and($types->allows('application/zip', 'xlsx'))->toBeTrue()
        ->and($types->allows('application/pdf', 'pdf'))->toBeFalse()
        ->and($types->allows('image/png', 'png'))->toBeFalse()
        ->and($types->allows('audio/wav', 'wav'))->toBeFalse();
});

it('refuses a sheet extension on a content that is not a sheet', function (string $mime, string $extension) {
    $types = AllowedAttachmentTypes::for([ModelInput::Text, ModelInput::Image], new AiOperatingParameters);

    expect($types->allows($mime, $extension))->toBeFalse();
})->with([
    'program named csv' => ['application/x-dosexec', 'csv'],
    'image named xlsx' => ['image/png', 'xlsx'],
    'pdf named xls' => ['application/pdf', 'xls'],
    'csv content named xlsx' => ['text/plain', 'xlsx'],
    'zip named csv' => ['application/zip', 'csv'],
    'binary xls named csv' => ['application/vnd.ms-excel', 'csv'],
]);

it('adds images, PDF and audio only when the main model takes them', function (ModelInput $input, string $mime, string $extension) {
    $with = AllowedAttachmentTypes::for([ModelInput::Text, $input], new AiOperatingParameters);
    $without = AllowedAttachmentTypes::for([ModelInput::Text], new AiOperatingParameters);

    expect($with->allows($mime, $extension))->toBeTrue()
        ->and($with->mimes())->toContain($mime)
        ->and($without->allows($mime, $extension))->toBeFalse();
})->with([
    'image' => [ModelInput::Image, 'image/png', 'png'],
    'pdf' => [ModelInput::Document, 'application/pdf', 'pdf'],
    'audio' => [ModelInput::Audio, 'audio/wav', 'wav'],
]);

it('takes count and size limits from the operating parameters and exposes them', function () {
    $types = AllowedAttachmentTypes::for([ModelInput::Text, ModelInput::Image], new AiOperatingParameters(['max_files' => 3, 'max_file_size_kb' => 2048]));

    expect($types->maxFiles)->toBe(3)
        ->and($types->maxFileSizeKb)->toBe(2048)
        ->and($types->toArray())->toMatchArray([
            'accepts_attachments' => true,
            'max_files' => 3,
            'max_file_size_kb' => 2048,
            'accepted_extensions' => ['xlsx', 'xls', 'csv'],
        ])
        ->and($types->toArray()['accepted_mimes'])->toContain('image/png', 'image/jpeg', 'image/webp');
});

it('accepts nothing when the maximum number of files is zero', function () {
    $types = AllowedAttachmentTypes::for([ModelInput::Text, ModelInput::Image], new AiOperatingParameters(['max_files' => 0]));

    expect($types->accepts())->toBeFalse()
        ->and($types->toArray()['accepts_attachments'])->toBeFalse();
});

it('exposes the rows of a sheet the assistant reads, from the operating parameter', function () {
    $default = AllowedAttachmentTypes::for([ModelInput::Text], new AiOperatingParameters);
    $set = AllowedAttachmentTypes::for([ModelInput::Text], new AiOperatingParameters(['sheet_max_rows' => 50]));

    expect($default->toArray()['sheet_max_rows'])->toBe(200)
        ->and($set->sheetMaxRows)->toBe(50)
        ->and($set->toArray()['sheet_max_rows'])->toBe(50);
});
