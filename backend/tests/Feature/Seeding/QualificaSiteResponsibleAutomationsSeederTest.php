<?php

declare(strict_types=1);

use App\Models\CompanySite;
use App\Models\User;
use Database\Seeders\QualificaSiteResponsibleAutomationsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

// Spec 0463 AC-004: Bernadetta Romano replaces the accounting mailbox as Responsabile amministrativo.
uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->mailbox = User::factory()->create(['email' => 'contabilita@qualificagroup.it', 'is_active' => false]);
    $this->bernadetta = User::factory()->create(['email' => 'bernadetta.romano@qualificagroup.com', 'is_active' => true]);
    $this->other = User::factory()->create();
});

it('hands the sites of the accounting mailbox to Bernadetta and leaves the others', function (): void {
    $mailboxSite = CompanySite::factory()->create(['accounting_manager_id' => $this->mailbox->id]);
    $otherSite = CompanySite::factory()->create(['accounting_manager_id' => $this->other->id]);

    $this->seed(QualificaSiteResponsibleAutomationsSeeder::class);

    expect($mailboxSite->fresh()->accounting_manager_id)->toBe($this->bernadetta->id)
        ->and($otherSite->fresh()->accounting_manager_id)->toBe($this->other->id);
});

it('changes nothing on a re-run, nor without Bernadetta', function (): void {
    CompanySite::factory()->create(['accounting_manager_id' => $this->mailbox->id]);
    $this->seed(QualificaSiteResponsibleAutomationsSeeder::class);
    $managers = CompanySite::query()->pluck('accounting_manager_id')->all();

    $this->seed(QualificaSiteResponsibleAutomationsSeeder::class);
    $this->bernadetta->update(['is_active' => false]);
    $untouched = CompanySite::factory()->create(['accounting_manager_id' => $this->mailbox->id]);
    $this->seed(QualificaSiteResponsibleAutomationsSeeder::class);

    expect(CompanySite::query()->whereKeyNot($untouched->id)->pluck('accounting_manager_id')->all())->toBe($managers)
        ->and($untouched->fresh()->accounting_manager_id)->toBe($this->mailbox->id);
});
