import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'settings',
  title: 'Settings',
  summary:
    'The page of your personal preferences: profile and language, password and system settings (how modules open, interface scale, date format, theme color, email notifications, welcome tour).',
  sections: [
    {
      id: 'overview',
      title: 'What it is and where to find it',
      blocks: [
        {
          type: 'paragraph',
          text: 'Open it from **Settings**, at the bottom of the side menu. Every user sees and changes only their own preferences. On the left you find your name and email and the list of sections: **Profile**, **Password** and **System settings**; on the right, the selected section.',
        },
      ],
    },
    {
      id: 'profile',
      title: 'Profile',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open **Profile**.',
            'For the avatar, upload an image (JPEG, PNG, GIF or WebP, up to 10 MB) or remove the current one.',
            'Update **Name** and choose the **Language** (Italian or English).',
            'Press **Save changes**.',
          ],
        },
        { type: 'note', text: 'The profile email cannot be changed from here.' },
      ],
    },
    {
      id: 'password',
      title: 'Password',
      blocks: [
        {
          type: 'steps',
          items: [
            'Open **Password**.',
            'Fill in **Current password**, **New password** and **Confirm new password**.',
            'Press **Update password**.',
          ],
        },
        { type: 'note', text: 'The new password must be at least 8 characters long and both copies must match.' },
      ],
    },
    {
      id: 'system-settings',
      title: 'System settings',
      blocks: [
        {
          type: 'paragraph',
          text: 'The section is made of cards, also reachable from the list on the left under **System settings**. They apply to you only.',
        },
        {
          type: 'table',
          headers: ['Card', 'What it decides'],
          rows: [
            ['**Module open mode**', 'Whether create, edit and detail screens open in a panel (**Modal only**), on a full page (**Single page only**) or module by module (**Custom**). **Restore defaults** sets every module back to single page.'],
            ['**Interface scale**', 'Enlarges or shrinks text, layout and tables across the whole app; 100% is the normal size.'],
            ['**Date format**', 'How you see dates (Day/Month/Year, Month/Day/Year, Year-Month-Day) and times (24 hours or 12 hours), with a preview.'],
            ['**Theme color**', 'The palette of buttons, highlights and the side menu, among eight combinations; it applies to both the light and the dark theme.'],
            ['**Email notifications**', 'The **Also receive notifications by email** switch: when off, notifications stay in the bell only. It saves immediately. Sign-in emails (welcome and password reset) are always sent.'],
            ['**Welcome tour**', 'The **Start tour** button replays the walkthrough of the side menu and the header icons. It is not available while you impersonate another user.'],
          ],
        },
      ],
    },
  ],
}

export default guide
