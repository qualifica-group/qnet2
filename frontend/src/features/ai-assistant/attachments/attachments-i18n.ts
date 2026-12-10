/**
 * Testi degli allegati della chat (ticket 20), namespace `aiAssistantAttachments`, IT ed EN.
 * Registrazione in `i18n/index.ts`: fase B.
 */
export const aiAssistantAttachments = {
  it: {
    sheetNotice: "Di un foglio di calcolo l'assistente legge solo le prime righe: se è più lungo, il resto viene tralasciato.",
    sheetNoticeRows: "Di un foglio di calcolo l'assistente legge solo le prime {{max}} righe: se è più lungo, il resto viene tralasciato.",
    truncated: 'Il foglio «{{sheet}}» è troppo lungo: l\'assistente ne ha letto solo le prime {{shown}} righe.',
  },
  en: {
    sheetNotice: 'The assistant reads only the first rows of a spreadsheet: if it is longer, the rest is left out.',
    sheetNoticeRows: 'The assistant reads only the first {{max}} rows of a spreadsheet: if it is longer, the rest is left out.',
    truncated: 'The sheet "{{sheet}}" is too long: the assistant read only its first {{shown}} rows.',
  },
} as const
