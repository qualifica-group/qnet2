import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'exports',
  title: 'My exports',
  summary:
    'The list of the exports you started: status, file download, deletion and expiry. Large files are prepared in the background and you are notified when done.',
  sections: [
    {
      id: 'overview',
      title: 'What the page shows',
      blocks: [
        {
          type: 'paragraph',
          text: 'The page lists only YOUR exports, newest first: name, status, format, number of rows, start date, first download date and expiry date. It opens from the **My exports** link at the bottom of the side menu, next to **Notifications**.',
        },
        {
          type: 'note',
          text: 'Next to the link in the menu you see the number of ready exports you have not downloaded yet.',
        },
      ],
    },
    {
      id: 'sync-and-background',
      title: 'Immediate and background exports',
      blocks: [
        {
          type: 'paragraph',
          text: 'Every export opens the **Export data** sheet with **Preparing the file…**: the download starts as soon as the file is ready. If the file is large, a line below says it will take a while and that you can close the sheet. If you stay, the download still starts when the file is ready; if you close it, the export goes on in the background and when it is done you get a notification in the bell (and an email, if you turned emails on in **Settings**) linking to this page.',
        },
        {
          type: 'note',
          text: 'Exports downloaded at once also appear in the list, but they send no notification.',
        },
      ],
    },
    {
      id: 'new-badge',
      title: 'The "New" badge',
      blocks: [
        {
          type: 'paragraph',
          text: 'The **New** badge next to the name marks a completed export you have not downloaded yet. It goes away on the first download, when the **Downloaded on** column is filled in.',
        },
      ],
    },
    {
      id: 'download',
      title: 'Downloading an export',
      blocks: [
        {
          type: 'steps',
          items: [
            'Find the row of the completed export.',
            'Press the **Download** icon (the down arrow) in the actions column.',
          ],
        },
        {
          type: 'note',
          text: 'While an export is running (status **In progress**) there is nothing to download yet: the page refreshes by itself every few seconds as long as an export is being prepared.',
        },
      ],
    },
    {
      id: 'delete',
      title: 'Deleting exports',
      blocks: [
        {
          type: 'list',
          items: [
            'The **Delete** icon (the bin) on a row removes that export and its file, after confirmation. It is not available while the export is running.',
            'As in the other tables, you can tick several rows and choose **Delete selected** from the selection actions: exports still running are skipped.',
            '**Delete already downloaded**, top right, removes all your already downloaded exports in one go, after confirmation; a message tells how many were deleted.',
          ],
        },
      ],
    },
    {
      id: 'expiry',
      title: 'File expiry',
      blocks: [
        {
          type: 'paragraph',
          text: 'Files stay available for **7 days** after completion (**Expires on** column). After that the file is deleted and the row stays in the list with status **Expired**: to get it again, run the export again from the page it came from.',
        },
      ],
    },
    {
      id: 'failed',
      title: 'Failed exports',
      blocks: [
        {
          type: 'paragraph',
          text: 'When an export fails, the row has status **Failed** and shows the reason next to the name; you also get an "Export failed" notification. There is no "retry": run the export again from the page it came from. Failed rows older than 7 days are removed automatically.',
        },
      ],
    },
  ],
}

export default guide
