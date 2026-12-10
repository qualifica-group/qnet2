import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'ai-assistant-settings',
  title: 'Impostazioni assistente AI',
  summary:
    'Qui il super-admin governa l\'assistente AI: sceglie il servizio e ne applica le chiavi, sceglie il modello, le riserve e il livello di ragionamento, scrive le istruzioni, regola le scritture e i parametri di esercizio e accende o spegne l\'assistente. I limiti di spesa stanno nella pagina **Limiti di spesa AI**.',
  sections: [
    {
      id: 'overview',
      title: 'Cos\'è e chi la vede',
      blocks: [
        {
          type: 'paragraph',
          text: 'La pagina è in **Configurazione › Impostazioni AI › Impostazioni assistente AI** ed è riservata al ruolo **super-admin**: gli altri utenti non vedono la voce di menu e il server rifiuta le loro richieste. L\'assistente usa subito i valori salvati, senza riavvii.',
        },
        {
          type: 'note',
          text: 'I riquadri della pagina sono nell\'ordine in cui conviene compilarli: **Servizio e chiavi** è il primo, perché il resto dipende dal servizio scelto, e **Generale** è il secondo. Ogni riquadro con numeri, testi o con la catena dei modelli ha il proprio pulsante **Salva**, che salva solo quel riquadro. **Servizio e chiavi** e **Instradamento** invece si salvano da soli, appena cambi un controllo, e non hanno **Salva**; anche le **chiavi** dei servizi si applicano da sole (vedi **Servizio e chiavi**). La pagina non mostra mai una chiave già applicata.',
        },
      ],
    },
    {
      id: 'switch-and-limits',
      title: 'Interruttore generale e limiti di spesa',
      blocks: [
        {
          type: 'list',
          items: [
            'Con l\'assistente **spento**, tutti ricevono un messaggio fisso e nessun modello viene chiamato.',
            'I **limiti di spesa** (dell\'azienda, delle funzioni e di ogni persona) non sono più qui: si regolano nella pagina **Limiti di spesa AI**, con il loro periodo e il pulsante **Azzera ora**.',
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
            'I due segni stanno dentro il campo, a destra, e una chiave lunga non finisce sotto di essi. Premi il segno ✓ (**Applica la chiave**) o il tasto Invio: la chiave è applicata subito, senza **Salva**. Per scartare ciò che hai scritto premi il segno ✗ (**Scarta la chiave scritta**) o il tasto Esc.',
            'Per far usare un servizio all\'assistente scegli il suo pulsante di scelta: la scelta si salva subito, senza **Salva**. Durante il salvataggio il controllo non si può modificare; se il salvataggio non riesce, la scelta torna al servizio di prima e compare un messaggio.',
          ],
        },
        {
          type: 'list',
          items: [
            'Ogni servizio ha la sua chiave. Le chiavi dei servizi non attivi restano salvate: puoi passare da un servizio all\'altro senza inserirle di nuovo.',
            'Dopo l\'applicazione la chiave non si legge più. Sotto il campo la pagina mostra solo **Presente** o **Non impostata**, le **ultime 4 cifre**, la data e l\'autore dell\'ultima modifica.',
            'Per sostituire la chiave applica una chiave nuova. Per toglierla premi **Rimuovi la chiave**: compare una conferma con **Rimuovi** e **Annulla**, e la rimozione vale subito, senza **Salva**. Finché non applichi una nuova chiave l\'assistente non usa quel servizio.',
            'Se l\'applicazione o la rimozione non riesce, sotto il campo compare un messaggio e la chiave resta com\'era.',
            'La chiave non compare mai nella cronologia delle impostazioni, nei log e nelle risposte del server.',
            'Se la chiave del servizio attivo manca o il servizio la rifiuta, la pagina lo dice e la chat risponde con un messaggio fisso. Inserisci una chiave valida.',
          ],
        },
        {
          type: 'warning',
          text: 'Cambiare servizio azzera il **Modello principale**, i **Modelli di riserva**, il **Livello di ragionamento** e i **fornitori** scelti. Se nella catena c\'è almeno un modello, salvato o scelto e non ancora salvato, compare la finestra **Cambiare servizio?**: dice quale servizio lasci, che i modelli, con il loro livello e i fornitori, verranno cancellati e che l\'assistente resta fermo finché non ne scegli uno. Con **Cambia servizio** confermi; con **Annulla** la scelta torna al servizio di prima e non si salva nulla. Senza modelli il cambio è immediato. Dopo il cambio scegli di nuovo il modello, perché un servizio non ha i modelli dell\'altro. Una richiesta già in corso finisce con le impostazioni con cui è partita.',
        },
      ],
    },
    {
      id: 'chain',
      title: 'Modelli: la catena',
      blocks: [
        {
          type: 'paragraph',
          text: 'Il riquadro **Modelli** è un\'unica lista ordinata: la **Catena dei modelli**. In prima posizione c\'è il **Modello principale** (etichetta **Principale**), poi le **Riserva 1**, **Riserva 2** e così via. Ogni **Modello di riserva** subentra solo se il modello prima non è disponibile (errore temporaneo del servizio). La lista ha da 1 a 5 modelli, dello stesso servizio, e il contatore accanto al titolo dice quanti ne hai (per esempio «3 di 5»). Il riquadro ha un solo **Salva** per tutta la catena.',
        },
        {
          type: 'steps',
          items: [
            'Per cambiare l\'ordine afferra la maniglia **Trascina per cambiare l\'ordine** con il mouse e spostala. Con la tastiera, porta il focus sulla maniglia, premi Spazio per sollevare la riga, sposta con le frecce su e giù, premi Spazio per lasciarla.',
            'Portare una riserva in prima posizione la rende il Modello principale.',
            'Per aggiungere un modello premi **Aggiungi un modello**: sotto la lista compare **Scegli un modello da aggiungere** con la stessa vista del servizio in uso (vedi **Scegliere un modello**). Un clic su un modello lo aggiunge in fondo alla catena e chiude la vista; **Chiudi** la chiude senza aggiungere nulla.',
            'Per togliere un modello premi la X della sua riga (**Togli il modello dalla catena**). L\'ultimo modello rimasto non si può togliere.',
            'Premi **Salva** per salvare la catena.',
          ],
        },
        {
          type: 'list',
          items: [
            'Ogni riga mostra la posizione, il nome del modello, il **Livello di ragionamento** e, con OpenRouter, il **Fornitore**. Un modello non più presente nel catalogo compare con il suo identificativo e la scritta «non nel catalogo».',
            'Il **Livello di ragionamento** è un menu che compare solo se il modello lo prevede, con i soli livelli che il modello ammette (**Massimo**, **Molto alto**, **Alto**, **Medio**, **Basso**, **Minimo**, **Nessuno**). Il livello che il modello usa di partenza è già scelto e porta l\'etichetta «predefinito»; se il modello non ha un livello di partenza (accade con i modelli Anthropic) e non ne hai scelto uno, il menu dice **Predefinito**. I token di ragionamento si pagano come token in uscita: li vedi nella pagina dei costi.',
            'I **Fornitori** esistono solo con OpenRouter. Il pulsante della riga dice la scelta: il nome del primo fornitore scelto e quanti altri ce ne sono (per esempio «DeepInfra +2»), oppure **Il più veloce al momento** quando non ne hai scelto alcuno (ogni richiesta va al fornitore con più token al secondo in quel momento). Premilo: sotto la riga si apre la tabella dei fornitori che servono quel modello, con **Fornitore**, **Latenza p50**, **Token/s p50**, **Disponibilità**, **Quantizzazione** e i prezzi. Ogni riga ha una **casella con la spunta** (**Scegli** seguito dal nome del fornitore), azionabile anche da tastiera: la spunta aggiunge il fornitore in fondo all\'elenco numerato che sta sopra la tabella, toglierla lo rimuove. Puoi scegliere più fornitori per lo stesso modello e decidere chi viene prima trascinandoli con la maniglia **Sposta il fornitore** o, da tastiera, con Spazio e le frecce; **Togli … dall\'elenco** rimuove un fornitore dall\'elenco. Se il primo non è disponibile subentrano gli altri scelti e poi gli altri fornitori ammessi. Per tornare a **Il più veloce al momento** con un gesto scegli la riga con questo nome sopra l\'elenco, senza togliere ogni spunta. L\'elenco ha un massimo di fornitori e non ammette doppioni. Il modello principale e ogni modello di riserva hanno il loro ordine. Un fornitore già salvato prima di questa novità è il primo del nuovo elenco. Latenza e token al secondo compaiono solo con una chiave OpenRouter applicata e sono valori degli ultimi 30 minuti. La tabella rispetta i criteri di **Instradamento**: non vedi i fornitori che non puoi usare, e dopo un cambio in **Instradamento** gli elenchi aperti si aggiornano da soli. Con **Richiedi il supporto degli strumenti** acceso la tabella mostra solo i fornitori che dichiarano gli strumenti e, se la riga ha un livello di ragionamento, anche il ragionamento: cambiando il livello l\'elenco cambia, e il salvataggio rifiuta un fornitore che non lo regge. Con Anthropic e OpenAI la riga non ha il fornitore.',
            'Un fornitore già scelto che le regole sui dati non ammettono più resta nell\'elenco con un avviso scritto, non solo colorato: **Non ammesso dalle regole sui dati**; **Politica sui dati non verificabile: potrebbe essere escluso** quando è attiva la sola **Raccolta dei dati: Non consentire**, perché OpenRouter non pubblica la politica del singolo fornitore; **Non più disponibile per questo modello** quando non serve più quel modello. Puoi tenerlo, spostarlo o toglierlo, e il salvataggio non è impedito. Se riapri le regole l\'avviso sparisce da solo. Un fornitore escluso dalle regole sui dati non riceve mai la richiesta, nemmeno se è il primo.',
            'Ogni posizione chiama il proprio modello con il proprio livello e il proprio fornitore: passando a una riserva, l\'assistente non porta con sé quelli del modello principale.',
            'Se il salvataggio è rifiutato, il messaggio compare sotto la riga della posizione interessata (per esempio una riserva che non accetta gli stessi tipi di allegato del modello principale); i rifiuti che riguardano tutta la lista (numero di modelli, durata massima del turno) compaiono sotto l\'elenco. Un modello già presente nella catena non si aggiunge due volte, e con la catena piena **Aggiungi un modello** è spento.',
            'L\'assistente passa alla riserva in caso di **guasto**: errore di rete, tempo scaduto, risposta 408, 429 o 5xx, servizio non disponibile, richiesta troppo lunga per il modello. Se il servizio **rifiuta la chiave** (401 o 403) il turno finisce con un messaggio fisso e la pagina mostra l\'errore; con altri errori 4xx non si passa alla riserva, perché una risposta sbagliata non è un guasto.',
            'Il passaggio riparte dall\'ultima chiamata al modello: gli strumenti già eseguiti, le scritture comprese, non si ripetono. La catena si ferma quando finisce il tempo massimo del turno. Il costo di ogni tentativo resta nella pagina dei costi, con il modello che ha risposto.',
            'Cambiare servizio svuota la catena (vedi **Servizio e chiavi**): dopo il salvataggio scegli di nuovo i modelli. Un modello che aggiungi a una posizione, o con cui ne sostituisci un altro, parte con il livello e il fornitore predefiniti; un modello già presente nella catena conserva i suoi.',
          ],
        },
      ],
    },
    {
      id: 'model',
      title: 'Scegliere un modello',
      blocks: [
        {
          type: 'list',
          items: [
            'La vista mostra i modelli del **servizio in uso**: sono elencati solo i modelli con chiamata di strumenti e uscita testo. Con OpenRouter vedi prima la griglia delle **famiglie**, con il numero di modelli e la data dell\'ultimo uscito. Un clic su una famiglia apre i suoi **modelli**, dal più recente; **Torna alle famiglie** riporta all\'elenco. Con Anthropic e OpenAI vedi una **sola griglia** con tutti i modelli (con Anthropic la colonna **Famiglia** dice se è Opus, Sonnet o Haiku).',
            'La **ricerca** sopra la griglia cerca in tutte le famiglie per nome, famiglia o id. Il clic su un modello lo aggiunge alla catena.',
            'Le colonne danno il **Rilascio** (la data di uscita), il **Contesto** (per esempio 128K o 1M), i **prezzi in dollari per milione di token** (ingresso, uscita, lettura da cache), gli **Ingressi** accettati (testo, documenti, immagini, audio) e l\'**Uscita**: un modello che produce anche immagini o audio compare lo stesso e la colonna dice cosa produce. Il controllo **Ordina per**, sopra la griglia, ordina per **Recenti** (predefinito) o per **Costo** (prezzo d\'ingresso più prezzo d\'uscita; i modelli senza prezzo vanno in fondo), e con OpenRouter anche per **Tendenza** e **Uso con strumenti**. Il clic sull\'intestazione di una colonna ordina per quella colonna.',
            'Le tabelle delle famiglie, dei modelli e dei fornitori hanno il pannello **Colonne**, sul bordo della tabella: mostra o nasconde le colonne e ne cambia l\'ordine. Nella tabella dei modelli le colonne meno usate sono nascoste di partenza (uscita massima, lettura da cache, livelli di ragionamento e, con OpenRouter, le colonne di uso); nelle famiglie e nei fornitori sono tutte visibili. La scelta è tua e ti segue su ogni browser e dispositivo: si ricorda alla visita successiva. La colonna del nome non si può nascondere. Le colonne dei prezzi sono sempre nel pannello, anche quando nessun modello ha quel prezzo: puoi aggiungerle da lì.',
            'Le colonne **Tendenza** e **Uso con strumenti (7 giorni)** esistono solo con OpenRouter e dicono quanto il modello è usato su OpenRouter: la tendenza è la posizione nella classifica settimanale (1 = il più usato), l\'uso sono i token consumati con chiamata di strumenti negli ultimi 7 giorni. L\'uso è un minimo: OpenRouter pubblica solo i modelli più usati di ogni giorno, quindi i giorni in cui un modello è fuori da quell\'elenco non sono contati, e i modelli che non vi compaiono mai mostrano «—». Si possono ordinare entrambe.',
            'Sotto la griglia dei modelli compare la fonte: **Fonte: OpenRouter (openrouter.ai/rankings), aggiornato al** una data. I dati si aggiornano una volta al giorno. Senza chiave OpenRouter, o se la classifica non risponde, le due colonne restano vuote e un testo lo spiega: il resto della pagina funziona.',
            'L\'elenco arriva da QNET2, che lo legge dal servizio con la chiave applicata e lo tiene per il tempo fissato in **Avanzate**. Se il servizio non risponde compare un messaggio e puoi riprovare più tardi. Un modello fuori dall\'elenco non si può salvare.',
            'Anthropic e OpenAI non hanno le colonne di uso. Prezzi, contesto, ingressi e livelli di ragionamento dei loro modelli vengono dal catalogo pubblico di OpenRouter (vedi **Prezzi dei modelli**).',
          ],
        },
      ],
    },
    {
      id: 'model-prices',
      title: 'Prezzi dei modelli',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con Anthropic e OpenAI i prezzi non si inseriscono: il prezzo di ogni modello arriva da solo dal **catalogo pubblico di OpenRouter**, in dollari per milione di token, e con quello l\'assistente calcola il costo di ogni risposta. Con OpenRouter attivo il costo è quello che OpenRouter comunica.',
        },
        {
          type: 'list',
          items: [
            'Il prezzo compare nelle colonne di prezzo della tabella dei modelli.',
            'Un modello che il catalogo pubblico non elenca non ha un prezzo: la tabella lo mostra comunque, ma non si può scegliere. Sotto la tabella una riga dice **Prezzo non disponibile, modelli non selezionabili**, seguita dai nomi.',
            'Un modello senza prezzo non entra nella catena: se lo hai già nella catena, il salvataggio è rifiutato con il messaggio «Il prezzo di … non è disponibile: scegli un altro modello» sotto la sua riga, e devi sostituirlo.',
            'I limiti di spesa contano anche questi costi.',
          ],
        },
      ],
    },
    {
      id: 'routing',
      title: 'Instradamento',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le tre impostazioni si salvano da sole, appena le cambi: il controllo non si può modificare durante il salvataggio e, se il salvataggio non riesce, torna al valore di prima con un messaggio. Le modifiche non salvate delle altre sezioni restano dove sono.',
        },
        {
          type: 'table',
          headers: ['Impostazione', 'Significato'],
          rows: [
            ['**Solo conservazione zero dei dati**', 'Le richieste arrivano solo a fornitori che non conservano i prompt.'],
            ['**Raccolta dei dati**', '"Non consentire" esclude i fornitori che usano i dati per l\'addestramento; i fornitori rimasti possono comunque conservarli.'],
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
          text: 'La sezione **Scritture** regola quante azioni l\'assistente può eseguire senza chiedere conferma e quante in un\'ora o in un giorno. Ha due riquadri distinti, perché la domanda e il divieto sono cose diverse. In ogni riquadro **Creazioni**, **Modifiche** ed **Eliminazioni** sono le intestazioni di colonna, scritte una volta sola.',
        },
        {
          type: 'table',
          headers: ['Riquadro', 'Che cosa regola'],
          rows: [
            ['**Quando chiedere conferma**', 'Le tre soglie **Senza conferma**, i **Minuti su cui contare** (di partenza 5) e le **Azioni massime in una sola conferma**. Fino a questi numeri, contati su quei minuti per ogni persona, l\'assistente scrive subito. Oltre, mostra un\'unica scheda di gruppo con un solo **Conferma** e aspetta. Con 0 chiede sempre. Il numero di minuti nel testo segue il campo.'],
            ['**Blocco di sicurezza**', 'Due righe: **Nell\'ultima ora** e **Nelle ultime 24 ore**. Oltre questi numeri l\'assistente non scrive più per quella persona, nemmeno con **Conferma**. Le due finestre sono mobili: contano gli ultimi 60 minuti e le ultime 24 ore, non l\'ora o il giorno di calendario.'],
          ],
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
          text: 'Le azioni dell\'assistente si contano a parte da quelle di ChatGPT e Claude della stessa persona, anche per il blocco di sicurezza.',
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
            'Nel gruppo **Messaggi** trovi, fra gli altri, tre parametri della ricerca nelle guide: **Caratteri della guida della pagina**, **Risultati della ricerca nelle guide** (da 1 a 20) e **Caratteri dei risultati della ricerca nelle guide** (da 500 a 100.000). Dicono quanta guida l\'assistente legge per rispondere a una domanda su come si usa QNET2.',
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
