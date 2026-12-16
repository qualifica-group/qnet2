<?php

declare(strict_types=1);

use App\Models\Company;
use App\Models\CompanySite;
use App\Models\Opportunity;
use App\Models\QuoteWorkflowStatus;
use App\Models\User;
use App\Notifications\ContractToValidateNotification;
use App\Services\Notifications\AssignmentNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;

/**
 * Spec 0463 AC-001: the contract validation managers of the offer's site hear
 * of every new contract.
 */
uses(RefreshDatabase::class);

function contractToValidateActor(): User
{
    foreach (['viewAny', 'view', 'create', 'update', 'viewAll', 'updateContracted'] as $ability) {
        Permission::findOrCreate("quotes.{$ability}");
    }

    $actor = User::factory()->create();
    $actor->givePermissionTo(['quotes.create', 'quotes.view', 'quotes.viewAll', 'quotes.updateContracted']);

    return $actor;
}

/**
 * Creates the offer straight in "vinto" on the given site: its contract is born in the same request.
 */
function winOfferOnSite(?CompanySite $site): void
{
    test()->postJson('/api/quotes', [
        'title' => 'Offerta',
        'opportunity_id' => Opportunity::factory()->create()->id,
        'company_id' => $site?->company_id,
        'company_site_id' => $site?->id,
        'quote_workflow_status_id' => QuoteWorkflowStatus::whereNull('quote_workflow_id')->where('system_key', 'closed_won')->sole()->id,
        'offer_lines' => [['product_id' => contractLifecycleRevenueProduct()->id, 'quantity' => 1, 'unit_price' => 10]],
    ])->assertCreated();
}

beforeEach(function (): void {
    Notification::fake();
    $this->first = User::factory()->create(['is_active' => true]);
    $this->second = User::factory()->create(['is_active' => true]);
    $this->site = CompanySite::factory()->create([
        'company_id' => Company::factory()->create()->id,
        'responsible_validation_contracts_id' => $this->first->id,
        'responsible_validation_contracts_two_id' => $this->second->id,
    ]);
});

it('AC-001: tells both validation managers of the offer\'s site', function () {
    Sanctum::actingAs(contractToValidateActor());

    winOfferOnSite($this->site);

    Notification::assertSentTo([$this->first, $this->second], ContractToValidateNotification::class);
    Notification::assertSentTimes(ContractToValidateNotification::class, 2);
});

it('AC-001: leaves out the author and an inactive manager', function () {
    $actor = contractToValidateActor();
    $this->site->update(['responsible_validation_contracts_id' => $actor->id]);
    $this->second->update(['is_active' => false]);
    Sanctum::actingAs($actor);

    winOfferOnSite($this->site);

    Notification::assertNothingSent();
});

it('AC-001: sends nothing for an offer without a site, nor under a system write', function () {
    Sanctum::actingAs(contractToValidateActor());

    winOfferOnSite(null);
    AssignmentNotifier::muted(fn () => winOfferOnSite($this->site));

    Notification::assertNothingSent();
});

it('AC-001: the notification links the contract only for a manager who may open it', function () {
    Permission::findOrCreate('contracts.view');
    $this->first->givePermissionTo('contracts.view');
    Sanctum::actingAs(contractToValidateActor());

    winOfferOnSite($this->site);

    Notification::assertSentTo($this->first, ContractToValidateNotification::class, function (ContractToValidateNotification $notification) {
        $data = $notification->toArray($this->first);

        return $data['title'] === __('New contract to validate') && str_starts_with((string) $data['action_url'], '/contracts/');
    });
    Notification::assertSentTo($this->second, ContractToValidateNotification::class, fn (ContractToValidateNotification $notification) => $notification->toArray($this->second)['action_url'] === null);
});

it('D-7: the email carries the legacy text inside the qnet-2 email', function () {
    $actor = contractToValidateActor();
    Sanctum::actingAs($actor);

    winOfferOnSite($this->site);

    Notification::assertSentTo($this->first, ContractToValidateNotification::class, function (ContractToValidateNotification $notification) use ($actor) {
        $mail = $notification->toMail($this->first);
        $html = (string) $mail->render();

        return $mail->subject === __('New contract to validate')
            && str_contains($html, __('You have a new contract to validate.'))
            && str_contains($html, 'Offerta')
            && str_contains($html, e(__('Offer validated by: :name', ['name' => $actor->name])));
    });
});
