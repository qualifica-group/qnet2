import { useTranslation } from 'react-i18next'
import { PageHeader } from '@/components/page-header'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { RoleRestrictionsTab } from '@/features/ai-assistant-restrictions/role-restrictions-tab'
import { UserRestrictionsTab } from '@/features/ai-assistant-restrictions/user-restrictions-tab'
import { UnsavedChangesGuard } from '@/features/ai-assistant-restrictions/unsaved-changes-guard'
import { useRoleRestrictionsEditor } from '@/features/ai-assistant-restrictions/use-role-restrictions-editor'
import { useUserRestrictionsEditor } from '@/features/ai-assistant-restrictions/use-user-restrictions-editor'

/**
 * "AI permissions" page (spec 0457, super-admin only: the route sits behind the role guard and the backend
 * enforces the same rule). Each tab keeps its own unsaved edits (also while the other one is open) and has its own Save; leaving with edits asks first.
 */
export default function AiAssistantRestrictionsPage() {
  const { t } = useTranslation('aiAssistantRestrictions')
  const roles = useRoleRestrictionsEditor()
  const users = useUserRestrictionsEditor()

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader />
      {roles.isDirty || users.isDirty ? <UnsavedChangesGuard namespace="aiAssistantRestrictions" /> : null}
      <Tabs defaultValue="roles">
        <TabsList>
          <TabsTrigger value="roles">{t('tabs.roles')}</TabsTrigger>
          <TabsTrigger value="users">{t('tabs.users')}</TabsTrigger>
        </TabsList>
        <TabsContent value="roles">
          <RoleRestrictionsTab editor={roles} />
        </TabsContent>
        <TabsContent value="users">
          <UserRestrictionsTab editor={users} />
        </TabsContent>
      </Tabs>
    </div>
  )
}
