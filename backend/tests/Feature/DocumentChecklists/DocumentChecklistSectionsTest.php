<?php

use App\Enums\DocumentChecklistSyncStatus;
use App\Jobs\SyncDocumentChecklistJob;
use App\Models\DocumentChecklist;
use App\Models\DocumentChecklistItem;
use App\Models\DocumentChecklistSection;
use App\Models\DocumentiOkSetting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;

/*
| Document checklist sections (spec 0427): AC-001..AC-006; nested groups (spec 0442) at the bottom.
| REQUIREMENT CHANGED (spec 0442): max 50 sections (was 20); the DocumentiOk body has no `sections`.
*/

uses(RefreshDatabase::class);

it('AC-001: store creates 2 sections and links the items by section_index', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create', 'view']));

    $response = $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => [
            ['id' => null, 'name' => 'Societa', 'description' => 'Atti'],
            ['id' => null, 'name' => 'Persone', 'description' => null],
        ],
        'items' => [
            documentChecklistItemPayload(['name' => 'A', 'section_index' => 0]),
            documentChecklistItemPayload(['name' => 'B', 'section_index' => 1]),
            documentChecklistItemPayload(['name' => 'C', 'section_index' => null]),
        ],
    ]))->assertCreated()
        ->assertJsonPath('data.sections.0.name', 'Societa')
        ->assertJsonPath('data.sections.0.description', 'Atti')
        ->assertJsonPath('data.sections.1.name', 'Persone')
        ->assertJsonPath('data.items.0.section_index', 0)
        ->assertJsonPath('data.items.1.section_index', 1)
        ->assertJsonPath('data.items.2.section_index', null)
        ->assertJsonMissingPath('data.items.0.section');

    $checklist = DocumentChecklist::findOrFail($response->json('data.id'));
    $sections = $checklist->sections()->get();
    expect($sections->pluck('position')->all())->toBe([0, 1]);

    $items = $checklist->items()->get();
    expect($items[0]->section_id)->toBe($sections[0]->id)
        ->and($items[1]->section_id)->toBe($sections[1]->id)
        ->and($items[2]->section_id)->toBeNull();
});

it('AC-002: update keeps the renamed section id, deletes the missing one and creates the new one', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['update', 'view']));
    $checklist = documentChecklistWithItems(['A', 'B']);
    $keep = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'Old', 'position' => 0]);
    $drop = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'Drop', 'position' => 1]);
    [$itemA, $itemB] = $checklist->items()->get();
    $itemA->update(['section_id' => $keep->id]);
    $itemB->update(['section_id' => $drop->id]);

    $response = $this->putJson("/api/document-checklists/{$checklist->id}", documentChecklistPayload([
        'code' => $checklist->code,
        'sections' => [
            ['id' => $keep->id, 'name' => 'Renamed', 'description' => null],
            ['id' => null, 'name' => 'Brand new', 'description' => null],
        ],
        'items' => [
            documentChecklistItemPayload(['id' => $itemA->id, 'name' => 'A', 'section_index' => 0]),
            documentChecklistItemPayload(['id' => $itemB->id, 'name' => 'B', 'section_index' => null]),
        ],
    ]))->assertOk();

    expect($keep->fresh()->name)->toBe('Renamed')
        ->and(DocumentChecklistSection::find($drop->id))->toBeNull()
        ->and($itemB->fresh()->section_id)->toBeNull()
        ->and($response->json('data.sections.0.id'))->toBe($keep->id)
        ->and($response->json('data.sections.1.id'))->not->toBe($drop->id)
        ->and($response->json('data.sections.1.name'))->toBe('Brand new');
});

it('AC-002: deleting a section leaves its items without section', function () {
    $checklist = documentChecklistWithItems(['A']);
    $section = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create();
    $item = $checklist->items()->first();
    $item->update(['section_id' => $section->id]);

    $section->delete();

    expect($item->fresh()->section_id)->toBeNull();
});

it('AC-003: store rejects bad sections and date fields, writes nothing and queues nothing', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create']));

    $sections = array_map(fn (int $n): array => ['id' => null, 'name' => "Group {$n}", 'description' => null], range(1, 52));
    $sections[1]['name'] = 'GROUP 1';

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => $sections,
        'items' => [
            documentChecklistItemPayload(['section_index' => 52]),
            documentChecklistItemPayload(['max_age_days' => 30, 'date_field' => 'Issue Date']),
            documentChecklistItemPayload(['max_age_days' => null, 'date_field' => 'issue_date']),
        ],
    ]))->assertUnprocessable()->assertJsonValidationErrors([
        'sections', 'sections.1.name', 'items.0.section_index', 'items.1.date_field', 'items.2.date_field',
    ]);

    expect(DocumentChecklist::count())->toBe(0)
        ->and(DocumentChecklistSection::count())->toBe(0);
    Queue::assertNothingPushed();
});

it('AC-003: update rejects a section id of another checklist and an empty or too long name', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['update']));
    $checklist = documentChecklistWithItems(['A']);
    $foreign = DocumentChecklistSection::factory()->create();

    $this->putJson("/api/document-checklists/{$checklist->id}", documentChecklistPayload([
        'code' => $checklist->code,
        'sections' => [
            ['id' => $foreign->id, 'name' => 'Stolen', 'description' => null],
            ['id' => null, 'name' => '', 'description' => null],
            ['id' => null, 'name' => str_repeat('a', 256), 'description' => null],
        ],
    ]))->assertUnprocessable()->assertJsonValidationErrors(['sections.0.id', 'sections.1.name', 'sections.2.name']);

    expect($foreign->fresh()->document_checklist_id)->not->toBe($checklist->id);
    Queue::assertNothingPushed();
});

it('AC-004: the data migration turns section text into ordered sections and down() restores it', function () {
    $migration = require database_path('migrations/2026_12_24_100100_move_document_checklist_item_section_to_sections.php');
    $checklist = DocumentChecklist::factory()->create();

    // Rebuild the pre-migration shape: text column back, no section rows.
    $migration->down();
    $texts = ['B', 'A', 'B', null];

    foreach ($texts as $position => $text) {
        $id = DocumentChecklistItem::factory()->create([
            'document_checklist_id' => $checklist->id, 'position' => $position, 'section_id' => null,
        ])->id;
        DB::table('document_checklist_items')->where('id', $id)->update(['section' => $text]);
    }

    $migration->up();
    $migration->up();

    $sections = DocumentChecklistSection::where('document_checklist_id', $checklist->id)->orderBy('position')->get();
    $items = $checklist->items()->get();
    expect(Schema::hasColumn('document_checklist_items', 'section'))->toBeFalse()
        ->and($sections->pluck('name')->all())->toBe(['B', 'A'])
        ->and($sections->pluck('position')->all())->toBe([0, 1])
        ->and($items->pluck('section_id')->all())->toBe([$sections[0]->id, $sections[1]->id, $sections[0]->id, null]);

    $migration->down();

    expect(Schema::hasColumn('document_checklist_items', 'section'))->toBeTrue()
        ->and(DB::table('document_checklist_items')->orderBy('position')->pluck('section')->all())->toBe($texts);

    $migration->up();
});

it('AC-005: the job sends the section path and the item date_field, no sections keys', function () {
    DocumentiOkSetting::factory()->create(['base_url' => 'https://archivio.test/api/v1/', 'token' => 'tok']);
    Http::fake(['*' => Http::response(['data' => []], 200)]);
    $checklist = DocumentChecklist::factory()->create();
    $second = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'Second', 'description' => 'Desc', 'position' => 1]);
    DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'First', 'position' => 0]);
    $withField = DocumentChecklistItem::factory()->for($checklist, 'checklist')->create([
        'position' => 0, 'section_id' => $second->id, 'max_age_days' => 30, 'date_field' => 'expiry_date',
    ]);
    $withoutField = DocumentChecklistItem::factory()->for($checklist, 'checklist')->create([
        'position' => 1, 'section_id' => null, 'max_age_days' => 30,
    ]);

    $job = (new SyncDocumentChecklistJob($checklist->id))->withFakeQueueInteractions();
    $job->job->attempts = 1;
    app()->call([$job, 'handle']);

    Http::assertSent(function (Request $request) use ($withField, $withoutField) {
        $body = $request->data();
        $items = collect($body['items'])->keyBy('external_id');

        return ! array_key_exists('sections', $body)
            && ! array_key_exists('section_external_id', $items[(string) $withField->id])
            && $items[(string) $withField->id]['section'] === ['Second']
            && $items[(string) $withField->id]['validation_rules']['date_field'] === 'expiry_date'
            && $items[(string) $withoutField->id]['section'] === null
            && $items[(string) $withoutField->id]['validation_rules']['date_field'] === 'issue_date';
    });
});

it('AC-006: changing only the sections marks the checklist pending and queues the job', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['update', 'view']));
    $checklist = documentChecklistWithItems(['A'], ['sync_status' => DocumentChecklistSyncStatus::Synced]);
    $section = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'Old', 'position' => 0]);
    $item = $checklist->items()->first();

    $this->putJson("/api/document-checklists/{$checklist->id}", documentChecklistPayload([
        'name' => $checklist->name,
        'code' => $checklist->code,
        'description' => $checklist->description,
        'is_active' => $checklist->is_active,
        'sections' => [['id' => $section->id, 'name' => 'Renamed', 'description' => null]],
        'items' => [documentChecklistItemPayload([
            'id' => $item->id, 'name' => $item->name, 'section_index' => null,
        ])],
    ]))->assertOk()->assertJsonPath('data.sync_status', 'pending');

    expect($checklist->fresh()->sync_status)->toBe(DocumentChecklistSyncStatus::Pending);
    Queue::assertPushed(SyncDocumentChecklistJob::class, 1);
});

function nestedSections(array $parents, array $names = []): array
{
    return array_map(fn (?int $parent, int $i): array => [
        'id' => null, 'name' => $names[$i] ?? "G{$i}", 'description' => null, 'parent_index' => $parent,
    ], $parents, array_keys($parents));
}

it('AC-001 (0442): store builds the tree and returns parent_index and depth', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create', 'view']));

    $response = $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => nestedSections([null, 0, 1, null], ['A', 'B', 'C', 'D']),
        'items' => [
            documentChecklistItemPayload(['name' => 'X', 'section_index' => 2]),
            documentChecklistItemPayload(['name' => 'Y', 'section_index' => 3]),
        ],
    ]))->assertCreated();

    expect(array_column($response->json('data.sections'), 'parent_index'))->toBe([null, 0, 1, null])
        ->and(array_column($response->json('data.sections'), 'depth'))->toBe([1, 2, 3, 1])
        ->and(array_column($response->json('data.items'), 'section_index'))->toBe([2, 3]);

    $sections = DocumentChecklist::findOrFail($response->json('data.id'))->sections()->get();
    expect($sections[2]->parent_id)->toBe($sections[1]->id)
        ->and($sections[1]->parent_id)->toBe($sections[0]->id)
        ->and($sections[3]->parent_id)->toBeNull()
        ->and($sections[0]->children()->first()->is($sections[1]))->toBeTrue()
        ->and($sections[1]->parent()->first()->is($sections[0]))->toBeTrue();
});

it('AC-002 (0442): five nested levels are rejected and nothing is written', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create']));

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => nestedSections([null, 0, 1, 2, 3]),
    ]))->assertUnprocessable()->assertJsonValidationErrors(['sections.4.parent_index'])
        ->assertJsonMissingValidationErrors(['sections.3.parent_index']);

    expect(DocumentChecklist::count())->toBe(0)->and(DocumentChecklistSection::count())->toBe(0);
});

it('AC-003 (0442): parent index must be earlier and in tree order', function (array $parents, int $badIndex) {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create']));

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => nestedSections($parents),
    ]))->assertUnprocessable()->assertJsonValidationErrors(["sections.{$badIndex}.parent_index"]);
})->with([
    'self' => [[null, 1], 1],
    'forward' => [[null, 2, null], 1],
    'out of tree order' => [[null, 0, null, 1], 3],
]);

it('AC-004 (0442): same name under different parents is fine, under the same parent it is not', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create']));

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => nestedSections([null, 0, null, 2], ['Reddito', '2024', 'Immobile', '2024']),
    ]))->assertCreated();

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'code' => 'OTHER',
        'sections' => nestedSections([null, 0, 0, 0], ['R', '2024', '2024 ', '2024']),
    ]))->assertUnprocessable()->assertJsonValidationErrors(['sections.2.name', 'sections.3.name'])
        ->assertJsonMissingValidationErrors(['sections.1.name']);
});

it('AC-005 (0442): 50 sections are accepted, 51 are rejected', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['create']));

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'sections' => nestedSections(array_fill(0, 50, null)),
    ]))->assertCreated();

    $this->postJson('/api/document-checklists', documentChecklistPayload([
        'code' => 'OTHER',
        'sections' => nestedSections(array_fill(0, 51, null)),
    ]))->assertUnprocessable()->assertJsonValidationErrors(['sections']);
});

it('AC-006 (0442): update drops the groups missing from the payload with their branch', function () {
    Queue::fake();
    Sanctum::actingAs(documentChecklistUserWith(['update', 'view']));
    $checklist = documentChecklistWithItems(['X', 'Y']);
    $a = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'A', 'position' => 0]);
    $b = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'B', 'position' => 1, 'parent_id' => $a->id]);
    $c = DocumentChecklistSection::factory()->for($checklist, 'checklist')->create(['name' => 'C', 'position' => 2, 'parent_id' => $b->id]);
    [$itemX, $itemY] = $checklist->items()->get();
    $itemX->update(['section_id' => $b->id]);
    $itemY->update(['section_id' => $c->id]);

    $this->putJson("/api/document-checklists/{$checklist->id}", documentChecklistPayload([
        'code' => $checklist->code,
        'sections' => [['id' => $a->id, 'name' => 'A', 'description' => null, 'parent_index' => null]],
        'items' => [
            documentChecklistItemPayload(['id' => $itemX->id, 'name' => 'X', 'section_index' => null]),
            documentChecklistItemPayload(['id' => $itemY->id, 'name' => 'Y', 'section_index' => null]),
        ],
    ]))->assertOk();

    expect(DocumentChecklistSection::whereKey([$b->id, $c->id])->count())->toBe(0)
        ->and($checklist->sections()->count())->toBe(1)
        ->and($itemX->fresh()->section_id)->toBeNull()
        ->and($itemY->fresh()->section_id)->toBeNull();
});

it('AC-008 (0442): the migration adds a nullable parent_id and down() removes it', function () {
    $migration = require database_path('migrations/2026_12_31_100000_add_parent_id_to_document_checklist_sections_table.php');
    $section = DocumentChecklistSection::factory()->create();

    expect(Schema::hasColumn('document_checklist_sections', 'parent_id'))->toBeTrue()
        ->and($section->fresh()->parent_id)->toBeNull();

    $migration->down();
    expect(Schema::hasColumn('document_checklist_sections', 'parent_id'))->toBeFalse();

    $migration->up();
    expect(Schema::hasColumn('document_checklist_sections', 'parent_id'))->toBeTrue();
});
