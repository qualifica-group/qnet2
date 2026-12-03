<?php

use App\Models\DocumentChecklist;
use App\Models\DocumentChecklistItem;
use App\Models\DocumentChecklistSection;
use App\Services\DocumentiOk\DocumentChecklistPayloadBuilder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('builds the contract body with items ordered by position and typed values', function () {
    $checklist = DocumentChecklist::factory()->create([
        'name' => 'Apertura', 'code' => 'APERTURA', 'description' => '', 'is_active' => false,
    ]);
    // REQUIREMENT CHANGED (spec 0442, D-4): no `sections` nor `section_external_id`, `section` is the path of names.
    // REQUIREMENT CHANGED (spec 0427): the item points to a section row instead of holding free text.
    $section = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'Societa', 'description' => 'Atti', 'position' => 0]);
    $second = DocumentChecklistItem::factory()->for($checklist, 'checklist')->create([
        'position' => 1, 'name' => 'Visura', 'description' => 'Recente', 'section_id' => $section->id,
        'is_required' => false, 'allowed_file_types' => ['pdf', 'jpg'], 'max_file_size_kb' => 2048,
        'min_files' => 1, 'max_files' => 3, 'validation_prompt' => 'Controlla la data', 'max_age_days' => 90,
    ]);
    $first = DocumentChecklistItem::factory()->for($checklist, 'checklist')->create([
        'position' => 0, 'name' => 'Documento', 'description' => '', 'section_id' => null,
        'validation_prompt' => '', 'max_age_days' => null,
    ]);

    $payload = app(DocumentChecklistPayloadBuilder::class)->build($checklist->fresh(['items', 'sections']));

    expect($payload)->toBe([
        'name' => 'Apertura',
        'code' => 'APERTURA',
        // REQUIREMENT CHANGED (spec 0410): category_external_id is always present.
        'category_external_id' => null,
        'description' => null,
        'is_active' => false,
        'items' => [
            [
                'external_id' => (string) $first->id,
                'name' => 'Documento',
                'description' => null,
                'section' => null,
                'is_required' => true,
                'allowed_file_types' => ['pdf'],
                'max_file_size_kb' => 10240,
                'min_files' => 1,
                'max_files' => 1,
                'validation_prompt' => null,
                'validation_rules' => null,
            ],
            [
                'external_id' => (string) $second->id,
                'name' => 'Visura',
                'description' => 'Recente',
                'section' => ['Societa'],
                'is_required' => false,
                'allowed_file_types' => ['pdf', 'jpg'],
                'max_file_size_kb' => 2048,
                'min_files' => 1,
                'max_files' => 3,
                'validation_prompt' => 'Controlla la data',
                'validation_rules' => ['max_age_days' => 90, 'date_field' => 'issue_date'],
            ],
        ],
    ]);
});

it('builds an empty items array for a checklist without items', function () {
    $checklist = DocumentChecklist::factory()->create();

    expect(app(DocumentChecklistPayloadBuilder::class)->build($checklist->fresh(['items', 'sections']))['items'])->toBe([]);
});

it('AC-007: sends the group path from the first level, null without group, and no sections keys', function () {
    $checklist = DocumentChecklist::factory()->create();
    $a = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'A', 'position' => 0]);
    $b = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'B', 'position' => 1, 'parent_id' => $a->id]);
    $c = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'C', 'position' => 2, 'parent_id' => $b->id]);
    $d = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'D', 'position' => 3]);
    foreach ([[0, $c->id], [1, $d->id], [2, null]] as [$position, $sectionId]) {
        DocumentChecklistItem::factory()->for($checklist, 'checklist')->create(['position' => $position, 'section_id' => $sectionId]);
    }

    $payload = app(DocumentChecklistPayloadBuilder::class)->build($checklist->fresh(['items', 'sections']));

    expect(array_column($payload['items'], 'section'))->toBe([['A', 'B', 'C'], ['D'], null])
        ->and($payload)->not->toHaveKey('sections')
        ->and($payload['items'][0])->not->toHaveKey('section_external_id');
});
