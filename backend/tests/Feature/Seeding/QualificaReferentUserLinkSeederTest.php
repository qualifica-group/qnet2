<?php

use App\Models\Referent;
use App\Models\User;
use Database\Seeders\QualificaReferentUserLinkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function referentLinkAccount(string $email = 'anna.garofalo@qualificagroup.com'): User
{
    return User::factory()->create(['email' => $email]);
}

function referentLinkReferent(string $scope = 'internal', string $name = 'Anna Garofalo'): Referent
{
    return Referent::factory()->create(['name' => $name, 'contact_scope' => $scope]);
}

it('links the account to the internal referent with that name, never to an external namesake', function () {
    $user = referentLinkAccount();
    $internal = referentLinkReferent();
    $external = referentLinkReferent('external');

    $this->seed(QualificaReferentUserLinkSeeder::class);
    $this->seed(QualificaReferentUserLinkSeeder::class);

    expect($internal->fresh()->user_id)->toBe($user->id)
        ->and($external->fresh()->user_id)->toBeNull();
});

it('never reassigns a referent linked to someone else, nor a second referent to a linked account', function () {
    $user = referentLinkAccount();
    $other = User::factory()->create();
    $taken = referentLinkReferent();
    $taken->update(['user_id' => $other->id]);

    $user2 = referentLinkAccount('marco.baldi@qualificagroup.com');
    $existing = referentLinkReferent('internal', 'Marco B.');
    $existing->update(['user_id' => $user2->id]);
    $free = referentLinkReferent('internal', 'Marco Baldi');

    $this->seed(QualificaReferentUserLinkSeeder::class);

    expect($taken->fresh()->user_id)->toBe($other->id)
        ->and($existing->fresh()->user_id)->toBe($user2->id)
        ->and($free->fresh()->user_id)->toBeNull();
});

it('skips a name that matches more than one internal referent', function () {
    referentLinkAccount();
    $first = referentLinkReferent();
    $second = referentLinkReferent();

    $this->seed(QualificaReferentUserLinkSeeder::class);

    expect($first->fresh()->user_id)->toBeNull()
        ->and($second->fresh()->user_id)->toBeNull();
});
