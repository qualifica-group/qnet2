# QNET2

ERP aziendale: anagrafiche, commesse, attività, offerte e gli altri moduli di lavoro, più un assistente AI che legge e modifica i dati con i permessi della persona che lo usa.

## Assistente AI

**Servizio**:
L'azienda che risponde alle richieste dell'assistente e la fattura: OpenRouter, Anthropic o OpenAI. Uno solo è attivo alla volta e ognuno ha la sua **Chiave**.
_Avoid_: piattaforma, provider (per il servizio), modello

**Chiave**:
La credenziale con cui QNET2 usa un **Servizio**. Dopo il salvataggio non si legge più: se ne vedono solo le ultime quattro cifre.
_Avoid_: token, API key, password

**Modello**:
Il modello linguistico che produce le risposte, per esempio «DeepSeek V4 Flash»; appartiene a una famiglia e a un **Servizio**.
_Avoid_: servizio, motore

**Fornitore**:
Chi esegue un **Modello** dentro OpenRouter, per esempio DeepInfra; con Anthropic e OpenAI coincide con il **Servizio**. Per ogni posizione della **Catena dei modelli** se ne scelgono più d'uno: vedi **Fornitori preferiti**.
_Avoid_: provider (senza specificare), servizio

**Catena dei modelli**:
L'elenco ordinato dei **Modelli** che l'assistente prova per una richiesta: in prima posizione il **Modello principale**, poi fino a quattro **Modelli di riserva**. Ogni posizione ha i suoi **Fornitori preferiti** e il suo **Livello di ragionamento**.
_Avoid_: fallback, catena di riserva

**Modello principale**:
Il **Modello** in prima posizione nella **Catena dei modelli**: risponde quando è disponibile.
_Avoid_: modello predefinito, modello base

**Modello di riserva**:
Un **Modello** in seconda posizione o oltre nella **Catena dei modelli**: risponde solo quando quelli prima non sono disponibili.
_Avoid_: fallback, backup

**Livello di ragionamento**:
Quanto ragiona un **Modello** prima di rispondere, scelto per ogni posizione della **Catena dei modelli**; esiste solo per i modelli che lo prevedono.
_Avoid_: effort, sforzo, reasoning

**Limite di spesa**:
Il massimo che l'assistente può spendere in un **Periodo del limite**, in dollari come lo fatturano i **Servizi**. Ce ne sono di tre soggetti: tutta l'azienda, una **Funzione aziendale** (per la funzione intera e per ciascuna sua persona) e una persona (generale o proprio). Vuoto significa nessun limite; zero significa assistente non disponibile per quel soggetto.
_Avoid_: tetto di spesa, budget, limite di costo, limite mensile

**Periodo del limite**:
L'intervallo su cui si misura la spesa: giornaliero, settimanale o mensile, a calendario e in ora italiana (giorno da mezzanotte, settimana dal lunedì, mese dal giorno 1). Lo si sceglie per scheda: azienda, funzioni, persone.
_Avoid_: ciclo, finestra (la finestra è dei minuti delle **Scritture**)

**Azzeramento**:
Il momento da cui la spesa di un soggetto riparte da zero: automatico all'inizio del periodo successivo, o subito con «Azzera ora» su una sola riga. Non cambia lo storico dei costi né l'azzeramento automatico seguente.
_Avoid_: reset, sblocco

**Limite personale in vigore**:
Il limite che si applica a una persona: quello proprio se c'è; altrimenti il più alto fra gli importi «per ciascuna persona» delle sue **Funzioni aziendali** attive; altrimenti il generale. Il limite di ogni funzione e quello dell'azienda restano in più.
_Avoid_: limite effettivo

**Funzione aziendale**:
Un gruppo di persone dell'azienda, di tipo Business Unit, servizio o senza tipo. Una persona ne può avere più d'una o nessuna; la sua spesa si divide in parti uguali fra le sue funzioni.
_Avoid_: reparto, team

**Fornitori preferiti**:
L'elenco ordinato dei **Fornitori** scelti per un **Modello**, con una spunta per ciascuno; senza scelta vale «Il più veloce al momento». Se il primo è guasto subentrano gli altri scelti, poi gli altri ammessi. Un fornitore che le regole sui dati non ammettono più resta nell'elenco con un avviso.
_Avoid_: fornitore preferito (singolare), provider preferito

**Soglia di conferma**:
Quante azioni di un tipo (creazioni, modifiche, eliminazioni) l'assistente scrive subito per una persona, contate su un certo numero di minuti; oltre, mostra l'anteprima e aspetta «Conferma». È il riquadro «Quando chiedere conferma» di **Scritture**.
_Avoid_: limite di scrittura, tetto

**Blocco di sicurezza**:
Il numero di azioni oltre il quale l'assistente non scrive più per una persona, nemmeno con «Conferma», contate sull'ultima ora e sulle ultime 24 ore. È il riquadro «Blocco di sicurezza» di **Scritture**.
_Avoid_: limite orario, limite giornaliero

**Divieto**:
Ciò che il `super-admin` toglie all'AI per un ruolo o per una persona: la lettura, l'inserimento, la modifica o la cancellazione dei dati. Non cambia i permessi di QNET2: la persona continua a lavorare dalle pagine. Vietare la lettura vieta anche le altre tre azioni.
_Avoid_: blocco, permesso (per ciò che si toglie)

**Eccezione**:
L'impostazione che una persona ha per sé su un'azione, vietata o consentita, e che prevale sul **Divieto** del suo ruolo. Resta finché il `super-admin` non la cambia, anche se il ruolo cambia; «Torna al gruppo» la toglie.
_Avoid_: override, deroga
