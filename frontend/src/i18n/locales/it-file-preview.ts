/**
 * Localized strings of the file preview dialog shared by attachments and document requests (spec 0437).
 * Mirrors `en-file-preview.ts` 1:1.
 */
export const filePreview = {
  button: 'Anteprima',
  label: 'Anteprima di {{name}}',
  frameTitle: 'Anteprima di {{name}}',
  loading: 'Caricamento del file…',
  error: "Impossibile caricare l'anteprima del file.",
  pdfError: 'Impossibile mostrare il PDF: scaricalo per aprirlo.',
  pages_one: '{{count}} pagina',
  pages_other: '{{count}} pagine',
  zoomIn: 'Ingrandisci',
  zoomOut: 'Riduci',
  previous: 'File precedente',
  next: 'File successivo',
  position: '{{current}} di {{total}}',
  textOnly: 'Solo il testo del documento: impaginazione e immagini si vedono scaricando il file.',
  textTruncated: "Solo l'inizio del testo del documento: per leggerlo tutto scarica il file.",
  sheetTruncated: 'Sono mostrate solo le prime righe e colonne del foglio: per vederlo tutto scarica il file.',
  sheetsTruncated: 'Sono mostrati solo i primi fogli: per vederli tutti scarica il file.',
  emptySheet: 'Il foglio è vuoto.',
  unavailable: {
    unsupported: "L'anteprima di questo formato non è disponibile: scarica il file per aprirlo.",
    unreadable: "Il file non si riesce a leggere per l'anteprima: scaricalo per aprirlo.",
    too_large: "Il file è troppo grande per l'anteprima: scaricalo per aprirlo.",
  },
}
