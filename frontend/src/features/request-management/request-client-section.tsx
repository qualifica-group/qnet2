import type { ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { ChevronDown, IdCard, MapPin, Phone, UserRound, UsersRound } from 'lucide-react'
import type { LucideIcon } from 'lucide-react'
import type { Control } from 'react-hook-form'
import { useController, useWatch } from 'react-hook-form'
import { FormSection } from '@/components/form-section'
import { RelationMultiSelectField } from '@/components/form/relation-multi-select-field'
import { RelationSelectField, type RelationFieldRef } from '@/components/form/relation-select-field'
import {
  Collapsible,
  CollapsibleContent,
  CollapsibleTrigger,
} from '@/components/ui/collapsible'
import { AddressCreateField } from '@/features/personal-data/address-create-field'
import { ContactsManager } from '@/features/personal-data/contacts-manager'
import { PersonalDataCardForm } from '@/features/personal-data/personal-data-card-form'
import { REFERENTS_FOR_SELECT_RESOURCE } from '@/features/referents/for-select-api'
import { REGISTRIES_FOR_SELECT_RESOURCE } from '@/features/registries/for-select-api'
import type { RequestWorkFormValues } from '@/features/request-management/request-work-schema'
import type { RequestRegistryLockReason } from '@/features/request-management/types'

interface RequestClientSectionProps {
  control: Control<RequestWorkFormValues>
  /** The client the request holds now, for the select's label and to tell a picked client apart from it. */
  registry: RelationFieldRef | null
  registryLockReason: RequestRegistryLockReason | null
  /** The referents linked to the client now, for the picker's labels. */
  referents: RelationFieldRef[]
}

interface ClientGroupProps {
  icon: LucideIcon
  title: string
  children: ReactNode
  /** When true the title becomes a toggle folding the group's fields away (default: false). */
  collapsible?: boolean
  /** Uncontrolled initial open state, only read when `collapsible` (default: true). */
  defaultOpen?: boolean
}

const GROUP_TITLE_CLASS =
  'flex items-center gap-1.5 text-xs font-medium tracking-wide text-muted-foreground uppercase'

/** `cursor-pointer` is explicit: Tailwind 4's reset leaves a `<button>` on the default arrow. */
const GROUP_TRIGGER_CLASS =
  'group flex w-full cursor-pointer items-center gap-1.5 rounded-sm text-left outline-none transition-colors hover:text-foreground focus-visible:ring-[2px] focus-visible:ring-ring/50'

/**
 * One labelled group inside the anagraphic card. Compact by design: the card
 * header already carries the section identity, these only say which part of it
 * the fields below belong to. Exported: the create form (spec 0057) reuses it
 * verbatim for its own anagrafica section (`request-create-client-section.tsx`).
 *
 * Optionally `collapsible` (user directive 2026-09-10, for the address group):
 * the micro-title becomes the toggle, with the same rotating chevron and the
 * same height animation `FormSection` uses one level up — a group folds like a
 * section, it does not invent a second interaction.
 */
export function ClientGroup({
  icon: Icon,
  title,
  children,
  collapsible = false,
  defaultOpen = true,
}: ClientGroupProps) {
  const heading = (
    <>
      <Icon className="size-3.5 shrink-0" aria-hidden="true" />
      {title}
    </>
  )

  if (!collapsible) {
    return (
      <div className="flex flex-col gap-2.5">
        <h4 className={GROUP_TITLE_CLASS}>{heading}</h4>
        {children}
      </div>
    )
  }

  return (
    <Collapsible defaultOpen={defaultOpen} className="flex flex-col gap-2.5">
      <h4 className={GROUP_TITLE_CLASS}>
        {/* Explicit `type`: this group can sit inside a `<form>`, where an
            untyped button submits. */}
        <CollapsibleTrigger type="button" className={GROUP_TRIGGER_CLASS}>
          {heading}
          <ChevronDown
            className="ml-auto size-3.5 shrink-0 transition-transform motion-safe:duration-200 group-data-[state=open]:rotate-180"
            aria-hidden="true"
          />
        </CollapsibleTrigger>
      </h4>
      <CollapsibleContent className="form-section-collapsible-content">{children}</CollapsibleContent>
    </Collapsible>
  )
}

/**
 * The "anagrafica" section of the work panel: the client's identity, contacts
 * and address in a SINGLE card, split into labelled groups, all as
 * ALWAYS-ACTIVE inline inputs (the quick-create surface, not the
 * read-then-open-a-dialog one) so the operator types straight into them.
 *
 * The identity group reuses `PersonalDataCardForm` verbatim — the same
 * individual/company toggle and fiscal fields (tax code, VAT number, SDI,
 * birth date, gender) the Registries and Users forms render — so this panel
 * captures the client's data through the exact same surface, never a
 * look-alike. It is rendered only when the client HAS a card: without one
 * there is no write target (`client_identity` is then null on the wire).
 *
 * All three fields are buffered inside the panel's RHF form and travel with its
 * single submit — no per-field persistence — which is why `ContactsManager`
 * gets no `persistence` prop here: `createMode` (the four inline quick fields)
 * and immediate persistence do not compose, the quick fields write to the
 * buffer only. Extra channels beyond email/phone/pec/fax stay available
 * through the manager's own dialog and are saved by the same submit.
 *
 * The select on top moves the request onto another client (decisione utente
 * 2026-11-09). While a different client is picked the groups are hidden:
 * they hold the data of the client being left, so editing them would write on
 * the wrong card. The new client's data appears once the change is saved.
 */
export function RequestClientSection({ control, registry, registryLockReason, referents }: RequestClientSectionProps) {
  const { t } = useTranslation()
  const registryId = useWatch({ control, name: 'registry_id' })
  const registryChanged = registryId !== (registry?.id ?? null)

  return (
    <FormSection
      icon={IdCard}
      title={t('requestManagement.workPanel.client.title', { defaultValue: 'Client details' })}
      description={t('requestManagement.workPanel.client.description', {
        defaultValue: 'Contacts and address of the client.',
      })}
    >
      <RelationSelectField
        control={control}
        name="registry_id"
        metaKey="registry_id"
        label={t('requestManagement.workPanel.client.registryLabel')}
        resource={REGISTRIES_FOR_SELECT_RESOURCE}
        searchPlaceholder={t('requestManagement.form.create.client.registrySearch')}
        selected={registry}
        forceDisabled={registryLockReason !== null}
        required
        placeholder={t('requestManagement.form.create.client.registryPlaceholder')}
        emptyLabel={t('requestManagement.form.create.client.registryEmpty')}
        errorLabel={t('requestManagement.form.create.client.registryError')}
        clearLabel={t('common.clear')}
        retryLabel={t('common.retry')}
      />

      {/* A paragraph, not the field's tooltip hint: the reason a control is
          disabled has to be readable without hovering it. */}
      <p className="text-xs text-muted-foreground">
        {registryLockReason
          ? t(`requestManagement.workPanel.client.registryLocked.${registryLockReason}`)
          : t('requestManagement.workPanel.client.registryHint')}
      </p>

      {registryChanged ? (
        <p className="text-xs text-muted-foreground">{t('requestManagement.workPanel.client.registryChanged')}</p>
      ) : (
        <RequestClientGroups control={control} referents={referents} />
      )}
    </FormSection>
  )
}

/**
 * The groups of the client's own data, in a component of their own so they
 * are mounted only while they describe the client the select shows.
 */
function RequestClientGroups({ control, referents }: Pick<RequestClientSectionProps, 'control' | 'referents'>) {
  const { t } = useTranslation()
  const identity = useController({ control, name: 'client_identity' })
  const contacts = useController({ control, name: 'client_contacts' })
  const address = useController({ control, name: 'client_address' })
  const identityDraft = identity.field.value

  return (
    <>
      <div className="border-t" />

      {identityDraft && (
        <>
          <ClientGroup
            icon={UserRound}
            title={t('requestManagement.workPanel.client.identityGroup', { defaultValue: 'Identity' })}
          >
            <PersonalDataCardForm value={identityDraft} onChange={identity.field.onChange} />
          </ClientGroup>

          <div className="border-t" />
        </>
      )}

      <ClientGroup
        icon={Phone}
        title={t('requestManagement.workPanel.client.contactsGroup', { defaultValue: 'Contacts' })}
      >
        <ContactsManager
          value={contacts.field.value}
          onChange={contacts.field.onChange}
          showHeader={false}
          createMode
        />
      </ClientGroup>

      <div className="border-t" />

      {/* The client's referents (user request 2026-11-30): the same links the
          Registries form edits. A linked referent's phone is free for the
          client's own contacts, so the two are saved together. */}
      <ClientGroup
        icon={UsersRound}
        title={t('requestManagement.workPanel.client.referentsGroup')}
      >
        <RelationMultiSelectField
          control={control}
          name="client_referent_ids"
          metaKey="client_referent_ids"
          label={t('requestManagement.workPanel.client.referentsLabel')}
          description={t('requestManagement.workPanel.client.referentsHint')}
          resource={REFERENTS_FOR_SELECT_RESOURCE}
          searchPlaceholder={t('registries.form.referentsSearch')}
          selected={referents}
          placeholder={t('registries.form.referentsPlaceholder')}
          emptyLabel={t('registries.form.referentsEmpty')}
          errorLabel={t('registries.form.referentsError')}
          removeLabel={t('registries.form.referentsRemove')}
          retryLabel={t('common.retry')}
        />
      </ClientGroup>

      <div className="border-t" />

      {/* Collapsible, closed on arrival (user directive 2026-09-10, extended to
          this panel): the address block is the longest of the groups and
          the only optional one. */}
      <ClientGroup
        icon={MapPin}
        title={t('requestManagement.workPanel.client.addressGroup', { defaultValue: 'Address' })}
        collapsible
        defaultOpen={false}
      >
        <AddressCreateField
          value={address.field.value}
          onChange={address.field.onChange}
          cityRequired={false}
        />
      </ClientGroup>
    </>
  )
}
