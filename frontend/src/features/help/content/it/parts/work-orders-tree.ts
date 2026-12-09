import type { HelpSection } from '../../../types'

/** The "Albero" tab of the Commesse page (spec 0445), split out to stay under the file-size limit. */
export const treeSections: HelpSection[] = [
  {
    id: 'tree-view',
    title: 'Vista Albero',
    blocks: [
      {
        type: 'paragraph',
        text: "Accanto al percorso di navigazione della pagina **Commesse** (e delle sue pagine per categoria madre) ci sono i tab **Lista** (icona elenco), l'elenco di sempre, e **Albero** (icona gerarchia). L'Albero raggruppa le commesse su livelli scelti da te e per ogni gruppo mostra i totali. Il tab scelto resta nell'indirizzo della pagina: ricaricandola o condividendo il link si riapre la stessa vista. La pagina **Commesse di Progetto** ha lo stesso Albero, sulle sole commesse di progetto.",
      },
      {
        type: 'paragraph',
        text: "Scegli fino a **5 livelli** con i campi **Livello 1** ... **Livello 5**, tra **Funzione aziendale**, **Categoria madre**, **Sottocategoria**, **Società**, **Sede**, **Sede operativa**, **Stato commessa**, **Stato lavorazione**, **Responsabile**, **Commerciale**, **Partner commerciale**, **Segnalatore** e **Anagrafica**. Sede, Sede operativa, Commerciale, Partner commerciale e Segnalatore sono quelli dell'offerta da cui nasce la commessa (Sede e Sede operativa quelli della commessa stessa se è nata senza offerta). Categoria madre e Sottocategoria vengono dai prodotti delle righe di ricavo della commessa: la categoria madre è la radice dell'albero (le categorie vecchie collegate, per esempio [OLD] FORMAZIONE, contano come la loro categoria attuale), la sottocategoria la categoria del prodotto. Un livello si attiva quando è impostato quello prima e propone solo le voci non già usate sopra; **Nessuno** toglie quel livello e quelli dopo. I pulsanti **Preset** impostano con un clic le combinazioni più usate. **Ordina per** ordina i gruppi di ogni livello, dal valore più alto; puoi anche cliccare l'intestazione di una colonna. Ogni livello ha il suo colore (pallino accanto a **Livello N**, nel **Percorso** e barretta all'inizio delle righe), così vedi subito a che livello sta una riga. Le ultime scelte restano salvate nel browser che stai usando.",
      },
      {
        type: 'paragraph',
        text: "Le colonne sono fisse e non dipendono da quelle della Lista: **Commesse** (quante), **Ricavi** (il ricavo effettivo delle righe, come la colonna Totale ricavi), **MOL** (Ricavi meno i costi effettivi della commessa: costi inseriti a mano, impegnato degli ordini e documenti passivi, esclusi i cedolini, come nel pannello Costi), **Margine %** (MOL su Ricavi), **Incassato** (gli incassi delle proforma e fatture della commessa riportati al netto dell'IVA, così si confrontano con i Ricavi), **% Inc.** (Incassato su Ricavi), **Da incassare** (Ricavi meno Incassato), **Clienti** (quante anagrafiche diverse) e **Ticket €** (Ricavi diviso Commesse). Con Ricavi a zero le percentuali restano vuote. Gli importi li vede solo chi vede i dati contrattuali e i costi della commessa; gli altri vedono solo Commesse e Clienti.",
      },
      {
        type: 'paragraph',
        text: "L'Albero mostra **tutte le commesse che puoi vedere** (nella pagina di una categoria madre, solo quelle della categoria): i filtri e i tab delle fasi della Lista non si applicano. Una commessa con più Responsabili o più funzioni aziendali compare sotto ciascuno di essi, ma ogni gruppo e il **Totale** in alto la contano una volta sola, per questo la somma dei gruppi può superare il totale. Le commesse senza un valore per il livello stanno nel gruppo **— N/D**. Gli stati lavorazione con lo stesso nome in workflow diversi formano un solo gruppo.",
      },
      {
        type: 'paragraph',
        text: "Sopra la tabella: il **Percorso** dei livelli scelti, **Cerca nei nodi** (filtra per nome, lasciando visibili i gruppi che contengono la voce trovata), **Espandi tutto** e **Comprimi tutto**, **CSV** (scarica la tabella), **Reimposta** (riporta livelli e ordinamento ai valori iniziali, svuota la ricerca e chiude tutti i gruppi) e **Aggiorna** (ricalcola i totali; accanto c'è l'ora dell'ultimo calcolo). L'icona nell'ultima colonna apre un riquadro con **tutte le commesse del gruppo** (sulla riga **Totale**, tutte quelle dell'Albero): codice, titolo, anagrafica, stato, stato lavorazione e, se li vedi, ricavi, MOL e incassato. L'**occhio** di una riga apre la commessa in una finestra, senza lasciare l'Albero; salvando, i totali si aggiornano.",
      },
    ],
  },
]
