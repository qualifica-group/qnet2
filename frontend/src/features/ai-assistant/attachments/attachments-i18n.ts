/**
 * Testi degli allegati della chat (ticket 20), namespace `aiAssistantAttachments`, IT ed EN.
 */
export const aiAssistantAttachments = {
  it: {
    sheetNoticeRows: "Di un file di calcolo l'assistente legge tutti i fogli, per un massimo di {{max}} righe in tutto: oltre, il resto viene tralasciato.",
    truncatedSheets: "Raggiunto il limite di {{max}} righe: del foglio «{{sheets}}» l'assistente ha letto solo le prime righe.",
    unreadSheets: "Raggiunto il limite di {{max}} righe: l'assistente non ha letto i fogli {{sheets}}.",
    truncated: 'Il foglio «{{sheet}}» è troppo lungo: l\'assistente ne ha letto solo le prime {{shown}} righe.',
    otherSheets: 'Il file ha altri fogli: l\'assistente ha letto solo il primo, «{{sheet}}».',
  },
  en: {
    sheetNoticeRows: 'The assistant reads every sheet of a spreadsheet file, up to {{max}} rows in all: beyond that, the rest is left out.',
    truncatedSheets: 'The limit of {{max}} rows was reached: of the sheet "{{sheets}}" the assistant read only the first rows.',
    unreadSheets: 'The limit of {{max}} rows was reached: the assistant did not read the sheets {{sheets}}.',
    truncated: 'The sheet "{{sheet}}" is too long: the assistant read only its first {{shown}} rows.',
    otherSheets: 'The file has more sheets: the assistant read only the first one, "{{sheet}}".',
  },
} as const
