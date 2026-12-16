import { useMemo, useState } from 'react'
import { useController, type Control } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { IdCard, MapPin, Phone, UserRound, UsersRound } from 'lucide-react'
import { FormSection } from '@/components/form-section'
import { AsyncPaginatedMultiSelect } from '@/components/ui/async-paginated-multi-select'
import { AsyncPaginatedSelect } from '@/components/ui/async-paginated-select'
import type { ForSelectItem } from '@/features/for-select/types'
import { useQuickCreateAction } from '@/components/form/use-quick-create-action'
import { FormControl, FormDescription, FormField, FormItem, FormLabel, FormMessage } from '@/components/ui/form'
import type {
  IdentityDuplicateMatch,
  IdentityDuplicateRegistry,
} from '@/features/identity-duplicates/duplicate-check-api'
import { IdentityDuplicateWarning } from '@/features/identity-duplicates/identity-duplicate-warning'
import { useIdentityDuplicateCheck } from '@/features/identity-duplicates/use-identity-duplicate-check'
import { AddressCreateField } from '@/features/personal-data/address-create-field'
import { ContactsManager } from '@/features/personal-data/contacts-manager'
import { PersonalDataCardForm } from '@/features/personal-data/personal-data-card-form'
import type { QuickContactType } from '@/features/personal-data/quick-contacts'
import type { AddressDraft, ContactDraft, PersonalDataDraft } from '@/features/personal-data/types'
import { REFERENTS_FOR_SELECT_RESOURCE } from '@/features/referents/for-select-api'
import { REGISTRIES_FOR_SELECT_RESOURCE } from '@/features/registries/for-select-api'
import { ClientGroup } from '@/features/request-management/request-client-section'
import type { RequestCreateFormValues } from '@/features/request-management/request-create-schema'

/** The new client must be reachable by phone (user directive 2026-09-15, same rule as the anagrafiche). */
const REQUIRED_CREATE_CONTACT_TYPES: QuickContactType[] = ['phone']

/** Criteria a linked referent may share with the company it works for (user directive 2026-11-11): never a fiscal one. */
const REFERENT_SHAREABLE_CRITERIA = new Set(['phone', 'email'])

/**
 * The duplicate matches still worth a warning: a referent the new client is
 * being linked to, matched on its phone or email only, is the company's own
 * contact person, not a duplicate (support request 2026-12-16).
 */
function unresolvedMatches(matches: IdentityDuplicateMatch[], linkedReferentIds: number[]): IdentityDuplicateMatch[] {
  return matches.filter(
    (match) =>
      !(
        match.owner_type === 'referent' &&
        linkedReferentIds.includes(match.owner_id) &&
        match.matched_on.every((criterion) => REFERENT_SHAREABLE_CRITERIA.has(criterion))
      ),
  )
}

interface RequestCreateClientSectionProps {
  control: Control<RequestCreateFormValues>
  identity: PersonalDataDraft
  /** Remounts the identity card when the form changes its type from outside (spec 0410). */
  identityCardKey: number
  onIdentityChange: (next: PersonalDataDraft) => void
  contacts: ContactDraft[]
  onContactsChange: (next: ContactDraft[]) => void
  address: AddressDraft[]
  onAddressChange: (next: AddressDraft[]) => void
  usingExistingRegistry: boolean
  /** Bumped by the form when a save is refused, forwarded to the identity card. */
  revalidateSignal: number
  /** Server 422s for the `client_*` blocks (AC-016), collected as one banner — see `useRequestCreateForm`. */
  errorMessage: string | null
}

/**
 * The create form's anagrafica section (spec 0057 D-2, AC-012/013): a
 * registry picker on top, mutually exclusive with the three identity/
 * contacts/address cards below it. The cards reuse the SAME components the
 * work panel's own section does (`PersonalDataCardForm`/`ContactsManager`/
 * `AddressCreateField`, via the shared `ClientGroup`), just bound to a plain
 * buffer instead of RHF fields — this create-only form has no PATCH diff to
 * compute, so there is nothing the RHF wiring would buy it (mirrors
 * `useRegistryForm`'s `profileDraft`). Picking a registry hides the three
 * cards outright: D-2 forbids sending both branches together, so there is
 * nothing left to disable.
 *
 * The address group alone is collapsible (user directive 2026-09-10), through
 * `ClientGroup`'s own prop — not a local fold, so the two anagrafica sections
 * keep folding the same way.
 *
 * While a new client is being typed, the same live duplicate notice as the
 * anagrafica form sits under the picker (user directive 2026-10-08): a match
 * tells the operator to pick the existing anagrafica instead of finding out
 * from the refused save, and offers it in one click (task 427519) — the
 * anagrafica itself, or the companies of a matched referente.
 *
 * The "Referenti" group (support request 2026-12-16) links existing referents
 * to the new client, as the anagrafica form does: the phone a company shares
 * with its own contact person is then accepted server-side, and a matched
 * referente can be linked straight from the notice.
 */
export function RequestCreateClientSection({
  control,
  identity,
  identityCardKey,
  onIdentityChange,
  contacts,
  onContactsChange,
  address,
  onAddressChange,
  usingExistingRegistry,
  revalidateSignal,
  errorMessage,
}: RequestCreateClientSectionProps) {
  const { t } = useTranslation()
  const { renderAction, selectedItemFor } = useQuickCreateAction(REGISTRIES_FOR_SELECT_RESOURCE)
  const { field: registryField } = useController({ control, name: 'registry_id' })
  // The anagrafica picked from the duplicate notice (task 427519): kept as the
  // trigger's label, it may sit outside the picker's first options page.
  const [pickedRegistry, setPickedRegistry] = useState<ForSelectItem | null>(null)
  const selectRegistry = (registry: IdentityDuplicateRegistry) => {
    setPickedRegistry({ id: registry.id, label: registry.name })
    registryField.onChange(registry.id)
  }
  const duplicateDraft = useMemo(() => ({ ...identity, contacts }), [identity, contacts])
  const { matches: duplicateMatches } = useIdentityDuplicateCheck({
    enabled: !usingExistingRegistry,
    profileDraft: duplicateDraft,
  })
  const referentsQuickCreate = useQuickCreateAction(REFERENTS_FOR_SELECT_RESOURCE)
  const { field: referentsField } = useController({ control, name: 'client_referent_ids' })
  // Referents linked from the duplicate notice, kept as badge labels while
  // the picker's own `ids[]` hydration catches up.
  const [linkedReferents, setLinkedReferents] = useState<ForSelectItem[]>([])
  const linkReferent = (match: IdentityDuplicateMatch) => {
    setLinkedReferents((current) => [...current, { id: match.owner_id, label: match.name }])
    if (!referentsField.value.includes(match.owner_id)) {
      referentsField.onChange([...referentsField.value, match.owner_id])
    }
  }
  const visibleMatches = unresolvedMatches(duplicateMatches, referentsField.value)
  const knownReferents = useMemo(
    () => [
      ...linkedReferents,
      ...referentsQuickCreate.quickCreated.map((ref) => ({ id: ref.id, label: ref.name })),
    ],
    [linkedReferents, referentsQuickCreate.quickCreated],
  )

  return (
    <FormSection
      icon={IdCard}
      title={t('requestManagement.form.create.client.title')}
      description={t('requestManagement.form.create.client.description')}
    >
      <FormField
        control={control}
        name="registry_id"
        render={({ field }) => (
          <FormItem>
            <FormControl>
              <AsyncPaginatedSelect
                resource={REGISTRIES_FOR_SELECT_RESOURCE}
                value={field.value}
                onChange={field.onChange}
                // Keeps a just-created registry labelled in the trigger until
                // the invalidated options page catches up (spec 0028 AC-006).
                selectedItem={
                  selectedItemFor(field.value) ?? (pickedRegistry?.id === field.value ? pickedRegistry : null)
                }
                action={renderAction((ref) => field.onChange(ref.id))}
                labels={{
                  placeholder: t('requestManagement.form.create.client.registryPlaceholder'),
                  searchPlaceholder: t('requestManagement.form.create.client.registrySearch'),
                  empty: t('requestManagement.form.create.client.registryEmpty'),
                  error: t('requestManagement.form.create.client.registryError'),
                  clearLabel: t('common.clear'),
                  triggerLabel: t('requestManagement.form.create.client.registryLabel'),
                  retry: t('common.retry'),
                }}
              />
            </FormControl>
            <p className="text-xs text-muted-foreground">
              {t('requestManagement.form.create.client.registryHint')}
            </p>
            <FormMessage />
          </FormItem>
        )}
      />

      <IdentityDuplicateWarning
        matches={visibleMatches}
        onSelectRegistry={selectRegistry}
        onLinkReferent={usingExistingRegistry ? undefined : linkReferent}
      />

      {!usingExistingRegistry && (
        <>
          <div className="border-t" />

          <ClientGroup icon={UserRound} title={t('requestManagement.form.create.client.identityGroup')}>
            <PersonalDataCardForm
              key={identityCardKey}
              value={identity}
              onChange={onIdentityChange}
              revalidateSignal={revalidateSignal}
            />
          </ClientGroup>

          <div className="border-t" />

          <ClientGroup icon={Phone} title={t('requestManagement.form.create.client.contactsGroup')}>
            <ContactsManager
              value={contacts}
              onChange={onContactsChange}
              showHeader={false}
              createMode
              requiredCreateTypes={REQUIRED_CREATE_CONTACT_TYPES}
            />
          </ClientGroup>

          <div className="border-t" />

          <ClientGroup icon={UsersRound} title={t('requestManagement.form.create.client.referentsGroup')}>
            <FormField
              control={control}
              name="client_referent_ids"
              render={({ field }) => (
                <FormItem>
                  <FormLabel>{t('requestManagement.form.create.client.referentsLabel')}</FormLabel>
                  <FormControl>
                    <AsyncPaginatedMultiSelect
                      resource={REFERENTS_FOR_SELECT_RESOURCE}
                      value={field.value}
                      onChange={field.onChange}
                      selectedItems={knownReferents}
                      action={referentsQuickCreate.renderAction((ref) => {
                        if (!field.value.includes(ref.id)) {
                          field.onChange([...field.value, ref.id])
                        }
                      })}
                      labels={{
                        placeholder: t('registries.form.referentsPlaceholder'),
                        searchPlaceholder: t('registries.form.referentsSearch'),
                        empty: t('registries.form.referentsEmpty'),
                        error: t('registries.form.referentsError'),
                        removeLabel: t('registries.form.referentsRemove'),
                        triggerLabel: t('requestManagement.form.create.client.referentsLabel'),
                        retry: t('common.retry'),
                      }}
                    />
                  </FormControl>
                  <FormDescription>{t('requestManagement.form.create.client.referentsHint')}</FormDescription>
                  <FormMessage />
                </FormItem>
              )}
            />
          </ClientGroup>

          <div className="border-t" />

          {/* Collapsible, closed on arrival (user directive 2026-09-10): the
              address block is the longest of the three and the only optional
              one, so it folds away until the operator asks for it. */}
          <ClientGroup
            icon={MapPin}
            title={t('requestManagement.form.create.client.addressGroup')}
            collapsible
            defaultOpen={false}
          >
            <AddressCreateField value={address} onChange={onAddressChange} cityRequired={false} />
          </ClientGroup>
        </>
      )}

      {errorMessage && (
        <div
          role="alert"
          className="flex items-start gap-2 rounded-lg border border-destructive/30 bg-destructive/5 px-3 py-2.5 text-sm font-medium text-destructive"
        >
          {errorMessage}
        </div>
      )}
    </FormSection>
  )
}
