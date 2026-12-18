/**
 * The context card above another person's segnatempo (user requests
 * 2026-12-15/16): the avatar in the view switch alone did not make it clear
 * that the entries, the totals and any new voce belong to someone else. It is
 * a raised card (never the page surface) with an accent edge, the person's
 * identity, their job roles / functions / site as chips and the ways back:
 * to the team view the person was opened from (Il mio team or Struttura
 * completa) and to the actor's own segnatempo. Shown for a drilled-into team
 * member and for the Utente filter alike; the latter has no team to go back to.
 */

import { useMemo } from 'react'
import { useTranslation } from 'react-i18next'
import { ArrowLeft, Eye, Info, Undo2 } from 'lucide-react'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import { Card } from '@/components/ui/card'
import { UserAvatar } from '@/components/user-avatar'
import { useForSelectLabels } from '@/features/for-select/use-for-select'

/** Shown while the Utente filter's label is still loading. */
const PENDING_NAME = '…'
const NO_DETAILS: string[] = []

interface TimeEntriesViewedUserBannerProps {
  userId: number
  /** Known when the person was picked in the team tree; the Utente filter only carries the id. */
  name?: string
  avatarUrl?: string | null
  /** Job roles, business functions and site, shown as chips. */
  details?: string[]
  /** Set when the person was opened from the team view: shows the way back to it. */
  onBackToTeam?: () => void
  /** Names the team view "Struttura completa" instead of "Il mio team". */
  isFullList?: boolean
  onBackToOwn: () => void
}

export function TimeEntriesViewedUserBanner({
  userId,
  name,
  avatarUrl,
  details = NO_DETAILS,
  onBackToTeam,
  isFullList = false,
  onBackToOwn,
}: TimeEntriesViewedUserBannerProps) {
  const { t } = useTranslation()
  const ids = useMemo(() => [userId], [userId])
  const labels = useForSelectLabels({ resource: 'users', ids, enabled: name === undefined })
  const displayName = name ?? labels.get(userId)?.label ?? PENDING_NAME

  return (
    <Card role="status" className="relative gap-0 overflow-hidden py-0">
      <span aria-hidden="true" className="absolute inset-y-0 left-0 w-1 bg-primary" />
      <div className="flex flex-wrap items-center gap-x-3 gap-y-2 py-2.5 pr-3 pl-4">
        <UserAvatar name={displayName} src={avatarUrl} size="lg" />
        <div className="min-w-0 flex-1">
          <p className="flex items-center gap-1.5 text-xs text-muted-foreground">
            <Eye aria-hidden="true" className="size-3.5 shrink-0 text-primary" />
            <span className="truncate">{t('timeEntries.view.viewingOther')}</span>
          </p>
          <div className="flex min-w-0 flex-wrap items-center gap-x-2 gap-y-1">
            <p className="truncate text-base font-semibold text-foreground">{displayName}</p>
            {details.map((detail) => (
              <Badge key={detail} variant="outline" className="font-normal text-muted-foreground">
                {detail}
              </Badge>
            ))}
          </div>
        </div>
        <div className="flex w-full flex-wrap gap-1.5 sm:w-auto">
          {onBackToTeam ? (
            <Button type="button" variant="outline" size="sm" onClick={onBackToTeam}>
              <ArrowLeft aria-hidden="true" />
              {t(isFullList ? 'timeEntries.view.backToFullStructure' : 'timeEntries.view.backToTeam')}
            </Button>
          ) : null}
          <Button type="button" variant="outline" size="sm" onClick={onBackToOwn}>
            <Undo2 aria-hidden="true" />
            {t('timeEntries.view.backToOwn')}
          </Button>
        </div>
      </div>
      <p className="flex items-center gap-1.5 border-t bg-muted/20 py-1.5 pr-3 pl-4 text-xs text-muted-foreground">
        <Info aria-hidden="true" className="size-3.5 shrink-0" />
        <span className="min-w-0">{t('timeEntries.view.viewingOtherHint')}</span>
      </p>
    </Card>
  )
}
