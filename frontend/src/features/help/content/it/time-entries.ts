import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'time-entries',
  title: 'Segnatempo',
  summary: 'Il Segnatempo registra il tempo dedicato al lavoro. Il tempo si inserisce a mano: non c\'è un cronometro.',
  sections: [
    {
      id: 'overview',
      title: "Cos'è il Segnatempo",
      blocks: [
        {
          type: 'paragraph',
          text: 'Si trova alla voce **Segnatempo** del menu.',
        },
      ],
    },
    {
      id: 'recording-time',
      title: 'Registrare il tempo',
      blocks: [
        {
          type: 'steps',
          items: [
            'Premi **Nuovo segnatempo**: si apre la scheda con le righe chiuse.',
            'Per ogni riga premi la matita (o il valore), compila e premi **Fatto**; **Ripristina** la riporta com\'era.',
            'Premi **Aggiungi**: controlla tutte le righe e crea il segnatempo.',
          ],
        },
        {
          type: 'table',
          headers: ['Campo', 'Note'],
          rows: [
            ['Titolo, Data, Tipo', 'Obbligatori (tipo: per esempio riunione o chiamata).'],
            ['Orario: Dalle ore / Alle ore', 'Facoltativi, ma se ne indichi uno servono entrambi.'],
            ['Orario: Tempo', 'Minuti, da 1 a 1440; calcolato dagli orari, correggibile a mano.'],
            ['Note', 'Facoltative.'],
            ['Collegamenti: Cliente, Opportunità, Commessa, Attività', 'Facoltativi, tutti in una sola riga.'],
            ['Fase', 'Compare solo con una Commessa e senza Attività: una delle fasi aperte della commessa, oppure nessuna.'],
          ],
        },
        {
          type: 'warning',
          text: "Se colleghi un task nel campo **Attività**, titolo, cliente, opportunità, commessa e fase vengono presi dal task. Se in seguito cambi cliente, opportunità o commessa del task, anche le sue voci già registrate si aggiornano (il titolo resta quello originale).",
        },
        {
          type: 'note',
          text: 'La fase segue il task: una voce collegata a un task sta nella fase di quel task (per un sotto-task, la fase del task principale). Se in seguito il task cambia fase, oppure viene spostato sotto un altro task, tutte le sue voci — comprese quelle dei sotto-task — passano alla nuova fase. Le voci senza task mantengono la fase scelta a mano. Le voci registrate prima di questa modifica restano come sono finché il loro task non cambia fase per la prima volta: da quel momento si allineano anche loro. Nella scheda Task della commessa, accanto a ogni fase, trovi i **Minuti registrati** sul segnatempo, più il totale delle voci **Senza fase**.',
        },
      ],
    },
    {
      id: 'from-a-task',
      title: 'Registrare il tempo da un task',
      blocks: [
        {
          type: 'tip',
          text: 'Puoi registrare il tempo anche dal dettaglio del task: scheda **Segnatempo**, compila **Nuovo intervallo** e premi **Aggiungi segnatempo**.',
        },
      ],
    },
    {
      id: 'reviewing-and-editing',
      title: 'Consultare e modificare',
      blocks: [
        {
          type: 'paragraph',
          text: 'La card **Periodo** offre le viste **Giornaliero**, **Settimanale**, **Mensile**, **Annuale** o **Intervallo personalizzato**. Sotto trovi:',
        },
        {
          type: 'list',
          items: [
            '**Panoramica**: target del periodo, tempo tracciato, focus medio e anomalie.',
            '**Polso operativo**: copertura e tipologie di attività più frequenti.',
            "L'elenco dei giorni, ognuno In target, Sotto target, Oltre target o Nessun target.",
          ],
        },
        {
          type: 'paragraph',
          text: 'Espandi un giorno per vedere le voci e aggiungere una nota della giornata. Su ogni voce usa **Apri** (o clic sul titolo), **Elimina** o **Cambia tipo**. Passa il mouse sul titolo per leggerlo per intero; trascina il bordo dell’intestazione di una colonna per allargarla o stringerla, oppure trascina l’intestazione per spostare la colonna (Azioni resta sempre prima). Filtri e **Ordinamento** restringono e ordinano i giorni; **Esporta** scarica il report filtrato, il report mensile di un utente o il report filtrato di tutti gli utenti (vedi sotto). Il report filtrato e il report mensile mostrano anche quante registrazioni sono collegate a un’attività o a una commessa e la loro percentuale; nel report mensile ogni riga riporta la commessa della voce.',
        },
        {
          type: 'paragraph',
          text: "La scheda di una voce non ha un modulo di modifica: ogni riga si modifica sul posto. Premi la matita (o il valore), cambia il campo e premi **Salva**; **Annulla** o Esc lasciano la riga com'era. Orario (Dalle ore, Alle ore, Tempo) e Collegamenti (Cliente, Opportunità, Commessa, Fase, Attività) si modificano ciascuno in un'unica riga. Con un'Attività collegata il Titolo non si modifica, lo decide il task. **Elimina**, in fondo alla scheda, rimuove la voce dopo una conferma. Senza il permesso di modifica le righe non mostrano la matita.",
        },
      ],
    },
    {
      id: 'team-view',
      title: 'Vista team e target giornaliero',
      blocks: [
        {
          type: 'tip',
          text: 'I responsabili possono passare da **Vista personale** a **Il mio team** e vedere in sola lettura i dati dei collaboratori. Un collaboratore che risponde a più responsabili compare sotto ciascuno di loro. Accanto a ogni collaboratore compaiono le sue **Mansioni** (se ne ha più di una, separate da virgole).',
        },
        {
          type: 'note',
          text: 'Con il permesso **Visualizza tutti** puoi aprire in sola lettura il segnatempo di qualunque persona, anche se non fa capo a te. Per modificarlo serve comunque essere la persona stessa o avere il permesso di gestione completa.',
        },
        {
          type: 'note',
          text: 'Il target di una giornata lavorativa è la **Durata giornaliera standard** meno la **Durata pausa giornaliera**, impostate nella scheda utente; nei giorni non lavorativi il target è zero. Se la scheda utente non le indica, vale un target predefinito.',
        },
      ],
    },
    {
      id: 'absences-and-target',
      title: 'Assenze e target',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le assenze approvate (vedi la guida **Assenze**) cambiano il target del giorno: con un’assenza a giornata intera il target è zero; con una mezza giornata o un’assenza a ore il target si riduce di quelle ore. La card del giorno mostra il tipo di assenza e le ore.',
        },
        {
          type: 'paragraph',
          text: 'Un giorno di **chiusura aziendale** della tua sede (per esempio il santo patrono, vedi la guida **Chiusure aziendali**) vale come un festivo: il target è zero e la card del giorno mostra "Chiusura aziendale" con il nome. Le ferie collettive invece sono assenze approvate e funzionano come sopra.',
        },
        {
          type: 'note',
          text: 'Le richieste ancora in attesa di approvazione non contano: il target cambia solo quando la richiesta è approvata.',
        },
      ],
    },
    {
      id: 'active-users-check',
      title: 'Report filtrato di tutti gli utenti',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con il permesso **Esporta report filtrato di tutti gli utenti**, il menu **Esporta** della card Periodo offre **Esporta report filtrato di tutti gli utenti**: come il report filtrato usa il periodo e i filtri che hai impostato (tipi di attività, clienti, opportunità, commesse, attività, stato del giorno, giorni con o senza registrazioni), ma per tutti gli utenti attivi di QNet, anche quelli che non hanno registrato nulla. Il filtro Utente non conta.',
        },
        {
          type: 'list',
          items: [
            '**Riepilogo**: una riga per utente con email, sede operativa, funzioni aziendali, mansioni, responsabili, data di assunzione, ore al giorno da profilo, giorni lavorativi, giorni con registrazioni, giorni senza registrazioni, giorni sotto obiettivo, ore di assenza, ore previste, ore registrate (e quante in giorni non lavorativi), differenza, copertura, numero di registrazioni, quante sono collegate a un’attività o a una commessa e la loro percentuale, data dell’ultima registrazione ed esito (**OK** o **Da verificare**).',
            '**Giorni da verificare**: un giorno lavorativo per riga in cui le ore registrate sono meno di quelle previste, con ore mancanti, assenze del giorno e nota della giornata.',
          ],
        },
        {
          type: 'note',
          text: 'Si controllano solo i giorni fino a oggi: quelli futuri non hanno ore previste. Con i filtri sulle voci (per esempio una commessa) le ore registrate sono solo quelle delle voci filtrate. Le ore previste seguono le stesse regole del target (assenze approvate, festivi e chiusure aziendali). Differenza e copertura considerano solo le ore dei giorni lavorativi. Le ore sono in decimali (7,50 = 7 ore e 30 minuti).',
        },
      ],
    },
  ],
}

export default guide
