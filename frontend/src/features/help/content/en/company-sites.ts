import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'company-sites',
  title: 'Company Sites',
  summary: 'Company Sites are the sites of each company, with tax data, contacts and banks.',
  sections: [
    {
      id: 'overview',
      title: 'What company sites are',
      blocks: [
        {
          type: 'paragraph',
          text: 'A company site is a site of a company: it holds the tax data, contacts and banks used for invoicing.',
        },
      ],
    },
    {
      id: 'creating-a-site',
      title: 'Creating a site',
      blocks: [
        {
          type: 'paragraph',
          text: 'Press New site: the form looks like the record, with its rows closed. Click a row (or its pencil) to open it, then **Done** to keep the value or **Revert** to put it back as it was; **Save** checks everything and creates the site (leaving without saving asks for confirmation). The sections are:',
        },
        {
          type: 'table',
          headers: ['Section', 'What to enter'],
          rows: [
            ['General', 'Name (required), Notes and Logo.'],
            ['Company details', 'Company name, VAT number, tax code and SDI recipient code.'],
            ['Contacts', 'Phone, email, PEC and other contact channels.'],
            ['Address', "The site's address. Only one address is allowed."],
            ['Company', 'The company this site belongs to.'],
            ['Banks', 'Press Add bank and enter Name, IBAN and Notes; tick Preferred bank for the main one.'],
          ],
        },
      ],
    },
    {
      id: 'editing',
      title: 'Editing a site',
      blocks: [
        {
          type: 'paragraph',
          text: 'There is no separate edit page: a site is edited **directly from its record**, one row at a time, custom fields included. Press the **pencil** (or click the value), change the value and press **Save**: only that row is saved; **Cancel** or Esc leave it as it was. The **Company details** are edited together (they are always a company) and the **Banks** are saved as a single list. **Contacts**, **Address** and **Logo** are managed right there and saved at once.',
        },
      ],
    },
    {
      id: 'responsibles',
      title: 'Responsibles',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **Responsibles** section names the six reference people of the site, picked from the users: **Accounting manager**, **RDA manager**, **Tickets manager**, **Contract validation manager**, **Contract validation manager 2** and **Proforma issuing manager**. They can be filled in already when creating the site and changed from its record, one row at a time, like the other fields.',
        },
        {
          type: 'note',
          text: 'The **Proforma issuing manager** receives a task (category **Contabile**, accounting) and its notification on every proforma request for a quote of this site; when it is empty the request is still sent, but nobody receives the task. The two **Contract validation managers** are notified (bell and email) when a contract is born from a won quote of this site, to validate it, only if they may open that contract: choose people who see the contracts of the site. Any responsible can also be chosen as a recipient (**Site responsibles**) in the status emails of the quote and in the row events of the tables. The **Accounting manager** receives the **ISO payment check** notification (bell and email, according to their profile: “a check on the customer is needed”) when Alert is switched on in a row of the inspection audits of a work order of this site. **RDA manager** and **Tickets manager** have no automatic effect.',
        },
      ],
    },
    {
      id: 'default-site',
      title: 'Default site',
      blocks: [
        {
          type: 'paragraph',
          text: 'To make a site the main one, open it and press Set as default site in its header. In the table it shows the Default label.',
        },
        {
          type: 'note',
          text: 'There can be only one default site.',
        },
      ],
    },
  ],
}

export default guide
