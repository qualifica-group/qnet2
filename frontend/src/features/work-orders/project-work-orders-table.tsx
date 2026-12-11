import { useTranslation } from 'react-i18next'
import { Link } from 'react-router-dom'
import { Plus } from 'lucide-react'
import { Can } from '@/features/auth/can'
import { Button } from '@/components/ui/button'
import {
  moduleDefinition,
  PROJECT_WORK_ORDER_CREATE_PERMISSION,
  PROJECT_WORK_ORDERS_DOMAIN,
} from '@/features/work-orders/project-work-order-module'
import { PROJECT_WORK_ORDER_TREE_MODULE } from '@/features/work-orders/work-order-tree-config'
import { WorkOrdersPage } from '@/features/work-orders/work-orders-table'

/**
 * "Commesse di Progetto" adapter: the "Commesse" page (columns, filters, actions, working-phase
 * tabs, parent category pages, "Albero": user request 2026-12-09) on the `project-work-orders`
 * domain, which reuses the `work-orders` definition (spec 0359) plus the unread chat column, behind
 * its own `project-work-orders.viewAny` (2026-11-25). Spec 0431: it also creates a project work
 * order born without an offer.
 */
export function ProjectWorkOrdersTable() {
  const { t } = useTranslation()

  return (
    <WorkOrdersPage
      listRoute={moduleDefinition.basePath}
      labelKey={moduleDefinition.labelKey}
      domain={PROJECT_WORK_ORDERS_DOMAIN}
      treeModule={PROJECT_WORK_ORDER_TREE_MODULE}
      createAction={
        <Can permission={PROJECT_WORK_ORDER_CREATE_PERMISSION}>
          <Button asChild>
            <Link to={`${moduleDefinition.basePath}/new`}>
              <Plus aria-hidden="true" />
              {t('workOrders.form.newStandalone')}
            </Link>
          </Button>
        </Can>
      }
    />
  )
}
