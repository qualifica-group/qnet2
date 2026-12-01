<?php

namespace Database\Seeders;

use App\Enums\ReferentContactScopeEnum;
use App\Models\Referent;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Links each listed account to the internal referent that represents it
 * (user list of 2026-11-30, spec 0090 `referents.user_id`):
 * `php artisan db:seed --class=QualificaReferentUserLinkSeeder`.
 *
 * The account is found by email, the referent by its exact name among the
 * INTERNAL referents only: an external contact with the same name (a client's
 * employee) is never the colleague. An existing link is never reassigned
 * (D-10): a referent already linked to someone else, or an account already
 * linked to another referent, is skipped with a warning, as is a name that
 * matches no internal referent or more than one.
 *
 * Eloquent saves, so each link is in the activity log like one made from the
 * referent form. One transaction; idempotent, a second run finds every pair
 * already linked.
 */
class QualificaReferentUserLinkSeeder extends Seeder
{
    /** Account email => name of the internal referent it is. */
    public const array LINKS = [
        'marco.baldi@qualificagroup.com' => 'Marco Baldi',
        'biagio.fusco@qualificagroup.it' => 'Biagio Fusco',
        'antonio.alvoni@qualificagroup.com' => 'Antonio Alvoni',
        'marco.fedele@qualificagroup.com' => 'Marco Fedele',
        'antimo.dalvini@qualificagroup.com' => 'Antimo Dalvini',
        'fernando.annunziata@qualificagroup.com' => 'Fernando Annunziata',
        'constantin.popa@qualificagroup.com' => 'Constantin Popa',
        'valentina.scala@qualificagroup.com' => 'Valentina Scala',
        'simone.seneca@qualificagroup.com' => 'Simone Seneca',
        'anna.garofalo@qualificagroup.com' => 'Anna Garofalo',
        'giulia.costanzo@qualificagroup.com' => 'Giulia Costanzo',
        'lea.pellegrino@qualificagroup.com' => 'Lea Pellegrino',
        'gaetano.dellaporta@qualificagroup.com' => 'Gaetano Della Porta',
        'vincenzo.crisci@qualificagroup.com' => 'Vincenzo Crisci',
    ];

    public function run(): void
    {
        $counts = ['linked' => 0, 'already' => 0, 'skipped' => 0];

        DB::transaction(function () use (&$counts): void {
            foreach (self::LINKS as $email => $referentName) {
                $counts[$this->link($email, $referentName)]++;
            }
        });

        $this->command?->info(sprintf(
            '%d linked, %d already linked, %d skipped.',
            $counts['linked'],
            $counts['already'],
            $counts['skipped'],
        ));
    }

    /**
     * @return 'linked'|'already'|'skipped'
     */
    private function link(string $email, string $referentName): string
    {
        // Step 1: the account and the one internal referent with that name.
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return $this->skip(sprintf('%s: no account.', $email));
        }

        $referents = Referent::query()
            ->where('name', $referentName)
            ->where('contact_scope', ReferentContactScopeEnum::Internal)
            ->get();

        if ($referents->count() !== 1) {
            return $this->skip(sprintf('%s: %d internal referents named "%s".', $email, $referents->count(), $referentName));
        }

        $referent = $referents->first();

        // Step 2: never reassign a link made before, in either direction.
        if ($referent->user_id === $user->id) {
            return 'already';
        }

        if ($referent->user_id !== null) {
            return $this->skip(sprintf('%s: referent #%d is linked to user #%d.', $email, $referent->id, $referent->user_id));
        }

        $occupied = Referent::query()->where('user_id', $user->id)->value('id');

        if ($occupied !== null) {
            return $this->skip(sprintf('%s: account already linked to referent #%d.', $email, $occupied));
        }

        // Step 3: the link.
        $referent->update(['user_id' => $user->id]);

        return 'linked';
    }

    private function skip(string $message): string
    {
        $this->command?->warn($message);

        return 'skipped';
    }
}
