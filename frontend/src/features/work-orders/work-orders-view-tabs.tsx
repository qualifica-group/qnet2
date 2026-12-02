import { useTranslation } from 'react-i18next'
import { List, Network } from 'lucide-react'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import type { WorkOrdersView } from '@/features/work-orders/use-work-orders-view'

interface WorkOrdersViewTabsProps {
  view: WorkOrdersView
  onViewChange: (view: WorkOrdersView) => void
}

/** "Lista" / "Albero" right after the Commesse breadcrumb (spec 0445), with icons like the tasks view selector. */
export function WorkOrdersViewTabs({ view, onViewChange }: WorkOrdersViewTabsProps) {
  const { t } = useTranslation()

  return (
    <Tabs value={view} onValueChange={(value) => onViewChange(value as WorkOrdersView)}>
      <TabsList aria-label={t('workOrders.tree.views.label')}>
        <TabsTrigger value="list">
          <List aria-hidden="true" className="size-3.5" />
          {t('workOrders.tree.views.list')}
        </TabsTrigger>
        <TabsTrigger value="tree">
          <Network aria-hidden="true" className="size-3.5" />
          {t('workOrders.tree.views.tree')}
        </TabsTrigger>
      </TabsList>
    </Tabs>
  )
}
