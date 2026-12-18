import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'migrations',
  title: 'Migrazioni',
  summary: 'Il modulo Migrazioni importa nel gestionale i dati di un sistema esterno, di solito all’avvio: ruoli, utenti, società, sedi, referenti, prodotti, anagrafiche, opportunità, offerte e commesse. La migrazione dal QNet legacy è conclusa, quindi il modulo è **disattivato**.',
  sections: [
    {
      id: 'overview',
      title: 'Panoramica',
      blocks: [
        { type: 'note', text: 'Il modulo è **disattivato**: la migrazione dal QNet legacy è conclusa. La voce **Develop › Migrazioni** non compare nel menu e chi apre l’indirizzo della pagina torna alla dashboard. I dati già importati restano in QNet. Il modulo si riattiva solo dalla configurazione del server, su richiesta agli sviluppatori. Le istruzioni che seguono valgono quando il modulo è attivo.' },
        { type: 'paragraph', text: 'Il modulo si trova in **Develop › Migrazioni** ed è riservato al ruolo **super-admin**. Ogni **Sorgente** rappresenta un tipo di dato da importare: Ruoli, Utenti, Funzioni aziendali, Società aziendali, Società sedi, Sedi operative, Tipi di referente, Referenti, Fonti, Tag, Settori, Modelli di task, Aliquote IVA, Modalità di pagamento, Attributi, Categorie prodotto, Layout attributi, Prodotti, Prodotti di costo, Modelli email, Modelli documenti, Anagrafiche, Opportunità, Offerte, Commesse, Task, Configuratore commissioni, Richieste di acquisto (RDA), Ordini di acquisto (ODA), Conti finanziari, Fatture passive, Richieste proforma, Fatture attive, Incassi, Note e Segnatempo.' },
        { type: 'note', text: 'Le sorgenti con **— collega** nel nome non creano nuovi record: collegano tra loro record già importati, quindi vanno eseguite dopo le sorgenti di quei record. **Funzioni aziendali — collega responsabile e operatori** assegna responsabile e operatori alle funzioni aziendali (dopo **Utenti**). **Categorie prodotto — collega attributi** associa gli attributi alle categorie (dopo **Attributi** e **Categorie prodotto**). **Prodotti — collega fornitori** imposta il fornitore, cioè un\'anagrafica, sui prodotti importati (dopo **Prodotti** e **Anagrafiche**); un fornitore già scelto in QNet non viene sovrascritto.' },
        { type: 'note', text: 'Categorie prodotto, prodotti e prodotti di costo importati dal legacy servono solo allo **storico**. Il loro nome è preceduto da **[OLD]**, ad esempio **[OLD] ISO**, e le categorie arrivano **non attive**: spariscono, con il loro ramo e i loro prodotti, da tutti i campi di inserimento e modifica, ma restano su opportunità, offerte e commesse già importate e nei filtri delle griglie. Una categoria legacy non si unisce mai a una categoria di QNet con lo stesso nome: viene creata a parte. Le categorie legacy principali restano al primo livello dell\'albero, tutte non attive, come ogni categoria sotto di loro. Il ramo APL legacy si chiama **[OLD] APL** e i suoi prodotti restano lì. Ogni categoria legacy mantiene la sua funzione aziendale, **Formazione** e **APL** comprese: non esistono funzioni separate per lo storico. Le funzioni **Formazione** e **APL** vengono create all\'installazione e la sorgente **Funzioni aziendali** le riconosce per nome, anche scritte in maiuscolo (**FORMAZIONE**), invece di crearne una seconda.' },
        { type: 'note', text: 'La sorgente **Prodotti di costo** importa i costi del QNet legacy: articoli di magazzino, veicoli, attrezzature, note spese e livelli dei dipendenti (il costo orario usato dai costi dipendenti). Ogni voce diventa un prodotto **Utilizzabile come costo** (solo tab Costi dell\'offerta) sotto la categoria **[OLD] Costi**, non attiva come tutto il suo ramo, nelle sotto-categorie **[OLD] Articoli**, **[OLD] Veicoli**, **[OLD] Attrezzature**, **[OLD] Note spese** e **[OLD] Dipendenti**; un articolo finisce in una sotto-categoria di [OLD] Articoli col nome della sua categoria legacy. Targa, matricola, marca, modello, barcode, codice ministeriale e posizione di magazzino diventano attributi del prodotto. Per gli articoli il costo è il prezzo di acquisto legacy. Esegui prima **Aliquote IVA**, altrimenti l\'aliquota resta vuota con un avviso. Per le nuove offerte l\'installazione crea a parte la categoria attiva **Costi**, con le voci di costo legacy ripulite nelle sotto-categorie **Note spese** e **Articoli**: i costi delle offerte e delle commesse importate restano collegati ai prodotti [OLD].' },
        { type: 'note', text: 'Le sorgenti **Modelli email** e **Modelli documenti** importano i Modelli email e i Modelli documenti del QNet legacy, questi ultimi con tutti i loro file. Un nome già usato riceve un suffisso numerico; un file troppo grande o con un formato non ammesso viene saltato con un avviso, senza far fallire la riga.' },
        { type: 'note', text: 'La sorgente **Layout attributi** importa le sezioni della Commessa di tutte le card legacy (ISO, SOA, Sicurezza, Avvalimenti, GDPR, R&S, PAL, Finanza agevolata, Gare, Partnership sedi, Istruzione, Formazione GOL) e, per l\'Offerta, le "Info preliminari" dell\'opportunità legacy (ISO con i gruppi della sola norma della categoria e la tabella Sedi, SOA, Avvalimenti, GDPR, R&S, Gare, Partnership, Progetti, Istruzione). Il campo **Stato Lavorazione** riceve gli stati della famiglia (radice) della categoria. Una categoria riceve i campi (Commessa e Offerta) solo dalle card dei propri prodotti. Esegui prima **Attributi**, **Categorie prodotto** e **Categorie prodotto — collega attributi**: un layout che usa un campo non collegato alla categoria viene scartato. Un layout già presente non viene sovrascritto. I valori dei campi delle singole commesse arrivano con la sorgente **Commesse**; i campi Formazione GOL dell\'Offerta non vengono importati; le note libere delle Info preliminari vanno nelle note generali dell\'opportunità. I campi e i layout del ramo Formazione configurati in QNet non vengono modificati.' },
        { type: 'note', text: 'Un prodotto che nel legacy non ha categoria viene importato nella categoria **No categoria**, creata all’installazione con la funzione aziendale **No funzione aziendale**. Al primo prodotto importato la categoria diventa **non attiva**, come il resto del catalogo legacy: da lì puoi comunque spostare un prodotto nella categoria giusta. Grazie a quella funzione le offerte legacy che contengono questi prodotti si importano comunque. Nel legacy sono soprattutto sconti, prove e voci di servizio. Qui finisce anche il prodotto di una riga d\'offerta legacy **senza servizio** o con un **servizio cancellato**: si chiama **[OLD]** seguito dal titolo della riga (ad esempio **[OLD] Sconto a Lei riservato**) e prende prezzo e IVA della prima riga che lo usa. Le righe con lo stesso titolo, anche in offerte diverse, usano lo stesso prodotto. Le righe senza titolo di un servizio cancellato usano un prodotto per servizio, **[OLD] Servizio cancellato (id 123)**, che puoi rinominare. Il report dell\'import segnala ogni prodotto creato.' },
        { type: 'note', text: 'La sorgente **Utenti** riconosce gli utenti già presenti in QNet, ad esempio quelli creati all’installazione: prima per email, poi per nome e cognome tra gli utenti non ancora collegati al legacy. L’utente riconosciuto riceve l’id legacy, così le sorgenti successive lo collegano; si completano solo società e sede vuote e, se la persona non ne ha, i responsabili (**Risponde a**, anche più di uno, come nel legacy), mentre ruolo, password, email e contatti restano quelli di QNet. Se più utenti hanno lo stesso nome la riga fallisce con i nomi trovati; gli utenti non riconosciuti vengono creati. Un utente **attivo** non riconosciuto ha **[OLD]** davanti al nome, ad esempio **[OLD] Mario Rossi**: è un account del legacy, separato da quelli di QNet. Se una persona ha più utenti nel legacy, viene collegato per primo quello attivo.' },
        { type: 'note', text: 'Se l’installazione è configurata per il **solo abbinamento**, la sorgente **Utenti** collega gli utenti già presenti: l’utente riconosciuto riceve l’id legacy e nient’altro, cioè società, sede e responsabile non vengono completati. Gli utenti non riconosciuti vengono creati come nell’import completo ma sempre disattivati, con un avviso nel report. In questa modalità la sorgente **Funzioni aziendali — collega responsabile e operatori** non è disponibile: responsabili e operatori delle funzioni si gestiscono in QNet, quindi il pulsante **Importa questa sorgente** è disabilitato e **Importa tutto** la salta anche se è inclusa nell’ordine.' },
        { type: 'note', text: 'La sorgente **Modelli di task** importa modello, fasi, attività e sotto-attività. Un modello col titolo che contiene "non attivo" arriva disattivato. Un titolo già usato da un altro modello riceve il suffisso "(old_id N)". Una sotto-attività con un problema (padre inesistente, padre in un altro modello, ciclo) diventa un\'attività principale, con un avviso nel report. Ogni attività arriva con il suo **Stato lavorazione commessa** (esegui prima **Commesse — workflow**). Se rilanci l\'import, i modelli già importati ricevono gli stati che mancano; uno stato già scelto in QNet non viene sovrascritto, e un modello le cui attività sono cambiate in QNet non viene toccato, con un avviso.' },
        { type: 'note', text: 'La sorgente **Offerte — data accettazione** recupera dal legacy la data di accettazione delle offerte già importate, usata dalla colonna **Data accettazione** del **Report Vendite Agenti**. Esegui prima **Offerte**. La data viene scritta solo sulle offerte che oggi sono in uno stato vinto (chiuso con esito positivo) e non ne hanno ancora una: le altre vengono saltate e una data già presente non viene sovrascritta. Puoi rilanciarla: le date già scritte non cambiano.' },
      ],
    },
    {
      id: 'status-and-requirements',
      title: 'Cosa è migrato e cosa serve',
      blocks: [
        { type: 'paragraph', text: 'Il riquadro **Stato migrazione** elenca tutte le sorgenti divise per fase, nell’ordine in cui importarle, e indica quante sono già migrate. Ogni sorgente mostra il suo stato: **Migrata**, **Migrata con righe fallite**, **Ultimo import fallito**, **In corso** o **Non migrata**, con la data dell’import. Un import interrotto dal server, ad esempio perché ha superato il tempo massimo, compare come **Ultimo import fallito** e non resta **In corso**: puoi rilanciarlo, le righe già importate vengono saltate. Fai clic su una sorgente per selezionarla.' },
        { type: 'paragraph', text: 'Il riquadro **Cosa serve per migrare bene** spiega cosa richiede la sorgente selezionata ed elenca le sorgenti da importare prima, ciascuna con il suo stato. Una sorgente **Obbligatoria** che manca impedisce di importare le righe; una **Consigliata** che manca lascia vuoto il collegamento, con un avviso nel report. Se manca una sorgente obbligatoria, il riquadro lo segnala in rosso.' },
        { type: 'tip', text: 'Una sorgente resta **Migrata** anche se un import successivo fallisce: la data indica l’ultimo import completato.' },
      ],
    },
    {
      id: 'preview-step',
      title: 'Fase 1: controllo e anteprima',
      blocks: [
        { type: 'steps', items: ['Apri **Develop › Migrazioni**.', 'Nel campo **Sorgente** scegli il tipo di dati da importare, ad esempio **Utenti** o **Prodotti**.', 'Il riquadro **Template atteso** elenca i campi che QNet si aspetta dal sistema esterno.', 'Fai clic su **Mostra anteprima dati esterni**. Usa **Precedente** e **Successiva** per sfogliare i dati.'] },
        { type: 'note', text: 'In questa fase non viene creato nulla.' },
      ],
    },
    {
      id: 'import-step',
      title: 'Fase 2: importazione',
      blocks: [
        { type: 'steps', items: ['Dopo aver controllato l’anteprima, fai clic su **Importa questa sorgente**.', 'Leggi la finestra di conferma e fai clic su **Avvia import**.', 'Segui l’avanzamento. Alla fine vedi il riepilogo: **Righe totali**, **Creati**, **Saltati** e **Falliti**.', 'Controlla **Avvisi ed errori** per le righe con problemi.'] },
        { type: 'tip', text: 'L’import continua anche se chiudi la finestra. Le schede già importate vengono saltate, quindi puoi ripetere l’import senza creare doppioni. Per rileggere solo i record recenti vedi **Importare solo i record recenti**.' },
        { type: 'paragraph', text: 'Negli indirizzi il comune viene riconosciuto anche se nel QNet legacy è scritto in modo diverso (maiuscole, accenti, apostrofi, sigla della provincia in coda, CAP al posto del comune) e la provincia, la regione e lo stato mancanti vengono completati. Lo stato arriva per tutte le nazioni del legacy. Se il comune non si riconosce, l’indirizzo si importa senza comune, con un avviso.' },
      ],
    },
    {
      id: 'incremental-import',
      title: 'Importare solo i record recenti',
      blocks: [
        { type: 'paragraph', text: 'In **Importa questa sorgente** e in **Importa tutto** c’è il campo facoltativo **Importa solo i record creati o modificati dal**. Se lo lasci vuoto l’import è completo, come sempre. Se scegli un giorno vengono letti dal sistema esterno solo i record creati o modificati da quel giorno in poi; nel riepilogo compare **Dal gg/mm/aaaa**.' },
        { type: 'note', text: 'Di norma i record già migrati restano saltati: le modifiche fatte dopo a un record già importato non vengono riportate in QNet, a meno che tu spunti **Aggiorna anche i record già importati** (vedi la sezione dedicata). Le cancellazioni nel sistema esterno non vengono mai rilevate.' },
        { type: 'paragraph', text: 'Il filtro vale per tutte le sorgenti. Le poche tabelle di configurazione senza data di modifica vengono comunque lette per intero.' },
      ],
    },
    {
      id: 'update-existing',
      title: 'Aggiornare anche i record già importati',
      blocks: [
        { type: 'paragraph', text: 'Per le sorgenti **Commesse**, **Offerte** e **Opportunità** (e **Stati commessa**, vedi sotto) trovi la casella **Aggiorna anche i record già importati**, spenta di default. Spenta, un record già importato viene saltato. Accesa, QNet lo confronta con il sistema esterno e lo riallinea alle ultime modifiche. In **Importa tutto** la casella c’è sempre e vale solo per le sorgenti che la supportano; si può combinare con **Importa solo i record creati o modificati dal**. Nel riepilogo compaiono **Aggiorna record esistenti** e il contatore **Aggiornati**.' },
        { type: 'list', items: [
          '**Commesse**: titolo, date, descrizione, note, chiusura, responsabili, partecipanti, campi flessibili, fasi e pagamenti.',
          '**Offerte**: titolo, data, note, richiamo, supervisore, gestori, campi flessibili, stato e contratto.',
          '**Opportunità**: nome, date, valore, note, supervisore e gestori. Un gestore ancora presente su una sua offerta resta anche sull’opportunità.',
        ] },
        { type: 'paragraph', text: 'Non vengono mai aggiornati le **righe** e i **costi**, e non viene mai cancellato nulla: le fasi non vengono rimosse e un contratto non viene mai tolto.' },
        { type: 'note', text: 'Un record su cui qualcuno ha già lavorato in QNet (per esempio con attività registrate) viene lasciato com’è e segnalato nel report, così non si perdono le modifiche fatte a mano. Un record identico al sistema esterno conta come saltato.' },
        { type: 'paragraph', text: 'Lo stato della commessa si riallinea solo se importi anche la sorgente **Stati commessa** (oppure usi **Importa tutto**) con la casella accesa.' },
      ],
    },
    {
      id: 'operational-records',
      title: 'Anagrafiche, opportunità, offerte e commesse',
      blocks: [
        { type: 'paragraph', text: 'Le sorgenti **Anagrafiche**, **Opportunità**, **Offerte** e **Commesse** importano i dati operativi del QNet legacy. Vanno eseguite in quest’ordine e dopo **Utenti**, **Referenti**, **Fonti**, **Tag**, **Settori**, **Sedi operative**, **Categorie prodotto**, **Prodotti**, **Aliquote IVA**, **Modalità di pagamento** e **Società sedi**: ogni sorgente collega i record già importati dalle precedenti.' },
        { type: 'list', items: [
          '**Anagrafiche**: un cliente privato diventa una scheda persona fisica, gli altri una scheda azienda. La sede legale è l’indirizzo principale, le altre sedi legacy diventano indirizzi aggiuntivi. Le partite IVA segnaposto (0, 1, punto) non vengono importate. I tag legacy finiscono nel campo personalizzato **Tag** dell\'anagrafica: esegui prima la sorgente **Tag**; se il campo non è definito i tag non vengono importati e il report lo segnala.',
          '**Opportunità**: arrivano tutte quelle con un cliente. Le richieste di corso GOL senza cliente falliscono con il motivo. Un cliente può avere più opportunità aperte. Un’opportunità prende le categorie dei prodotti presenti nelle righe delle sue offerte; solo se le offerte non ne hanno, prende le categorie prodotto dell’opportunità legacy. Se rilanci l’import, le opportunità già importate senza categorie vengono completate (avviso "Missing product categories back-filled."); quelle che hanno già categorie non vengono toccate. Nelle **Note generali** arrivano le note legacy, le note riservate e il campo **Note** di ogni card delle Info preliminari, sotto il titolo della card. Se rilanci l’import, le opportunità già importate ricevono le note delle Info preliminari che mancano (avviso "Missing preliminary info notes back-filled.").',
          '**Offerte**: arrivano le offerte delle opportunità importate, con codice **QUO-** seguito dall’id legacy, le righe di ricavo, l’IVA e le provvigioni con percentuale o importo. Lo stato segue quello legacy: rifiutata diventa chiusa negativa; accettata o contrattualizzata diventa chiusa positiva e crea il contratto con lo stato e le date del legacy; accettata dal cliente va nel primo stato in attesa del workflow (o nel primo validato, se non ce ne sono). Un’offerta presentata segue la fase dell’opportunità legacy: Offerta inviata va in **In trattativa**, Da richiamare in **Da Richiamare**, Stand-by in **Rimandata** o **In Standby**, Persa in chiusa negativa; Attesa pro-forma e Accettato vanno in chiusa negativa se un’altra offerta della stessa opportunità è vinta, altrimenti in **In trattativa**; le altre restano aperte. Se il workflow dell’offerta non ha quello stato, l’import lo crea nel workflow come **[OLD] In trattativa**, **[OLD] Da Richiamare** o **[OLD] Stand-by** (una sola volta, prima degli stati di chiusura) e ci mette l’offerta: poi puoi spostare le offerte negli stati del workflow e rinominare o eliminare lo stato [OLD]. Per le offerte già importate rimaste aperte lo stesso spostamento si fa con il comando `quotes:realign-legacy-status`. Un’offerta chiusa nel legacy si chiude anche se nessuna sua riga è stata importata, con un avviso. Arrivano anche la **data offerta**, il **prossimo richiamo** (la data di richiamo dell’opportunità legacy) e i **costi**: ogni costo legacy (note spese e dipendenti, con quantità le ore e prezzo il costo orario) diventa una riga della tab Costi con il suo prodotto di costo (esegui prima **Prodotti di costo**), collegata alla riga di ricavo con lo stesso prodotto. Se il fornitore indicato nel legacy è diverso da quello del prodotto, o il prodotto non ne ha, ricevi un avviso e il fornitore non viene scritto. Un’offerta non può avere un cliente diverso da quello della sua opportunità: se nel legacy è diverso ricevi un avviso e l’offerta resta sul cliente dell’opportunità. Arrivano anche le **Informazioni aggiuntive**: i valori delle Info preliminari dell’opportunità legacy vanno su ogni sua offerta, solo nei campi previsti dalle categorie dei prodotti dell’offerta (esegui prima **Categorie prodotto — collega attributi**). Un campo non previsto, un valore non valido o un utente non importato vengono saltati con un avviso e l’offerta si importa comunque.',
          '**Commesse**: arrivano con codice **COM-** seguito dall’id legacy, le righe dell’offerta collegate, supervisori e partecipanti. Le commesse chiuse, annullate o disdette nel legacy arrivano chiuse forzatamente con il motivo. Arrivano anche i **campi flessibili** della commessa legacy (ISO con standard, certificati e verifiche ispettive, SOA, Sicurezza, Avvalimenti, GDPR, R&S, PAL, Gare, Partnership sedi, Istruzione, Formazione GOL con i dati dell’edizione del corso (nome, stato, date, ore, decreti e accrediti), e lo **Stato Lavorazione**; non arrivano più Proforma emessa, Totale commessa manuale e Comunicazioni Email Commerciale), con i valori come li mostra la scheda commessa legacy (per esempio una scelta vuota con il suo default, come Off Site o No), solo nei campi previsti dalle categorie delle righe della commessa: un campo non previsto, un valore non valido o un utente o un’anagrafica non importati vengono saltati con un avviso e la commessa si importa comunque. Stato pagamento, accordo di pagamento e insoluti arrivano invece su ogni riga della commessa. I **costi** del riquadro Offerta del legacy (note spese e dipendenti) arrivano come costi della commessa, nella tab Costi: ognuno una sola volta, sulla commessa che ha la riga del suo servizio e collegato a quella riga; un costo senza servizio, o di un servizio che nessuna commessa ha, va sulla prima commessa dell’offerta senza riga. Restano anche righe Costi dell’offerta, quindi preventivo e consuntivo partono uguali e poi si modificano separatamente. Una commessa legacy senza righe, o con una riga d’offerta non importata, fallisce con il motivo. I responsabili non sono obbligatori: una commessa senza responsabili si importa; un responsabile o un partecipante non importato (anche perché cancellato nel legacy) fa fallire la commessa con il motivo. Arrivano anche le **fasi** della commessa: le fasi legacy con lo stesso nome diventano una sola fase, chiusa solo se lo erano tutte, con la data e l’utente di chiusura del legacy (un utente non importato lascia la fase chiusa senza autore, con un avviso). Le fasi arrivano senza task: i task si importano con la sorgente **Task**. Solo le commesse importate da questo momento ricevono campi flessibili, fasi, dati di pagamento e costi: quelle già importate restano come sono.',
          '**Task**: si importa dopo Commesse (Utenti e Commesse sono obbligatori; conviene avere prima Anagrafiche, Referenti e Opportunità). Arrivano tutti i task legacy, aperti e completati, con sotto-task, assegnatari, osservatori, richiedente, creatore, tipo, categoria, priorità, importanza, stato, date e orari, stima, blocco e feedback di chiusura, la fase della commessa (per nome) e le ricorrenze attive con le occorrenze già generate. Un task di una commessa non importata, o con un utente non importato, fallisce con il motivo. Anagrafica, referente, opportunità o fase non trovati restano vuoti con un avviso; un sotto-task il cui padre non è importato diventa task principale, con un avviso; un task senza creatore nel legacy (né richiedente né assegnatari) arriva col creatore **Utente legacy**, un utente disattivato che si importa con la sorgente Utenti. Il flag Attività privata non viene importato (tutti i task arrivano non privati); i documenti non vengono importati con questa sorgente e le ore lavorate arrivano con la sorgente **Segnatempo**; le note arrivano con la sorgente **Note**. Ogni task porta lo **Stato lavorazione commessa** che aveva nel legacy (esegui prima **Commesse — workflow**): chiudendo il task, la commessa passa a quello stato e l\'avanzamento sale alla sua percentuale. L\'import non cambia la commessa. Se rilanci l\'import, i task già importati ricevono lo stato che manca; uno stato già presente non viene sovrascritto.',
          '**Commesse — modello di task**: si importa dopo Commesse e Modelli di task. Collega ogni commessa al Modello di task da cui sono nati i suoi task: il legacy non lo salva, lo ricava dai task generati da modello. Non crea task e non tocca una commessa che ha già un modello scelto in QNet (avviso nel report). Le commesse senza task da modello restano senza modello.',
        ] },
        { type: 'note', text: 'Durante questo import non partono notifiche né email e non vengono scritte voci nel registro attività. I documenti delle commesse non vengono importati; le note arrivano con la sorgente **Note** e i task con la sorgente **Task**. Nessun record viene scartato in silenzio: un’opportunità, un’offerta o una commessa che non si può importare, anche per una sola riga, compare tra le righe fallite con il motivo. Una riga già collegata a un’altra commessa resta sulla prima e per ogni commessa successiva viene aggiunta all’offerta una copia della riga, con le sue provvigioni: il totale dell’offerta cresce di conseguenza.' },
      ],
    },
    {
      id: 'purchase-requests',
      title: 'Contabilità: richieste di acquisto',
      blocks: [
        { type: 'paragraph', text: 'La sorgente **Richieste di acquisto (RDA)** è la prima della parte contabile e si importa dopo **Task**. Servono già importati **Utenti**, **Società aziendali**, **Società sedi**, **Sedi operative**, **Funzioni aziendali** e **Commesse**; conviene avere prima **Anagrafiche** (cliente e fornitore) e **Aliquote IVA**.' },
        { type: 'note', text: 'La sorgente **Conti finanziari** importa i conti bancari e la cassa del legacy (pagina **Conti finanziari**) con nome, IBAN, numero conto, indirizzo e note. Conviene eseguire prima **Società aziendali**: la società del conto è quella che nel legacy ha lo stesso IBAN tra le banche delle società, altrimenti quella citata nel nome del conto. Arrivano anche le banche delle società che nel legacy non hanno un conto, come conti bancari della loro società. Un IBAN non valido resta vuoto con un avviso; un conto già creato a mano con lo stesso IBAN viene collegato al conto legacy invece di essere duplicato. Le carte non vengono importate.' },
        { type: 'list', items: [
          'Arrivano tutte le RDA legacy, aperte e chiuse, con oggetto, data, priorità, richiedente, responsabile di funzione, creatore, società, sedi, funzione, commessa, cliente e i testi (note, termini di consegna, piano approvvigionamenti, prescrizioni, condizioni). Le note del controller legacy sono aggiunte in fondo alle note.',
          'Le **righe** arrivano con descrizione, fornitore, unità di misura, quantità, prezzo, aliquota IVA, motivo, stato e approvatore, insieme allo **storico dei cambi di stato**. Importi e totali sono ricalcolati da QNet.',
          'Una RDA legacy senza società o sede aziendale prende la sede dall’offerta della sua commessa e la società da quella sede.',
          'Una RDA chiusa nel legacy arriva chiusa con chi l’ha chiusa, la data e il motivo. Una RDA aperta con tutte le righe ricevute, rifiutate o in stand by arriva chiusa, come farebbe QNet, con l’autore e la data dell’ultimo cambio di stato.',
          'Una RDA con un utente, una società, una sede, una funzione o una commessa non importati fallisce con il motivo. Cliente, fornitore, aliquota e unità di misura non trovati restano vuoti con un avviso: per tenere le unità “confezioni” e “metri cubi” crea prima, in **Unità di misura**, i codici **package** e **cubic_metre**.',
        ] },
        { type: 'note', text: 'Non partono notifiche e non vengono scritte voci nel registro attività. Gli allegati delle RDA non vengono importati. Le righe ordinate o ricevute ricevono l’ODA collegato quando si importano gli ordini di acquisto.' },
      ],
    },
    {
      id: 'purchase-orders',
      title: 'Contabilità: ordini di acquisto',
      blocks: [
        { type: 'paragraph', text: 'La sorgente **Ordini di acquisto (ODA)** si importa dopo **Richieste di acquisto (RDA)** e prima delle fatture passive, che si collegano agli ODA. Servono già importati **Utenti**, **Società aziendali**, **Società sedi** e **Anagrafiche** (il fornitore è obbligatorio); conviene avere prima **Sedi operative**, **Modalità di pagamento**, **Aliquote IVA**, **Commesse** e **Richieste di acquisto (RDA)**.' },
        { type: 'list', items: [
          'Arrivano tutti gli ODA legacy, anche quelli già convertiti in fattura passiva, con data, descrizione, note, fornitore, cliente, società, sede aziendale e operativa, pagamento, fruitore interno, note sui settori, stato e creatore. L’indicazione di estrema urgenza è aggiunta in fondo alle note.',
          'Le **righe** arrivano con descrizione, tipologia di costo (il tipo ODA legacy: Collaboratori, Fitti, Utenze o Altro), quantità, prezzo, aliquota IVA e commessa. Importi e totali sono ricalcolati da QNet. La commessa dell’ODA è quella comune a tutte le righe.',
          'Una riga collegata a una RDA importata la richiama: la riga RDA mostra il codice dell’ODA. Se più righe ODA citano la stessa riga RDA (per esempio le copie mensili), resta collegata solo la prima.',
          'Ogni ODA tiene il suo **numero** legacy. Se la società l’ha già usato nello stesso anno, l’ODA riceve il primo numero libero dopo il più alto, con un avviso e il numero e il protocollo legacy nelle note. Il contatore dei nuovi ODA riparte dal numero più alto importato.',
          'Un ODA **evaso** arriva con un ricevimento di tutte le quantità, datato all’ultimo aggiornamento legacy. Uno **parzialmente evaso** arriva senza ricevimenti, con un avviso.',
          'Un ODA con fornitore, società, sede aziendale o creatore non importati, o con una tipologia di costo che non esiste, fallisce con il motivo. Cliente, sede operativa, pagamento, aliquota, commessa e riga RDA non trovati restano vuoti, con un avviso.',
        ] },
        { type: 'note', text: 'Non partono notifiche e non vengono scritte voci nel registro attività. Gli allegati non vengono importati. Numero, data, scadenze e pagamento della fattura arrivano con la sorgente **Fatture passive**; un ODA già convertito in fattura passiva porta gli importi ordinati.' },
      ],
    },
    {
      id: 'purchase-invoices',
      title: 'Contabilità: fatture passive',
      blocks: [
        { type: 'paragraph', text: 'La sorgente **Fatture passive** si importa dopo **Ordini di acquisto (ODA)**: nel legacy una fattura passiva (FTP) è lo stesso documento del suo ODA, quindi in QNet diventa una fattura collegata a quell’ODA. Servono già importati **Utenti**, **Società aziendali**, **Società sedi**, **Anagrafiche**, **Modalità di pagamento** e **Ordini di acquisto (ODA)**.' },
        { type: 'list', items: [
          'Le FTP con lo stesso fornitore, numero, anno e società diventano **una sola fattura**, collegata a tutti i loro ODA: per esempio una fattura del fornitore registrata nel legacy su più ODA.',
          'Le righe fatturano le righe dei loro ODA, con gli importi fatturati; l’ODA mantiene gli importi ordinati. Importi e totali sono ricalcolati da QNet.',
          'Le **scadenze** arrivano dal legacy, in ordine di data; se la loro somma non coincide con il totale, l’ultima viene corretta, con un avviso. Una fattura senza scadenze riceve quelle della sua modalità di pagamento.',
          'Una fattura **Pagata** nel legacy arriva con tutte le scadenze pagate, alla data dell’ultimo aggiornamento legacy e senza conto, con un avviso.',
          'Come in QNet, la fattura registra il **ricevimento** di ciò che fattura, anche su un ODA ancora in bozza, che diventa evaso.',
          'Una fattura con totale zero, con un numero già usato dallo stesso fornitore nell’anno, o con fornitore, società, sede aziendale, modalità di pagamento, creatore o ODA non importati fallisce con il motivo.',
        ] },
        { type: 'note', text: 'Non partono notifiche e non vengono scritte voci nel registro attività. Le scadenze degli ODA non ancora fatturati, lo stato “Validata da pagare” e gli allegati non vengono importati.' },
      ],
    },
    {
      id: 'active-invoices',
      title: 'Contabilità: richieste proforma e fatture attive',
      blocks: [
        { type: 'paragraph', text: 'Le sorgenti **Richieste proforma** e **Fatture attive** importano il ciclo attivo del legacy, in quest’ordine: la richiesta di emissione nasce dalla commessa, il documento si collega alla sua richiesta. Servono già importati **Utenti**, **Società aziendali**, **Anagrafiche**, **Modalità di pagamento**, **Aliquote IVA**, **Offerte** e **Commesse**; conviene avere prima anche **Prodotti** e **Conti finanziari**.' },
        { type: 'list', items: [
          '**Richieste proforma**: arrivano tutte, evase e da evadere, con tipo (consulenza o ente), ente, nota, assegnatario e richiedente; la modalità di pagamento è quella dell’offerta.',
          '**Fatture attive**: le proforma clienti arrivano con il loro numero legacy; quelle con il numero della fattura esterna (Fatture in Cloud) arrivano come **fatture**, con numero e data esterni. Le **proforma ente** arrivano intestate all’ente, con una riga che riporta l’imponibile, e ricevono il primo numero libero dopo l’ultimo dell’anno.',
          'Arrivano righe (con prodotto e riga d’offerta), scadenze e gli **incassi** registrati sulle scadenze legacy. Importi e totali sono ricalcolati da QNet; se la somma delle scadenze non torna, l’ultima viene corretta, con un avviso.',
          'Ogni documento si collega alla richiesta proforma da cui è nato, che diventa evasa. Il conto del documento è quello della sua banca legacy; un documento senza banca nel legacy resta senza conto.',
          'Un documento con totale zero o negativo, con una riga senza aliquota IVA, o con società, cliente, modalità di pagamento o creatore non importati fallisce con il motivo.',
        ] },
        { type: 'paragraph', text: 'La sorgente **Incassi** si importa dopo **Fatture attive** e porta tutte le registrazioni di incasso del legacy, senza filtri. Quelle già riportate sulle scadenze vengono saltate; quelle che mancano vengono registrate sulle rate aperte, alla data della registrazione, e maturano le provvigioni (un incasso parziale lascia il residuo su una nuova rata). Una registrazione senza documento collegato, o su un documento cancellato o non importato, fallisce con il motivo; un incasso oltre il residuo del documento viene limitato al residuo, con un avviso.' },
        { type: 'note', text: 'Non partono notifiche e non vengono scritte voci nel registro attività. Allegati, tag e conto dell’incasso non vengono importati.' },
        { type: 'note', text: 'Nelle sorgenti contabili nessun record legacy viene scartato in silenzio: righe, cambi di stato e scadenze il cui documento non esiste più nel legacy, e le scadenze degli ODA non fatturati, compaiono tra le righe fallite con il motivo, dopo i documenti.' },
      ],
    },
    {
      id: 'notes',
      title: 'Note',
      blocks: [
        { type: 'paragraph', text: 'La sorgente **Note** si importa dopo i moduli, prima dei **Segnatempo**, e porta in un solo passaggio le note, le **chiamate** e gli **appuntamenti** scritti a mano nel legacy su **commesse**, **opportunità**, **task**, **anagrafiche**, **referenti** e **RDA**. Servono già importati **Utenti** e **Commesse**; conviene avere prima anche gli altri moduli.' },
        { type: 'list', items: [
          'Ogni nota arriva sul suo record con autore, data, testo, **menzioni** e immagini; una nota modificata nel legacy risulta modificata. Chiamate e appuntamenti hanno in testa la scritta **Chiamata** o **Appuntamento**.',
          'Le **risposte** si agganciano alla nota iniziale del loro thread, anche quando nel legacy rispondevano a un’altra risposta. Una risposta a una voce automatica (cambio stato, documento caricato) diventa una nota con quella voce citata in testa.',
          'Un autore cancellato nel legacy diventa **Utente legacy**; la menzione di un utente non importato resta come testo, con un avviso.',
          'Una nota su un record non importato o cancellato nel legacy, con un autore non importato o in risposta a una nota non importata fallisce con il motivo. Le note fallite perché il loro record non era ancora importato arrivano rilanciando la sorgente.',
        ] },
        { type: 'note', text: 'Non partono notifiche, nemmeno agli utenti menzionati, e non vengono scritte voci nel registro attività. Le email inviate e le voci automatiche del legacy non vengono importate.' },
      ],
    },
    {
      id: 'attachments',
      title: 'Documenti',
      blocks: [
        { type: 'paragraph', text: 'La sorgente **Documenti** si importa insieme a **Note**, dopo i moduli, e porta i documenti allegati del vecchio QNet a **commesse**, **opportunità** (anche i documenti dei lead: se il lead non ha opportunità vanno sull’anagrafica cliente), **task**, **RDA** (testata e righe), **ODA** (solo i documenti propri, non le copie dei documenti RDA) e **anagrafiche** (documenti anagrafica e documenti cliente da modello). Servono già importate le **Commesse**; conviene avere prima anche **Utenti**, **Opportunità**, **Task**, **Anagrafiche**, **RDA** e **ODA**.' },
        { type: 'list', items: [
          'Il file **non viene copiato**: QNet conserva il collegamento e lo apre dal vecchio QNet. Per questo l’amministratore deve aver configurato l’indirizzo dei file del vecchio QNet; senza, la sorgente non è disponibile.',
          'Un documento il cui record non è importato, o il cui file manca nel vecchio QNet, fallisce con il motivo. Un caricatore non importato resta vuoto, con un avviso.',
          'I formati non ammessi da QNet (per esempio rar, msg) si possono solo scaricare, non vedere in anteprima.',
          'Se rilanci la sorgente, i documenti già importati vengono saltati.',
        ] },
        { type: 'note', text: 'Non vengono importati gli allegati delle email, le FAQ, i ticket, la visibilità e la tipologia dei documenti del vecchio QNet, né le categorie e le scadenze dei documenti cliente da modello. Nella sezione **Documenti** di un record i documenti migrati compaiono come gli altri, ma **Anteprima** e **Scarica** passano da QNet e richiedono che il vecchio QNet sia raggiungibile.' },
      ],
    },
    {
      id: 'time-entries',
      title: 'Segnatempo',
      blocks: [
        { type: 'paragraph', text: 'Le sorgenti **Segnatempo** e **Segnatempo — note di giornata** si importano per ultime e portano tutto lo storico dei segnatempo del legacy nel modulo **Segnatempo**. Servono già importati gli **Utenti**; conviene avere prima anche **Anagrafiche**, **Opportunità**, **Commesse** e **Task**.' },
        { type: 'list', items: [
          'Ogni intervallo legacy diventa un segnatempo con utente, data, tipo, orari, durata e note: la nota della giornata e quella dell’intervallo finiscono insieme nel campo note.',
          'Con un **task** importato, titolo, anagrafica, opportunità, commessa e fase vengono dal task, come quando si inserisce un segnatempo in QNet. Senza task, l’anagrafica è il cliente della commessa o dell’opportunità e la fase si cerca per nome tra le fasi della commessa.',
          'Un task, una commessa, un’opportunità, un’anagrafica o una fase non importati restano vuoti, con un avviso: il segnatempo si importa comunque.',
          'Falliscono con il motivo i segnatempo di un utente non importato, con durata zero, con l’ora di fine prima dell’ora di inizio o con il timer ancora aperto, e le giornate senza intervalli.',
          'Se l’utente ha già segnatempo inseriti in QNet nella stessa data, il segnatempo legacy si importa comunque, con un avviso: controlla eventuali doppioni.',
          'Le **note di giornata** arrivano in testo semplice. Se in QNet c’è già una nota per lo stesso utente e la stessa data, resta il testo di QNet, con un avviso.',
        ] },
        { type: 'note', text: 'Non partono notifiche, non vengono scritte voci nel registro attività e le note dei segnatempo non vengono aggiunte alle commesse. Se rilanci le sorgenti, i segnatempo e le note già importati vengono saltati. Orari di lavoro e pausa pranzo del legacy non vengono importati.' },
      ],
    },
    {
      id: 'mass-import',
      title: 'Importare tutto insieme',
      blocks: [
        { type: 'steps', items: ['Fai clic su **Configura ordine**.', 'Scegli le sorgenti da includere (con **Seleziona tutto** e **Deseleziona tutto** le includi o le escludi tutte in un clic), trascinale nell’ordine giusto e fai clic su **Salva ordine**.', 'Fai clic su **Importa tutto** e poi su **Avvia import**.'] },
        { type: 'paragraph', text: 'Le sorgenti vengono importate una dopo l’altra; la data facoltativa vale per tutte. Se una fallisce, l’import si ferma e le successive risultano **Non eseguita**.' },
        { type: 'tip', text: 'Metti prima i dati da cui dipendono gli altri: i ruoli prima degli utenti, le società prima delle sedi.' },
      ],
    },
  ],
}

export default guide
