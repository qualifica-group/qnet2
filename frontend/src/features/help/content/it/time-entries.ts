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
            ['Categoria', 'Facoltativa: una delle categorie delle task.'],
            ['Note', 'Obbligatorie quando registri dal segnatempo: descrivi cosa hai fatto in almeno 10 caratteri (gli spazi iniziali e finali non contano). Diventano la descrizione del task creato con la voce.'],
            ['Collegamenti: Cliente, Opportunità, Commessa', 'Facoltativi, tutti in una sola riga.'],
            ['Fase', 'Compare solo con una Commessa: una delle fasi aperte della commessa, oppure nessuna.'],
          ],
        },
        {
          type: 'note',
          text: "Ogni nuovo segnatempo è anche un **task**: quando premi **Aggiungi** nasce un task già completato con lo stesso titolo, tipo, categoria, cliente, opportunità, commessa e fase, con data e orari della voce, il tempo come tempo stimato te (o la persona per cui registri) come assegnatario, te come richiedente, priorità e importanza predefinite e la nota della voce come descrizione. Non parte nessuna notifica. Il task si apre dalla riga **Attività** della voce. Se modifichi la voce anche il task cambia; se elimini la voce, anche il task viene eliminato (resta solo se nel frattempo vi è stato registrato altro tempo). Se riapri il task e ne cambi titolo o tipo, la voce li prende; cliente, opportunità, commessa, categoria e fase del task passano alla voce come per ogni task. Nei report, la voce conta come collegata solo se ha una commessa.",
        },
        {
          type: 'warning',
          text: "Le voci registrate prima di questa modifica restano come erano e hanno ancora il campo **Attività**. Se una di queste è collegata a un task, titolo, categoria, cliente, opportunità, commessa e fase vengono presi dal task. Se in seguito cambi categoria, cliente, opportunità o commessa del task, anche le sue voci già registrate si aggiornano (il titolo resta quello originale).",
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
        {
          type: 'note',
          text: 'Qui, e quando registri il tempo mentre completi un task (anche più task insieme), la **nota** è facoltativa: il task dice già cosa hai fatto. La categoria della voce è quella del task, riportata in automatico.',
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
            '**Panoramica**: target del periodo, tempo tracciato (con una barra sottile che mostra quanta parte del target è già registrata), focus medio e anomalie.',
            '**Polso operativo**: copertura (con la stessa barra sottile) e tipologia di attività più frequente; il pulsante **Altri cluster** apre le altre tipologie.',
            'Una tabella unica con tutti i segnatempo del periodo, raggruppati per giorno; ogni giorno è In target, Sotto target, Oltre target o Nessun target.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Le intestazioni delle colonne stanno una volta sola in cima alla tabella. Ogni giorno si apre con una riga di intestazione, con un bordo colorato a sinistra secondo lo stato. Sulla prima riga trovi la data (premila per nascondere o mostrare le voci del giorno; all’apertura tutti i giorni sono aperti), le etichette Oggi, Festivo o Non lavorativo, lo stato, le assenze, la barra del carico di lavoro (passa il mouse su un colore per leggere tipologia e ore, sulla linea verticale per il target), le ore registrate sul target con la percentuale e quanto manca (o quanto sei oltre), il costo e il numero di voci (passa il mouse per leggerne la descrizione), il pulsante della nota della giornata e il **+** per un nuovo segnatempo in quel giorno. Il pulsante della nota ha il bordo tratteggiato finché la nota è vuota (il suggerimento dice «Aggiungi una nota per questa giornata») e diventa giallo, con l’icona di un foglio scritto, quando la nota c’è: passa il mouse per leggerla, premilo per scriverla o modificarla (si salva quando lo chiudi). Seguono le voci del giorno. **Comprimi tutto**, accanto a **Ordinamento**, nasconde le voci di tutti i giorni e lascia le sole intestazioni; **Espandi tutto** le riapre. Una voce con nota mostra, subito dopo il titolo, un’etichetta gialla con l’inizio della nota: premila per leggere la nota intera (con l’etichetta Nota) subito sotto la riga, premila di nuovo per richiuderla, senza aprire la scheda. La colonna **Categoria** mostra la categoria della voce. Se la voce ha un orario, passa il mouse sulla **Durata** (sottolineata a puntini) per leggerlo. Su ogni voce usa **Apri** (o clic sul titolo, che apre la voce anche quando puoi solo consultarla), **Elimina** o **Cambia tipo**; se una voce del segnatempo non ha ancora una nota di almeno 10 caratteri, **Cambia tipo** chiede prima di completarla aprendo la voce (non serve per le voci registrate da un task). Passa il mouse sul titolo per leggerlo per intero; trascina il bordo dell’intestazione di una colonna per allargarla o stringerla, oppure trascina l’intestazione per spostare la colonna (Azioni resta sempre prima): la modifica vale per tutti i giorni. Filtri e **Ordinamento** restringono e ordinano i giorni; **Esporta** scarica il report filtrato, il report mensile di un utente o il report filtrato di tutti gli utenti (vedi sotto). Il report filtrato e il report mensile mostrano anche quante registrazioni sono collegate a un’attività o a una commessa e la loro percentuale; nel report mensile ogni riga riporta la commessa della voce.',
        },
        {
          type: 'paragraph',
          text: "La scheda di una voce non ha un modulo di modifica: ogni riga si modifica sul posto. Premi la matita (o il valore), cambia il campo e premi **Salva**; **Annulla** o Esc lasciano la riga com'era. Orario (Dalle ore, Alle ore, Tempo) e Collegamenti (Cliente, Opportunità, Commessa, Fase) si modificano ciascuno in un'unica riga. Sulle voci registrate prima che ogni segnatempo diventasse un task c'è anche **Attività**: con un'Attività collegata il Titolo non si modifica, lo decide il task. **Elimina**, in fondo alla scheda, rimuove la voce dopo una conferma. Senza il permesso di modifica le righe non mostrano la matita.",
        },
      ],
    },
    {
      id: 'team-view',
      title: 'Vista team e target giornaliero',
      blocks: [
        {
          type: 'tip',
          text: 'I responsabili possono passare da **Vista personale** a **Il mio team** e vedere in sola lettura i dati dei collaboratori. Un collaboratore che risponde a più responsabili compare sotto ciascuno di loro. **Il mio team** e **Struttura completa** sono una tabella come la vista personale: ogni collaboratore sta in una riga sotto il suo responsabile, con la freccia a sinistra del nome per aprire o chiudere il ramo e **Comprimi tutto** / **Espandi tutto** sopra la tabella. Le colonne mostrano funzione aziendale (corona per il responsabile), **Mansioni** (se ne ha più di una, separate da virgole), sede operativa e copertura; si possono allargare e spostare. Fai clic sulla riga, o sulla freccia in fondo, per aprire il segnatempo della persona.',
        },
        {
          type: 'paragraph',
          text: 'Nella vista **Il mio team** e nella **Struttura completa**, le ultime colonne dicono come ogni persona ha compilato il segnatempo nel periodo, contando tutti i giorni (anche i non lavorativi): **Ore** registrate, **Giorni** con registrazioni, **Voci** (numero di registrazioni), **Commessa** (quante hanno una commessa e la loro percentuale) e **Note** da completare (voci del segnatempo senza nota o con meno di 10 caratteri, evidenziate quando ce ne sono; le voci registrate da un task non contano). Passa il mouse sull\'intestazione per leggerne il significato completo.',
        },
        {
          type: 'note',
          text: 'Quando guardi il segnatempo di un\'altra persona (aperto dalla tabella del team o scelto con il filtro **Utente**), sopra le voci compare una scheda con il suo nome, la mansione, la funzione e la sede: «Stai guardando il segnatempo di…». Voci, totali e i nuovi segnatempo creati da lì sono di quella persona. Se l\'hai aperta dalla tabella, **Torna al mio team** (o **Torna alla struttura completa**) riporta alla tabella; **Torna al mio segnatempo** riporta alla tua vista personale e toglie il filtro Utente.',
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
      id: 'costs',
      title: 'Costo delle attività',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con il permesso **Vedere il costo delle attività** (Segnatempo) compaiono la colonna **Costo** nelle voci di ogni giorno, il costo della giornata nell’intestazione del giorno e il riquadro **Costo del periodo** nella Panoramica. Vedi i costi delle persone di cui già vedi il segnatempo.',
        },
        {
          type: 'list',
          items: [
            'Il costo di una voce è il tempo per il costo orario della persona, preso dalla condizione contrattuale in vigore nella data della voce (sezione costi della scheda utente).',
            'Nei mesi in cui sono stati importati i **Costi del personale**, vale invece il costo reale del mese, distribuito su tutte le ore registrate dalla persona in quel mese: è lo stesso calcolo del controllo di gestione.',
            'Se per quella persona e data non c’è un costo orario, la voce mostra un trattino e i totali indicano quante ore sono **senza costo orario**.',
          ],
        },
      ],
    },
    {
      id: 'absences-and-target',
      title: 'Assenze e target',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le assenze approvate (vedi la guida **Assenze**) cambiano il target del giorno: con un’assenza a giornata intera il target è zero; con una mezza giornata o un’assenza a ore il target si riduce di quelle ore. L’intestazione del giorno mostra il tipo di assenza e le ore.',
        },
        {
          type: 'paragraph',
          text: 'Un giorno di **chiusura aziendale** della tua sede (per esempio il santo patrono, vedi la guida **Chiusure aziendali**) vale come un festivo: il target è zero e l’intestazione del giorno mostra "Chiusura aziendale" con il nome. Le ferie collettive invece sono assenze approvate e funzionano come sopra.',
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
