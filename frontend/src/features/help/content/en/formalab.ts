import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'formalab',
  title: 'Formalab',
  summary:
    'Formalab connects QNet to the course management system: the class catalogue is synced automatically and the work orders of categories linked to Formalab receive the edition data in the fields chosen in the category map.',
  sections: [
    {
      id: 'overview',
      title: 'What it is and who sees it',
      blocks: [
        {
          type: 'paragraph',
          text: 'The pages are in the **External integrations › Formalab** menu (**Status and settings** and **Classes**) and are reserved to the **super-admin** role. The menu items, the pages, the category section and the work order tab appear **only if the integration is active** on your installation.',
        },
      ],
    },
    {
      id: 'status-card',
      title: 'The status cards',
      blocks: [
        {
          type: 'list',
          items: [
            '**Configuration**: service address, whether credentials and inbound notifications are configured, how often the automatic sync runs (on in production only: in the test environments it shows **Off** and the catalogue is updated only with **Sync now**), classes in the catalogue and linked work orders.',
            '**Last sync**: outcome (running, succeeded, failed), trigger, start and end times, classes and work orders updated and any error message.',
            '**Calls in the last 24 hours**: total, failed, inbound and outbound.',
            '**Unlinked work orders**: the work orders of the linked categories the sync could not link, by reason: chosen class not in the catalogue (the chosen edition has not been read from Formalab yet), no Formalab class chosen. **Linked at the next run** counts those whose chosen class is in the catalogue and the next sync will link. To link one, choose the class in the work order\'s **Course / edition name** field and save: the link is immediate.',
            '**Mapped fields not found**: appears only when a work order field used in a category map no longer exists among the attributes, because its code was renamed or deleted in Configuration › Attributes. It lists the missing codes: those fields are not updated until the code is restored or the map fixed.',
          ],
        },
        {
          type: 'note',
          text: 'Credentials are never shown: you only see whether they are configured (Yes/No).',
        },
      ],
    },
    {
      id: 'actions',
      title: 'The actions',
      blocks: [
        {
          type: 'table',
          headers: ['Button', 'What it does'],
          rows: [
            ['**Sync now**', 'Starts the sync right away: it rereads the class catalogue, aligns the work orders to the edition chosen in their select (matched by edition ID only) and updates the fields of the linked work orders. **One sync runs at a time**: until the running one (the automatic one included) has finished, the button stays disabled and shows **Sync running**, and the page refreshes on its own when it ends.'],
            ['**Test connection**', 'Tries to reach the service and shows the response time or the reason for the error.'],
          ],
        },
      ],
    },
    {
      id: 'call-log',
      title: 'Call log',
      blocks: [
        {
          type: 'paragraph',
          text: 'Under the cards is the table of **every call** to and from Formalab: date, direction, method, address, response code, outcome, duration, trigger and any error. You can filter by direction, outcome and date. Data older than 90 days is removed automatically.',
        },
      ],
    },
    {
      id: 'classes-page',
      title: 'The Classes page',
      blocks: [
        {
          type: 'paragraph',
          text: 'Under **External integrations › Formalab › Classes** you find the **class catalogue** read from Formalab, read-only: edition ID, code, title, class and course status, dates, hours, site, learners and last read. It is the same list the work order picks its class from. **Sync now** starts reading the catalogue right away (the sync is queued and takes a few minutes: while it runs the button is disabled; reload the table once it has finished).',
        },
      ],
    },
    {
      id: 'category-settings',
      title: 'Linking a category to Formalab',
      blocks: [
        {
          type: 'paragraph',
          text: 'Which work orders connect to Formalab is decided by the **product category**. In the category detail (Configuration › Product categories) the **Formalab** section holds two settings.',
        },
        {
          type: 'list',
          items: [
            '**Linked to Formalab**: decided on the **root category** and valid for all its subcategories, which show it as "Inherited from …" and cannot change it.',
            '**Field map**: for each Formalab field (class, status, dates, hours, decrees, site, learners…) choose the work order field to write it into. The list offers only the category\'s work order fields of a compatible type; fields left "Not linked" are not written.',
            'The **Formalab class (edition)** is required and can only be mapped to a **relation field towards the Formalab classes**: it is the field the work order finds its edition from.',
            'A subcategory uses the map of the category above ("Map inherited from …"); turning on **Own map** lets it define a different one, and turning it off makes it inherit again.',
            'On the work orders of linked categories the mapped fields are **read-only**: only Formalab updates them, and a sync icon appears beside the field name (hover it to read that the value comes from Formalab). The **course / edition name** field is the exception and stays editable, because it is the select you choose the class with.',
          ],
        },
        {
          type: 'steps',
          items: [
            'Open the root category and, in the **Formalab** section, click **Edit**.',
            'Turn on **Linked to Formalab**.',
            'Check the map: if the category has the GOL course fields, they are already proposed (the course / edition name must be a relation field towards the Formalab classes). Choose or fix the field for each data item you want to receive.',
            'Click **Save**.',
          ],
        },
        {
          type: 'note',
          text: 'Editing the section requires the permission to edit the category. If a category is unlinked, its already synced work orders stop updating and their tab shows the reason.',
        },
      ],
    },
    {
      id: 'work-order-tab',
      title: 'The Formalab tab on the work order',
      blocks: [
        {
          type: 'paragraph',
          text: 'On work orders of a category linked to Formalab, or that are already synced, the **Formalab** tab appears. The class is chosen in the work order\'s **course / edition name** field (for GOL work orders the **course name**): a select on the Formalab classes, searchable by code, title or edition ID. Matching is by **edition ID** only. Once the class is chosen, the tab shows the class data: status, dates, hours, site, learners and last update.',
        },
        {
          type: 'steps',
          items: [
            'Choose the class in the work order\'s **course / edition name** field and save: the link is immediate and the mapped fields are filled from the catalogue.',
            'Open the **Formalab** tab to see the class data.',
            'Click **Sync** to re-read the chosen edition from Formalab right away and rewrite the mapped fields. From then on the work order also updates by itself every hour.',
            'If you change the class, save: the link moves to the new edition. If you clear the select, the link is removed.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Work order cannot be linked**: its category is not linked to Formalab, or the map does not name the course / edition field.',
            '**No class chosen**: choose the class in the **course / edition name** field first (clicking **Sync** with an empty select shows "Choose the Formalab class").',
            '**Class not in the catalogue**: the edition is new and the catalogue has not received it yet (it updates every hour, or use **Sync now** on the Classes page).',
          ],
        },
        {
          type: 'note',
          text: 'Syncing requires the permission to edit the work order.',
        },
      ],
    },
    {
      id: 'learner-statement',
      title: 'Learner accounting statement',
      blocks: [
        {
          type: 'paragraph',
          text: 'On the work orders of a category linked to Formalab, with the class chosen, the **Administration** > **Costs** tab shows the **Learner accounting statement** button (it needs the permission to see the work order costs). The statement reads the class learners from Formalab, with their attendance hours and outcome, and matches them with the quote revenue and the work order **actual costs** (**Actual costs** tab). Unlike the previous QNet, which read the quote costs, a correction to the actual costs (for example a teacher name or an amount) shows in the statement right away.',
        },
        {
          type: 'list',
          items: [
            '**Learner cost**: whole attendance hours × 1 €/h; **revenue**: hours rounded down to the quarter × 0.85 €/h. Hours never exceed the course total hours.',
            '**Costs and Revenue Summary**: learner cost, the other actual costs of the work order with their description (partner commissions excluded; supplier orders and payable documents are not included), training revenue, profit, **MOL Qualifica** and **profit per learner** (divided by the learners who passed).',
            '**Scenarios**: with only the advance collected, actual advance, forecast balance and forecast economic total appear; with only the balance, the single payment; with both, the two tranches and the actual financial total. Advance and balance come from the **€ Anticipo Incassato** and **€ Saldo Incassato** fields of the work order.',
            '**Partner commissions**: the learner\'s partner is the **Commercial partner** of the learner\'s offer (with more offers, the most recent one that has it); to change it, edit the offer. Next to the partner the **Reporter** is shown, taken the same way from the Reporter of the learner\'s offer (for information only, also in the Excel export). Each learner with a partner gets a **percentage** (applied to the profit per learner) or a **fixed amount**; changes are saved when leaving the field. The **Economic** scenario uses the forecast profit, the **Financial** one the collected profit and is available only once the balance is recorded.',
            '**Partner supplier**: in the summary by partner you pick the supplier the partner is paid through; it applies to all the partner learners of the class. Next to it, the partner purchase order on the work order, if any.',
            '**Work order progress**: the progress percentages by month, with their share of the learner revenue.',
          ],
        },
        {
          type: 'paragraph',
          text: '**Export Excel** downloads the whole statement; **Export per Partner** one sheet per partner with only its learners, without MOL Qualifica. **Refresh from Formalab** reads the class again right away.',
        },
        {
          type: 'note',
          text: 'Changing percentages, amounts and suppliers requires the permission to manage the work order costs. Under development: learner notes and partner purchase orders generation, learner import, learner notes.',
        },
      ],
    },
    {
      id: 'course-summary',
      title: 'Training courses summary',
      blocks: [
        {
          type: 'paragraph',
          text: 'On the page of a training category of the **Work orders** table (e.g. the **Work orders** > **Formazione** menu entry), the **Export** menu offers, beside the table export, **Training courses summary**: it downloads an Excel file with one row per work order of the table, with the filters, search and sorting you are looking at. It replaces the courses summary of the previous QNet, with up-to-date QNet data. Like every export, with few work orders the file downloads at once; with many QNet prepares it in the background, tells you when it is ready and you find it in **My exports**.',
        },
        {
          type: 'list',
          items: [
            '**Work order number and title**.',
            '**Class code**, **Edition** (the class code up to "_ED n"), **Course name** and **Site**: from the Formalab class linked to the work order; empty when the work order has no class.',
            '**Advance** and **Balance**: the work order fields **€ Anticipo Incassato** and **€ Saldo Incassato**.',
            '**One column per cost item** (e.g. FOR_Docenti, FOR_Discenti, FOR_Piattaforma, FOR_Commissione): the net amount of the work order **actual costs** (Administration > Costs) summed per product. Only the items used by the exported work orders appear, in alphabetical order. Purchase orders and purchase invoices are not included.',
            '**TOTAL COSTS**: the sum of the row cost items.',
          ],
        },
        {
          type: 'note',
          text: 'It needs the permission to export work orders and the one to view costs. The file holds only the work orders you can see. The entry is there only while the Formalab integration is active, and only on the pages of the parent categories linked to Formalab (today **Formazione**): not on **All** nor on the other categories.',
        },
      ],
    },
    {
      id: 'learner-statements-export',
      title: 'Learners\' accounting statement of the selected work orders',
      blocks: [
        {
          type: 'paragraph',
          text: 'In the **Work orders** table tick the work orders in the first column (also from the **Tutte** page): if at least one of the selected ones has the learners\' accounting statement, that is a training work order with the Formalab class chosen, the **Export** menu offers **Learners\' accounting statement**. Like every export, with few work orders the file downloads at once; with many QNet prepares it in the background, tells you when it is ready and you find it in **My exports**. It is an Excel file like the one of the previous QNet:',
        },
        {
          type: 'list',
          items: [
            '**Riepilogo**: one row per selected work order, in code order, with **Commessa**, **Titolo**, **Classe Formalab** (edition ID), **Foglio** and **Esito**.',
            '**One sheet per work order with the statement**, named "work order code + class code": it is the same sheet as the statement\'s **Export Excel**.',
            'The work orders without a statement stay in the Riepilogo, without a sheet, with the reason: "Commessa non di formazione" (not a training work order), "Nessuna classe Formalab collegata" (no class linked), "Classe non disponibile in Formalab" (Formalab did not answer), "Nessun discente in Formalab" (no learners), or "Errore" with the explanation. An error on one work order does not stop the others.',
          ],
        },
        {
          type: 'note',
          text: 'It needs the permission to export work orders and the one to view costs; the file holds only the work orders whose costs you can see. There is no maximum number of work orders: with many selected the file takes longer. The box in the table header selects every work order of the search and the filters, on all pages (at most 5,000). With many work orders selected the entry shows at once, grey with **checking the work orders…**, until QNet has checked which ones have the statement.',
        },
      ],
    },
    {
      id: 'automatic-sync',
      title: 'Automatic sync',
      blocks: [
        {
          type: 'paragraph',
          text: 'Every **hour** QNet rereads the class catalogue and links the work orders of the linked categories whose chosen edition is now in the catalogue (always by edition ID). If a class linked to a work order has changed, the work order\'s mapped fields are updated; if nothing changed, the work order is left alone. When you choose, change or clear a work order\'s class, the link is updated as soon as you save.',
        },
        {
          type: 'paragraph',
          text: 'If a sync is still running at the scheduled time, that turn is skipped: two syncs never start together. A sync interrupted before finishing (for example by a server restart) shows in **Last sync** as **Failed** with the message "Sync interrupted"; the next one starts over.',
        },
        {
          type: 'paragraph',
          text: 'If a class **no longer exists on Formalab** (it is no longer in the catalogue, or Formalab answers that it does not exist when **Sync** or a notification rereads it), QNet removes it from the catalogue, **deletes the link** of its work orders and **clears the chosen class** in their select; the other work order fields keep their last values. The number of removed classes shows in **Last sync**. If Formalab returns an empty or incomplete catalogue nothing is removed.',
        },
      ],
    },
    {
      id: 'errors',
      title: 'What happens on errors',
      blocks: [
        {
          type: 'list',
          items: [
            'If Formalab is unreachable the sync is marked **failed**, the error is in the call log and the catalogue stays as of the last successful sync; it retries on the next run.',
            'If updating a single work order fails, its tab shows a warning with the reason and the other work orders are updated normally.',
            'If you click **Sync** while Formalab is unreachable, the work order fields are **not touched** and you see the error message.',
            'If the code of a field used in a map is renamed or deleted, that field stops updating: the Formalab card of **System health** turns Degraded with the **Mapped fields** check, and the sync history records it.',
            'The integration status also appears on the **System health** page.',
          ],
        },
      ],
    },
  ],
}

export default guide
