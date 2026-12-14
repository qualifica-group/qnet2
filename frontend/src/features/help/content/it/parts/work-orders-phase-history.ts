import type { HelpSection } from '../../../types'

/** The phase history of a work order and its date columns (spec 0459). */
export const phaseHistorySections: HelpSection[] = [
  {
    id: 'phase-history',
    title: 'Storico stati',
    blocks: [
      {
        type: 'paragraph',
        text: "Nella scheda **Info** della commessa, a sinistra sotto **Avanzamento commessa**, la sezione **Storico stati** elenca i cambi di **Stato** della commessa (In programmazione, In lavorazione, Chiusa, Annullata, Disdetta), dal più recente. Ogni riga mostra data e ora, lo stato di partenza e quello di arrivo, l'utente che ha fatto il cambio e, quando non è stato registrato da QNet nel momento in cui è avvenuto, la **provenienza**: **Recuperata dallo storico** (ricostruita dallo storico modifiche di QNet), **Storico QNet precedente** (presa dallo storico del vecchio QNet) o **Data QNet precedente** (una data del vecchio QNet, di cui si conosce solo il giorno: senza ora). La prima riga di una commessa, **Creata**, mostra solo lo stato iniziale. Senza cambi la sezione dice **Nessun cambio di stato registrato**.",
      },
      {
        type: 'note',
        text: "Da ora QNet registra ogni cambio di stato: nascita della commessa, primo Responsabile aggiunto, chiusura forzata e riapertura, annullamento, disdetta e riattivazione del contratto. Le date dei cambi già avvenuti prima di questa funzione arrivano dal recupero dallo storico modifiche e dal vecchio QNet: una commessa senza nessuna fonte di data resta senza riga.",
      },
      {
        type: 'paragraph',
        text: "Nell'elenco **Commesse** ci sono tre colonne data, nascoste di default (le attivi dal selettore delle colonne), che si ordinano e si filtrano: **Data pianificazione** (l'ultima volta che la commessa è passata In lavorazione, vuota se ora è ancora In programmazione), **Data chiusura** (l'ultima chiusura o annullamento, solo se la commessa è ora Chiusa o Annullata) e **Data disdetta** (l'ultima disdetta, solo se la commessa è ora Disdetta).",
      },
      {
        type: 'note',
        text: "Lo storico di tutte le commesse si legge anche in blocco dall'API, con l'elenco `work-order-phase-changes` (una riga per cambio: commessa, stato di partenza e di arrivo, data, utente, provenienza), limitato alle commesse che puoi vedere e filtrabile per stato, data e provenienza. Non ha una pagina nel menu.",
      },
    ],
  },
]
