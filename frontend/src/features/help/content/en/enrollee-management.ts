import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'enrollee-management',
  title: 'Enrollee Management',
  summary:
    'Enrollee Management works like Request Management, with the same columns, filters and actions: it shows only the requests that reached a Validated or Closed (positive outcome) status.',
  sections: [
    {
      id: 'overview',
      title: 'What is different from Request Management',
      blocks: [
        {
          type: 'paragraph',
          text: 'It lives in **Sales › Enrollee Management**. It is the same work bench as **Request Management**: same columns, filters, search (from the third character, by words that begin with what you type), row actions.',
        },
        {
          type: 'table',
          headers: ['Difference', 'Detail'],
          rows: [
            [
              'What it shows',
              'Only the requests with a working status from the **Validated** or **Closed (positive outcome)** group.',
            ],
            [
              'Creation',
              'It has no creation button: a request enters the enrollees only by changing status.',
            ],
            ['Permissions', 'It has its own permissions, separate from Request Management (including **Transfer contact** and **Transfer to another registry**).'],
            ['Categories', 'As in Request Management: categories whose **Used in** is **Opportunities / Quotes** have no tab and cannot be picked, and enrollees with only such categories are not listed. Every tab remembers its own columns, sort and filters.'],
            [
              'Documents and notes',
              'An enrollee is the same request: the documents and notes written in Request Management stay the same, with no copies. The **Documents** tab shows with the Enrollee Management **View documents** permission, which sales operators, the training office and the training supervisor also have.',
            ],
            [
              'Who sees what',
              'With no other permission you only see the requests whose **Team** you belong to: as operator, Supervisor or Account Manager. **View physical site** adds those of your physical site (not your remote sites); **View by site** those of all your sites; **View by competence** those with a product in a category of your assignment scope, in any site (with **Scope on all categories**, every one); **View team** those whose Team includes one of your reports in the org chart (indirect or deactivated too); **View all** every one. The module\'s status filter still applies.',
            ],
            [
              'Transfer notifications',
              'Same rules as Request Management; the summary of every transfer goes to the holders of the **notifiche-trasferimenti-contatti** role.',
            ],
          ],
        },
        {
          type: 'note',
          text: 'To create, work or assign requests, see the **Request Management** guide: the same actions apply here.',
        },
      ],
    },
    {
      id: 'offer-rows-editor',
      title: 'Offer rows',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Product lines** cell and the request card use the same editor as Request Management: the **Product catalogue** on the left (search by name or description, chips for the chosen categories; each product shows code, typology, price per unit, category and description), the **Offer rows** on the right with their amounts and the **Offer total**.',
        },
        {
          type: 'list',
          items: [
            'Tick one or more products and press **Add N selected**: each product becomes a row with quantity 1 and the product price and VAT.',
            "If the product has suppliers, the row shows **Supplier** with the product suppliers: the default is already chosen and the field is required. The row price is the chosen supplier's price and changes if you change supplier. If the supplier has a Supplier commission on that product, a notice appears next to the supplier (for example '10% commission paid'). Products proposed automatically arrive with the default supplier.",
            'A product already on the rows is marked **Already added** and cannot be selected: change its quantity on the row.',
            'On a single-row category a click on a product replaces the row product; on a simplified category the row shows the amounts only.',
          ],
        },
      ],
    },
    {
      id: 'quote-under-contract',
      title: 'Offer under contract',
      blocks: [
        {
          type: 'paragraph',
          text: "If the offer has a contract it is **frozen**: the **Work** panel shows the **Offer under contract** notice and, without the **Edit quotes under contract** permission, the fields are read-only (list cells too). With the permission, saving first asks for confirmation in a popup.",
        },
        {
          type: 'note',
          text: "The operational fields stay always editable: **Account managers** (team), **Next callback date**, **Operational site** and **General notes**.",
        },
      ],
    },
    {
      id: 'statistics-differences',
      title: "Statistics are gone",
      blocks: [
        {
          type: 'paragraph',
          text: "Statistics are no longer available in Enrollee Management: the table has no panel or statistics button. Statistics on requests have their own page, **Request Management Statistics** (see its guide).",
        },
      ],
    },
  ],
}

export default guide
