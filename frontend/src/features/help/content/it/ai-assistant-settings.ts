import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'Impostazioni assistente AI',
  summary:
    'Qui il super-admin governa l\'assistente AI: sceglie il servizio e ne applica le chiavi, sceglie il modello, le riserve e il livello di ragionamento, scrive le istruzioni, regola i tetti di spesa, le scritture e i parametri di esercizio e accende o spegne l\'assistente.',
  sections: [
    {
      id: 'overview',
      title: 'Cos\'è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Develop › Impostazioni assistente AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. L\'assistente usa subito i valori salvati, senza riavvii.',
        },
        {
          type: 'note',
          text: 'I riquadri della pagina sono nell\'ordine in cui conviene compilarli: **Servizio e chiavi** è il primo, perché il resto dipende dal servizio scelto, e **Generale** è il secondo. Ogni riquadro ha il proprio pulsante **Salva**, che salva solo quel riquadro. Fanno eccezione le **chiavi** dei servizi: si applicano da sole, senza **Salva** (vedi **Servizio e chiavi**). La pagina non mostra mai una chiave già applicata.',
        },
      ],
    },
    {
      id: 'switch-and-caps',
      title: 'Interruttore generale e tetti di spesa',
      blocks: [
        {
          type: 'list',
          items: [
            'Con l\'assistente **spento**, tutti ricevono un messaggio fisso e nessun modello viene chiamato.',
            'Ogni **Tetto di spesa** mensile (**Per persona** e **Totale**) è in dollari: il simbolo **$** sta in coda al campo e basta scrivere la cifra, per esempio 25 oppure 25,50 (due decimali). Lascia vuoto un campo per nessun tetto.',
            'Ogni salvataggio registra chi ha cambiato le impostazioni e quando: lo vedi in fondo alla pagina.',
          ],
        },
      ],
    },
    {
      id: 'service',
      title: 'Servizio e chiavi',
      blocks: [
        {
          type: 'steps',
          items: [
            'Apri il riquadro **Servizio e chiavi**: elenca OpenRouter, Anthropic e OpenAI, ognuno con il suo pulsante di scelta e il suo campo **Chiave**.',
            'Nel campo della chiave del servizio incolla o scrivi la chiave che ti ha dato il servizio: resta visibile mentre la scrivi.',
            'Premi il segno ✓ (**Applica la chiave**) o il tasto Invio: la chiave è applicata subito, senza **Salva**. Per scartare ciò che hai scritto premi il segno ✗ (**Scarta la chiave scritta**) o il tasto Esc.',
            'Per far usare un servizio all\'assistente scegli il suo pulsante di scelta e premi **Salva**.',
          ],
        },
        {
          type: 'list',
          items: [
            'Ogni servizio ha la sua chiave. Le chiavi dei servizi non attivi restano salvate: puoi passare da un servizio all\'altro senza inserirle di nuovo.',
            'Dopo l\'applicazione la chiave non si legge più. Sotto il campo la pagina mostra solo **Presente** o **Non impostata**, le **ultime 4 cifre**, la data e l\'autore dell\'ultima modifica.',
            'Per sostituire la chiave applica una chiave nuova. Per toglierla premi **Rimuovi la chiave**: compare una conferma con **Rimuovi** e **Annulla**, e la rimozione vale subito, senza **Salva**. Finché non applichi una nuova chiave l\'assistente non usa quel servizio.',
            'Se l\'applicazione o la rimozione non riesce, sotto il campo compare un messaggio e la chiave resta com\'era.',
            'Con Anthropic o OpenAI questa sezione contiene anche i **prezzi dei modelli**: vedi **Anthropic e OpenAI: i prezzi**.',
            'La chiave non compare mai nella cronologia delle impostazioni, nei log e nelle risposte del server.',
            'Se la chiave del servizio attivo manca o il servizio la rifiuta, la pagina lo dice e la chat risponde con un messaggio fisso. Inserisci una chiave valida.',
          ],
        },
        {
          type: 'warning',
          text: 'Cambiare servizio azzera il **Modello principale**, i **Modelli di riserva** e il **Livello di ragionamento**; il cambio vale al salvataggio. Dopo il salvataggio scegli di nuovo il modello, perché un servizio non ha i modelli dell\'altro. Una richiesta già in corso finisce con le impostazioni con cui è partita.',
        },
      ],
    },
    {
      id: 'model',
      title: 'Scegliere il modello',
      blocks: [
        {
          type: 'list',
          items: [
            'Vedi i modelli del **servizio in uso**. Con OpenRouter vedi prima la griglia delle **famiglie** di modelli, con il numero di modelli e la data dell\'ultimo uscito. Un clic su una famiglia apre i suoi **modelli**, dal più recente; **Torna alle famiglie** riporta all\'elenco. Con Anthropic e OpenAI vedi una **sola griglia** con tutti i modelli (con Anthropic la colonna **Famiglia** dice se è Opus, Sonnet o Haiku).',
            'La **ricerca** sopra la griglia cerca in tutte le famiglie per nome, famiglia o id. Il clic su un modello lo sceglie come principale: poi premi **Salva**.',
            'L\'elenco mostra solo modelli che chiamano strumenti e producono **testo**. Un modello che produce anche immagini o audio compare lo stesso: la colonna **Uscita** dice cosa produce (testo, immagini, audio), la colonna **Ingressi** cosa accetta (testo, documenti, immagini, audio). Le altre colonne danno il **Rilascio** (la data di uscita), il **Contesto** (per esempio 128K o 1M), l\'uscita massima, i **prezzi in dollari per milione di token** (ingresso, uscita, lettura da cache) e i livelli di ragionamento. Il controllo **Ordina per**, sopra la griglia, ordina per **Recenti** (predefinito) o per **Costo** (prezzo d\'ingresso più prezzo d\'uscita; i modelli senza prezzo vanno in fondo), e con OpenRouter anche per **Tendenza** e **Uso con strumenti**. Il clic sull\'intestazione di una colonna ordina per quella colonna.',
            'Le tabelle delle famiglie, dei modelli e dei fornitori hanno il pannello **Colonne**, sul bordo della tabella: mostra o nasconde le colonne e ne cambia l\'ordine. Nella tabella dei modelli le colonne meno usate sono nascoste di partenza (uscita massima, lettura da cache, livelli di ragionamento e, con OpenRouter, le colonne di uso); nelle famiglie e nei fornitori sono tutte visibili. La scelta è tua, si ricorda alla visita successiva e vale nello stesso browser: un altro browser riparte dalle colonne di partenza.',
            'Le colonne **Tendenza** e **Uso con strumenti (7 giorni)** esistono solo con OpenRouter e dicono quanto il modello è usato su OpenRouter: la tendenza è la posizione nella classifica settimanale (1 = il più usato), l\'uso sono i token consumati con chiamata di strumenti negli ultimi 7 giorni. L\'uso è un minimo: OpenRouter pubblica solo i modelli più usati di ogni giorno, quindi i giorni in cui un modello è fuori da quell\'elenco non sono contati, e i modelli che non vi compaiono mai mostrano «—». Si possono ordinare entrambe.',
            'Sotto la griglia dei modelli compare la fonte: **Fonte: OpenRouter (openrouter.ai/rankings), aggiornato al** una data. I dati si aggiornano una volta al giorno. Senza chiave OpenRouter, o se la classifica non risponde, le due colonne restano vuote e un testo lo spiega: il resto della pagina funziona.',
            'L\'elenco arriva da QNET2, che lo legge dal servizio con la chiave salvata e lo tiene per il tempo fissato in **Avanzate**. Se il servizio non risponde compare un messaggio e puoi riprovare più tardi. Un modello fuori dall\'elenco non si può salvare. Quando cambi il modello principale, il livello di ragionamento salvato resta solo se il nuovo modello lo offre.',
            'Anthropic e OpenAI non hanno le colonne di uso. L\'elenco Anthropic non mostra prezzi (il servizio non li pubblica); quello OpenAI prende contesto, ingressi e livelli dal catalogo pubblico di OpenRouter e ne mostra i prezzi quando elenca il modello. I prezzi che contano per il costo si salvano in **Servizio e chiavi** (vedi sotto).',
          ],
        },
      ],
    },
    {
      id: 'direct-prices',
      title: 'Anthropic e OpenAI: i prezzi',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con Anthropic o OpenAI attivo, il costo di ogni risposta si calcola dai **prezzi per milione di token** che salvi nella sezione **Servizio e chiavi**: ingresso, uscita e, se il servizio li ha, lettura e scrittura della cache. **Ingresso e uscita sono obbligatori per ogni modello che l\'assistente usa**, quello principale e le riserve: senza, la sezione non si salva e, se un prezzo manca, l\'assistente si ferma con un messaggio fisso e non chiama nulla.',
        },
        {
          type: 'list',
          items: [
            'Per i modelli che hai già scelto la sezione propone **Imposta i prezzi di** quel modello: il prezzo è precompilato con quello del catalogo pubblico di OpenRouter, quando elenca il modello, e puoi correggerlo. Gli altri modelli si aggiungono con il loro identificativo.',
            'Lettura e scrittura della cache sono facoltative: se vuote vale il prezzo d\'ingresso.',
            'I tetti di spesa mensili contano anche questi costi. Con OpenRouter attivo il costo è quello che OpenRouter comunica e non ci sono prezzi da impostare.',
          ],
        },
      ],
    },
    {
      id: 'fallbacks',
      title: 'Modelli di riserva',
      blocks: [
        {
          type: 'paragraph',
          text: 'La **Catena dei modelli** è l\'elenco ordinato dei modelli che l\'assistente prova per una richiesta: il **Modello principale** in prima posizione, poi fino a **quattro** **Modelli di riserva**. Ogni **Modello di riserva** è il modello a cui l\'assistente passa quando quelli prima non sono disponibili. Deve essere dello stesso servizio del principale; con OpenRouter può essere di una famiglia diversa.',
        },
        {
          type: 'steps',
          items: [
            'Nel riquadro **Modelli di riserva** premi **Aggiungi una riserva**.',
            'Scegli il modello dalla stessa vista del modello principale (la stessa per i tre servizi).',
            'Con le frecce **Sposta più in alto** e **Sposta più in basso** metti le riserve nell\'ordine che vuoi: l\'assistente prova la prima, poi la seconda.',
            'Premi **Salva**. Per togliere una riserva usa **Togli dalle riserve**.',
          ],
        },
        {
          type: 'list',
          items: [
            'Con Anthropic e OpenAI ogni riserva ha bisogno dei suoi prezzi, come il modello principale (vedi **Anthropic e OpenAI: i prezzi**).',
            'Una riserva deve accettare almeno gli stessi tipi di allegato del modello principale. Se non li accetta, il salvataggio è rifiutato.',
            'L\'assistente passa alla riserva in caso di **guasto**: errore di rete, tempo scaduto, risposta 408, 429 o 5xx, servizio non disponibile, richiesta troppo lunga per il modello.',
            'Se il servizio **rifiuta la chiave** (401 o 403), il turno finisce con un messaggio fisso e la pagina mostra l\'errore. L\'assistente non passa alla riserva.',
            'Se il servizio rifiuta la richiesta per altri motivi (altri errori 4xx), l\'assistente non passa alla riserva. Una risposta sbagliata non è un guasto.',
            'Il passaggio riparte dall\'ultima chiamata al modello. Gli strumenti già eseguiti, le scritture comprese, non si ripetono.',
            'Ogni posizione della catena chiama il proprio modello con il proprio **Livello di ragionamento** e il proprio **Fornitore**: passando a una riserva, l\'assistente non porta con sé il livello e il fornitore del modello principale.',
            'La catena si ferma quando finisce il tempo massimo del turno. Senza riserve, il turno si ferma al primo guasto.',
            'Il costo di ogni tentativo resta nella pagina dei costi, con il modello che ha risposto.',
          ],
        },
      ],
    },
    {
      id: 'reasoning',
      title: 'Livello di ragionamento',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il **Livello di ragionamento** dice quanto ragiona il modello principale prima di rispondere. Più ragionamento costa di più e richiede più tempo. I livelli possibili sono: **Massimo**, **Molto alto**, **Alto**, **Medio**, **Basso**, **Minimo** e **Nessuno**. Ogni modello ne ammette solo alcuni.',
        },
        {
          type: 'list',
          items: [
            'Il livello che il modello usa di partenza è già selezionato e porta l\'etichetta **Predefinito**.',
            'Se il modello principale non ha livelli di ragionamento, la sezione lo dice e non mostra il selettore.',
            'Quando cambi il modello principale, il livello salvato resta solo se il nuovo modello lo offre.',
            'Il livello scelto in questo riquadro è quello del Modello principale. Ogni posizione della catena ha il suo livello: una riserva a cui non ne è stato dato uno usa il livello predefinito del suo modello.',
            'I token di ragionamento si pagano come token in uscita: li vedi nella pagina dei costi.',
          ],
        },
      ],
    },
    {
      id: 'provider',
      title: 'Fornitore del modello',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il riquadro **Fornitore preferito** esiste solo con OpenRouter. Dopo la scelta del modello principale mostra i fornitori che lo servono. Le colonne sono: **Fornitore**, **Latenza p50**, **Token/s p50**, **Disponibilità**, **Quantizzazione** e i prezzi (**Ingresso**, **Uscita**, **Lettura cache**).',
        },
        {
          type: 'list',
          items: [
            'La scelta di partenza è **Il più veloce al momento**: ogni richiesta va al fornitore con più token al secondo in quel momento.',
            'Per fissare un fornitore, fai clic sulla sua riga e premi **Salva**. Gli altri subentrano se il preferito non è disponibile.',
            'La griglia rispetta i criteri di **Instradamento** (raccolta dei dati): non vedi i fornitori che non puoi usare.',
            'Latenza e token al secondo compaiono solo con una chiave OpenRouter salvata. Sono valori degli ultimi 30 minuti.',
            'Il fornitore scelto qui è quello del Modello principale. Ogni posizione della catena ha il suo fornitore: una riserva a cui non ne è stato dato uno va al più veloce al momento.',
            'Con Anthropic o OpenAI la sezione dice che la scelta del fornitore non è disponibile.',
          ],
        },
      ],
    },
    {
      id: 'routing',
      title: 'Instradamento',
      blocks: [
        {
          type: 'table',
          headers: ['Impostazione', 'Significato'],
          rows: [
            ['**Solo conservazione zero dei dati**', 'Le richieste arrivano solo a fornitori che non conservano i prompt.'],
            ['**Raccolta dei dati**', '"Non consentire" esclude i fornitori che potrebbero raccogliere dati.'],
            ['**Richiedi il supporto degli strumenti**', 'Esclude i fornitori che ignorano un parametro della richiesta, come gli strumenti.'],
          ],
        },
      ],
    },
    {
      id: 'instructions',
      title: 'Istruzioni dell\'assistente',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le istruzioni sono il testo che dice all\'assistente come comportarsi. Sono divise in sette sezioni: **Ruolo**, **Vincoli**, **Contesto**, **Formato**, **Esempi**, **Risultati da evitare** e **Criteri di riuscita**. Il testo di partenza spiega anche come distinguere una domanda di guida da una richiesta sui dati.',
        },
        {
          type: 'steps',
          items: [
            'Modifica il testo delle sezioni che vuoi cambiare.',
            'Controlla il contatore sotto ogni campo: ogni sezione ha un massimo di caratteri.',
            'Premi **Salva istruzioni**: si salvano solo le sezioni cambiate.',
          ],
        },
        {
          type: 'list',
          items: [
            '**Ripristina predefinito**, accanto a una sezione, riporta quella sezione al testo di partenza. **Ripristina tutto** riporta tutte le sezioni e chiede una conferma: le modifiche non salvate vanno perse.',
            'Le istruzioni non sono un controllo di sicurezza. I permessi di ciascuna persona e le conferme delle scritture li applica sempre QNET2.',
          ],
        },
      ],
    },
    {
      id: 'empty-screen',
      title: 'Schermata vuota della chat',
      blocks: [
        {
          type: 'paragraph',
          text: 'La **Schermata vuota** è ciò che la chat mostra all\'apertura di una conversazione nuova. Per ogni lingua (italiano e inglese) scrivi un **Testo** e tre suggerimenti. Il primo suggerimento è di lettura, il secondo di scrittura, il terzo di guida. Un clic su un suggerimento lo scrive nel campo del messaggio: la persona lo controlla e lo invia. Se un campo resta vuoto, la chat usa il testo di partenza.',
        },
        {
          type: 'tip',
          text: 'Scrivi suggerimenti che la persona può inviare subito, con il nome che vede in QNET2, per esempio «Mostrami le mie commesse aperte».',
        },
      ],
    },
    {
      id: 'writes',
      title: 'Scritture',
      blocks: [
        {
          type: 'paragraph',
          text: 'La sezione **Scritture** regola quante azioni l\'assistente può eseguire senza chiedere conferma e quante in un\'ora o in un giorno. Per ogni tipo (**Creazioni**, **Modifiche**, **Eliminazioni**) imposti la soglia nella **finestra** indicata (di partenza 10 azioni in 5 minuti). Oltre la soglia l\'assistente mostra un\'unica scheda di gruppo con un solo **Conferma**. Il gruppo può avere al massimo il numero di azioni indicato in **Azioni al massimo in un gruppo**. Ci sono poi un **limite orario** e un **limite giornaliero** per tipo.',
        },
        {
          type: 'list',
          items: [
            'Accanto a ogni campo vedi il **massimo** indicato dal connettore: puoi scendere, non salire. Un valore sopra il massimo viene rifiutato con un messaggio fisso e non viene salvato.',
            'Con tutte le soglie a **0** l\'assistente chiede la conferma per ogni azione.',
            'Una modifica o un\'eliminazione che coinvolge altri record chiede sempre la conferma, anche sotto la soglia.',
            'Scrivere «sì» nella chat non conferma nulla: serve il pulsante **Conferma** della scheda.',
            'Se il massimo non è leggibile (connettore non raggiungibile o non configurato) la pagina lo dice e puoi salvare lo stesso: il connettore applica comunque il valore più basso fra il tuo e il proprio massimo.',
            'Le modifiche valgono per le richieste che iniziano dopo il salvataggio: una richiesta già in corso finisce con i valori con cui è partita.',
          ],
        },
        {
          type: 'note',
          text: 'Le azioni dell\'assistente si contano a parte da quelle di ChatGPT e Claude della stessa persona, anche per i limiti orari e giornalieri.',
        },
      ],
    },
    {
      id: 'advanced',
      title: 'Avanzate',
      blocks: [
        {
          type: 'paragraph',
          text: 'La sezione **Avanzate** raccoglie i parametri di esercizio dell\'assistente. Sono divisi in gruppi: **Turno**, **Attese**, **Catalogo dei modelli**, **Anteprima delle scritture**, **Memoria**, **Messaggi**, **Allegati** e **Costi**. Ogni campo mostra il **valore predefinito** e l\'intervallo ammesso, con l\'unità di misura.',
        },
        {
          type: 'list',
          items: [
            'Svuota un campo per tornare al valore predefinito.',
            'La pagina rifiuta i valori incompatibili fra loro. Per esempio, la durata massima del turno deve restare sotto il tempo massimo della coda, e la catena dei modelli (principale più riserve) deve stare nella durata massima del turno.',
            'Nel gruppo **Allegati** trovi il numero e la dimensione massimi dei file, i giorni di conservazione e il numero massimo di righe lette di un foglio di calcolo.',
            'Nel gruppo **Catalogo dei modelli** stabilisci per quanto tempo QNET2 tiene l\'elenco dei modelli prima di rileggerlo.',
            'Le modifiche valgono per le richieste che iniziano dopo il salvataggio.',
          ],
        },
        {
          type: 'paragraph',
          text: 'Il riquadro **Dove compare l\'assistente** ha due interruttori: **Finestra flottante** (la finestra di chat disponibile in ogni pagina) e **Pagina dell\'assistente** (la pagina intera con l\'elenco delle conversazioni). Di partenza sono spenti. Con entrambi spenti l\'assistente non è raggiungibile dall\'app.',
        },
      ],
    },
  ],
}

export default guide
