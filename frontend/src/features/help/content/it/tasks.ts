import type { HelpGuide } from '../../types'

const guide: HelpGuide = {
  key: 'tasks',
  title: 'Task',
  summary: 'I Task sono le attività da svolgere, con chi le chiede, chi le esegue e una scadenza.',
  sections: [
    {
      id: 'overview',
      title: 'Chi vede un task',
      blocks: [
        {
          type: 'paragraph',
          text: 'Si trovano alla voce **Task** del menu. Quali task vedi dipende dai permessi del tuo ruolo:',
        },
        {
          type: 'table',
          headers: ['Permesso', 'Cosa vedi'],
          rows: [
            ['Nessuno (predefinito)', 'Solo i tuoi task: quelli che hai creato o richiesto, o di cui sei assegnatario o osservatore.'],
            ['**Visualizza per sede**', 'I tuoi task e quelli in cui almeno un assegnatario lavora in una delle tue sedi (fisica o remota).'],
            ['**Visualizza tutti**', 'Tutti i task.'],
          ],
        },
        {
          type: 'note',
          text: 'Se hai dei sottoposti, vedi in automatico anche i task in cui almeno un assegnatario è un tuo sottoposto, anche indiretto (fino in fondo alla catena dei responsabili), compresi i colleghi disattivati: non serve alcun permesso dedicato, basta poter vedere i task. Se puoi vedere i Task e le Commesse, vedi anche i task delle commesse che vedi (quelle di cui sei Responsabile o Partecipante, o che vedi per sede, competenza o con Visualizza tutti), anche senza avere un ruolo sul task: è il caso dei task arrivati dal vecchio gestionale, che di solito non hanno assegnatari. Vedere un task della tua sede o del tuo team non ti permette di modificarlo: per farlo devi averci un ruolo (creatore, richiedente, assegnatario) o il permesso **Gestisci tutto**. I task di una commessa di cui sei **Responsabile** o **Partecipante** invece li gestisci come chi li ha creati (se ne sei assegnatario, come assegnatario).',
        },
        {
          type: 'tip',
          text: 'Il **Completamento** in percentuale non si inserisce a mano: dipende dallo stato scelto oppure, se il task ha dei sotto-task, dalla media (arrotondata) delle loro percentuali — che resta al massimo al 99% finché il task è aperto, per lasciare al 100% solo un task davvero completato. La barra e il numero sono colorati come nella commessa: rosso fino al 33%, ambra fino al 66%, blu oltre, verde al 100%.',
        },
        {
          type: 'note',
          text: 'Se apri un task a cui non hai accesso, vedi un messaggio di "Accesso non consentito" con i contatti (richiedente e creatore) a cui puoi scrivere: la pagina non ha un pulsante Riprova, perché non si tratta di un errore temporaneo.',
        },
      ],
    },
    {
      id: 'filters-and-statistics',
      title: 'Filtri e statistiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Con i **filtri avanzati** della tabella restringi l\'elenco con gli stessi criteri della scheda Task della commessa: Stato, Scadenza, Assegnazione, Stato task, Tipologia, Priorità, Importanza, Richiedente, Assegnatari e Osservatori.',
        },
        {
          type: 'table',
          headers: ['Filtro', 'Cosa mostra'],
          rows: [
            ['Stato', 'Aperti (preimpostato), Completati, Bloccati, In validazione o Tutti.'],
            ['Scadenza', 'Oggi, Scadute, Questa settimana o Questo mese, sulla data fine (o sulla data inizio se manca).'],
            [
              'Assegnazione',
              'Scegli **uno o più** valori insieme (preimpostato: Assegnati a te): assegnati a te, richiesti da te, assegnati da te (sei richiedente ma non assegnatario), creati da te (li hai creati ma non sei né il richiedente, né un assegnatario, né un osservatore) oppure osservati da te. **Tutti** mostra ogni task in cui hai un qualsiasi ruolo (richiedente, assegnatario, osservatore o creatore), anche se hai il permesso Visualizza tutti. Se hai il permesso Visualizza tutti, Visualizza per sede o Visualizza team trovi anche **Tutti i visibili**, che mostra ogni task che puoi vedere, compresi quelli dei colleghi.',
            ],
            ['Anagrafica', 'Uno o più record di Anagrafica a cui è collegato il task.'],
            ['Commessa', 'Una o più Commesse a cui è collegato il task.'],
          ],
        },
        {
          type: 'tip',
          text: 'All\'apertura la tabella mostra solo i task **assegnati a te e aperti**, ordinati dall\'ultimo aggiornamento più recente. Scegli altri valori nei filtri Assegnazione e Stato per allargare la vista. Se arrivi da un riquadro della **Dashboard**, la tabella si apre già filtrata solo per quella visita, senza cambiare i filtri salvati.',
        },
        {
          type: 'note',
          text: 'La ricerca rapida trova anche per ID esatto: digitando solo numeri, oltre al titolo trova anche il task con quell\'identificativo.',
        },
        {
          type: 'paragraph',
          text: 'Il pulsante **Statistiche** apre i riquadri Scaduti, In scadenza oggi, Stimato ed Effettivo, con i grafici per stato, per priorità e dei nuovi task per mese. Contano solo i task principali (non i sotto-task) tra quelli che puoi vedere, e non dipendono dai filtri della tabella.',
        },
      ],
    },
    {
      id: 'views-and-kanban',
      title: 'Viste: Analitica, Sintetica, Kanban',
      blocks: [
        {
          type: 'paragraph',
          text: 'In alto alla tabella scegli come vedere i task: **Analitica** (l\'elenco piatto, la vista di sempre), **Sintetica** (un albero: i task senza padre in cima, espandendo un task ne compaiono i sotto-task) o **Kanban** (colonne trascinabili). Sintetica e Kanban usano gli stessi filtri e la stessa ricerca dell\'Analitica.',
        },
        {
          type: 'note',
          text: 'In Sintetica un sotto-task che rispetta i filtri ma il cui padre no non compare: per vederlo passa all\'Analitica.',
        },
        {
          type: 'paragraph',
          text: 'Il Kanban ha due modalità:',
        },
        {
          type: 'table',
          headers: ['Modalità', 'Colonne'],
          rows: [
            ['Per stato', 'Una colonna per ogni stato attivo del catalogo, nell\'ordine configurato.'],
            [
              'Per scadenza',
              'Scaduti, Oggi, Domani, Questa settimana, Questo mese (solo il mese corrente, anche i task senza scadenza), Più avanti (oltre la fine del mese corrente) e Completati.',
            ],
          ],
        },
        {
          type: 'steps',
          items: [
            'Trascina una card su un\'altra colonna per spostarla.',
            'Per stato: tra due stati aperti lo stato cambia subito; verso uno stato di chiusura con esito positivo si apre la finestra **Completa**, come nell\'elenco — annullandola la card torna al suo posto; verso uno stato di chiusura con esito negativo il task si chiude subito con quello stato, senza segnatempo; da uno stato chiuso a uno aperto il task viene riaperto.',
            'Per scadenza: trascinare su Oggi, Domani, Questa settimana, Questo mese o Più avanti imposta la data fine di conseguenza (rispettivamente oggi, domani, la domenica di questa settimana, l\'ultimo giorno del mese, il primo giorno del mese successivo).',
          ],
        },
        {
          type: 'note',
          text: 'La colonna **Scaduti** non accetta trascinamenti in ingresso; la colonna **Completati** non si può trascinare né in ingresso né in uscita — per riaprire un task completato usa l\'azione Riapri.',
        },
        {
          type: 'note',
          text: 'Ogni colonna carica i propri task a blocchi mentre scorri fino in fondo, senza alcun limite massimo: l\'intestazione della colonna mostra sempre il totale dei task che vi rientrano.',
        },
        {
          type: 'paragraph',
          text: 'Il pulsante **+** in fondo a ogni colonna apre il modulo di creazione con lo stato o la scadenza già precompilati con quella colonna. La modalità di vista scelta si ricorda per te tra un accesso e l\'altro.',
        },
      ],
    },
    {
      id: 'creating-a-task',
      title: 'Creare un task',
      blocks: [
        {
          type: 'steps',
          items: [
            'Premi **Nuovo task**.',
            'Compila i campi: il modulo è identico al dettaglio del task (vedi tabella), con i campi chiusi, vuoti o già precompilati. Premi la **matita** (o fai clic sul valore) per aprirne uno, poi **Fatto** per tenerlo (anche un clic fuori dal campo lo tiene e lo chiude) o **Ripristina** per riportarlo com\'era.',
            'Se vuoi, aggiungi file nella scheda **Allegati** della card laterale (dove nel dettaglio trovi i Documenti): vengono caricati appena il task è salvato.',
            'Premi **Salva**: vengono controllati tutti i campi insieme e gli errori compaiono sotto le righe interessate.',
          ],
        },
        {
          type: 'note',
          text: 'Se esci dalla creazione senza salvare (Annulla, chiusura del pannello, un altro link o il ricaricamento della pagina) ti viene chiesta conferma: confermando, i dati inseriti vanno persi.',
        },
        {
          type: 'table',
          headers: ['Sezione', 'Campi principali'],
          rows: [
            ['Dati', 'Titolo (obbligatorio), Descrizione, Task padre.'],
            [
              'Classificazione',
              'Stato (facoltativo in creazione: se non lo scegli, parte da quello predefinito), Tipologia, Priorità e Importanza (tutte e tre obbligatorie, precompilate con la voce predefinita del catalogo), Categoria (ad albero, indentata, puoi scegliere anche una categoria padre).',
            ],
            [
              'Persone',
              'Richiedente (obbligatorio), Assegnatari (almeno uno), Osservatori, Task privato, Non inviare notifica di apertura.',
            ],
            ['Pianificazione', 'Data inizio, Data fine (obbligatoria, precompilata a oggi), orari, Tempo stimato (minuti).'],
            [
              'Record collegati',
              'Anagrafica, Referente (tra quelli dell\'anagrafica), Opportunità, Commessa o Lead (si escludono a vicenda tra Opportunità e Commessa; scegliere una Commessa imposta l\'anagrafica); con una Commessa, la Fase in cui mettere il task (solo fasi aperte, non per i sottotask).',
            ],
            ['Chiusura', 'Feedback obbligatorio, Validazione, Crea già completato (solo in creazione).'],
            ['Ricorrenza', 'Frequenza e fine della ripetizione.'],
            [
              'Sotto-task',
              'Righe facoltative con titolo (obbligatorio), data fine e assegnatari: creano subito dei task figli insieme al padre. Ogni riga può avere proprie righe annidate fino al terzo livello sotto il task (figlio, nipote, pronipote), fino a 50 sotto-task in tutto l\'albero.',
            ],
          ],
        },
        {
          type: 'note',
          text: 'Lo **Stato** iniziale scelto a mano deve essere uno stato di lavorazione: gli stati di chiusura, quelli "da validare" e quelli raggiungibili solo da un\'azione (es. Completa) non sono selezionabili in creazione.',
        },
        {
          type: 'note',
          text: 'Un **Task privato** è visibile solo al creatore, al richiedente, agli assegnatari e agli osservatori: chi ha il permesso Visualizza tutti o Visualizza per sede, il responsabile di un assegnatario e chi vede la commessa del task non lo vedono (il super-amministratore resta l\'unica eccezione).',
        },
        {
          type: 'note',
          text: 'Attivando **Crea già completato**, il task nasce già chiuso con esito positivo: viene registrato subito un segnatempo con i minuti stimati (anche 0), senza passare dalla validazione. Non è compatibile con Feedback obbligatorio o Validazione senza il relativo feedback.',
        },
        {
          type: 'note',
          text: 'Anche ogni nuovo **segnatempo** crea un task già completato che lo rispecchia (titolo, tipo, categoria, collegamenti, data, orari e tempo), assegnato a chi ha lavorato e senza notifiche. Il task segue la voce: si modifica e si elimina con lei. Da chiuso, del task cambi solo stato e feedback; riaprendolo puoi cambiarne titolo e tipo, e la voce li prende.',
        },
        {
          type: 'tip',
          text: 'Per impostazione predefinita gli assegnatari e gli osservatori ricevono la notifica di assegnazione alla creazione: attiva **Non inviare notifica di apertura** per crearlo senza avvisarli. Nel dettaglio, modificando gli **Assegnatari**, la stessa idea si chiama **Non notificare i nuovi assegnati** e riguarda solo chi aggiungi con quel salvataggio.',
        },
        {
          type: 'note',
          text: 'Cambiare l\'**Anagrafica** azzera Opportunità e Lead, mette nel Referente il referente principale della nuova anagrafica (vuoto se non ne ha) e mantiene la Commessa solo se appartiene alla stessa anagrafica. Opportunità, Commessa e Lead mostrano solo i record dell\'anagrafica scelta, una volta che ne hai scelta una.',
        },
      ],
    },
    {
      id: 'editing-a-task',
      title: 'Modificare un task',
      blocks: [
        {
          type: 'paragraph',
          text: 'Non esiste una pagina di modifica separata: il task si modifica **direttamente dal suo dettaglio**, un campo alla volta.',
        },
        {
          type: 'steps',
          items: [
            'Apri il task dall\'elenco (o dalla Kanban).',
            'Passa col mouse sul campo da cambiare e premi la **matita** (o fai clic sul valore).',
            'Modifica il valore nel controllo che compare.',
            'Premi **Salva** (o Invio nei campi di testo e data) per salvare solo quel campo; **Annulla** (o Esc, o un clic fuori dal campo aperto) per chiuderlo lasciandolo com\'era, senza salvare.',
          ],
        },
        {
          type: 'note',
          text: 'Un campo senza matita non è modificabile da te in quel momento: i permessi del tuo ruolo lo rendono in sola lettura, sul task sei solo osservatore (nessuna matita), oppure il task, o un task padre, è bloccato, in validazione o chiuso (resta modificabile solo lo Stato, se il task lo consente). I campi che il tuo ruolo nasconde non compaiono affatto, nemmeno nell\'intestazione e nei riquadri in alto. Creatore, Data completamento, Feedback di chiusura e Bloccato restano in sola lettura: cambiano solo con le azioni (Completa, Blocca, Sblocca...).',
        },
        {
          type: 'note',
          text: 'Le regole sono quelle della creazione: cambiare l\'**Anagrafica** azzera Opportunità e Lead e mette il referente principale nel Referente nello stesso salvataggio; scegliere una **Commessa** toglie l\'Opportunità e propone subito la Fase. Se uno dei campi che verrebbero cambiati insieme (compreso il Referente) non è modificabile da te, anche il campo di partenza (Anagrafica, Commessa, Opportunità o Task padre) resta senza matita.',
        },
      ],
    },
    {
      id: 'people-and-roles',
      title: 'Persone e ruoli',
      blocks: [
        {
          type: 'table',
          headers: ['Ruolo', 'Chi è', 'Cosa può modificare'],
          rows: [
            ['Creato da', 'Chi ha creato il task.', 'Tutto.'],
            ['Richiedente', "Chi ha chiesto l'attività.", 'Tutto.'],
            [
              'Assegnatari',
              'Chi deve svolgerla.',
              'Solo descrizione, stato, orari, data di completamento e feedback.',
            ],
            ['Osservatori', 'Chi segue senza lavorarci.', '—'],
          ],
        },
        {
          type: 'note',
          text: 'Ogni stato appartiene a una fase: Aperto, In attesa, Da validare, Chiuso con esito positivo, Chiuso con esito negativo. Un task in validazione o chiuso non accetta modifiche ai dati principali, a eccezione di un super-amministratore, che può comunque modificarne i campi (ma non eliminarlo né completarlo).',
        },
        {
          type: 'note',
          text: 'Puoi eliminare un task se puoi modificarlo (creatore, richiedente, assegnatario o chi ha il permesso Gestisci tutto), purché non sia completato, in validazione o bloccato. Eliminando un task si eliminano a cascata anche i suoi sotto-task: se anche uno solo di questi non fosse eliminabile, l\'intera eliminazione viene annullata.',
        },
        {
          type: 'note',
          text: 'Chi può modificare il task gestisce anche tutte le voci del suo **Segnatempo**, comprese quelle inserite da un altro assegnatario.',
        },
        {
          type: 'note',
          text: 'Un **sotto-task senza assegnatari** è visibile agli assegnatari del task padre diretto, che possono completarlo (e riaprirlo) ma non modificarlo né eliminarlo. Così chi ha il task padre chiude i suoi sotto-task e poi completa il padre. Appena il sotto-task riceve un assegnatario proprio, vale solo quello.',
        },
        {
          type: 'note',
          text: 'Un **task di commessa** può essere completato da un **Responsabile** o da un **Partecipante** della commessa anche se non ne è assegnatario, sia quando il task non ha assegnatari sia quando è già assegnato a un collega. Lo completi **a tuo nome**: diventi uno dei suoi **assegnatari** (gli assegnatari già presenti restano e ricevono la notifica di chiusura) e da lì valgono le regole di sempre: se il task richiede la validazione va in validazione, il segnatempo è registrato a tuo nome e la commessa avanza come per gli altri task. Se lasci attivo **Registra il segnatempo per tutti gli assegnatari**, lo stesso tempo va anche ai colleghi assegnati: per registrarlo solo a te, disattivala. Anche prima di completarlo puoi modificarlo come chi lo ha creato, senza diventarne assegnatario.',
        },
      ],
    },
    {
      id: 'task-actions',
      title: 'Azioni sul task e completamento',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nel dettaglio compaiono solo le azioni consentite in quel momento:',
        },
        {
          type: 'table',
          headers: ['Azione', 'Cosa fa'],
          rows: [
            ['Completa', 'Chiude il task o lo invia in validazione.'],
            ['Riapri', 'Riporta il task nello stato "In corso" e toglie un eventuale blocco.'],
            ['Approva', 'Chiude definitivamente un task in validazione.'],
            ['Rifiuta', 'Riporta un task in validazione allo stato "Assegnato", azzera il feedback di chiusura e toglie un eventuale blocco.'],
            ['Blocca / Sblocca', 'Sospende o riattiva il task. Puoi bloccare solo un task aperto (non completato né in validazione); completarlo, riaprirlo o rifiutarne la validazione lo sblocca automaticamente.'],
            ['Richiedi aggiornamento', 'Invia mail e notifica a un gruppo di destinatari, con un messaggio obbligatorio (vedi sotto).'],
          ],
        },
        {
          type: 'steps',
          items: [
            'Premi **Completa**.',
            'Se richiesto, scrivi il **Feedback di chiusura**.',
            'Se il task richiede validazione, scegli lo **Stato di validazione**.',
            'Nella sezione **Segnatempo** registra il tempo dedicato.',
            'Premi **Completa**.',
          ],
        },
        {
          type: 'warning',
          text: 'Con **Validazione** attiva, il completamento di un assegnatario non chiude il task: passa in validazione e il richiedente deve approvarlo o rifiutarlo. Non puoi approvare un task in validazione con sotto-task aperti, né agire su un task bloccato.',
        },
        {
          type: 'note',
          text: "Un task creato da un **Modello di Task** può portare uno **Stato lavorazione commessa** (lo vedi nel dettaglio del task). Quando lo chiudi con esito positivo (**Completa**, o **Approva** se è in validazione), la commessa passa a quello stato e il suo avanzamento sale alla percentuale dello stato, se è più alta. Riaprire o rifiutare il task non riporta indietro la commessa.",
        },
        {
          type: 'note',
          text: 'Nella finestra Completa la casella **Registra il segnatempo per tutti gli assegnatari** è spuntata di default: il segnatempo viene registrato per tutti gli assegnatari del task (per te soltanto se il task non ne ha). Togli la spunta per registrarlo solo per te. La scelta vale ovunque completi il task: dettaglio, elenco, kanban e pannello Sotto-task. Nella board task della commessa (**Completa** sui task selezionati) la stessa casella c\'è ma è **non spuntata** di default: il segnatempo viene registrato solo per te, a meno che non la spunti. Completando più task insieme, "per tutti gli assegnatari" significa che ogni assegnatario registra la quota dei **propri** task (chi è assegnato a tutti i task totalizza quindi il tempo inserito).',
        },
        {
          type: 'note',
          text: 'Il segnatempo è obbligatorio al completamento, salvo che la **Tipologia** del task lo renda facoltativo (campo **Segnatempo obbligatorio al completamento** disattivato in Configurazione › Task › Tipologie Task): in quel caso la finestra Completa mostra l\'interruttore **Registra il tempo** (acceso di default) — spegnilo per chiudere il task senza registrare una voce di segnatempo. Un task senza tipologia richiede sempre il segnatempo. Quando registri il tempo la **nota** è facoltativa e la voce prende in automatico la **categoria** del task; se poi cambi la categoria del task, le sue voci si aggiornano.',
        },
        {
          type: 'note',
          text: 'Completando **più task insieme** (azione massiva), il feedback viene applicato identico a ogni task, mentre il tempo inserito nel segnatempo è un **totale** che viene ripartito tra i task. Sotto il segnatempo la sezione **Ripartizione del tempo** mostra un\'anteprima modificabile: i minuti sono divisi in parti uguali (il resto, un minuto ciascuno, va ai primi task della selezione) e puoi correggere le singole quote, che devono sommare al totale e valere almeno 1 minuto ciascuna; **Ripartisci in parti uguali** ripristina la divisione. Cambiando il totale o l\'ora di inizio le quote si ricalcolano. Se indichi l\'ora di inizio, ogni task riceve una fascia oraria consecutiva (es. 09:00-09:30, 09:30-10:00). L\'interruttore **Registra il tempo** compare solo se nessuno dei task selezionati richiede il segnatempo; se è spento non c\'è ripartizione. Se anche uno solo dei task non è ammesso, l\'azione è tutto o niente: si ferma con un errore e nessun task viene completato. Lo stesso vale per **Completa** nella board task della commessa.',
        },
        {
          type: 'note',
          text: "Completando un task che ha ancora **sotto-task aperti**, la finestra Completa avvisa che verranno completati insieme al task: padre e sotto-task aperti (anche quelli annidati, ma non quelli sotto un sotto-task già chiuso) si chiudono in un'unica operazione. Il tempo inserito nel segnatempo è un **totale**: la sezione **Ripartizione del tempo** lo divide tra il task e ogni sotto-task aperto, con le stesse regole del completamento di più task insieme (prima riga il task, poi i sotto-task nell'ordine dell'albero). Feedback e \"per tutti gli assegnatari\" valgono per ogni task; lo stato di validazione scelto vale solo per il task. Se anche un solo sotto-task non si può chiudere da qui (per esempio non è tuo, è bloccato, è in validazione o richiederebbe la validazione), nulla viene completato e un messaggio elenca quali sotto-task e perché: completalo prima da solo.",
        },
        {
          type: 'paragraph',
          text: 'La **Richiesta di aggiornamento** è riservata al richiedente, al creatore o a chi gestisce il task (non al semplice osservatore), e solo su un task non completato, non in validazione e non bloccato. Scegli uno dei tre gruppi di destinatari:',
        },
        {
          type: 'table',
          headers: ['Destinatari', 'Chi riceve la richiesta'],
          rows: [
            ['Assegnatari', 'Tutti gli assegnatari; gli osservatori ricevono comunque una copia, contrassegnata **In copia**.'],
            ['Osservatori', 'Tutti gli osservatori del task.'],
            ['Assegnatari e osservatori', 'Entrambi i gruppi, come destinatari diretti.'],
          ],
        },
        {
          type: 'note',
          text: 'Il messaggio è **obbligatorio** (da 3 a 2000 caratteri): spiega cosa vuoi sapere, così i destinatari lo leggono direttamente nella notifica.',
        },
      ],
    },
    {
      id: 'subtasks-and-recurrence',
      title: 'Sotto-task, ricorrenza e modelli',
      blocks: [
        {
          type: 'paragraph',
          text: 'Dal dettaglio premi **Nuovo sotto-task** per creare un\'attività figlia, con date comprese in quelle del padre. In alternativa, mentre crei il task puoi aggiungere subito una o più righe nella sezione **Sotto-task** del modulo: bastano un titolo e, se vuoi, una data fine e degli assegnatari, il resto viene ereditato dal padre diretto della riga.',
        },
        {
          type: 'paragraph',
          text: 'Su ogni riga della sezione **Sotto-task** del modulo, premi **Aggiungi sotto-task** per annidarne un\'altra sotto di essa: puoi scendere fino al terzo livello sotto il task (figlio, nipote, pronipote), oltre il quale il pulsante non compare più. Rimuovendo una riga rimuovi anche tutte le sue righe annidate; l\'intero albero non supera i 50 sotto-task in tutto.',
        },
        {
          type: 'paragraph',
          text: 'Il pannello **Sotto-task** del dettaglio mostra in alto quanti sotto-task sono completati e l\'avanzamento complessivo. Premi il titolo di un sotto-task per aprirlo in una finestra sopra il task padre, che resta aperto sotto: le modifiche fatte lì aggiornano subito l\'elenco. Ogni riga ha il colore e l\'icona del tipo del sotto-task. Trascini le righe (con l\'apposita maniglia) per riordinarle. L\'icona di spunta prima del titolo funziona come nell\'elenco: diventa verde passandoci sopra e, cliccandola, completa il sotto-task; quando è completato è piena e verde e, se puoi, cliccandola lo riapri. Il cestino, che compare passando sulla riga, lo elimina, quando i tuoi permessi lo consentono.',
        },
        {
          type: 'paragraph',
          text: 'Nel dettaglio la sezione **Ricorrenza** riassume la regola in un riquadro: frequenza, frase descrittiva, giorni della settimana scelti, fine e "Solo giorni lavorativi". Premi il riquadro (o la matita) per modificarla. Con **Ricorrenza attiva** QNet crea da solo le occorrenze future. Scegli la frequenza — Giornaliera, Settimanale, Mensile, Annuale o Personalizzata (ogni N giorni) — e in **Ripeti ogni** quanti giorni, settimane, mesi o anni passano fra un\'occorrenza e l\'altra; per la Settimanale premi i cerchi dei giorni (L M M G V S D) per sceglierli. In **Fine** scegli Mai, A una data o Dopo N volte: "Dopo N volte" conta le occorrenze effettivamente create, non i candidati calcolati. In fondo, l\'**Anteprima della regola** mostra la frase che otterrai mentre la compili. Passa sull\'icona (i) accanto a un campo per la spiegazione completa.',
        },
        {
          type: 'paragraph',
          text: 'Per una ricorrenza Mensile o Annuale scegli fra **Data fissa** (es. il 31 del mese) e **Giorno della settimana** (es. il 2° martedì): per l\'Annuale scegli anche il mese. Con **Solo giorni lavorativi** attivo, un\'occorrenza che cadrebbe di sabato, domenica, in una festività nazionale, a Pasqua o a Pasquetta non viene saltata: si sposta al primo giorno lavorativo successivo. Se lo spostamento la fa coincidere con un\'occorrenza già generata, ne resta una sola.',
        },
        {
          type: 'note',
          text: 'Ogni occorrenza generata dalla ricorrenza copia l\'intero albero dei sotto-task del task (tutti i livelli), con le stesse date spostate.',
        },
        {
          type: 'note',
          text: 'Scegliendo un **Modello di Task** alla creazione di una commessa (azione **Programma** sul contratto), i task del modello vengono creati e assegnati ai responsabili: li trovi nella sezione Task della commessa. I modelli si configurano in **Configurazione › Task › Modelli di Task**.',
        },
      ],
    },
    {
      id: 'list-editing-and-bulk',
      title: 'Modifica rapida ed azioni sull\'elenco',
      blocks: [
        {
          type: 'paragraph',
          text: 'Dal selettore colonne puoi attivare cinque colonne nascoste di default: **Minuti effettivi** (somma del segnatempo di tutti), **Aggiornato il**, **Ricorrente**, **Task padre** e **Fase**.',
        },
        {
          type: 'paragraph',
          text: 'Un clic su una cella modificabile (Titolo, Stato, Tipologia, Priorità, Importanza, Data inizio, Scadenza, Richiedente, Assegnatari, Osservatori, Tempo stimato, Commessa, Fase) la modifica **direttamente nell\'elenco**, senza aprire il modulo: la cella si disabilita da sola su un task completato, in validazione o bloccato (il super-amministratore fa eccezione). La **Fase** si può scegliere solo se la riga ha già una Commessa.',
        },
        {
          type: 'note',
          text: 'Cambiando lo **Stato** verso uno di chiusura con esito positivo si apre la finestra **Completa**, la stessa del dettaglio: annullandola, la cella torna al valore di prima. Scegliendo uno stato di chiusura con esito negativo il task si chiude subito con quello stato, senza segnatempo e senza data di completamento; se il task richiede il feedback di chiusura o la validazione, il cambio viene rifiutato con un messaggio. Cambiando uno stato chiuso a uno aperto, il task viene riaperto subito, come con l\'azione Riapri.',
        },
        {
          type: 'paragraph',
          text: 'Sulla riga trovi le stesse azioni del dettaglio (Completa, Riapri, Approva, Rifiuta, Blocca, Sblocca, Richiedi aggiornamento), più **Duplica** (apre il modulo di creazione precompilato con gli stessi dati — tranne allegati, sotto-task, stato, data di completamento e segnatempo, e senza il task padre) e **Note** (apre il pannello note del task, si trova in **Altre azioni**: il numero di note che non hai ancora letto compare sul pulsante **Altre azioni** e accanto alla voce).',
        },
        {
          type: 'paragraph',
          text: 'Selezionando una o più righe compare la barra **Azioni**: Assegna (sostituisce gli assegnatari), Completa, Riapri, Blocca, Sblocca, Priorità, Data inizio, Data fine, Elimina.',
        },
        {
          type: 'paragraph',
          text: 'Prima del **Titolo** c\'è l\'icona di completamento: se puoi completare il task diventa verde passandoci sopra e, cliccandola, apre la finestra **Completa** (la stessa dell\'azione); su un task completato è verde piena. Come nelle commesse, la **Data fine** di un task aperto diventa rossa con il triangolo di avviso quando è passata, ed evidenziata quando scade oggi — anche nel dettaglio del task.',
        },
        {
          type: 'note',
          text: 'Modificando nell\'elenco **Assegnatari** o **Osservatori** si apre l\'elenco di tutti gli utenti con la loro foto, come nel dettaglio; negli Osservatori non compaiono creatore, richiedente e assegnatari del task.',
        },
        {
          type: 'warning',
          text: 'Un\'azione massiva è **tutto o niente**: se anche un solo task selezionato non è ammesso (es. bloccato, o richiede validazione per Completa), l\'azione si ferma con un messaggio che elenca quali task e perché, e nessuno dei task selezionati viene modificato. Per **Completa** il tempo del segnatempo è un totale ripartito tra i task (sezione **Ripartizione del tempo**).',
        },
        {
          type: 'paragraph',
          text: 'Se hai il permesso di creare task, in fondo alla tabella trovi una riga compatta per crearne uno **rapidamente**: titolo, tipologia, priorità, importanza, stato, scadenza, richiedente, assegnatari e osservatori. Tipologia, priorità e importanza partono già valorizzate con la voce predefinita del catalogo; scadenza, richiedente e assegnatario di partenza sono, rispettivamente, oggi e tu stesso.',
        },
        {
          type: 'note',
          text: 'Il piè di pagina della tabella mostra il **totale dei minuti stimati** dell\'insieme filtrato (non solo della pagina visibile).',
        },
      ],
    },
    {
      id: 'collaboration-and-notifications',
      title: 'Collaborazione e notifiche',
      blocks: [
        {
          type: 'paragraph',
          text: 'Nel dettaglio del task trovi **Note**, **Documenti**, **Cronologia attività** e **Segnatempo**. Sull\'icona di **Note**, **Documenti** e **Segnatempo** un numero indica quante note (risposte comprese), documenti e registrazioni di tempo ha il task; accanto a **Segnatempo** resta il totale delle ore.',
        },
        {
          type: 'paragraph',
          text: 'Sugli schermi larghi stanno in una colonna a destra, che parte chiusa: una barra di icone lascia tutto lo spazio ai dati del task. Clicca un\'icona per vedere quella scheda in un pannello volante, senza aprire la colonna (si chiude cliccando fuori o con Esc). **Espandi pannello laterale** apre la colonna, **Comprimi pannello laterale** la richiude. La scelta resta memorizzata nel browser e vale per tutte le schede. Sugli schermi stretti (tablet, telefono, pannello modale) la colonna non c\'è: sotto intestazione e indicatori trovi le schede **Dettagli**, **Note**, **Documenti**, **Cronologia attività** e **Segnatempo**.',
        },
        {
          type: 'paragraph',
          text: 'Ricevi una notifica (campanella ed email) quando:',
        },
        {
          type: 'list',
          items: [
            'ti viene assegnato un task come nuovo assegnatario (a meno che tu ne sia anche il creatore) o come nuovo osservatore (sempre, anche se sei il creatore);',
            'un task va in validazione, oppure la sua validazione viene approvata o rifiutata;',
            'un task viene chiuso: la notifica arriva al richiedente e agli osservatori, e agli assegnatari solo se sono più di uno; sui task generati da un **Modello di Task** di una commessa il richiedente (chi ha creato la commessa) non la riceve, a meno che non sia anche osservatore o assegnatario; se il task era in validazione, gli assegnatari ricevono comunque una notifica separata di approvazione; se chiudi più task in una sola operazione (**Completa** massiva, oppure un task padre che chiude con sé i sotto-task aperti), chi dovrebbe essere avvisato di due o più di quei task riceve **una sola notifica riepilogativa** ("Attività completate") con il numero dei task, l\'elenco dei titoli nell\'email e, se sono tutti della stessa commessa, il link alla commessa;',
            'un task viene riaperto, bloccato o sbloccato;',
            'qualcuno ti chiede un aggiornamento: la ricevono i destinatari scelti, con una copia (**In copia**) agli osservatori quando la richiesta va agli assegnatari.',
            'qualcuno ti menziona in una nota con **Menziona chiunque** e ti aggiunge come osservatore: ricevi solo la notifica di menzione ("ti ha menzionato e ti ha aggiunto come Osservatore"), non quella di nuovo osservatore.',
          ],
        },
        {
          type: 'note',
          text: "Chi esegue l'azione non la riceve, così come il creatore in quanto tale (a meno che sia anche richiedente, assegnatario o osservatore) e gli utenti disattivati.",
        },
      ],
    },
  ],
}

export default guide
