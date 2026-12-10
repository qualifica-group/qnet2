<?php

namespace App\Http\Controllers\Auth;

use App\Enums\HttpStatusEnum;
use App\Http\Controllers\Abstract\BaseApiController;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\SetFirstPasswordRequest;
use App\Http\Requests\Auth\UpdateOnboardingRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Http\Requests\Auth\UploadAvatarRequest;
use App\Http\Resources\UserResource;
use App\Models\JobRole;
use App\Models\User;
use App\Services\AbilitiesService;
use App\Services\AiAssistant\Restrictions\AiRestrictionService;
use App\Services\Auth\OnboardingService;
use App\Services\AuthService;
use App\Services\AvatarService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends BaseApiController
{
    public function __construct(private readonly AuthService $authService) {}

    /**
     * Ogni payload dell'utente autenticato passa da qui: il client lo mette in
     * cache come utente corrente, quindi l'oggetto restituito da un PATCH di
     * profilo/avatar deve avere le stesse chiavi di quello di `me()`.
     *
     * `employment` serve al form di creazione richieste, che precompila la
     * Sede operativa con `employment.primary_operational_site_id` (direttiva
     * utente 2026-08-04). Fetta stretta invariata rispetto a prima della spec
     * 0103 — l'elenco delle appartenenze e' stato tolto (decisione utente
     * 2026-09-07: la riga di chip del picker Sede e' stata rimossa, nessun
     * consumer resta per `operational_sites`) — solo servita dalla pivot
     * (`EmploymentProfile::primaryOperationalSiteId()`) invece che dalla
     * colonna. Diversa dalla shape di EmploymentResource (usata da
     * GET /api/users/{user}, che espone anche le remote e i reference): per
     * questo si risolve UserResource e si sovrascrive `employment` invece di
     * riusarlo cosi' com'e' — resta comunque un Resource a monte, mai il
     * model raw. `job_roles` e' il sottotitolo del nome nell'header dell'app.
     */
    private function authenticatedUserPayload(User $user): array
    {
        $resource = new UserResource($user->loadMissing(['employment.operationalSites', 'employment.jobRoles']));

        $payload = $this->withCustomFields($resource);
        $payload = $payload instanceof JsonResource ? $payload->resolve() : $payload;
        // The client shows the first-access gate from this field: it reflects the
        // gate, not the raw flag, so it stays false where the gate is off (spec 0359).
        $payload['must_set_password'] = $user->isFirstAccessPending();
        $payload['onboarding_status'] = $user->onboardingStatus()->value;

        if ($user->employment !== null) {
            $payload['employment'] = [
                'primary_operational_site_id' => $user->employment->primary_operational_site_id,
                'job_roles' => $user->employment->jobRoles
                    ->map(static fn (JobRole $role): array => ['id' => $role->id, 'name' => $role->name])
                    ->values()
                    ->all(),
            ];
        }

        return $payload;
    }

    /**
     * Autenticazione: emette un token di accesso.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $result = $this->authService->login(
            $validated['email'],
            $validated['password'],
            $request->deviceName(),
        );

        return $this->ok([
            'token' => $result->token,
            'token_type' => 'Bearer',
            'user' => $this->authenticatedUserPayload($result->user),
        ], 'Authenticated.');
    }

    /**
     * Revoca il token corrente.
     */
    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());

        return $this->ok(null, __('auth.logged_out'));
    }

    /**
     * Invia il link di reset password.
     *
     * Risposta volutamente generica: non rivela se l'email è registrata.
     */
    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->sendPasswordResetLink($request->validated()['email']);

        if ($status === Password::RESET_THROTTLED) {
            return $this->fail(__($status), HttpStatusEnum::TOO_MANY_REQUESTS->value);
        }

        return $this->ok(null, __('passwords.sent'));
    }

    /**
     * Reimposta la password a partire da un token valido.
     */
    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $status = $this->authService->resetPassword($request->validated());

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return $this->ok(null, __('passwords.reset'));
    }

    /**
     * Ruota il token corrente.
     */
    public function refresh(Request $request): JsonResponse
    {
        try {
            $token = $this->authService->refresh($request->user());

            return $this->ok([
                'token' => $token,
                'token_type' => 'Bearer',
            ], 'Token refreshed.');
        } catch (Throwable $exception) {
            return $this->handleControllerException($exception, __FUNCTION__);
        }
    }

    /**
     * Utente attualmente autenticato.
     */
    public function me(Request $request): JsonResponse
    {
        $user = $request->user()
            ->loadMissing(['personalData.contacts', 'personalData.addresses']);

        return $this->ok($this->authenticatedUserPayload($user));
    }

    /**
     * Ability map (ruoli + permessi) dell'utente autenticato.
     */
    public function abilities(Request $request, AbilitiesService $abilities): JsonResponse
    {
        return $this->ok($abilities->for($request->user()));
    }

    /**
     * Azioni vietate all'AI per l'utente autenticato (spec 0457): stato effettivo, senza l'origine.
     */
    public function aiRestrictions(Request $request, AiRestrictionService $restrictions): JsonResponse
    {
        return $this->ok(['forbidden' => $restrictions->forbiddenFor($request->user())]);
    }

    /**
     * Aggiorna il profilo dell'utente autenticato.
     */
    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $this->authService->updateProfile(
            $request->user(),
            $request->accountAttributes(),
            $request->toProfile(),
            $request->moduleOpenPreferences(),
        );

        return $this->ok($this->authenticatedUserPayload($user), __('auth.profile_updated'));
    }

    /**
     * Registra la visione del tour di benvenuto (spec 0368).
     */
    public function updateOnboarding(UpdateOnboardingRequest $request, OnboardingService $onboarding): JsonResponse
    {
        $user = $onboarding->markSeen($request->user());

        return $this->ok($this->authenticatedUserPayload($user), __('auth.onboarding_saved'));
    }

    /**
     * Cambia la password dell'utente autenticato.
     */
    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword($request->user(), $request->validated()['password']);

        return $this->ok(null, __('auth.password_updated'));
    }

    /**
     * Primo accesso: scelta facoltativa della nuova password (senza password attuale).
     */
    public function setFirstPassword(SetFirstPasswordRequest $request): JsonResponse
    {
        $this->authService->changePassword($request->user(), $request->validated()['password']);

        return $this->ok(null, __('auth.first_password_updated'));
    }

    /**
     * Carica (o sostituisce) l'avatar dell'utente autenticato.
     */
    public function uploadAvatar(UploadAvatarRequest $request, AvatarService $avatars): JsonResponse
    {
        $user = $request->user();

        $avatars->set($user, $request->avatarFile());

        return $this->ok($this->authenticatedUserPayload($user->refresh()), __('auth.avatar_updated'));
    }

    /**
     * Rimuove l'avatar dell'utente autenticato.
     */
    public function deleteAvatar(Request $request, AvatarService $avatars): JsonResponse
    {
        $user = $request->user();

        $avatars->remove($user);

        return $this->ok($this->authenticatedUserPayload($user->refresh()), __('auth.avatar_removed'));
    }
}
