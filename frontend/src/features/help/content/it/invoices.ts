import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'invoices',
  title: 'Fatture Attive',
  summary: 'Proforma e fatture emesse ai clienti, con scadenze, incassi e totali.',
  sections: [
    {
      id: 'overview',
      title: 'Panoramica',
      blocks: [
        { type: 'paragraph', text: 'Il modulo si trova in **Contabilità › Attiva › Fatture Attive**. Elenca i documenti emessi: usa le schede **Tutte**, **Proforma** e **Fatture**, scegli l\'**anno** e, nella barra dei mesi, seleziona uno o più mesi (ognuno mostra il numero di documenti e il totale) oppure **tutti**.' },
        { type: 'paragraph', text: 'In fondo all\'elenco trovi i **totali del filtro corrente**: imponibile, IVA, totale, incassato e residuo. Puoi anche filtrare, ordinare ed esportare l\'elenco.' },
        { type: 'paragraph', text: 'Dal menu di ogni colonna puoi filtrare per **numero**, **data documento**, **tipo**, **numero e data esterni**, **cliente**, **società**, **metodo di pagamento**, **banca**, **commessa**, **offerta**, **tag** e **data ultimo sollecito**; gli importi (**imponibile**, **IVA**, **totale**, **incassato**, **residuo**, **scostamento**) si filtrano per condizione (uguale, maggiore, minore, compreso tra); lo **stato pagamento** si filtra scegliendo uno o più stati (pagata, non scaduta, scaduta, gravemente scaduta).' },
        { type: 'paragraph', text: 'La colonna **Cliente** mostra il nome seguito dalla **partita IVA** (es. *Rossi Srl - 01234567890*); se l’anagrafica non ha la partita IVA compare il **codice fiscale**, se non ha nessuno dei due solo il nome. Lo stesso formato compare nell’intestazione e nel campo **Cliente** della scheda del documento.' },
      ],
    },
    {
      id: 'issue',
      title: 'Emettere un proforma',
      blocks: [
        { type: 'paragraph', text: 'I proforma si emettono dalla finestra **Emissione Proforma**, aperta dall\'azione **Emetti proforma** sulle righe di **Richieste Proforma** (vedi la guida Richieste Proforma).' },
        {
          type: 'table',
          headers: ['Parte', 'Cosa fare'],
          rows: [
            ['**Intestazione**', 'Data documento, società emittente (non modificabile in modifica), cliente, modalità di pagamento, banca della società, **tag** (facoltativo, scelto dal catalogo **Tag fattura**), note e note interne.'],
            ['**Righe disponibili**', 'Le righe della commessa non ancora usate: **Aggiungi** una riga oppure **Aggiungi tutte**. Una riga d\'offerta si fattura **una sola volta per commessa**: quelle già presenti in un\'altra fattura della stessa commessa non compaiono (nella commessa di un rinnovo del contratto la stessa riga si fattura di nuovo). Compaiono solo le righe della richiesta (Consulenza, o Ente del suo fornitore) e il salvataggio rifiuta le altre. Nelle richieste **Ente** l\'importo è la **provvigione del fornitore**, con la colonna **Provvigione** e l\'avviso **Nessuna regola provvigionale** quando manca la regola (vedi la guida Richieste Proforma).'],
            ['**Righe del documento**', 'Puoi modificare quantità, prezzo e IVA; ogni riga è un prodotto a catalogo oppure una descrizione libera. Il prezzo unitario può avere al massimo 2 decimali.'],
            ['**Scadenze**', 'Anteprima delle rate calcolata dalla modalità di pagamento (vedi la guida Modalità di Pagamento).'],
            ['**Totali**', 'Imponibile, IVA e totale del documento. L’IVA è calcolata una volta per ogni aliquota sull’imponibile delle righe, come nella fattura elettronica, e ripartita sulle righe: la somma dell’IVA delle righe coincide con quella del documento.'],
          ],
        },
        { type: 'paragraph', text: 'Con **Emetti** il documento riceve un numero progressivo per società emittente e anno, nel formato **N/AAAA**, e la richiesta di origine passa a **Evasa**.' },
      ],
    },
    {
      id: 'revenue-type',
      title: 'Sottoconto ricavo delle righe',
      blocks: [
        { type: 'paragraph', text: 'Ogni riga porta un **Sottoconto ricavo** del piano dei conti, un dato **solo gestionale** che non compare sul documento.' },
        {
          type: 'list',
          items: [
            'Nell\'emissione la colonna **Sottoconto ricavo** è già compilata con la proposta (dal prodotto o dalla sua categoria; per le richieste Ente, il sottoconto predefinito delle provvigioni Ente). Puoi cambiarlo o svuotarlo.',
            'Una riga aggiunta a mano mostra **Automatico (proposto al salvataggio)**: se non scegli nulla il sistema applica la proposta al salvataggio; se scegli un sottoconto o lo svuoti, vale la tua scelta.',
            'Nel dettaglio di qualsiasi documento, anche **emesso o incassato**, chi può modificare le fatture cambia il sottoconto della singola riga dalla tabella Righe, senza toccare importi né altre righe. Le righe senza sottoconto mostrano **Da classificare**.',
            'Le righe già esistenti vengono classificate in automatico quando è possibile; quelle che restano senza sottoconto si classificano a mano.',
            'Se il cambio viene rifiutato (permesso mancante o sottoconto non valido) compare un messaggio e la riga resta com\'era.',
          ],
        },
      ],
    },
    {
      id: 'status',
      title: 'Stato dei pagamenti',
      blocks: [
        {
          type: 'table',
          headers: ['Pallino', 'Significato'],
          rows: [
            ['Pagata', 'Tutte le scadenze sono incassate (anche con un abbuono o uno stralcio: la rata mostra l’etichetta **Abbuono** o **Stralcio**).'],
            ['Non scaduta', 'Ci sono scadenze aperte, nessuna ancora scaduta.'],
            ['Scaduta fino a 21 giorni', 'Almeno una scadenza aperta è scaduta da non più di 21 giorni.'],
            ['Scaduta oltre 21 giorni', 'Almeno una scadenza aperta è scaduta da più di 21 giorni.'],
          ],
        },
      ],
    },
    {
      id: 'collections',
      title: 'Righe, scadenze e incassi',
      blocks: [
        {
          type: 'steps',
          items: [
            'Espandi la riga del documento per vedere **Righe** e **Scadenze**.',
            'Su una scadenza premi **Registra incasso** e compila la finestra.',
            'Per correggere un incasso premi **Annulla incasso** sulla stessa scadenza e conferma nella finestra che si apre.',
          ],
        },
        { type: 'paragraph', text: '**Registra incasso** compare solo sulle scadenze non ancora incassate; su una scadenza incassata trovi **Annulla incasso**.' },
        { type: 'paragraph', text: '**Incasso parziale.** Se l\'importo incassato è inferiore alla rata, la rata si chiude all\'importo incassato e devi scegliere cosa fare del residuo:' },
        {
          type: 'table',
          headers: ['Scelta', 'Effetto'],
          rows: [
            ['**Spalma sulle rate successive**', 'Il residuo è diviso in parti uguali tra le rate successive non incassate. Non è disponibile se non ci sono rate successive da incassare.'],
            ['**Nuova scadenza per il residuo**', 'Il residuo diventa una nuova rata subito dopo quella incassata, con la data che indichi (proposta: scadenza della rata + 30 giorni). Le rate successive scalano di una posizione.'],
          ],
        },
        { type: 'paragraph', text: '**Annullare un incasso** che aveva ridistribuito il residuo ripristina esattamente il piano precedente (importi e numerazione delle rate; l\'eventuale rata residua viene eliminata).' },
        { type: 'warning', text: 'Gli incassi si annullano in **ordine inverso**: se una rata toccata dalla ridistribuzione è stata incassata dopo, devi prima **annullare gli incassi successivi**. Se nel frattempo il documento è stato rimodulato, l\'annullamento azzera solo l\'incasso e le rate restano come sono.' },
      ],
    },
    {
      id: 'actions',
      title: 'Azioni sulla riga',
      blocks: [
        {
          type: 'table',
          headers: ['Azione', 'Cosa fa'],
          rows: [
            ['**Visualizza**', 'Apre la **scheda** del documento, dove si modifica tutto (vedi sotto).'],
            ['**Righe** (nella scheda)', 'Solo sui **proforma** (non sulle fatture registrate). Ogni riga ha la **matita** (si apre al suo posto: cambi descrizione, quantità, prezzo o IVA e premi **Salva**) e il **cestino** (chiede conferma ed elimina subito; non sull’ultima riga). **Aggiungi riga** propone una riga da catalogo o a testo libero, che si apre in modifica e si salva con **Salva**. Le scadenze si ricalcolano al salvataggio, anche con incassi presenti (**rimodulazione**): data documento, cliente e modalità di pagamento restano bloccati, le rate incassate restano e il residuo (nuovo totale meno incassato) è diviso in parti uguali tra le rate non incassate, che mantengono la scadenza. Il totale non può essere inferiore all\'incassato; se è uguale, le rate aperte vengono eliminate. Se non ci sono rate aperte e il totale cresce, viene creata una nuova rata a +30 giorni dall\'ultima scadenza.'],
            ['**Scheda**', 'Ogni campo ha la **matita**: premi, cambia il valore e premi **Salva** (si salva solo quel campo); **Annulla** o Esc lo lasciano com\'era. In **Testata** si cambiano data, cliente, pagamento e banca (solo sui proforma; con rate incassate data, cliente e pagamento sono bloccati) e in **Note** le note stampate. In **Registrazione e classificazione** registri **numero e data esterni** di Fatture in Cloud (insieme: il proforma diventa **Fattura**) e cambi tag, scostamento e layout di stampa; questi e le **note interne** restano modificabili anche dopo la registrazione. **Tag** e **Scostamento** si cambiano anche direttamente nelle celle dell’elenco, con doppio clic.'],
            ['**Elimina**', 'Rimuove un **proforma** dopo conferma. Non è possibile se ha incassi, né su una fattura registrata.'],
            ['**Attività**', 'Mostra lo storico delle modifiche.'],
          ],
        },
        { type: 'warning', text: 'Una **fattura registrata** (con il numero di Fatture in Cloud inserito) non si può **modificare né eliminare**: l\'azione Elimina non compare. Restano modificabili nella scheda tag, scostamento, note interne e layout, e restano gestibili incassi e scadenze delle rate.' },
        { type: 'warning', text: 'Cambiare o togliere numero e data di Fatture in Cloud (riportando la fattura a proforma) richiede il permesso **Correggi/annulla registrazione** e viene registrato nello storico **Attività**. Senza il permesso i due campi sono in sola lettura.' },
        { type: 'note', text: 'La **nota di credito** non è ancora disponibile.' },
        { type: 'warning', text: 'Se elimini un proforma, la richiesta di origine torna **Da evadere** e può essere emessa di nuovo, ma il numero eliminato non viene riutilizzato.' },
      ],
    },
    {
      id: 'pdf',
      title: 'Scaricare il PDF',
      blocks: [
        { type: 'paragraph', text: 'Con **Scarica PDF** sulla riga (o nel dettaglio) QNet genera il documento usando il **layout Fatture attivo e predefinito** (vedi la guida Layout).' },
        { type: 'paragraph', text: 'Il layout scelto nel campo **Layout di stampa** del documento (in **Testata** o in **Dettagli**) è usato per il PDF e per gli allegati di email e solleciti; se il campo è vuoto (**Predefinito**) si usa il layout Fatture attivo e predefinito.' },
        { type: 'warning', text: 'Se non esiste un layout del modulo **Fatture** attivo e predefinito, compare un errore: creane uno in **Configurazione › Documenti › Layout**.' },
      ],
    },
    {
      id: 'email',
      title: 'Inviare il documento per email',
      blocks: [
        {
          type: 'steps',
          items: [
            'Sulla riga premi **Invia email**: si apre il composer.',
            'Il **destinatario** è la **PEC** del cliente, se presente, altrimenti la sua **email**; il **PDF** è già allegato.',
            'Nel campo **Mittente** scegli da quale indirizzo inviare: la tua email di accesso o un\'altra email della tua anagrafica. QNet propone l\'ultimo mittente che hai usato.',
            'Completa oggetto e corpo (puoi scegliere un **Modello email** del modulo Fatture) e invia.',
          ],
        },
        { type: 'paragraph', text: 'Nel dettaglio del documento la scheda **Email** mostra lo storico delle email inviate. Servono i permessi per **inviare** e **visualizzare** le email delle fatture.' },
      ],
    },
    {
      id: 'reminder',
      title: 'Sollecitare un pagamento',
      blocks: [
        {
          type: 'steps',
          items: [
            'Premi **Sollecita** sulla riga: l\'azione è attiva solo se almeno una scadenza è **scaduta**.',
            'QNet crea una **bozza di sollecito** con il PDF allegato e apre il composer.',
            'Scegli un **Modello email** del modulo Fatture: può usare le variabili della **elenco delle scadenze scadute** e dell\'**importo scaduto**.',
            'Controlla e invia.',
          ],
        },
        { type: 'paragraph', text: 'La colonna **Ultimo sollecito** dell\'elenco indica quando è stato inviato l\'ultimo sollecito.' },
      ],
    },
  ],
}

export default guide
