<?php

use App\Models\PersonalData;
use App\Models\Registry;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Spatie\Activitylog\Models\Activity;

uses(RefreshDatabase::class);

/**
 * Spec 0468: POST /api/users/tax-codes/import. Synthetic tax codes with a valid
 * control character.
 */
const TAX_CODE_IMPORT_HEADER = ['ID utente', 'Nome', 'Codice fiscale'];

const IMPORT_CODE_A = 'RSSMRA80A01H501U';

const IMPORT_CODE_B = 'VRDLGI85M41F205H';

function taxCodeActor(): User
{
    return userWithUserAbilities(['viewAny', 'view', 'update']);
}

function taxCodePerson(string $first, string $last, ?string $taxCode = null): User
{
    $user = User::factory()->create(['name' => "{$first} {$last}"]);
    PersonalData::factory()->individual()->for($user, 'personable')
        ->create(['first_name' => $first, 'last_name' => $last, 'tax_code' => $taxCode, 'vat_number' => null]);

    return $user;
}

/**
 * @param  list<list<string|int>>  $rows
 * @param  list<string>  $header
 */
function taxCodeFile(array $rows, string $delimiter = "\t", string $name = 'codes.txt', array $header = TAX_CODE_IMPORT_HEADER): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, implode("\r\n", array_map(static fn (array $cells): string => implode($delimiter, $cells), [$header, ...$rows])));
}

function importTaxCodes(UploadedFile $file, bool $dryRun = false): TestResponse
{
    return test()->post('/api/users/tax-codes/import', ['file' => $file, 'dry_run' => $dryRun ? '1' : '0'], ['Accept' => 'application/json']);
}

function storedTaxCode(User $user): ?string
{
    return $user->personalData()->first()->tax_code;
}

it('0468 AC-001: the preview lists new, replaced and unchanged codes without writing', function () {
    Sanctum::actingAs(taxCodeActor());
    $new = taxCodePerson('Mario', 'Rossi');
    $replaced = taxCodePerson('Luigia', 'Verdi', 'OLDCODE');
    $same = taxCodePerson('Anna', 'Neri', 'BNCNNA90A41H501T');

    importTaxCodes(taxCodeFile([
        [$new->id, 'Mario Rossi', IMPORT_CODE_A],
        [$replaced->id, 'Luigia Verdi', IMPORT_CODE_B],
        [$same->id, 'Anna Neri', 'bncnna90a41h501t'],
    ]), dryRun: true)
        ->assertOk()
        ->assertJsonPath('data.applied', false)
        ->assertJsonPath('data.summary', ['rows' => 3, 'added' => 1, 'replaced' => 1, 'unchanged' => 1, 'skipped' => 0])
        ->assertJsonPath('data.changes.0', ['row' => 2, 'user_id' => $new->id, 'name' => 'Mario Rossi', 'old' => null, 'new' => IMPORT_CODE_A])
        ->assertJsonPath('data.changes.1.old', 'OLDCODE');

    expect(storedTaxCode($new))->toBeNull()->and(storedTaxCode($replaced))->toBe('OLDCODE');
});

it('0468 AC-002: writes only the tax code, logs it and is idempotent', function () {
    Sanctum::actingAs(taxCodeActor());
    $user = taxCodePerson('Mario', 'Rossi');
    // Name words in another order, lower-case code with spaces
    $rows = [[$user->id, 'ROSSI  Mario', 'rssmra80 a01h501u']];

    importTaxCodes(taxCodeFile($rows))->assertOk()->assertJsonPath('data.applied', true);

    $card = $user->personalData()->first();
    expect($card->tax_code)->toBe(IMPORT_CODE_A)
        ->and($card->first_name)->toBe('Mario')
        ->and($user->fresh()->name)->toBe('Mario Rossi')
        ->and(Activity::query()->where('subject_type', $card->getMorphClass())->where('subject_id', $card->id)->where('event', 'updated')->count())->toBe(1);

    importTaxCodes(taxCodeFile($rows))->assertOk()->assertJsonPath('data.applied', false)->assertJsonPath('data.summary.unchanged', 1);
});

it('0468 AC-003: leaves out each wrong row with its reason and writes the others', function () {
    app()->setLocale('it');
    Sanctum::actingAs(taxCodeActor());
    $valid = taxCodePerson('Mario', 'Rossi');
    $twice = taxCodePerson('Paolo', 'Gialli');
    $other = taxCodePerson('Luigia', 'Verdi', 'OLDCODE');
    $service = taxCodePerson('Api', 'Client');
    $service->forceFill(['is_service_account' => true])->save();
    $cardless = User::factory()->create(['name' => 'No Card']);
    taxCodePerson('Carla', 'Blu', IMPORT_CODE_B);

    $response = importTaxCodes(taxCodeFile([
        [$valid->id, 'Mario Rossi', IMPORT_CODE_A],
        ['', 'Mario Rossi', IMPORT_CODE_A.'1'],
        ['abc', 'Mario Rossi', IMPORT_CODE_A.'2'],
        [999999, 'Mario Rossi', IMPORT_CODE_A.'3'],
        [$service->id, 'Api Client', IMPORT_CODE_A.'4'],
        [$twice->id, 'Paolo Gialli', 'X1'],
        [$twice->id, 'Paolo Gialli', 'X2'],
        [$other->id, 'Luigia Verdi', IMPORT_CODE_B],
        [$cardless->id, 'No Card', 'X3'],
    ]), dryRun: false)->assertOk()->assertJsonPath('data.applied', true)->assertJsonPath('data.summary.added', 1);

    expect(array_column($response->json('data.issues'), 'message', 'row'))->toBe([
        3 => __('user_tax_codes.import.issues.invalid_id'),
        4 => __('user_tax_codes.import.issues.invalid_id'),
        5 => __('user_tax_codes.import.issues.user_not_found'),
        6 => __('user_tax_codes.import.issues.user_not_found'),
        7 => __('user_tax_codes.import.issues.duplicate_id'),
        8 => __('user_tax_codes.import.issues.duplicate_id'),
        9 => __('user_tax_codes.import.issues.taken_tax_code'),
        10 => __('user_tax_codes.import.issues.no_card'),
    ])
        ->and(storedTaxCode($valid))->toBe(IMPORT_CODE_A)
        ->and(storedTaxCode($other))->toBe('OLDCODE');
});

it('0468 AC-003: accepts a code held by the supplier registry of the employee', function () {
    Sanctum::actingAs(taxCodeActor());
    $user = taxCodePerson('Mario', 'Rossi');
    $registry = Registry::factory()->create();
    $registry->personalData()->delete();
    PersonalData::factory()->individual()->for($registry, 'personable')->create(['tax_code' => IMPORT_CODE_A]);

    importTaxCodes(taxCodeFile([[$user->id, 'Mario Rossi', IMPORT_CODE_A]]))->assertOk()->assertJsonPath('data.summary.added', 1);

    expect(storedTaxCode($user))->toBe(IMPORT_CODE_A);
});

it('0468 AC-003: refuses another name and a blank, invalid or repeated code', function (array $row, string $message) {
    Sanctum::actingAs(taxCodeActor());
    $user = taxCodePerson('Mario', 'Rossi', 'OLDCODE');
    $second = taxCodePerson('Luigia', 'Verdi');

    importTaxCodes(taxCodeFile([[$user->id, ...$row], [$second->id, 'Luigia Verdi', IMPORT_CODE_B]]))
        ->assertOk()
        ->assertJsonPath('data.issues.0.message', __("user_tax_codes.import.issues.{$message}", ['name' => 'Mario Rossi']));

    expect(storedTaxCode($user))->toBe('OLDCODE');
})->with([
    'another name' => [['Marco Rossi', IMPORT_CODE_A], 'name_mismatch'],
    'blank code' => [['Mario Rossi', ''], 'missing_tax_code'],
    'wrong control character' => [['Mario Rossi', 'RSSMRA80A01H501A'], 'invalid_tax_code'],
    'repeated code' => [['Mario Rossi', IMPORT_CODE_B], 'duplicate_tax_code'],
]);

it('0468 AC-003: leaves out a super-admin for an actor who is not one', function () {
    Sanctum::actingAs(taxCodeActor());
    $admin = taxCodePerson('Mario', 'Rossi');
    $admin->assignRole(Role::findOrCreate('super-admin', 'web'));

    importTaxCodes(taxCodeFile([[$admin->id, 'Mario Rossi', IMPORT_CODE_A]]))
        ->assertOk()
        ->assertJsonPath('data.applied', false)
        ->assertJsonPath('data.issues.0.message', __('user_tax_codes.import.issues.forbidden'));

    expect(storedTaxCode($admin))->toBeNull();
});

it('0468 AC-004: reads every supported separator', function (string $delimiter) {
    Sanctum::actingAs(taxCodeActor());
    $user = taxCodePerson('Mario', 'Rossi');

    importTaxCodes(taxCodeFile([[$user->id, 'Mario Rossi', IMPORT_CODE_A]], $delimiter, 'codes.csv'))->assertOk()->assertJsonPath('data.summary.added', 1);
})->with(["\t", ';', ',']);

it('0468 AC-004: reads an xlsx with numeric ids', function () {
    Sanctum::actingAs(taxCodeActor());
    $user = taxCodePerson('Mario', 'Rossi');
    $path = tempnam(sys_get_temp_dir(), 'codes').'.xlsx';
    $writer = new XlsxWriter;
    $writer->openToFile($path);
    foreach ([TAX_CODE_IMPORT_HEADER, [$user->id, 'Mario Rossi', IMPORT_CODE_A]] as $cells) {
        $writer->addRow(Row::fromValues($cells));
    }
    $writer->close();

    importTaxCodes(UploadedFile::fake()->createWithContent('codes.xlsx', (string) file_get_contents($path)))->assertOk()->assertJsonPath('data.summary.added', 1);

    expect(storedTaxCode($user))->toBe(IMPORT_CODE_A);
});

it('0468 AC-005: requires users.update', function () {
    Sanctum::actingAs(userWithUserAbilities(['viewAny', 'view']));

    importTaxCodes(taxCodeFile([[1, 'Mario Rossi', IMPORT_CODE_A]]))->assertForbidden();
});

it('0468 AC-005: refuses a guest', function () {
    importTaxCodes(taxCodeFile([[1, 'Mario Rossi', IMPORT_CODE_A]]))->assertUnauthorized();
});

it('0468 AC-005: refuses a file without a column, without rows or of another format', function () {
    Sanctum::actingAs(taxCodeActor());

    importTaxCodes(taxCodeFile([[1, 'Mario Rossi']], header: ['ID utente', 'Nome']))
        ->assertUnprocessable()
        ->assertJsonPath('errors.file.0', __('user_tax_codes.import.errors.missing_columns', ['columns' => 'Codice fiscale']));
    importTaxCodes(taxCodeFile([]))->assertUnprocessable()->assertJsonPath('errors.file.0', __('user_tax_codes.import.errors.empty_file'));
    importTaxCodes(UploadedFile::fake()->create('codes.pdf', 5, 'application/pdf'))->assertUnprocessable()->assertJsonValidationErrors('file');
});
