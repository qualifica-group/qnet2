<?php

use App\Models\Note;
use App\Models\Task;
use App\Models\User;
use App\Notifications\NoteMentionNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\App as AppFacade;

/**
 * The mention email tells who wrote what from the inbox list, before it is
 * opened (user request 2026-12-17, as the legacy "Hai una nota da ..." did):
 * the author and the record in the subject, the author and the note in the
 * hidden preheader the mail client shows next to the subject.
 */
uses(RefreshDatabase::class);

function mentionPreviewMail(string $locale): array
{
    AppFacade::setLocale($locale);
    $task = Task::factory()->create(['title' => 'Chiamare Acme']);
    $note = Note::factory()->make(['body' => '<p>Puoi richiamare il cliente <b>oggi</b>?</p>']);
    $note->forceFill(['notable_type' => $task->getMorphClass(), 'notable_id' => $task->id])->save();
    $author = User::factory()->create(['name' => 'Francesca Russo']);
    $recipient = User::factory()->create(['name' => 'Mario Rossi', 'locale' => $locale]);

    $mail = (new NoteMentionNotification($note->fresh(), $author, 'Chiamare Acme', 'tasks', $task))->toMail($recipient);

    return [$mail, (string) $mail->render()];
}

it('names the author and the record in the subject', function () {
    [$mail] = mentionPreviewMail('it');

    expect($mail->subject)->toBe('Francesca Russo ti ha menzionato in Chiamare Acme');
});

it('puts the author and the note in a hidden preheader, before the email header', function () {
    [, $html] = mentionPreviewMail('it');

    $preheader = 'Francesca Russo: “Puoi richiamare il cliente oggi?”';

    expect($html)->toMatch('/<div style="display: none;[^"]*">'.preg_quote(e($preheader), '/').'<\/div>/')
        ->and(strpos($html, e($preheader)))->toBeLessThan(strpos($html, 'class="header"'));
});

it('writes the subject in English for an English reader', function () {
    [$mail] = mentionPreviewMail('en');

    expect($mail->subject)->toBe('Francesca Russo mentioned you in Chiamare Acme');
});
