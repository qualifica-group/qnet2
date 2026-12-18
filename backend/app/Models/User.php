<?php

namespace App\Models;

use App\Enums\OnboardingStatusEnum;
// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\Concerns\HasAttachments;
use App\Models\Concerns\HasCustomFields;
use App\Models\Concerns\HasEmployment;
use App\Models\Concerns\HasPersonalData;
use App\Models\Concerns\LogsModelActivity;
use App\Notifications\ResetPasswordNotification;
use App\Services\AvatarThumbnail;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Laravel\Sanctum\PersonalAccessToken;
use Spatie\Activitylog\Traits\CausesActivity;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale', 'is_active', 'ui_scale', 'date_format', 'time_format', 'color_preset', 'email_notifications_enabled'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements HasLocalePreference
{
    /** @use HasFactory<UserFactory> */
    use CausesActivity, HasApiTokens, HasAttachments, HasCustomFields, HasEmployment, HasFactory, HasPersonalData, HasRoles, LogsModelActivity, Notifiable;

    /**
     * Attachment collection that holds the user's avatar. A user keeps at most
     * one avatar: uploading a new one replaces the previous (see AvatarService).
     */
    public const string AVATAR_COLLECTION = 'avatar';

    /**
     * Mirrors the column default, so a user built in memory (not re-read
     * from the database) already reports the emails as on.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'email_notifications_enabled' => true,
    ];

    /**
     * The user's current avatar (latest file in the avatar collection), if any.
     * Eager-loadable to avoid N+1 when exposing avatars.
     */
    public function avatar(): MorphOne
    {
        return $this->morphOne(Attachment::class, 'attachable')
            ->where('collection', self::AVATAR_COLLECTION)
            ->latestOfMany();
    }

    /**
     * Exclude the technical users of the external API clients (spec 0210).
     */
    #[Scope]
    protected function excludingServiceAccounts(Builder $query): void
    {
        $query->where($query->qualifyColumn('is_service_account'), false);
    }

    /**
     * The people who can be given a limit or a restriction: active, not the technical users of the API clients.
     */
    #[Scope]
    protected function activePeople(Builder $query): void
    {
        $query->excludingServiceAccounts()->where($query->qualifyColumn('is_active'), true);
    }

    /**
     * The technical users of the API clients are not addressable through the
     * users routes (spec 0210): route binding answers 404 for them.
     */
    public function resolveRouteBinding($value, $field = null): ?Model
    {
        return $this->newQuery()
            ->excludingServiceAccounts()
            ->where($field ?? $this->getRouteKeyName(), $value)
            ->first();
    }

    /**
     * Id of the API client the current token is bound to (spec 0210), null for
     * the app tokens and for non-token authentication. Single source of the
     * rule: only a persisted token counts, so the mock that Sanctum::actingAs()
     * installs (not persisted) never resolves a client nor costs a query.
     */
    public function currentApiClientId(): ?int
    {
        $token = $this->currentAccessToken();

        if (! $token instanceof PersonalAccessToken || ! $token->exists) {
            return null;
        }

        $id = (int) $token->getAttribute('api_client_id');

        return $id > 0 ? $id : null;
    }

    public function isServiceAccount(): bool
    {
        return (bool) $this->is_service_account;
    }

    /**
     * Whether the first-access gate applies (spec 0355): the user is flagged
     * AND the gate is enabled for this environment (spec 0359, production only).
     */
    public function isFirstAccessPending(): bool
    {
        return $this->must_set_password && config('auth.first_access_gate');
    }

    /**
     * Welcome tour state (spec 0368 D-6): never seen, seen an older version, or current.
     */
    public function onboardingStatus(): OnboardingStatusEnum
    {
        return match (true) {
            $this->onboarding_seen_version === null => OnboardingStatusEnum::Required,
            $this->onboarding_seen_version < config('auth.onboarding_version') => OnboardingStatusEnum::Outdated,
            default => OnboardingStatusEnum::Completed,
        };
    }

    /**
     * Limit the query to users that own a personal-data card — i.e. the users
     * that take part in the personal-data flow. The card is mandatory for these
     * users, so this is the canonical way to target them (e.g. in seeders),
     * instead of matching a hardcoded email.
     */
    #[Scope]
    protected function withPersonalData(Builder $query): void
    {
        $query->whereHas('personalData');
    }

    /**
     * The small avatar (AvatarThumbnail, about 1 KB) as an inline `data:` URI,
     * or null when unset: what every list, select and team cell embeds. An
     * avatar without a thumbnail (an image GD could not read) falls back to
     * the original, reported by `avatars:thumbnails`.
     */
    public function avatarDataUri(): ?string
    {
        $thumbnail = $this->avatar?->metadata[AvatarThumbnail::METADATA_KEY] ?? null;

        return is_string($thumbnail) ? $thumbnail : $this->originalAvatarDataUri();
    }

    /**
     * The original avatar as an inline `data:` URI (base64), or null when unset:
     * only for the profile and the settings page, never a list (up to a few MB).
     *
     * Embedding the image in the API resource lets the frontend render it
     * directly in an <img>, without a second authenticated request to the
     * private attachment download endpoint. Returns null if the file row is
     * missing on disk so a broken reference never breaks the response.
     */
    public function originalAvatarDataUri(): ?string
    {
        $avatar = $this->avatar;

        if (! $avatar) {
            return null;
        }

        $disk = Storage::disk($avatar->disk);

        if (! $disk->exists($avatar->path)) {
            return null;
        }

        return 'data:'.$avatar->mime_type.';base64,'.base64_encode($disk->get($avatar->path));
    }

    /**
     * The business functions this person belongs to (spec 0275 D-1).
     *
     * @return BelongsToMany<BusinessFunction, $this>
     */
    public function businessFunctions(): BelongsToMany
    {
        return $this->belongsToMany(BusinessFunction::class, 'business_function_user');
    }

    /**
     * The business functions this person is manager of (spec 0275 D-6).
     *
     * @return HasMany<BusinessFunction, $this>
     */
    public function managedBusinessFunctions(): HasMany
    {
        return $this->hasMany(BusinessFunction::class, 'manager_id');
    }

    /**
     * The supplier registry the person is paid through (spec 0431, D-4).
     * Not fillable: written only by the payslip import.
     *
     * @return BelongsTo<Registry, $this>
     */
    public function supplierRegistry(): BelongsTo
    {
        return $this->belongsTo(Registry::class, 'supplier_registry_id');
    }

    /**
     * The leads this user operates as their assigned operator (spec 0024,
     * BR-2/D-4: restrict-on-delete — UserService::delete() guards on this
     * before deleting).
     *
     * @return HasMany<Lead, $this>
     */
    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'operator_id');
    }

    /**
     * The opportunities this user supervises (spec 0040, BR-3: restrict-on-
     * delete — UserService::delete() guards on this before deleting).
     *
     * @return HasMany<Opportunity, $this>
     */
    public function opportunitiesAsSupervisor(): HasMany
    {
        return $this->hasMany(Opportunity::class, 'supervisor_id');
    }

    /**
     * The user's preferred locale, used to localize every notification sent to
     * them (Laravel switches locale automatically via HasLocalePreference).
     */
    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    /**
     * Whether the email copy of an in-app notification may be sent to this
     * user: their own switch is on and there is an address to send it to.
     * Credential emails (welcome, password reset) do not ask this.
     */
    public function wantsEmailNotifications(): bool
    {
        return $this->email_notifications_enabled && filled($this->email);
    }

    /**
     * Send the password reset link using the custom localized notification.
     */
    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            // Spec 0210 — technical user of an API client. Guarded (not in
            // $fillable): written only by ApiClientService.
            'is_service_account' => 'boolean',
            // Spec 0177 — first-access flag. Guarded (not in $fillable): written
            // only via forceFill() by the onboarding/password services.
            'must_set_password' => 'boolean',
            'password_changed_at' => 'datetime',
            // Spec 0369 — welcome email marker. Guarded: written only via
            // forceFill() by UserOnboardingService.
            'welcome_sent_at' => 'datetime',
            // Spec 0370 — last credential login. Guarded: written only via
            // forceFill() by AuthService::login().
            'last_login_at' => 'datetime',
            // Spec 0013 — external data migration: the source system's id for
            // a migrated user, guarded (not in $fillable) so it is only ever
            // set by property assignment post-create, never mass-assigned.
            'old_id' => 'integer',
            // Spec 0042 — per-user module open mode preference. Guarded (not in
            // $fillable) on purpose: only the self-service /auth/me flow may set
            // it, via forceFill() (AuthService::updateProfile), never mass assignment.
            'module_open_preferences' => 'array',
            // Per-user UI scale (0..100 slider). A plain display preference like
            // `locale`: fillable, validated 0..100 by UpdateProfileRequest, no
            // escalation risk.
            'ui_scale' => 'integer',
            // Per-user switch for the email copy of notifications. A plain
            // preference like `ui_scale`: fillable, no escalation risk.
            'email_notifications_enabled' => 'boolean',
            // Spec 0368 — welcome tour. Guarded (not in $fillable): written only
            // via forceFill() by OnboardingService.
            'onboarding_seen_version' => 'integer',
            'onboarding_seen_at' => 'datetime',
        ];
    }
}
