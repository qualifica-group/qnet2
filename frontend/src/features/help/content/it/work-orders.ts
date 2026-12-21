import type { HelpGuide } from '../../types'
import { recurringEmailSections } from './parts/work-orders-recurring-emails'
import { costsSections } from './parts/work-orders-costs'
import { taskSections } from './parts/work-orders-tasks'
import { listFilterSections } from './parts/work-orders-list-filters'
import { treeSections } from './parts/work-orders-tree'
import { exportSections } from './parts/work-orders-exports'
import { phaseHistorySections } from './parts/work-orders-phase-history'

const guide: HelpGuide = {
  key: 'work-orders',
  title: 'Commesse',
  summary: 'Il lavoro da svolgere su un contratto vinto.',
  sections: [
    {
      id: 'editing-a-work-order',
      title: 'Modificare una commessa',
      blocks: [
        {
          type: 'paragraph',
          text: "Il dettaglio della commessa è organizzato a schede come nel vecchio QNet. In alto c'è l'intestazione: titolo con sotto il nome dell'azienda cliente e, a destra, lo **Stato lavorazione** (il badge con la freccia: cliccandolo scegli un altro stato, vedi **Stato lavorazione**), lo **Stato** della commessa (per esempio In programmazione) e il pulsante con i **tre puntini** (**Azioni commessa**), che raccoglie le azioni della commessa: **Avanzamento commessa**, **Responsabili e Partecipanti** (lo stesso popup dell'elenco Commesse, vedi **Azioni della tabella**), **Copia dati dall'offerta**, **Richiedi aggiornamento**, **Richiedi proforma** e, sotto una riga di separazione, **Chiusura forzata** (o **Riapri**) ed **Elimina**; ogni azione compare solo se hai il permesso di usarla. Sotto l'intestazione c'è una riga di schede: **Info**, **Task**, **Documenti** (Documenti commessa e Documenti anagrafica), **Amministrazione** (Costi, Proforma attiva e Proforma passiva, con sotto Avanzamento commessa), **Note**, poi **Appunti** (solo commesse di progetto), **Email** e **Attività** dove previste. Nelle commesse di progetto, in fondo alla riga, la voce **Chat** con il pallino dei non letti apre la conversazione nella barra **Chat** in basso a destra. Ogni scheda compare solo se hai il permesso di vederla; quando un gruppo ha una sola voce disponibile, la scheda mostra direttamente quella. Le schede si comportano come pagine: entrando nella commessa è attiva **Info**; ricaricando la pagina resti sulla scheda in cui eri, e un salvataggio dentro una scheda non riporta su Info. In fondo alla riga, un po' staccato, c'è il **titolo della commessa**: cliccandolo torni su Info. Passandoci sopra col mouse compare la **matita**: cliccandola il titolo diventa un campo modificabile, **Invio** o la spunta salvano, **Esc** o la X annullano. Se svuoti il campo e salvi, la commessa torna al titolo automatico (vedi **Titolo automatico**). La matita compare solo se puoi modificare la commessa.",
        },
        {
          type: 'paragraph',
          text: "La scheda **Info** è divisa in due colonne come nel vecchio QNet. A sinistra: **Info cliente** (**Azienda** con il link all'anagrafica, **Sede legale** con P.IVA e codice fiscale, **Tag**, **Email/PEC**, **Telefono**, **Referente 1** cioè il referente principale dell'anagrafica, **Referente 2** cioè il referente secondario dell'anagrafica (vuoto se non è indicato), **Commerciale**, **Partner commerciale**, **Settore** e **Commenti** cioè le note generali dell'anagrafica; email, PEC e telefoni si toccano per scrivere o chiamare), poi **Dati contrattuali commessa** (Data inizio, il link al Contratto, poi ogni prodotto della commessa con i suoi campi di pagamento e i totali Totale Consulenza, Totale Ente e Totale Ricavi) e **Avanzamento commessa**; Responsabili e Partecipanti si gestiscono dai **tre puntini** in alto (**Responsabili e Partecipanti**). A destra: **Riferimenti Società e Funzioni Aziendali** (Società, Sede, Sede operativa, Funzione aziendale: le funzioni aziendali delle Linee prodotto), **Date** (**Data richiamo** e **Data di assegnazione**), **Descrizione commessa** (Commessa n. e Tipo commessa) e sotto i campi flessibili (**Informazioni aggiuntive**), se le righe prodotto ne prevedono. Info cliente viene dall'anagrafica e si modifica lì; i Riferimenti vengono dall'offerta, in sola lettura; in una commessa con righe di più offerte non compaiono. Indirizzo, P.IVA, codice fiscale e recapiti si vedono solo se hai il permesso di vedere anagrafiche e referenti. Nella commessa non ci sono le sezioni Contesto (Fonte), Buoni, Documento e pagamento né il Modello di Task.",
        },
        {
          type: 'note',
          text: "Lo **Stato pagamento** non è un campo della commessa ma di **ogni prodotto**: lo trovi in **Dati contrattuali commessa**, sotto il prodotto. Non è più un campo flessibile (non c'è più fra le Informazioni aggiuntive né fra i campi flessibili delle categorie): i valori che c'erano sono stati copiati sui prodotti della commessa che non avevano uno stato.",
        },
        {
          type: 'paragraph',
          text: 'Non esiste una pagina di modifica separata: la commessa si modifica **direttamente dal suo dettaglio**, un campo alla volta, comprese le **Informazioni aggiuntive** (ogni campo flessibile ha la sua riga). Ogni sezione delle Informazioni aggiuntive ha anche una **matita accanto al titolo**: apre un popup con tutti i campi della sezione (comprese le tabelle, per esempio le **Verifiche ispettive**) e **Salva** li registra tutti insieme; **Annulla** o la chiusura del popup scartano le modifiche. I campi gestiti da un\'integrazione restano in sola lettura anche nel popup. Una sezione legata a un campo sì/no compare solo con il campo attivo: spegnendolo, i valori della sezione vengono svuotati. Nel dettaglio le Informazioni aggiuntive restano sempre aperte. Nella creazione, invece, cliccando il titolo **Informazioni aggiuntive** la sezione si chiude o si riapre: la scelta resta salvata nel browser e vale per tutte le commesse.',
        },
        {
          type: 'steps',
          items: [
            'Apri la commessa dall\'elenco.',
            'Passa col mouse sul campo da cambiare e premi la **matita** (o fai clic sul valore).',
            'Modifica il valore nel controllo che compare.',
            'Premi **Salva** (o Invio nei campi di testo e data) per salvare solo quel campo; **Annulla** (o Esc, o un clic fuori dal campo aperto) per chiuderlo lasciandolo com\'era, senza salvare.',
          ],
        },
        {
          type: 'tip',
          text: "La **Descrizione** della commessa sta nel riquadro giallo in cima alla colonna destra della scheda **Info**, sopra **Riferimenti Società e Funzioni Aziendali**, come le Note generali in Gestione Richieste; un testo lungo scorre dentro il riquadro, alto al massimo circa 300 pixel: se è vuota il riquadro invita a scriverla; con la matita (o un clic sul testo) la scrivi direttamente nel riquadro. Le vecchie Note commessa sono diventate la Descrizione: dove c'erano sia note sia descrizione, il testo delle note viene prima e la descrizione segue dopo una riga vuota.",
        },
        {
          type: 'note',
          text: "Chi viene **aggiunto** come **Responsabile** o **Partecipante**, alla creazione della commessa o dopo (anche dall'elenco), riceve una **notifica** nella campanella e per email con il link alla commessa. Chi c'era già, chi cambia solo posizione tra i Partecipanti e chi viene tolto non riceve nulla; nessuno riceve notifiche per le modifiche che fa lui stesso. Chi è sia Responsabile sia Partecipante riceve una notifica per ciascun ruolo. Se la commessa nasce da un **Modello di Task**, ogni Responsabile riceve anche **una sola** notifica con il numero di attività che gli sono state assegnate (es. \"ti ha assegnato le 21 attività della commessa\"), non una per ogni attività.",
        },
        {
          type: 'note',
          text: "Quando aggiungi un **Responsabile** a una commessa (alla creazione, dal dettaglio o dall'elenco), la **Data di assegnazione** della commessa prende la data di oggi, anche se ne aveva già una. Se nello stesso salvataggio scrivi tu la data, resta la tua. Togliere un Responsabile o aggiungere solo Partecipanti non cambia la data. La data vale per ogni commessa, di qualunque categoria: si modifica nel dettaglio (sezione **Date**) e in creazione, è una colonna dell'elenco (si ordina, si filtra, si esporta e si modifica nella cella) e nelle email della commessa è la variabile **Data di assegnazione** della categoria Commessa.",
        },
        {
          type: 'note',
          text: 'Un campo senza matita non è modificabile da te: i permessi del tuo ruolo lo rendono in sola lettura, oppure si sceglie solo in creazione (Commessa n., Offerta collegata). Il **Modello di Task** si cambia dalla scheda **Task** (vedi **Task: caricare un modello**). Contratto (codice e titolo) e le sezioni prese dall\'offerta derivano dall\'offerta, come la Scadenza contratto (visibile nella colonna della tabella, si modifica sul contratto); Stato e Avanzamento derivano dalle registrazioni di avanzamento (vedi la sezione dedicata).',
        },
        {
          type: 'note',
          text: 'Le **Righe prodotto** si scelgono alla creazione della commessa e poi non si modificano: nel dettaglio le vedi nella sezione **Dati contrattuali**. Le Informazioni aggiuntive che le righe portano con sé si compilano in creazione (quelle obbligatorie servono per salvare).',
        },
      ],
    },
    {
      id: 'row-actions',
      title: "Azioni della tabella",
      blocks: [
        {
          type: 'paragraph',
          text: "Nella colonna **Azioni** dell'elenco Commesse (anche nelle sezioni Commesse del Contratto e dell'Anagrafica) trovi le azioni del vecchio QNet: sulla riga restano solo l'**occhio**, che apre la commessa, e **Responsabili e Partecipanti**, che apre un popup con le persone della commessa. Tutte le altre azioni sono nel menu con i tre puntini: **Info**, **Storico Note**, **Task** e **Documenti** aprono la commessa nella finestra laterale, direttamente su quella scheda, senza lasciare l'elenco (anche se hai scelto di aprire i record a pagina intera; con Ctrl o Cmd + clic la apri invece in una nuova scheda del browser); in fondo al menu c'è **Elimina** (vedi **Eliminare una commessa**).",
        },
        {
          type: 'paragraph',
          text: "Il popup **Responsabili e Partecipanti** mostra le persone della commessa in due gruppi, ognuno con il numero di persone: **Responsabili** e **Partecipanti**, questi ultimi numerati (Partecipante 1, 2...) con gli eventuali **posti liberi**. Con **Aggiungi** cerchi un collega e lo spunti: viene salvato subito; spuntandolo di nuovo lo togli. Passando sopra una persona compaiono le sue azioni: la **X** toglie un Responsabile, il menu con i tre puntini di un Partecipante lo **sposta su** o **giù** o lo **rimuove** (il suo posto resta libero e gli altri tengono il loro numero). Ogni modifica è salvata subito e il messaggio di conferma ha **Annulla** per tornare indietro. Senza il permesso di modificarli vedi le persone ma non i comandi. Lo stesso popup si apre nel dettaglio della commessa dai **tre puntini** in alto (**Responsabili e Partecipanti**). In fondo, se puoi richiedere proforma, c'è **Richiedi proforma**; **Chiudi** chiude il popup.",
        },
        {
          type: 'note',
          text: "Task e Documenti compaiono nel menu solo se puoi vedere quelle schede, Elimina solo se hai il permesso di eliminare le commesse. Chiusura forzata, Avanzamento, Richiedi aggiornamento, Richiedi proforma e Attività non sono più azioni di riga: le trovi nel dettaglio della commessa, nel menu con i tre puntini in alto. L'avanzamento si apre anche dalla cella **Avanzamento** della tabella.",
        },
        {
          type: 'paragraph',
          text: "Se puoi richiedere proforma, la tabella ha anche la colonna **€**, come nel vecchio QNet: l'icona dell'euro è **grigia** se la commessa non ha richieste proforma, **blu** se c'è una richiesta in attesa di emissione, **gialla** se le proforma richieste sono state emesse. Passando col mouse sull'icona leggi lo stato. Cliccando l'icona grigia o blu si apre la finestra **Richiesta emissione Proforma**; quella gialla non è cliccabile. La colonna si può ordinare (non richiesta, richiesta, emessa) e filtrare per **Non richiesta**, **Richiesta**, **Emessa**.",
        },
        {
          type: 'paragraph',
          text: "La colonna **Stato pagamento** mostra gli stati di pagamento dei prodotti della commessa raggruppati per tipologia: il badge **Consulenza** o **Ente** e, accanto, gli stati dei prodotti di quella tipologia (per esempio **Consulenza** Saldato, Nessuno stato · **Ente** Da pagare). Un prodotto senza stato conta come **Nessuno stato**; più prodotti con lo stesso stato lo mostrano una volta. Passando col mouse sulla cella vedi ogni prodotto, con codice e nome, e il suo stato. La colonna non si ordina. Il filtro elenca le coppie tipologia e stato presenti, per esempio **Ente: Da pagare** o **Consulenza: Nessuno stato**: tiene le commesse con almeno un prodotto in una delle coppie scelte, e la ricerca del filtro trova anche solo lo stato o la tipologia.",
        },
        {
          type: 'paragraph',
          text: "Se vedi i **Dati contrattuali** delle commesse, la tabella ha anche le colonne **Importo consulenza** e **Totale ricavo**, come nel vecchio QNet. **Importo consulenza** somma l'imponibile dei prodotti di tipologia **Consulenza** della commessa. **Totale ricavo** è lo stesso totale della tab Dati contrattuali: l'imponibile di ogni prodotto, tranne quelli con provvigione fornitore **ricevuta** (di solito gli **Ente**), che contano solo per quella provvigione. Entrambe si ordinano e si filtrano per importo (uguale, maggiore, minore, compreso fra).",
        },
        {
          type: 'paragraph',
          text: "Le colonne **Ultima nota data** e **Ultima nota responsabile** riprendono quelle del vecchio QNet. **Ultima nota data** mostra la data dell'ultima nota scritta nello **Storico Note** della commessa, comprese le risposte; **Ultima nota responsabile** la data dell'ultima nota scritta da uno dei **Responsabili** della commessa. Passando col mouse sulla data vedi chi ha scritto la nota, data e ora e il testo. Le note eliminate non contano; senza note la cella è vuota. Entrambe si ordinano e si filtrano per data.",
        },
      ],
    },
    {
      id: 'list-editing',
      title: "Modifica rapida dall'elenco",
      blocks: [
        {
          type: 'paragraph',
          text: "Un clic su una cella modificabile (Titolo, Tipo commessa, Data richiamo, Data di assegnazione, Data inizio, Responsabili, Partecipanti) la modifica **direttamente nell'elenco**, con le **stesse regole del dettaglio**: per esempio il Titolo e la Data inizio sono obbligatori, mentre Responsabili e Partecipanti si possono anche togliere tutti; un valore non valido viene rifiutato e la cella torna al valore di prima.",
        },
        {
          type: 'note',
          text: "La **Chiusura forzata** si fa dal dettaglio della commessa (con un motivo facoltativo), non da una cella. La colonna **Anagrafica** mostra il cliente della commessa, ripreso dall'offerta collegata: si può filtrare e ordinare ma non modificare. Le colonne **Commerciale**, **Partner commerciale** e **Segnalatore** mostrano i referenti dell'offerta collegata (per una commessa con righe di più offerte, l'offerta principale), filtrabili (anche per **(Vuoti)**) e ordinabili ma non modificabili: scegliendo un commerciale nel filtro e il tab **In lavorazione** vedi quante commesse ha in lavorazione (il numero accanto al tab). Lo stesso vale per la colonna **Scadenza contratto**, la data di scadenza del contratto da cui nasce la commessa (filtro per data, vuota se il contratto non ha una scadenza). La colonna **Periodo** indica in quale periodo del contratto è stata programmata la commessa: **Iniziale** o **Rinnovo N** (vedi la guida Contratti, Rinnovare il contratto). Restano in sola lettura Commessa n., Contratto n., Offerta collegata, Anagrafica, Commerciale, Partner commerciale, Segnalatore, Scadenza contratto, Periodo, Stato, Avanzamento, Creata il e Aggiornata il. Il filtro della colonna **Titolo** cerca le commesse il cui titolo **contiene** il testo scritto (per esempio \"sicurezza\"), senza l'elenco di valori da spuntare. Le colonne **Società**, **Società sede**, **Sede operativa** e **Funzione aziendale** (le funzioni aziendali delle linee prodotto dell'opportunità) mostrano i riferimenti dell'offerta collegata (per una commessa con righe di più offerte, l'offerta principale), in sola lettura: sono visibili di default, anche nelle viste per categoria, si filtrano (anche per **(Vuoti)**) e si ordinano, tranne Funzione aziendale.",
        },
      ],
    },
    {
      id: 'people-filters',
      title: "Filtrare per persona",
      blocks: [
        {
          type: 'paragraph',
          text: "Nei filtri sopra l'elenco i campi **Responsabili** e **Partecipanti** permettono di scegliere una o più persone (scrivi per cercarle): **Responsabili** tiene solo le commesse in cui almeno una di loro è **Responsabile**, **Partecipanti** quelle in cui almeno una di loro è **Partecipante**. Compilandoli entrambi la commessa deve soddisfarli tutti e due. Gli stessi due campi ci sono in **Commesse di Progetto**, nel pannello **Filtri avanzati**. Le colonne **Responsabili** e **Partecipanti** dell'elenco hanno anche il proprio filtro per nome, con la voce **(Vuoti)** per le commesse senza nessuno in quel ruolo.",
        },
      ],
    },
    {
      id: 'work-phase-tabs',
      title: "Fasi di lavorazione",
      blocks: [
        {
          type: 'paragraph',
          text: "In alto a destra nella pagina **Commesse** trovi i tab **Tutte**, **Da pianificare**, **In lavorazione**, **Concluse**, **Annullate** e **Disdette**. La fase è lo **Stato** della commessa (colonna **Stato** della tabella e badge in alto a destra nel dettaglio, accanto ai tre puntini), che come nel vecchio QNet usa parole sue: **In programmazione** (tab Da pianificare), **In lavorazione**, **Chiusa** (tab Concluse), **Annullata**, **Disdetta**. È distinta dallo **Stato lavorazione** e dall'avanzamento, e si muove da sola come nel vecchio QNet: una commessa nuova è **In programmazione**; passa **In lavorazione** quando le aggiungi un **Responsabile**; con la chiusura forzata va in **Concluse** (stato di chiusura positivo) o **Annullate** (negativo); se la riapri torna **In lavorazione**, o **In programmazione** se non ha Responsabili. Dal contratto: **Annullato** porta tutte le sue commesse in **Annullate**; **Disdetto** porta in **Disdette** solo quelle da pianificare o in lavorazione, e riattivando il contratto tornano dov'erano. **Tutte** toglie il filtro. Accanto a ogni tab, tranne **Tutte**, c'è il numero di commesse (solo se diverso da zero): tiene conto dei filtri attivi, quindi corrisponde a quello che vedi aprendo il tab. Il tab si combina con gli altri filtri, compresa la **Categoria madre**: se non vedi una commessa, controlla anche quelli.",
        },
      ],
    },
    ...exportSections,
    ...phaseHistorySections,
    ...listFilterSections,
    ...treeSections,
    {
      id: 'force-close',
      title: 'Chiusura forzata e riapertura',
      blocks: [
        {
          type: 'paragraph',
          text: 'La chiusura forzata è un\'**azione**, non un campo: la trovi nel menu con i **tre puntini** in alto a destra nel dettaglio. Compare se puoi modificare la commessa oppure se ne sei **Responsabile** o **Partecipante**.',
        },
        {
          type: 'steps',
          items: [
            'Apri i **tre puntini** e scegli **Chiusura forzata**.',
            'Se vuoi, scrivi il **motivo** (facoltativo). Se la commessa ha task ancora aperti, il dialog ti avvisa quanti verranno chiusi con esito negativo.',
            'Scegli lo **Stato di chiusura** (obbligatorio): l\'elenco mostra gli stati **Chiusa con esito positivo** e **Chiusa con esito negativo** del set della commessa ed è già impostato su quello negativo principale. Con uno stato positivo l\'avanzamento della commessa sale al **100%** (viene aggiunta una registrazione con data di oggi, se non era già al 100%).',
            'Premi **Chiudi commessa**: lo stato diventa Chiusa, lo Stato lavorazione diventa lo stato di chiusura scelto e il motivo, se scritto, compare tra i dati della commessa.',
          ],
        },
        {
          type: 'note',
          text: 'Su una commessa chiusa forzatamente l\'azione diventa **Riapri**: dopo la conferma la chiusura viene annullata e il motivo cancellato; se lo Stato lavorazione è uno stato **Chiusa con esito negativo** torna su **Aperta**. I task chiusi dalla chiusura forzata restano chiusi.',
        },
      ],
    },
    {
      id: 'progress',
      title: 'Avanzamento commessa',
      blocks: [
        {
          type: 'paragraph',
          text: "L'avanzamento si registra a mano ed è la **somma** delle percentuali di tutte le registrazioni (nel popup, la colonna Percentuale è l'incremento di ogni riga). La colonna **Avanzamento** della tabella mostra il totale e la data dell'ultima registrazione; senza registrazioni la cella della tabella mostra un'icona **+** e l'avanzamento è 0%. La colonna si ordina e si filtra per percentuale (uguale, maggiore, minore, compreso fra): una commessa senza registrazioni conta 0. Nel dettaglio, come nel vecchio QNet, la sezione **Avanzamento commessa** mostra **Totale % raggiunto** e **Ultimo avanzamento**: la trovi nella scheda Info e in fondo alla scheda **Amministrazione**, sotto Costi o Proforma (se puoi vederli).",
        },
        {
          type: 'steps',
          items: [
            "Apri **Lista avanzamenti commessa**: clicca la cella **Avanzamento** della tabella, oppure, nel dettaglio della commessa, premi **Gestione avanzamento** nella sezione Avanzamento commessa (o apri i **tre puntini** e scegli **Avanzamento commessa**).",
            'Il campo **Totale % raggiunto** mostra la somma già registrata. Scrivi in **% Stato attuale** il nuovo totale (da 1 a 100): deve essere maggiore del totale raggiunto. Indica la **Data** (obbligatoria).',
            'Premi **Conferma**: la registrazione viene salvata (come differenza rispetto al totale) e il popup si chiude.',
            "Per eliminare una riga premi il cestino nella colonna Azioni, poi conferma con il cestino o annulla con la X: il totale scende dell'incremento di quella riga.",
          ],
        },
        {
          type: 'note',
          text: "Registri ed elimini le registrazioni se puoi modificare la commessa o se ne sei **Responsabile** o **Partecipante**, altrimenti vedi solo l'elenco. L'avanzamento non cambia lo stato della commessa (vedi **Fasi di lavorazione**), e nemmeno lo stato dei task; la percentuale dei task resta visibile nel task board.",
        },
      ],
    },
    {
      id: 'request-update',
      title: 'Richiesta di aggiornamento',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con **Richiedi aggiornamento** chiedi notizie sulla commessa: i destinatari ricevono una mail e una notifica con il tuo messaggio e il link alla commessa. L\'azione è nel menu con i **tre puntini** in alto nel dettaglio della commessa; compare solo se hai il permesso **Richiedere aggiornamenti** e solo su una commessa **In programmazione** o **In lavorazione** (non su una Chiusa, Annullata o Disdetta). La commessa non viene modificata.',
        },
        {
          type: 'table',
          headers: ['Destinatari', 'Chi riceve la richiesta'],
          rows: [
            ['Partecipanti', 'Tutti i partecipanti; i responsabili ricevono comunque una copia, contrassegnata **In copia**.'],
            ['Responsabili', 'Tutti i responsabili della commessa.'],
            ['Partecipanti e responsabili', 'Entrambi i gruppi, come destinatari diretti.'],
          ],
        },
        {
          type: 'note',
          text: 'Il messaggio è **obbligatorio** (da 3 a 2000 caratteri). Un gruppo senza persone non si può scegliere; il numero accanto a ogni gruppo indica quante persone lo ricevono.',
        },
      ],
    },
    {
      id: 'processing-status',
      title: 'Stato lavorazione',
      blocks: [
        {
          type: 'paragraph',
          text: "Oltre allo **Stato** (la fase: In programmazione, In lavorazione, Chiusa, Annullata, Disdetta, vedi **Fasi di lavorazione**), ogni commessa ha il campo **Stato lavorazione**: lo stato di avanzamento operativo scelto da te. Lo trovi nell'intestazione del dettaglio, accanto allo Stato, e come colonna della tabella, con badge colorato e nome. Nel dettaglio clicca il badge (ha una freccia se puoi modificarlo) e scegli lo stato dall'elenco: viene salvato subito.",
        },
        {
          type: 'paragraph',
          text: "Le opzioni arrivano dal **set di stati** che corrisponde alla commessa per funzione aziendale e categoria delle sue righe programmate (vedi **Configuratore Stati Commessa**); senza corrispondenza si usano gli stati di default. Una nuova commessa parte da **Aperta**. Nel dettaglio e nella tabella puoi scegliere solo gli stati del suo set, se puoi modificare il campo.",
        },
        {
          type: 'note',
          text: "Scegliendo a mano uno **Stato lavorazione** con una **% avanzamento** maggiore di zero, l'avanzamento della commessa sale a quella percentuale (viene aggiunta una registrazione con data di oggi). Se la percentuale dello stato è uguale all'avanzamento già raggiunto cambia solo lo stato, senza nuove registrazioni; se è inferiore il cambio non è accettato e un avviso ne spiega il motivo; gli stati senza percentuale cambiano solo lo stato. Lo stesso avviene in automatico quando si chiude con esito positivo un task creato da un modello che ha la riga collegata a uno stato (vedi **Modelli di Task**): in quel caso lo stato viene applicato anche se è precedente a quello attuale. Su una commessa chiusa forzatamente l'avanzamento non cambia. Se i dati della commessa cambiano e il set applicabile è diverso, lo stato passa a quello equivalente (Aperta, Chiusa con esito positivo, Chiusa con esito negativo, anche per gli altri stati di chiusura dello stesso gruppo) oppure ad Aperta. La chiusura forzata porta lo Stato lavorazione sullo **Stato di chiusura** scelto (uno stato **Chiusa con esito positivo**, che porta l'avanzamento al 100%, o **Chiusa con esito negativo**); riaprendo la commessa torna su **Aperta** se è ancora su uno stato negativo.",
        },
      ],
    },
    {
      id: 'creating-a-work-order',
      title: 'Creare una commessa',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il modulo di creazione ha lo stesso aspetto del dettaglio: le stesse sezioni e righe, **chiuse**. Apri una riga con la matita, compila il campo e premi **Fatto** per tenerlo (o **Ripristina** per riportarlo com\'era). Il campo **Commessa n.** è già proposto. Il numero proposto è indicativo: se lo lasci così e intanto un altro utente lo usa, al salvataggio ricevi il primo numero libero.',
        },
        {
          type: 'note',
          text: 'Nella sezione **Offerta e righe prodotto** scegli prima l\'offerta, poi le sue righe: le Informazioni aggiuntive compaiono in fondo appena le righe le prevedono. **Salva** in alto (o in fondo) controlla tutti i campi e crea la commessa; gli errori compaiono sotto le righe da correggere. Uscendo senza salvare ti viene chiesta conferma.',
        },
      ],
    },
    {
      id: 'automatic-title',
      title: 'Titolo automatico',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il **Titolo** della commessa è facoltativo. Se lo lasci vuoto, la commessa prende il titolo automatico **codice - prodotti delle sue righe** (es. COM-0042 - ISO 9001 + SOA), che segue le righe quando cambiano.',
        },
        {
          type: 'note',
          text: 'Se scrivi un titolo tuo, resta il tuo e non viene più ricalcolato. Per tornare all\'automatico **svuota il campo** e salva. Le commesse già esistenti mantengono il titolo che hanno. Lo stesso vale per il dialogo **Programma** del contratto.',
        },
      ],
    },
    ...taskSections,
    ...costsSections,
    {
      id: 'contract-data',
      title: 'Dati contrattuali commessa',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nella scheda **Info** del dettaglio Commessa, nella colonna di sinistra, la sezione **Dati contrattuali commessa** mostra **ogni prodotto della commessa** uno sotto l\'altro, con gli stessi campi del vecchio QNet. Il nome del prodotto è un **link** al prodotto.',
        },
        {
          type: 'table',
          headers: ['Campo', 'Significato'],
          rows: [
            ['Titolo', 'Codice e nome del prodotto; in una commessa con più offerte anche il cliente della riga.'],
            ['Importo', 'L\'imponibile della riga, come salvato sull\'offerta. Il tooltip mostra il calcolo, ad esempio "2 × 500,00 = 1.000,00".'],
            ['Stato Pagamento', 'Accanto alla dicitura c\'è il badge della tipologia del prodotto (**Consulenza** o **Ente**), così sai di quale pagamento si tratta. Il valore è lo stato di pagamento del prodotto (badge del colore dello stato), oppure **Nessuno stato**. Con il permesso di gestire i pagamenti accanto c\'è la matita.'],
            ['Documento', 'La proforma o fattura della commessa che fattura il prodotto, con numero e stato del pagamento (Pagata, Non scaduta, Scaduta, Gravemente scaduta); se ce ne sono più, la più recente. Se puoi vedere le fatture, il **numero** è un link che apre il documento in un pannello laterale. **Nessuna proforma emessa** se il prodotto non è ancora stato fatturato.'],
            ['Accordo sui Pagamenti', 'Il testo dell\'accordo sui pagamenti del prodotto.'],
            ['Insoluti', '**Sì** se il prodotto ha insoluti, altrimenti **No**.'],
          ],
        },
        {
          type: 'paragraph',
          text: 'Chi non ha il permesso di vedere i **costi** o i **dati contrattuali** della commessa vede per ogni prodotto solo **Titolo** e **Stato Pagamento** (con il badge Consulenza o Ente), senza importi, documento, accordo o insoluti, e non può modificare i pagamenti. Sotto i prodotti ci sono i totali, come nel vecchio QNet: **Totale Consulenza**, **Totale Ente** (uno per tipologia: l\'imponibile, con accanto il ricavo quando è diverso; quelli a 0,00 sono attenuati), infine **Totale Ricavi**, col tooltip che spiega il calcolo.',
        },
        {
          type: 'warning',
          text: 'Un\'icona di avviso accanto al prodotto (con il testo nel tooltip) compare se a una riga con commissione Fornitore ricevuta manca la commissione (ricavo 0,00) oppure se la commissione è stata calcolata su una base precedente: salva di nuovo l\'offerta per aggiornarla.',
        },
        {
          type: 'steps',
          items: [
            'Premi la matita accanto allo **Stato Pagamento** del prodotto (disponibile solo con il permesso di gestire i pagamenti): si apre il popup **Pagamento riga**.',
            'Scegli lo **stato di pagamento**, scrivi l\'**accordo sui pagamenti** e indica se ci sono **insoluti**.',
            'Premi **Salva** per salvare il prodotto e chiudere il popup, oppure **Annulla** per scartare le modifiche.',
          ],
        },
        {
          type: 'paragraph',
          text: '**Tutti i prodotti insieme**: con il permesso di gestire i pagamenti e più di un prodotto, sopra i prodotti c\'è il pulsante **Imposta pagamento su tutte le righe**. Serve per segnare in un colpo solo tutti i prodotti, ad esempio come **Saldato** o come **Insoluto**.',
        },
        {
          type: 'steps',
          items: [
            'Premi **Imposta pagamento su tutte le righe**: nel popup scegli lo **stato di pagamento** (anche **Nessuno stato**) e/o gli **insoluti** (Sì/No). Un campo lasciato su **Non modificare** resta com\'è su ogni prodotto.',
            'Premi **Applica**: i valori vengono salvati su tutti i prodotti insieme (se uno non può essere salvato non cambia nessuno).',
          ],
        },
        {
          type: 'note',
          text: 'L\'accordo sui pagamenti è un testo diverso per ogni riga: si modifica solo dal popup **Pagamento riga**. Se più righe diventano consegnabili con un\'azione massiva, supervisori e partecipanti ricevono **una sola notifica** con l\'elenco dei prodotti.',
        },
        {
          type: 'note',
          text: 'Gli stati di pagamento si configurano in **Stati pagamento commessa**. Quando una riga passa a uno stato con **Si può consegnare**, supervisori e partecipanti della commessa (tranne chi ha fatto la modifica) ricevono una notifica nella campanella e una email **Stato pagamento ok** con il nome dell\'azienda cliente. I dati di pagamento si modificano anche su una commessa completata o chiusa.',
        },
        {
          type: 'paragraph',
          text: 'Ogni cambio di **Stato Pagamento** resta nelle **Note** della commessa: viene scritta in automatico una nota a tuo nome, "Stato pagamento modificato:", con un elenco di prodotto, stato precedente e nuovo stato (per esempio Consulenza qualità: Acconto → **Saldato**). Una modifica massiva scrive una sola nota con tutti i prodotti cambiati; accordo sui pagamenti e insoluti non scrivono note.',
        },
      ],
    },
    {
      id: 'invoices',
      title: 'Proforma attiva e passiva',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nel dettaglio della commessa, nella scheda **Amministrazione** accanto a **Costi**, le schede **Proforma attiva** e **Proforma passiva** elencano i documenti legati alla commessa. Compaiono solo se puoi vedere proforma e fatture (permesso "Vedere proforma e fatture"). Sono di **sola consultazione**: da qui non si crea, emette, incassa o paga nulla.',
        },
        {
          type: 'table',
          headers: ['Scheda', 'Cosa mostra'],
          rows: [
            ['Proforma attiva', 'Le proforma e fatture emesse al cliente per la commessa: tipo, numero, data, numero esterno, cliente, totale, incassato, residuo e stato incasso, con una riga **Totali** in fondo.'],
            ['Proforma passiva', 'Le proforma e fatture dei fornitori con **almeno una riga sulla commessa**: tipo, numero, data, fornitore, totale documento, **Quota commessa** (la somma delle righe del documento imputate a questa commessa), pagato e residuo, con una riga **Totali**.'],
          ],
        },
        {
          type: 'note',
          text: 'Una proforma che viene registrata resta in tabella, mostrata ora come **Fattura**. Un documento passivo compare appena una sua riga è sulla commessa, anche se le altre righe sono di altre commesse: per questo il totale documento e la quota commessa possono differire.',
        },
        {
          type: 'paragraph',
          text: 'Il **numero** del documento è un collegamento: se puoi vedere le fatture attive (o passive) apre il documento in un pannello laterale, dove le azioni abituali restano soggette ai loro permessi; altrimenti è testo semplice.',
        },
      ],
    },
    {
      id: 'time-entries',
      title: 'Segnatempo della commessa',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nella scheda **Amministrazione**, dopo **Proforma passiva**, la scheda **Segnatempo** raccoglie le voci di segnatempo registrate sulla commessa da **tutte le persone** che ci hanno lavorato. Compare a chi può vedere proforma e fatture della commessa (permesso "Vedere proforma e fatture"). È di **sola consultazione**: le voci si inseriscono e si modificano dal modulo Segnatempo.',
        },
        {
          type: 'table',
          headers: ['Parte', 'Cosa mostra'],
          rows: [
            ['Riepilogo', 'Ore impegnate in totale, numero di voci e di persone; con il permesso di vedere i costi anche il **costo** totale.'],
            ['Per persona', 'Per ogni persona: voci, ore e, con il permesso dei costi, costo e ore senza costo; in fondo la riga **Totali**. Le persone sono in ordine di ore, dalla più impegnata.'],
            ['Voci', 'Ogni voce, dalla più recente: data, persona, tipologia, categoria, titolo, task, fase, orario, ore, costo (solo con il permesso) e nota.'],
          ],
        },
        {
          type: 'note',
          text: 'Il costo si vede solo con il permesso "Vedere il costo delle attività" ed è lo stesso del modulo Segnatempo: costo del cedolino del mese se importato, altrimenti costo orario della condizione contrattuale. Le ore di chi non ha né cedolino né contratto con retribuzione restano **senza costo** (trattino nella voce) e sono indicate a parte, quindi il costo totale non le comprende.',
        },
      ],
    },
    {
      id: 'multi-quote-work-order',
      title: 'Commessa multi-offerta',
      blocks: [
        {
          type: 'paragraph',
          text: 'Una commessa **multi-offerta** raccoglie righe di più offerte (e quindi di più clienti). Si crea dalla tabella **Contratti** con **Programma commessa unica** (vedi la guida Contratti) e si riconosce dal badge **Multi-offerta**.',
        },
        {
          type: 'list',
          items: [
            'Nel dettaglio non ci sono le sezioni cliente, contratto, azienda e sede: ogni riga prodotto mostra sotto il nome l\'**anagrafica** a cui si riferisce, con il collegamento alla sua scheda.',
            'Le righe, dopo la creazione, si possono solo **togliere** (almeno una deve restare): non se ne possono aggiungere di altre offerte.',
            'Nell\'elenco le colonne Cliente e Offerta mostrano più valori separati da " · "; filtrando per uno dei clienti la commessa viene trovata. La scadenza contratto resta vuota.',
            'La commessa compare nel tab **Commesse** del contratto di ciascuna offerta di origine.',
            'Il budget dei costi è dato dalle righe di costo di **tutte** le offerte di origine.',
            'I task generati dal modello non hanno un cliente.',
            'Nella scheda Email non ci sono variabili di cliente o offerta e i destinatari non sono precompilati.',
          ],
        },
        {
          type: 'note',
          text: 'Le richieste proforma di una commessa multi-offerta sono una per offerta: vedi la guida Richieste Proforma. Un\'offerta con righe in una commessa multi-offerta non si può eliminare.',
        },
      ],
    },
    {
      id: 'copy-quote-attributes',
      title: "Dati copiati dall'offerta",
      blocks: [
        {
          type: 'paragraph',
          text: "Quando la commessa nasce da un contratto (**Programma**, creazione multipla o commessa multi-offerta), le **Informazioni aggiuntive** con lo stesso codice di quelle dell'offerta partono già compilate; nella commessa multi-offerta vale il primo valore non vuoto. Per le commesse esistenti usa **Copia dati dall'offerta** nel menu con i tre puntini in alto nel dettaglio (serve **Modifica**): riempie solo i campi vuoti, non sovrascrive mai, e ti dice quanti campi ha copiato.",
        },
        {
          type: 'paragraph',
          text: "Un campo con l'icona di collegamento accanto al nome è **sincronizzato con l'offerta** (lo decide la categoria): ha un solo valore nell'offerta e in tutte le sue commesse. Se lo modifichi o lo svuoti qui cambia anche nell'offerta e nelle altre commesse della stessa offerta; alla creazione la commessa prende il valore dell'offerta, a meno che tu non ne scriva un altro.",
        },
      ],
    },
    {
      id: 'proforma-request',
      title: 'Richiesta di proforma',
      blocks: [
        {
          type: 'paragraph',
          text: 'Se hai il permesso di creare richieste proforma, trovi **Richiedi proforma** nel menu con i **tre puntini** in alto nel dettaglio della commessa, in fondo al popup **Responsabili e Partecipanti** dell\'elenco Commesse e nell\'icona della colonna **€** della tabella (vedi **Azioni della tabella**): aprono tutti la stessa finestra.',
        },
        {
          type: 'steps',
          items: [
            'Premi **Richiedi proforma**: si apre la finestra **Richiesta emissione Proforma: Commessa #numero**.',
            'Controlla la **Modalità di pagamento** presa dall\'offerta (se manca compare **Non indicata**).',
            'Scrivi le **Note per la Contabilità** (obbligatorie, massimo 5000 caratteri): il testo è precompilato con il titolo della finestra.',
            'Premi **Invia richiesta**. Il sistema crea una richiesta per le righe di tipo Consulenza e una per ciascun fornitore delle righe di tipo Ente (il fornitore scelto sulla riga dell’offerta).',
          ],
        },
        {
          type: 'note',
          text: 'Una commessa genera le richieste una sola volta. Se c\'è già una richiesta non evasa, la finestra mostra **Ultima richiesta del** e la data; se è già evasa mostra **Proforma richiesta il** con la data e **già emessa**. In entrambi i casi non se ne può inviare un\'altra e **Invia richiesta** resta disattivato.',
        },
        {
          type: 'tip',
          text: 'Le richieste inviate si consultano in **Contabilità › Attiva › Richieste Proforma**.',
        },
      ],
    },
    {
      id: 'document-requests',
      title: 'Richieste documenti al cliente',
      blocks: [
        {
          type: 'paragraph',
          text: "Nella scheda **Documenti › Richieste documenti** del dettaglio della commessa chiedi al cliente i documenti di una **checklist documentale** tramite DocumentiOk e ne segui l'avanzamento. La scheda compare solo se hai il permesso di vedere le richieste documenti.",
        },
        {
          type: 'list',
          items: [
            "**Richiedi documenti**: scegli la checklist (puoi restringere l'elenco per **categoria**; compaiono solo le checklist attive e già sincronizzate con DocumentiOk), la **scadenza** (oggi o dopo), l'**email del destinatario** (obbligatoria; precompilata con l'email principale dell'anagrafica del cliente, se c'è, altrimenti va scritta a mano) e un **messaggio** di al massimo 2000 caratteri. Con l'interruttore acceso la richiesta parte subito.",
            "**Stato**: ogni richiesta mostra lo stato remoto (**Inviata**, **In corso**, **Completata**, **Scaduta**, **Annullata**, **Bozza**), una barra con le voci soddisfatte sul totale e le voci raggruppate come nella checklist, ciascuna con il suo stato, il motivo (per esempio perché un documento va corretto) e il numero di file caricati. Le richieste chiuse (**Completata**, **Scaduta**, **Annullata**) compaiono compatte, con solo stato e avanzamento: clicca il titolo per aprirle o richiuderle. Quelle ancora aperte restano sempre espanse.",
            "**In attesa di invio** significa che la richiesta è in coda verso DocumentiOk; se l'invio non riesce compare **Invio non riuscito** con il messaggio di DocumentiOk, e puoi correggere i dati con **Modifica**.",
          ],
        },
        {
          type: 'paragraph',
          text: "Azioni (con il permesso di modifica): **Modifica** (scadenza, destinatario e messaggio; la checklist non cambia, e non è possibile se la richiesta è completata, scaduta o annullata), **Sollecita** (solo se la richiesta è inviata o in corso), **Annulla richiesta** (chiede conferma e non è possibile se è completata o scaduta; se la richiesta non è mai arrivata a DocumentiOk, per esempio perché l'invio è fallito, viene annullata subito solo in QNet), **Aggiorna stato** (rilegge la richiesta da DocumentiOk; non compare se la richiesta non vi è mai arrivata: correggila con **Modifica** e inviala di nuovo) e **Sincronizzazioni** (le ultime 20 chiamate verso DocumentiOk).",
        },
        {
          type: 'paragraph',
          text: "Su ogni voce, accanto al numero di file, compaiono **Anteprima** e **Scarica** per ciascun file caricato dal cliente (anche quelli scartati o non ancora verificati). **Anteprima** apre il file in una finestra senza scaricarlo: PDF sfogliabile con lo zoom, immagini (anche le foto HEIC degli iPhone, dove il server le sa convertire), il testo di Word, OpenDocument e .txt, le prime righe e colonne di Excel, OpenDocument e CSV (un tab per foglio); con le frecce si passa agli altri file della voce, e da lì si può anche approvare o rifiutare. Per gli altri formati, o per un file oltre 20 MB, resta **Scarica**, che salva il file con il suo nome originale. Con il permesso dedicato **Revisionare** (richieste documenti, assegnabile dal ruolo) puoi **Approvare** una voce che ha un documento (nota facoltativa) oppure **Rifiutarla** (nota obbligatoria, massimo 1000 caratteri), scavalcando l'esito automatico: lo stato diventa **Approvato manualmente** o **Rifiutato manualmente**. Approva non compare se la voce è già approvata, Rifiuta se è già rifiutata; entrambe sono possibili solo con richiesta inviata o in corso. **Chiudi richiesta** (con il permesso di modifica) la chiude come completata anche se mancano voci e disattiva il link del cliente; **Annulla richiesta** invece la scarta. Le azioni vengono messe in coda verso DocumentiOk: se falliscono, il messaggio compare sulla richiesta.",
        },
        {
          type: 'paragraph',
          text: "Una richiesta usa le regole della checklist del momento in cui è stata creata. Se la checklist viene corretta, **Aggiorna le regole dalla checklist** (con il permesso di modifica, su una richiesta in bozza, inviata o in corso, dopo conferma) porta nella richiesta descrizione, formati, dimensione, prompt e regole di validazione attuali delle voci; nome, obbligatorietà e numero di file non cambiano, e gli esiti già dati restano. Se tra le voci cambiate ce ne sono con un file **Da correggere** o **Da revisionare**, compare **Rivalida le voci cambiate**, che le fa rivalutare tutte dall'AI con una sola conferma.",
        },
        {
          type: 'paragraph',
          text: "Con il permesso **Revisionare**, su una voce con file compare **Rivalida con AI**: l'AI rivaluta i file con le regole attuali e la voce torna in verifica finché arriva l'esito; se la voce era stata approvata o rifiutata a mano, la conferma avvisa che quella decisione si perde. Ogni rivalidazione è una chiamata all'AI: usala solo dove serve. Su una voce **Caricato** o **In verifica** compare **Interrompi validazione**: i file passano alla verifica manuale e poi la voce si approva o si rifiuta a mano; in DocumentiOk resta il tuo nome. Chi chiede queste azioni, e quando, resta nel registro attività della richiesta.",
        },
      ],
    },
    {
      id: 'checklist-documents',
      title: 'Documenti da checklist',
      blocks: [
        {
          type: 'paragraph',
          text: "Nella scheda **Documenti › Documenti commessa**, se la commessa ha richieste documenti e hai il permesso di vederle, in alto trovi **Documenti da checklist**: un albero con una scheda per ogni richiesta (il suo nome e, in piccolo, la **data di invio**, utile quando sulla commessa ci sono più richieste; una richiesta non ancora inviata mostra la data di creazione), dentro i gruppi e i sottogruppi della checklist e, sotto ciascuno, le voci. Le richieste annullate non compaiono; le voci senza gruppo stanno in **Nessun gruppo**, in fondo alla richiesta.",
        },
        {
          type: 'list',
          items: [
            "Accanto a ogni voce c'è, se il cliente l'ha caricato, il nome del **documento corrente** con due icone: l'occhio apre l'**anteprima**, la freccia lo **scarica**; le versioni precedenti non compaiono. Se la voce accetta più file, li vedi tutti.",
            "Una voce senza documento mostra **Non ricevuto**: così vedi subito cosa manca.",
            "L'albero serve solo a consultare i documenti: stato della richiesta e delle voci, motivi, approvazione, rifiuto e rivalidazione sono nella scheda **Richieste documenti**.",
            "Sotto l'albero, in **Altri documenti**, restano i file caricati a mano sulla commessa, con caricamento, anteprima, download ed eliminazione come prima. Se la commessa non ha richieste documenti, la scheda mostra solo questo elenco.",
          ],
        },
      ],
    },
    {
      id: 'deleting-a-work-order',
      title: 'Eliminare una commessa',
      blocks: [
        {
          type: 'warning',
          text: 'Una commessa si elimina in tre modi, tutti con il permesso di eliminare le commesse: dal menu con i tre puntini della sua riga (**Elimina**), da **Elimina** nel menu con i tre puntini in alto nel suo dettaglio, oppure selezionandone una o più nell\'elenco e usando **Elimina selezionati**. Prima di eliminare ti viene chiesta una conferma; eliminata dal dettaglio, si torna all\'elenco. **Non si può eliminare** se ha richieste proforma, fatture attive, ordini di acquisto (ODA) o fatture passive collegati: nel dettaglio la voce Elimina non compare, dalla riga compare un messaggio che spiega il motivo, con Elimina selezionati il messaggio la conta tra quelle non eliminate. Task, ore e costi inseriti a mano non bloccano l\'eliminazione.',
        },
      ],
    },
    {
      id: 'project-work-orders',
      title: 'Commesse di progetto e Commesse',
      blocks: [
        {
          type: 'paragraph',
          text: "La pagina **Commesse** mostra solo le commesse di **Lavorazione**. Le commesse di tipo **Progetto** stanno in **Commesse di Progetto** (stesso gruppo **Lavorazioni**), con la colonna **Non letti** e la **Chat** (barra in basso a destra): vedi la guida **Commesse di Progetto**. Sono due moduli distinti, ognuno con i **suoi permessi** di visualizzazione, creazione e **Visualizza tutti**: puoi vedere uno senza l'altro. Il tipo **Progetto** si sceglie, anche creando una commessa da un'offerta, solo con il permesso **Crea** di Commesse di Progetto.",
        },
        {
          type: 'paragraph',
          text: "Una commessa si apre all'indirizzo del suo modulo: **/work-orders/…** per una commessa di lavorazione, **/project-work-orders/…** per una di progetto. Se apri una commessa di progetto da un vecchio link o da un altro punto dell'app, la pagina passa da sola all'indirizzo giusto. Le sezioni **Commesse** di un **Contratto** e di un'**Anagrafica** mostrano le commesse di tutti i tipi che puoi vedere, e ognuna si apre nel suo modulo.",
        },
        {
          type: 'note',
          text: "La **Chat** esiste solo sulle commesse di progetto: le commesse di lavorazione non hanno un canale.",
        },
      ],
    },
    {
      id: 'visibility',
      title: "Quali commesse vedi",
      blocks: [
        { type: 'paragraph', text: "Cosa vedi dipende dal tuo ruolo. Serve sempre il permesso **Visualizza**; i livelli si sommano:" },
        { type: 'table', headers: ["Permesso", "Commesse visibili"], rows: [["**Visualizza**", "Quelle di cui sei **Responsabile** o **Partecipante**."], ["**Visualizza per sede**", "Le tue e quelle la cui offerta è di una tua sede. Per una commessa con più offerte basta che lo sia una."], ["**Visualizza per competenza**", "Le tue e quelle in cui almeno una offerta di origine ha una categoria nel tuo ambito di assegnazione, in qualunque sede. Con **Ambito su tutte le categorie** tutte."], ["**Visualizza team**", "Le tue e quelle in cui un tuo sottoposto in organigramma (anche indiretto o disattivato) è **Responsabile** o **Partecipante**. Solo lettura."], ["**Visualizza tutti**", "Tutte."]] },
        { type: 'note', text: "La tabella vale per le commesse di **Lavorazione**. Una commessa di **Progetto** la vedi solo se ne sei **Responsabile** o **Partecipante**, oppure con **Visualizza tutti** di Commesse di Progetto (vedi la guida **Commesse di Progetto**)." },
        { type: 'paragraph', text: "Il filtro vale per elenco, scheda, filtri, esportazioni, statistiche e dashboard, selettori e documenti. Aprire il link di una commessa che non puoi vedere mostra un errore di accesso. Vedere una commessa non permette di modificarla o eliminarla: servono i permessi **Modifica** ed **Elimina**, e si modifica solo ciò che si vede." },
        { type: 'paragraph', text: "Chi vede una commessa vede anche i suoi task nel task board e nella pagina **Task**, se ha il permesso di vedere i Task, anche quando non ha un ruolo sul task; restano esclusi i task privati. Per modificarli serve un ruolo sul task o il permesso **Gestisci tutto** dei Task. Chi è **Responsabile** o **Partecipante** gestisce la commessa anche senza poterla modificare: fa la chiusura forzata e la riapertura, registra l'avanzamento, gestisce le **Fasi** del task board e i task della commessa (li modifica, elimina, valida e blocca come chi li ha creati; su un task di cui è assegnatario resta un assegnatario). Solo i campi della scheda della commessa restano a chi può modificarla. Può anche completare a suo nome un task della commessa, anche se è già assegnato a un collega, e completandolo ne diventa uno degli assegnatari." },
        { type: 'note', text: "Se crei una commessa senza esserne Responsabile o Partecipante, non la vedrai più a meno di avere **Visualizza tutti**, **Visualizza per sede**, **Visualizza per competenza** o **Visualizza team** (se ne fa parte un tuo sottoposto)." },
        { type: 'tip', text: "Il menu **@** delle note di una commessa propone solo i suoi **Responsabili** e **Partecipanti**. Per coinvolgere chiunque altro, anche un collega che vede tutte le commesse, usa **Menziona chiunque**: al salvataggio diventa **Partecipante** (vedi **Note e documenti** nella guida generale)." },
      ],
    },
    ...recurringEmailSections,
    {
      id: 'in-development',
      title: 'Modulo in sviluppo',
      blocks: [
        {
          type: 'note',
          text: 'Modulo in fase di sviluppo. La guida verrà pubblicata quando il modulo sarà completato.',
        },
      ],
    },
  ],
}

export default guide
