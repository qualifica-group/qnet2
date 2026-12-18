import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'request-statistics',
  title: 'Statistiche Gestione Richieste',
  summary:
    'Statistiche Gestione Richieste mostra l\'andamento del lavoro sulle richieste in un periodo scelto, con indicatori e confronto sul periodo precedente, mappa per categoria, classifica operatori, vista per persona ed esportazione CSV/Excel.',
  sections: [
    {
      id: 'statistics-access',
      title: 'Chi può usare le statistiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le statistiche mostrano l\'andamento del lavoro sulle richieste in un periodo scelto, a schermo o in un file CSV/Excel. Pagina e file usano gli stessi filtri e gli stessi calcoli, quindi i numeri coincidono.',
        },
        {
          type: 'paragraph',
          text: 'I numeri delle statistiche a schermo si aggiornano entro pochi secondi dalle modifiche degli altri utenti; il file CSV è invece sempre calcolato al momento in cui lo generi.',
        },
        {
          type: 'paragraph',
          text: "**GA2** è il Gestore account di livello 2, cioè l'operatore che lavora la richiesta. Nelle statistiche ogni valore per operatore si riferisce al GA2 attuale della richiesta, non a chi ha materialmente eseguito l'operazione.",
        },
        {
          type: 'list',
          items: [
            "Serve il permesso **Statistiche Gestione Richieste › Visualizza**, che si assegna in **Configurazione › Sistema › Ruoli**: senza, la voce di menu non compare e la pagina mostra l'accesso negato.",
            "Ognuno vede solo le richieste che vede già nell'elenco: con **Visualizza tutti** tutte; altrimenti quelle di cui è GA2, più quelle delle proprie sedi con **Visualizza per sede**.",
            'I filtri possono solo restringere questa visibilità, mai allargarla.',
            'Per scegliere quali stati contano le colonne serve anche **Statistiche Gestione Richieste › Modifica** (vedi "Scegliere gli stati delle colonne").',
          ],
        },
      ],
    },
    {
      id: 'statistics-panel',
      title: 'Leggere la pagina delle statistiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Apri **Statistiche › Statistiche Gestione Richieste**: la pagina mostra subito le statistiche, non serve aprirle.',
        },
        {
          type: 'note',
          text: "Il browser ricorda gli ultimi filtri applicati, la vista scelta e l'ultima scheda aperta.",
        },
        {
          type: 'table',
          headers: ['Parte', 'Contenuto'],
          rows: [
            [
              'Periodo',
              'In alto a sinistra: **Oggi**, **Ieri**, **Ultimi 7 giorni** (oggi compreso), **Questo mese** (dal giorno 1 a oggi), **Mese scorso** e **Tutto** (nessun limite di date) si applicano con un clic e cambiano solo le date. **Personalizzato** apre il pannello Filtri per scegliere date qualsiasi ed è evidenziato quando le date applicate non corrispondono a nessuna scelta rapida.',
            ],
            ['Genera report, Filtri salvati e Filtri', 'In alto a destra: il file CSV/Excel, i filtri salvati con un nome e il pannello con tutti gli altri filtri.'],
            [
              'Filtri applicati',
              'Un riquadro per Periodo, Categorie, Sedi, Operatori, Righe: colorato se restringe i dati, neutro se vale "tutto".',
            ],
            [
              'Vista',
              'In alto, accanto ai periodi: **Per categoria** (valore iniziale) mostra le schede descritte sotto; **Per persona** mostra un\'unica tabella con una riga per operatore (vedi "Statistiche per persona"). La vista decide anche la forma del file di **Genera report**.',
            ],
            ['Schede', "**Panoramica**, poi le categorie selezionate che stanno nella riga, prima le preferite; le altre sono nel menu **Altre (N)** (la stella quando stanno tutte nella riga), con la ricerca, le preferite e il filtro **Categorie madri**. La categoria aperta resta sempre visibile nella riga."],
          ],
        },
        {
          type: 'table',
          headers: ['Scheda', 'Contenuto'],
          rows: [
            [
              'Panoramica › Totale complessivo',
              "Una casella per colonna, su tutte le categorie selezionate insieme: una richiesta presente in più categorie conta una volta sola. Sotto il numero una barra colorata mostra quanto pesa ogni categoria (passa il mouse per nome, valore e percentuale); la ripartizione è calcolata sulla somma delle categorie, che può superare il totale complessivo.",
            ],
            [
              'Panoramica › Mappa categorie × indicatori',
              "Una riga per categoria, una colonna per indicatore: più il colore è intenso, più il valore è alto rispetto alle altre categorie per quell'indicatore. \"—\" indica una colonna non configurata per la categoria. Clicca una categoria per aprirne la scheda.",
            ],
            [
              'Scheda categoria',
              'Una casella per ogni colonna configurata per la categoria (zeri compresi), il grafico **Profilo indicatori** con i totali delle colonne e la **Classifica operatori**. Con Righe = Solo totale la classifica non compare; con Solo operatori non compare il Profilo indicatori.',
            ],
            [
              'Classifica operatori',
              "Una riga per operatore GA2 e una colonna per indicatore, con una barra proporzionale al valore più alto della colonna. Si apre ordinata sulla prima colonna, dal valore più alto; clicca un'intestazione per ordinare, un secondo clic inverte l'ordine. Ogni indicatore ha un suo colore, segnato dal pallino nell'intestazione. Valori e barre sono neutri: prendono un colore solo con la **Formattazione condizionale**; gli zeri restano grigi. I primi tre hanno il podio, se il valore è maggiore di zero; Non assegnato resta sempre in fondo, senza posizione.",
            ],
            [
              'Statistiche per persona',
              "Nella vista **Per persona**: una riga per operatore GA2 e, per ogni categoria selezionata, tante colonne quante sono le sue colonne configurate (in alto il nome della categoria, sotto quello della colonna, per esempio APL › N. Telefonate Effettuate e APL - Apprendistato › N. Telefonate Effettuate). Una sottocategoria porta davanti il nome delle sue categorie madri (APL - Orientamento specialistico); se il nome la contiene già (GOL - Campania) non viene ripetuto. Si apre in ordine alfabetico; clicca un'intestazione per ordinare, un secondo clic inverte l'ordine. Uno 0 indica che l'operatore non ha valori in quella categoria; il dettaglio per stato funziona come nella Classifica operatori. Non assegnato resta in fondo. Con Righe = Solo totale la vista è vuota. Con molte categorie la tabella scorre in orizzontale e il nome dell'operatore resta fisso a sinistra.",
            ],
          ],
        },
        {
          type: 'paragraph',
          text: '**Variazione rispetto al periodo precedente.** Se Dal e Al sono entrambi compilati, ogni casella mostra la variazione percentuale rispetto al periodo precedente della stessa durata (per Ultimi 7 giorni, i 7 giorni prima), con tutti gli altri filtri uguali. Verde = miglioramento, rosso = peggioramento; **Nuovo** = nel periodo precedente il valore era 0. Passa il mouse sulla variazione per leggere il valore del periodo precedente.',
        },
        {
          type: 'note',
          text: 'Le colonne "non gestiti" (Richiami e Nuovi contatti non gestiti) hanno l\'icona ambra: sono numeri da far scendere, quindi per loro un aumento è rosso e un calo è verde.',
        },
        {
          type: 'paragraph',
          text: '**Dettaglio per stato.** Nelle caselle il numero è sottolineato a puntini: passa il mouse sopra (o selezionalo con Tab) per vedere come si divide tra gli stati di lavorazione attuali delle richieste, dal più numeroso (per N. Telefonate Effettuate: le telefonate secondo lo stato della richiesta). Lo stesso dettaglio c\'è nella **Classifica operatori**, sul numero di ogni operatore. Non c\'è per Aziende inserite (conta aziende, non richieste) né per le colonne Aule, che valgono 0.',
        },
        {
          type: 'table',
          headers: ['Pagina', 'File CSV/Excel'],
          rows: [
            ['Si aggiorna subito', 'Viene preparato e poi scaricato'],
            ['Ha il Totale complessivo', 'Non ha una riga di totale generale'],
            ['Valori per operatore nella Classifica operatori', 'Una riga per ogni operatore'],
            [
              'Solo le colonne configurate di ogni categoria',
              'Tutte le colonne usate da almeno una categoria selezionata',
            ],
            ['Variazione sul periodo precedente', 'Solo i valori del periodo scelto'],
          ],
        },
      ],
    },
    {
      id: 'statistics-favorites',
      title: 'Categorie preferite e categorie madri',
      blocks: [
        {
          type: 'paragraph',
          text: "Come in Gestione Richieste, puoi segnare come **preferite** le categorie che consulti più spesso, per trovarle subito nella riga delle schede. Apri il menu a destra delle schede (**Altre (N)**, oppure la stella quando tutte le schede stanno nella riga).",
        },
        {
          type: 'table',
          headers: ['Comando', 'Cosa fa'],
          rows: [
            ['Stella accanto a una categoria', 'Aggiunge o toglie la categoria dalle preferite. Le preferite compaiono per prime nella riga e in un gruppo **Preferite** in cima al menu.'],
            ['**Seleziona tutte** / **Deseleziona tutte**', 'Aggiunge alle preferite o toglie tutte le categorie elencate nel menu; le preferite di categorie che ora non sono tra quelle selezionate nei filtri restano.'],
            ['**Mostra solo preferite**', 'La riga mostra solo le preferite (più la categoria aperta). Si attiva dopo aver scelto almeno una preferita.'],
            ['**Categorie madri**', 'La riga e il menu mostrano solo le categorie principali, senza sottocategorie; spento (valore iniziale) mostra tutte le categorie, sottocategorie comprese. Una sottocategoria aperta resta visibile.'],
          ],
        },
        {
          type: 'note',
          text: "Le preferite e **Mostra solo preferite** sono salvate sul tuo account e sono separate da quelle di Gestione Richieste; **Categorie madri** è ricordato dal browser. Questi comandi cambiano solo le schede visibili: la Panoramica, i numeri e il pannello Filtri restano uguali.",
        },
      ],
    },
    {
      id: 'statistics-filters',
      title: 'I filtri delle statistiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le scelte rapide del periodo cambiano solo le date. Per tutto il resto clicca **Filtri** (o **Personalizzato**) per aprire il pannello **Filtri report e statistiche**: modifica i valori e premi **Applica** (o **Annulla**). **Azzera filtri** riporta i valori iniziali (Dal vuoto e Al oggi, tutte le categorie, sedi e operatori, modalità Tutto): la modifica vale solo dopo **Applica**. Gli stessi filtri valgono per grafici e file.',
        },
        {
          type: 'table',
          headers: ['Filtro', 'Cosa fa', 'Valore predefinito'],
          rows: [
            ['Dal / Al', 'Periodo considerato, giorni inclusi per intero. Si può lasciare vuoto uno dei due campi o entrambi: solo Al = tutto fino a quella data; solo Dal = tutto da quella data in poi; entrambi vuoti = nessun limite di date.', 'Dal vuoto (dall’inizio dello storico), Al oggi'],
            ['Categorie', 'Quali categorie includere.', 'Tutte'],
            ['Sedi', 'Limita agli operatori di quelle sedi.', 'Tutte'],
            ['Operatori', 'Limita a certi operatori GA2.', 'Tutti'],
            ['Righe da includere', 'Solo totale, Solo operatori o Tutto.', 'Tutto'],
          ],
        },
        {
          type: 'note',
          text: 'Se sono compilati entrambi, Al non può precedere Dal. La data usata cambia da colonna a colonna (vedi la tabella delle colonne). N. Richiami non gestiti, N. Nuovi contatti non gestiti e N. Potenziali associati ignorano il periodo e guardano alla situazione di oggi; le loro versioni "(nel periodo selezionato)" lo usano.',
        },
        {
          type: 'list',
          items: [
            'Primo clic su una categoria con sottocategorie: selezioni solo la categoria.',
            'Secondo clic: aggiungi anche tutte le sottocategorie.',
            'Terzo clic: togli categoria e sottocategorie.',
          ],
        },
        {
          type: 'note',
          text: "Anche selezionando solo la categoria superiore, la sua riga conta già le richieste delle sottocategorie. Serve almeno una categoria; **Seleziona tutto** seleziona o toglie l'intero elenco.",
        },
        {
          type: 'paragraph',
          text: 'Sedi e Operatori compaiono solo con Solo operatori o Tutto. La sede di una richiesta, qui, è la sede del suo operatore GA2, non la sede operativa della richiesta; filtrando per sede le richieste senza operatore restano escluse.',
        },
        {
          type: 'warning',
          text: 'Con Solo totale i filtri Sedi e Operatori non si applicano: il totale comprende tutti. Le scelte restano memorizzate per quando cambi modalità.',
        },
      ],
    },
    {
      id: 'statistics-saved-filters',
      title: 'Filtri salvati',
      blocks: [
        {
          type: 'paragraph',
          text: "Come nelle tabelle, una selezione di filtri si salva con un nome e si richiama con un clic: ad esempio un filtro \"Mario\" con l'operatore Mario e solo le categorie da guardare per lui. Il menu **Filtri salvati** è in alto a destra, accanto a Genera report; il numero accanto indica quanti filtri hai a disposizione.",
        },
        {
          type: 'steps',
          items: [
            'Applica i filtri che vuoi salvare (pannello **Filtri**: categorie, sedi, operatori, righe).',
            'Apri **Filtri salvati** e scrivi un nome in fondo al menu (massimo 80 caratteri, diverso dagli altri tuoi filtri).',
            'Scegli **Privata** (solo tu), **Tutti** (tutti gli utenti delle statistiche) o **Persone** (solo i colleghi che scegli in **Destinatari**) e premi **Salva vista**.',
          ],
        },
        {
          type: 'table',
          headers: ['Azione', 'Come'],
          rows: [
            ['Applicare un filtro', 'Clic sul nome. Cambiano categorie, sedi, operatori e righe; il periodo e la vista restano quelli scelti. Il filtro uguale alla selezione applicata ha il segno di spunta.'],
            ['Eliminare un filtro', "Cestino accanto al nome (solo sui tuoi filtri), poi conferma. Per modificarne uno, applicalo, cambia i filtri, salvalo con un nuovo nome ed elimina il vecchio."],
            ['Filtri degli altri', 'Nel gruppo **Condivise**, con il nome di chi li ha condivisi: quelli condivisi con tutti e quelli condivisi proprio con te. Si applicano ma non si eliminano.'],
            ['Destinatari', 'Accanto a un tuo filtro condiviso con persone compare quante sono; passa il mouse per vedere i nomi. Per cambiarli salva di nuovo il filtro con le persone giuste ed elimina il vecchio.'],
          ],
        },
        {
          type: 'note',
          text: 'Il periodo non si salva: un filtro vale per qualsiasi periodo. Se nel filtro "tutti gli operatori" o "tutte le sedi" erano selezionati, comprende anche quelli aggiunti dopo. Operatori, sedi o categorie che non vedi con i tuoi permessi vengono ignorati; se non ne resta nessuno si usano tutti.',
        },
        {
          type: 'warning',
          text: "Per condividere un filtro serve il permesso **Filtri salvati - Pubblica filtri condivisi**, lo stesso delle tabelle: senza, le opzioni Tutti e Persone non compaiono.",
        },
      ],
    },
    {
      id: 'statistics-report-structure',
      title: 'Struttura del report',
      blocks: [
        {
          type: 'paragraph',
          text: 'Quali categorie compaiono si decide in **Configurazione › Prodotti › Categorie Prodotto**: **Visibile nei report** mette la categoria nel report (le sottocategorie ereditano e possono forzarlo a no, escludendo anche le proprie); **Colonne report** sceglie le colonne calcolate. Una categoria esclusa non è contata nemmeno nei totali della categoria superiore.',
        },
        {
          type: 'paragraph',
          text: 'Una richiesta appartiene a ogni categoria di almeno uno dei suoi prodotti, sottocategorie incluse: una richiesta con prodotti di due categorie conta in entrambe.',
        },
        {
          type: 'list',
          items: [
            "Le righe del file: le categorie compaiono in ordine alfabetico, ognuna seguita dalle sue sottocategorie selezionate (anch'esse alfabetiche).",
            'Per ogni categoria: riga TOTALE, poi operatori in ordine alfabetico, infine Non assegnato.',
          ],
        },
        {
          type: 'note',
          text: 'Un operatore compare solo se ha almeno un valore diverso da zero; Non assegnato solo se ci sono richieste senza operatore che contribuiscono ai conteggi.',
        },
        {
          type: 'paragraph',
          text: 'Le colonne del file: prima le fisse Categoria e GA2 (TOTALE, nome operatore o Non assegnato), poi le colonne statistiche usate da almeno una categoria selezionata. Se una colonna non è configurata per la categoria della riga la cella resta vuota; uno 0 indica una colonna configurata ma senza risultati.',
        },
      ],
    },
    {
      id: 'statistics-columns',
      title: 'Le colonne statistiche',
      blocks: [
        {
          type: 'table',
          headers: ['Colonna', 'Cosa conta', 'Periodo e note'],
          rows: [
            [
              'N. Telefonate Effettuate',
              'Le note collegate alla richiesta e scritte dal suo GA2: ogni nota vale una telefonata.',
              'Data di creazione della nota. Escluse le richieste ancora nello stato iniziale del flusso (Nuovo Contatto), le note cancellate, generali o scritte da altri; per Non assegnato vale sempre 0.',
            ],
            [
              'N. Richiami non gestiti',
              'Le richieste con data di richiamo di oggi o già passata, non ancora chiuse.',
              'Ignora il periodo: guarda sempre alla data di oggi.',
            ],
            [
              'N. Richiami non gestiti (nel periodo selezionato)',
              'Le richieste non ancora chiuse con data di richiamo compresa nel periodo.',
              'Data di richiamo; conta anche i richiami futuri se cadono nel periodo.',
            ],
            [
              'N. Nuovi contatti non gestiti',
              'Le richieste che oggi sono in uno degli stati scelti per la colonna (di solito "Nuovo Contatto").',
              'Ignora il periodo: conta anche le richieste create prima.',
            ],
            [
              'N. Nuovi contatti non gestiti (nel periodo selezionato)',
              'Gli stessi stati della colonna precedente, solo per le richieste create nel periodo.',
              'Data di creazione della richiesta.',
            ],
            [
              'N. Potenziali associati',
              'Le richieste che oggi sono in uno degli stati scelti per la colonna (per esempio "In trattativa").',
              'Ignora il periodo: guarda lo stato attuale.',
            ],
            [
              'N. Potenziali associati (nel periodo selezionato)',
              'Gli stessi stati della colonna precedente, solo per le richieste create nel periodo.',
              'Data di creazione della richiesta. Guarda lo stato attuale: una richiesta passata a uno stato non scelto (per esempio "Rimandata") non conta.',
            ],
            [
              'Associati',
              'Le richieste che oggi sono in uno degli stati scelti per la colonna (di solito quelli chiusi con esito positivo).',
              'Data di creazione della richiesta. Guarda lo stato attuale: una richiesta spostata poi in uno stato non scelto non conta.',
            ],
            ['Trattative Concluse', 'Come Associati, con gli stati scelti per questa colonna.', 'Data di creazione della richiesta.'],
            ['Invio Presa in carico', 'Come Associati, con gli stati scelti per questa colonna (per Orientamento specialistico: "Da convocare").', 'Data di creazione della richiesta.'],
            [
              'Aziende inserite',
              'Le anagrafiche di tipo azienda create nel periodo e collegate come cliente a una richiesta.',
              "Data di creazione dell'anagrafica; nel TOTALE ogni azienda conta una volta.",
            ],
            ['Aule in gestione', 'Non ancora calcolata.', 'Vale sempre 0.'],
            ['Aule in partenza', 'Non ancora calcolata.', 'Vale sempre 0.'],
            [
              'Presa Appuntamenti',
              'Le richieste passate direttamente da uno stato "OK App. Fissato" allo stato "Assegnato".',
              'Data del cambio di stato; conta anche se poi la richiesta cambia stato. Vale 0 nelle categorie il cui workflow non ha questi due stati.',
            ],
          ],
        },
        {
          type: 'note',
          text: 'In Aziende inserite la somma delle righe degli operatori può superare il TOTALE, se la stessa azienda è collegata a richieste di operatori diversi. Nelle altre colonne il TOTALE è uguale alla somma delle righe.',
        },
        {
          type: 'tip',
          text: 'Per Presa Appuntamenti i cambi di stato contano sia se fatti da Gestione Richieste sia dal modulo Offerte.',
        },
      ],
    },
    {
      id: 'statistics-column-statuses',
      title: 'Scegliere gli stati delle colonne',
      blocks: [
        {
          type: 'paragraph',
          text: 'Le colonne N. Nuovi contatti non gestiti, N. Potenziali associati, Associati, Trattative Concluse e Invio Presa in carico contano solo le richieste che si trovano in uno degli stati di lavorazione scelti per quella colonna. La versione "(nel periodo selezionato)" di una colonna usa la stessa scelta: in più conta solo le richieste create nel periodo.',
        },
        {
          type: 'steps',
          items: [
            'Clicca **Colonne e stati** (icona delle colonne in alto a destra nella pagina). Serve il permesso **Statistiche Gestione Richieste › Modifica**.',
            'Nella sezione **Stati delle colonne** scegli la colonna dalle schede: tra parentesi il numero di stati già scelti.',
            'Spunta gli stati che la colonna deve contare. Gli stati sono raggruppati per flusso (con le categorie a cui si applica); **Stati predefiniti** sono quelli delle richieste senza flusso. **Tutti** e **Nessuno** agiscono sul singolo flusso; la ricerca filtra per flusso, categoria o stato.',
            'Ripeti per le altre colonne e premi **Salva**: la scelta di tutte le colonne si salva insieme (con le modifiche alla Formattazione condizionale, se ce ne sono) e i numeri della pagina si aggiornano. **Ripristina** annulla le modifiche non salvate.',
          ],
        },
        {
          type: 'note',
          text: 'Uno stato non scelto non conta in nessuna colonna. Per contare qualcosa di nuovo, crea lo stato nel **Configuratore Stati Offerta** del flusso e poi sceglilo qui. Una colonna senza stati scelti vale 0; quali colonne mostra una categoria si decide sempre in Colonne report di Categorie Prodotto.',
        },
      ],
    },
    {
      id: 'statistics-conditional-formatting',
      title: 'Formattazione condizionale',
      blocks: [
        {
          type: 'paragraph',
          text: 'Come in Excel, puoi colorare le celle degli operatori quando il valore rispetta una condizione, per esempio "Se Richiami non gestiti è superiore a 5 applica rosso". Il colore compare nella **Classifica operatori** di ogni categoria, nella vista **Per persona** e nel file **Excel (XLSX)** scaricato. In pagina si colorano il valore e la barra sotto; senza una regola valori e barre restano neutri. Le regole valgono per tutti gli utenti.',
        },
        {
          type: 'steps',
          items: [
            'Clicca **Colonne e stati** e passa alla sezione **Formattazione condizionale**. Serve il permesso **Statistiche Gestione Richieste › Modifica**.',
            'Clicca **Aggiungi regola**: la nuova regola compare in cima e si legge come una frase.',
            'Scegli la **colonna**, la **condizione** (superiore a, superiore o uguale a, inferiore a, inferiore o uguale a, uguale a, diverso da, compreso tra) e il **valore**, un numero intero da 0 in su. Con "compreso tra" inserisci anche il valore massimo: gli estremi sono inclusi.',
            'Scegli il **colore** tra quelli proposti: il riquadro **abcde** mostra l\'anteprima.',
            'Lascia **Tutte le categorie** oppure scegli una o più categorie. Con categorie scelte il menu della colonna propone solo le colonne attive in quelle categorie. Una sottocategoria va scelta a parte: un secondo clic sulla categoria madre aggiunge anche le sue sottocategorie.',
            'Usa le frecce per spostare una regola, **Duplica** per copiarla, il cestino per eliminarla, poi premi **Salva**.',
          ],
        },
        {
          type: 'note',
          text: 'Per ogni cella vale la prima regola dall\'alto che corrisponde: le regole più in alto hanno la priorità sulle regole più in basso. Una regola con un valore mancante o sbagliato è segnata in rosso e blocca il salvataggio finché non la correggi.',
        },
        {
          type: 'note',
          text: 'Nel file Excel il colore è calcolato quando generi il file, sui numeri del file. Non si colorano la riga TOTALE e le celle vuote; il file CSV non ha colori. Se una categoria non è più nel report, sparisce dalle regole; una regola che valeva solo per categorie sparite viene tolta.',
        },
      ],
    },
    {
      id: 'statistics-export',
      title: 'Generare il file',
      blocks: [
        {
          type: 'steps',
          items: [
            'Controlla i filtri in **Filtri applicati**.',
            'Clicca **Genera report** e scegli **CSV** oppure **Excel (XLSX)**. In cima al menu è indicata la vista con cui verrà creato il file.',
            'Il report si prepara sempre in background: puoi continuare a lavorare o chiudere la pagina.',
            'Quando è pronto ti avvisa la campanella (e un’email, se le hai attivate): lo scarichi da **I miei export**.',
          ],
        },
        {
          type: 'paragraph',
          text: '**File per persona.** Con la vista **Per persona** il file ha una riga per operatore GA2 (in ordine alfabetico, poi Non assegnato e infine TOTALE) e una colonna per ogni coppia categoria e colonna, intestata per esempio "APL - N. Telefonate Effettuate" o, per una sottocategoria, "APL - Orientamento specialistico - N. Telefonate Effettuate". Uno 0 indica che l\'operatore non ha valori in quella categoria. Righe da includere vale anche qui: con Solo operatori manca TOTALE, con Solo totale c\'è solo TOTALE. Il nome del file contiene -by-person (per esempio request-management-report-by-person-2026-09-14_2026-09-18.xlsx).',
        },
        {
          type: 'paragraph',
          text: '**Colori.** Nel file Excel le celle degli operatori e di Non assegnato prendono i colori della **Formattazione condizionale**, sia nel file per categoria sia in quello per persona.',
        },
        {
          type: 'paragraph',
          text: 'Non arriva una notifica separata. Il file si chiama, per esempio, request-management-report-2026-09-14_2026-09-18.xlsx (date Dal e Al). Con un solo estremo diventa ...-from-DATA o ...-to-DATA; senza date, solo request-management-report.xlsx.',
        },
        {
          type: 'warning',
          text: 'Se la preparazione non riesce compare "La generazione del report non è riuscita. Riprova."',
        },
      ],
    },
    {
      id: 'statistics-faq',
      title: 'Domande frequenti sulle statistiche',
      blocks: [
        {
          type: 'list',
          items: [
            '**Perché vedo 0?** La colonna è tra quelle non ancora calcolate; nel periodo non è successo nulla; le note sono di un utente diverso dal GA2; la richiesta è ancora in Nuovo Contatto; sede e operatore scelti non hanno nulla in comune; per quella colonna non è scelto nessuno stato del flusso della categoria (vedi **Colonne e stati**).',
            '**Perché una cella è vuota e non 0?** La colonna non è configurata per quella categoria: controlla Colonne report in Categorie Prodotto.',
            '**Perché un operatore non compare?** Non ha valori diversi da zero nel periodo, hai scelto Solo totale, è escluso dai filtri Operatori o Sedi, oppure non vedi le sue richieste con i tuoi permessi.',
            '**Perché manca "Non assegnato"?** Non ci sono richieste senza operatore che contribuiscono ai conteggi, oppure hai filtrato per sede.',
            '**Perché i totali del padre non includono una sottocategoria?** La sottocategoria ha Visibile nei report a no, direttamente o per eredità.',
            "**Perché i numeri di un operatore sono cambiati dopo un trasferimento?** I conteggi guardano l'operatore attuale: le note del vecchio operatore non contano più come telefonate.",
            '**Perché alcune colonne non cambiano con il periodo?** N. Richiami non gestiti, N. Nuovi contatti non gestiti e N. Potenziali associati guardano sempre alla situazione di oggi. Per il dato del periodo usa la loro versione "(nel periodo selezionato)", da attivare in Colonne report della categoria.',
            '**Perché Associati vale 0 anche se ho richieste chiuse con esito positivo?** Associati, Trattative Concluse e Invio Presa in carico contano le richieste create nel periodo scelto: con il periodo di oggi restano fuori quelle create nei giorni precedenti. Allarga il periodo Dal/Al, e controlla in **Colonne e stati** che lo stato sia scelto per la colonna.',
            '**Perché il Totale complessivo è più basso della somma delle categorie?** Una richiesta presente in più categorie selezionate conta una volta sola nel totale complessivo.',
            '**Perché non vedo la variazione percentuale?** Serve un periodo con entrambe le date Dal e Al (Tutto o un solo estremo non hanno un periodo precedente); se il valore è 0 sia ora sia nel periodo precedente la variazione non compare.',
          ],
        },
      ],
    },
  ],
}

export default guide
