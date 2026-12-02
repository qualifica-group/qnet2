import { useTranslation } from 'react-i18next'
import { List, Network } from 'lucide-react'
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs'
import type { ListTreeView } from '@/features/tree/use-list-tree-view'

interface ListTreeTabsProps {
  view: ListTreeView
  onViewChange: (view: ListTreeView) => void
}

/** "Lista" / "Albero" right after the page breadcrumb (specs 0445, 0447), with icons like the tasks view selector. */
export function ListTreeTabs({ view, onViewChange }: ListTreeTabsProps) {
  const { t } = useTranslation()

  return (
    <Tabs value={view} onValueChange={(value) => onViewChange(value as ListTreeView)}>
      <TabsList aria-label={t('tree.views.label')}>
        <TabsTrigger value="list">
          <List aria-hidden="true" className="size-3.5" />
          {t('tree.views.list')}
        </TabsTrigger>
        <TabsTrigger value="tree">
          <Network aria-hidden="true" className="size-3.5" />
          {t('tree.views.tree')}
        </TabsTrigger>
      </TabsList>
    </Tabs>
  )
}
