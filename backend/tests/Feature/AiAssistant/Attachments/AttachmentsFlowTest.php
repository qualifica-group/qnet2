<?php

use App\Models\AiMessage;
use App\Models\AiTurn;
use App\Models\Attachment;
use App\Services\AiAssistant\Agent\AgentMessageBuilder;
use App\Services\AiAssistant\Catalog\ModelInput;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('local');
    aiapi_configure();
});

function attachments_csv(int $rows = 3): UploadedFile
{
    $lines = ['Code,Customer', ...array_map(fn (int $n): string => "C{$n},Customer{$n}", range(1, $rows))];

    return UploadedFile::fake()->createWithContent('orders.csv', implode("\n", $lines)."\n");
}

function attachments_xlsx(): UploadedFile
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('Orders')->fromArray([['Code', 'Customer'], ['X1', 'Rossi'], ['X2', 'Bianchi']]);
    $path = tempnam(sys_get_temp_dir(), 'att');
    (new Xlsx($spreadsheet))->save($path);

    return new UploadedFile($path, 'orders.xlsx', null, null, true);
}

/** The content of the last person message the model received. */
function attachments_sent_content(): string|array
{
    $messages = aiapi_sent('chat/completions')[0]['messages'];

    return collect($messages)->where('role', 'user')->last()['content'];
}

it('reads a CSV for a text-only model, tells the model and the person where it was cut, and keeps the file', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    config()->set('ai-assistant.sheet_max_rows', 2);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    $response = aiapi_send($user, aiapi_conversation($user), ['files' => [attachments_csv(3)]])->assertStatus(202);

    $text = attachments_sent_content();
    expect($text)->toBeString()->toContain('| C1 | Customer1 |', '| C2 | Customer2 |', 'Truncated: only the first 2 rows')
        ->and($text)->not->toContain('C3')
        ->and($response->json('data.user_message.attachments.0.sheet'))->toBe(['sheet' => 'orders.csv', 'rows_shown' => 2, 'max_rows' => 2, 'truncated' => true, 'other_sheets' => 0, 'truncated_sheets' => ['orders.csv'], 'unread_sheets' => []])
        ->and(Attachment::query()->sole()->original_name)->toBe('orders.csv');
});

it('reads an xlsx even though its sniffed MIME type is a zip', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    $response = aiapi_send($user, aiapi_conversation($user), ['files' => [attachments_xlsx()]])->assertStatus(202);

    expect(attachments_sent_content())->toContain('Sheet "Orders"', '| X2 | Bianchi |')
        ->and($response->json('data.user_message.attachments.0.sheet.truncated'))->toBeFalse();
});

it('sends an image and a PDF as content parts when the main model takes them', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image, ModelInput::Document]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_png('pic.png'), aiapi_pdf('doc.pdf')]])->assertStatus(202);

    $types = collect(attachments_sent_content())->pluck('type')->all();
    expect($types)->toContain('text', 'image_url', 'file')
        ->and(json_encode(attachments_sent_content(), JSON_UNESCAPED_SLASHES))->toContain('data:image/png;base64,', 'data:application/pdf;base64,');
});

it('keeps each sheet on its own file when the files do not start at index 0', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    $response = aiapi_send($user, aiapi_conversation($user), ['files' => [1 => attachments_csv(2), 2 => aiapi_png('pic.png')]])->assertStatus(202);

    expect($response->json('data.user_message.attachments.0.original_name'))->toBe('orders.csv')
        ->and($response->json('data.user_message.attachments.0.sheet.sheet'))->toBe('orders.csv')
        ->and($response->json('data.user_message.attachments.1.sheet'))->toBeNull();
});

it('refuses an image when the model does not take images, with a fixed text and no row', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    $user = aiapi_user();

    foreach (['en' => 'This file type is not allowed with the current model.', 'it' => 'Questo tipo di file non è ammesso con il modello attuale.'] as $locale => $text) {
        $this->withHeader('Accept-Language', $locale);
        aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_png('pic.png')]])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['files.0' => $text]);
    }

    Http::assertNothingSent();
    expect(AiMessage::query()->count())->toBe(0)->and(Attachment::query()->count())->toBe(0);
});

it('refuses a program or an image sent under a sheet extension', function (string $name, string $content) {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_real_upload($name, $content)]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['files.0']);

    expect(Attachment::query()->count())->toBe(0);
})->with([
    'program named csv' => ['report.csv', "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xff\xff\x00\x00This program cannot be run in DOS mode."],
    'png named csv' => ['report.csv', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==')],
]);

it('refuses a sheet that cannot be read', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_real_upload('broken.xlsx', 'not a workbook')]])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['files.0']);

    expect(Attachment::query()->count())->toBe(0);
});

it('takes the number and the size of the files from the operating parameters', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    $user = aiapi_user();

    config()->set('ai-assistant.max_files', 1);
    aiapi_send($user, aiapi_conversation($user), ['files' => [attachments_csv(), attachments_csv()]])->assertStatus(422)->assertJsonValidationErrors(['files']);

    config()->set('ai-assistant.max_files', 4);
    config()->set('ai-assistant.max_file_size_kb', 1);
    aiapi_send($user, aiapi_conversation($user), ['files' => [attachments_csv(500)]])->assertStatus(422)->assertJsonValidationErrors(['files.0']);
});

it('exposes the allowed types, the extensions and the rows of a sheet in the chat configuration', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image]);
    config()->set('ai-assistant.sheet_max_rows', 120);
    Sanctum::actingAs(aiapi_user());

    $limits = $this->getJson('/api/ai-assistant/config')->assertOk()->json('data.limits');

    expect($limits)->toMatchArray(['accepts_attachments' => true, 'accepted_extensions' => ['xlsx', 'xls', 'csv'], 'sheet_max_rows' => 120])
        ->and($limits['accepted_mimes'])->toContain('image/png')->not->toContain('application/pdf');
});

it('reads every sheet of a workbook and tells the model and the person which sheets the row limit left out', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setTitle('Orders')->fromArray([['Code'], ['X1']]);
    $spreadsheet->createSheet()->setTitle('Archive')->fromArray([['Code'], ['Z9']]);
    $path = tempnam(sys_get_temp_dir(), 'att');
    (new Xlsx($spreadsheet))->save($path);

    $response = aiapi_send($user, aiapi_conversation($user), ['files' => [new UploadedFile($path, 'two-sheets.xlsx', null, null, true)]])->assertStatus(202);

    expect(attachments_sent_content())->toContain('Sheet "Orders"', 'Sheet "Archive"', '| Z9 |')
        ->and($response->json('data.user_message.attachments.0.sheet'))->toMatchArray(['sheet' => 'Orders, Archive', 'other_sheets' => 0, 'unread_sheets' => []]);

    config()->set('ai-assistant.sheet_max_rows', 1);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $limited = aiapi_send($user, aiapi_conversation($user), ['files' => [new UploadedFile($path, 'two-sheets.xlsx', null, null, true)]])->assertStatus(202);

    expect($limited->json('data.user_message.attachments.0.sheet'))->toMatchArray(['sheet' => 'Orders', 'other_sheets' => 1, 'unread_sheets' => ['Archive']]);
});

it('keeps the text of the sheets of earlier messages in the history of the turn', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    aiapi_fake_agent([aiapi_text_body(['first']), aiapi_text_body(['second'])]);
    $user = aiapi_user();
    $conversation = aiapi_conversation($user);

    aiapi_send($user, $conversation, ['files' => [attachments_csv(2)]])->assertStatus(202);
    aiapi_send($user, $conversation, ['content' => 'And the second customer?'])->assertStatus(202);

    $second = collect(aiapi_sent('chat/completions')[1]['messages'])->where('role', 'user')->map(fn (array $m): string => json_encode($m['content']))->implode("\n");
    expect($second)->toContain('Customer2', 'And the second customer?');
});

it('does not read any sheet when there are more files than the limit', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    Http::fake();
    config()->set('ai-assistant.max_files', 1);
    $user = aiapi_user();

    $response = aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_real_upload('a.xlsx', 'not a workbook'), aiapi_real_upload('b.xlsx', 'not a workbook')]])->assertStatus(422);

    expect(array_keys($response->json('errors')))->toBe(['files']);
});

it('stores the type found in the content of a file, not the one declared by the client', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();
    $path = tempnam(sys_get_temp_dir(), 'aiapi');
    file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='));
    $png = new UploadedFile($path, 'pic.png', 'application/octet-stream', null, true);

    aiapi_send($user, aiapi_conversation($user), ['files' => [$png]])->assertStatus(202);

    expect(Attachment::query()->first()->mime_type)->toBe('image/png')
        ->and(json_encode(attachments_sent_content(), JSON_UNESCAPED_SLASHES))->toContain('image_url');
});

it('tells the model that an attached file could not be read instead of leaving it out', function () {
    aiapi_main_model_inputs([ModelInput::Text, ModelInput::Image]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();
    Event::listen('eloquent.created: '.Attachment::class, fn (Attachment $attachment) => Storage::disk($attachment->disk)->delete($attachment->path));

    aiapi_send($user, aiapi_conversation($user), ['files' => [aiapi_png('pic.png')]])->assertStatus(202);

    expect(json_encode(attachments_sent_content()))->toContain('pic.png')->toContain('could not be read');
});

it('puts the text of the sheets of the current message in the entry the memory plans', function () {
    aiapi_main_model_inputs([ModelInput::Text]);
    aiapi_fake_agent([aiapi_text_body(['ok'])]);
    $user = aiapi_user();

    aiapi_send($user, aiapi_conversation($user), ['files' => [attachments_csv(2)]])->assertStatus(202);

    $turn = AiTurn::query()->sole()->load(['conversation', 'userMessage']);
    $text = collect(app(AgentMessageBuilder::class)->input($turn, '', [], 100000)->entries)->last()->text;
    expect($text)->toContain('Customer2')
        ->and(substr_count(json_encode(aiapi_sent('chat/completions')[0]['messages']), 'Customer2'))->toBe(1);
});
