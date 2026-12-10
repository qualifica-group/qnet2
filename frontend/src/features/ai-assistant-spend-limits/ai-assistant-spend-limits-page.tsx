import { useTranslation } from 'react-i18next'
import { PageHeader } from '@/components/page-header'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { CompanyTab } from '@/features/ai-assistant-spend-limits/company-tab'
import { FunctionsTab } from '@/features/ai-assistant-spend-limits/functions-tab'
import { UnsavedChangesGuard } from '@/features/ai-assistant-restrictions/unsaved-changes-guard'
import { useFunctionLimitsEditor } from '@/features/ai-assistant-spend-limits/use-function-limits-editor'
import { useUserLimitsEditor } from '@/features/ai-assistant-spend-limits/use-user-limits-editor'
import { UsersTab } from '@/features/ai-assistant-spend-limits/users-tab'
import { useCompanyLimitEditor } from '@/features/ai-assistant-spend-limits/use-company-limit-editor'

/**
 * "AI spend limits" page (spec 0458, super-admin only: the route sits behind the role guard and the backend enforces the same rule).
 * Each tab keeps its own unsaved edits (also while the others are open) and has its own Save; leaving with edits asks first.
 */
export default function AiAssistantSpendLimitsPage() {
  const { t } = useTranslation('aiAssistantSpendLimits')
  const company = useCompanyLimitEditor()
  const functions = useFunctionLimitsEditor()
  const users = useUserLimitsEditor()

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader />
      {company.isDirty || functions.isDirty || users.isDirty ? <UnsavedChangesGuard namespace="aiAssistantSpendLimits" /> : null}
      <Tabs defaultValue="company">
        <TabsList>
          <TabsTrigger value="company">{t('tabs.company')}</TabsTrigger>
          <TabsTrigger value="functions">{t('tabs.functions')}</TabsTrigger>
          <TabsTrigger value="users">{t('tabs.users')}</TabsTrigger>
        </TabsList>
        <TabsContent value="company">
          <CompanyTab editor={company} />
        </TabsContent>
        <TabsContent value="functions">
          <FunctionsTab editor={functions} />
        </TabsContent>
        <TabsContent value="users">
          <UsersTab editor={users} />
        </TabsContent>
      </Tabs>
    </div>
  )
}
