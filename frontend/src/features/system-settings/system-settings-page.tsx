import { useTranslation } from 'react-i18next'
import { PageHeader } from '@/components/page-header'
import { Card } from '@/components/ui/card'
import { Skeleton } from '@/components/ui/skeleton'
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs'
import { ParentCategoryMenuEditor } from '@/features/system-settings/parent-category-menu-editor'
import { useParentCategoryMenus } from '@/features/system-settings/use-parent-category-menus'

/**
 * "System settings" page (spec 0440, super-admin only: the route is gated by
 * the role guard, the backend enforces the same rule). For now it holds one
 * setting: the parent category entries of the list menus, one tab per menu.
 */
export default function SystemSettingsPage() {
  const { t } = useTranslation()
  const { t: tSettings } = useTranslation('systemSettings')
  const { data: menus, isLoading, isError } = useParentCategoryMenus()

  return (
    <div className="flex flex-1 flex-col gap-4">
      <PageHeader />

      <Card className="gap-3 p-4">
        <div className="flex flex-col gap-1">
          <h2 className="text-base font-semibold">{tSettings('menus.title')}</h2>
          <p className="text-sm text-muted-foreground">{tSettings('menus.description')}</p>
        </div>

        {isLoading ? (
          <div className="flex max-w-xl flex-col gap-1.5" aria-busy="true">
            <Skeleton className="h-8 w-full" />
            <Skeleton className="h-8 w-full" />
            <Skeleton className="h-8 w-full" />
          </div>
        ) : isError || !menus ? (
          <p role="alert" className="text-sm text-destructive">
            {tSettings('menus.loadError')}
          </p>
        ) : (
          <Tabs defaultValue={menus[0]?.module}>
            <TabsList className="w-auto">
              {menus.map((menu) => (
                <TabsTrigger key={menu.module} value={menu.module}>
                  {t(menu.label)}
                </TabsTrigger>
              ))}
            </TabsList>
            {menus.map((menu) => (
              <TabsContent key={menu.module} value={menu.module} className="pt-3">
                <ParentCategoryMenuEditor menu={menu} />
              </TabsContent>
            ))}
          </Tabs>
        )}
      </Card>
    </div>
  )
}
