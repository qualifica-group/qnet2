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
Chi esegue un **Modello** dentro OpenRouter, per esempio DeepInfra; con Anthropic e OpenAI coincide con il **Servizio**.
_Avoid_: provider (senza specificare), servizio

**Catena dei modelli**:
L'elenco ordinato dei **Modelli** che l'assistente prova per una richiesta: in prima posizione il **Modello principale**, poi fino a quattro **Modelli di riserva**. Ogni posizione ha il suo **Fornitore** e il suo **Livello di ragionamento**.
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

**Tetto di spesa**:
Il massimo che l'assistente può spendere in un mese, in dollari come lo fatturano i **Servizi**, per persona o in totale.
_Avoid_: budget, limite di costo

**Divieto**:
Ciò che il `super-admin` toglie all'AI per un ruolo o per una persona: la lettura, l'inserimento, la modifica o la cancellazione dei dati. Non cambia i permessi di QNET2: la persona continua a lavorare dalle pagine. Vietare la lettura vieta anche le altre tre azioni.
_Avoid_: blocco, permesso (per ciò che si toglie)

**Eccezione**:
L'impostazione che una persona ha per sé su un'azione, vietata o consentita, e che prevale sul **Divieto** del suo ruolo. Resta finché il `super-admin` non la cambia, anche se il ruolo cambia; «Torna al gruppo» la toglie.
_Avoid_: override, deroga
