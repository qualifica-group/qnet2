import { useId, type BaseSyntheticEvent, type ReactNode } from 'react'
import type { FieldValues, UseFormReturn } from 'react-hook-form'
import { useTranslation } from 'react-i18next'
import { Button } from '@/components/ui/button'
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card'
import { Form } from '@/components/ui/form'
import { cn } from '@/lib/utils'

interface SectionFormProps<TValues extends FieldValues> {
  form: UseFormReturn<TValues>
  onSubmit: (event?: BaseSyntheticEvent) => Promise<void>
  isPending: boolean
  title: string
  description?: string
  contentClassName?: string
  /** A section that saves at each change has no Save button. */
  autoSave?: boolean
  children: ReactNode
}

/** One titled card of the settings page: its own form and its own Save button. */
export function SectionForm<TValues extends FieldValues>({
  form,
  onSubmit,
  isPending,
  title,
  description,
  contentClassName,
  autoSave = false,
  children,
}: SectionFormProps<TValues>) {
  const { t } = useTranslation('aiAssistantSettings')
  const titleId = useId()

  return (
    <Form {...form}>
      <Card role="region" aria-labelledby={titleId} className="gap-2 p-3">
        <form onSubmit={onSubmit} className="flex flex-col gap-3" noValidate>
          <CardHeader className="p-0">
            <CardTitle id={titleId} className="text-base">{title}</CardTitle>
            {description ? <CardDescription>{description}</CardDescription> : null}
          </CardHeader>
          <CardContent className="p-0">
            {/* Disabled while saving: the answer refills the form, an edit made meanwhile would be lost */}
            <fieldset disabled={isPending} className={cn('m-0 min-w-0 border-0 p-0', contentClassName)}>
              {children}
            </fieldset>
          </CardContent>
          {autoSave ? null : (
            <div className="flex justify-end">
              <Button type="submit" disabled={isPending}>
                {t(isPending ? 'actions.saving' : 'actions.save')}
              </Button>
            </div>
          )}
        </form>
      </Card>
    </Form>
  )
}
