/**
 * Testi degli allegati della chat (ticket 20), namespace `aiAssistantAttachments`, IT ed EN.
 */
export const aiAssistantAttachments = {
  it: {
    sheetNoticeRows: "Di un foglio di calcolo l'assistente legge solo le prime {{max}} righe: se è più lungo, il resto viene tralasciato.",
    truncated: 'Il foglio «{{sheet}}» è troppo lungo: l\'assistente ne ha letto solo le prime {{shown}} righe.',
    otherSheets: 'Il file ha altri fogli: l\'assistente ha letto solo il primo, «{{sheet}}».',
  },
  en: {
    sheetNoticeRows: 'The assistant reads only the first {{max}} rows of a spreadsheet: if it is longer, the rest is left out.',
    truncated: 'The sheet "{{sheet}}" is too long: the assistant read only its first {{shown}} rows.',
    otherSheets: 'The file has more sheets: the assistant read only the first one, "{{sheet}}".',
  },
} as const
