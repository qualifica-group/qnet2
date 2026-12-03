# Prompt – Aggiornamento completo di una richiesta dalla checklist

> Prompt da dare al team o all'assistente AI che sviluppa **DocumentiOK**. Richiesta di QNet 2 (spec QNet 0450, 3 dicembre 2026). Estende l'endpoint `POST /api/v1/requests/{external_id}/refresh-rules`, già realizzato, che oggi ricopia solo le regole di validazione.

---

## Ruolo e modo di lavorare

Sei uno sviluppatore senior di **DocumentiOK**. QNet 2 crea richieste di documenti dalle proprie checklist e, quando una checklist viene corretta, chiama `refresh-rules` per portare le correzioni nelle richieste ancora aperte. Oggi la chiamata aggiorna solo le regole: devi fare in modo che, su richiesta, aggiorni l'intera richiesta.

- Prima di scrivere codice, presenta un **piano breve** (servizi, transazione, migrazioni se servono, test). Attendi conferma.
- Riusa la logica di creazione della richiesta dalla checklist e quella attuale di `refresh-rules`.
- Non perdere mai documenti caricati dal cliente.
- Se qualcosa non è descritto qui, chiedi.

---

## 1. Il problema di oggi

QNet chiama `POST /requests/{external_id}/refresh-rules` **senza corpo**. DocumentiOK ricopia nella richiesta solo, per ogni voce: `description`, `allowed_file_types`, `max_file_size_kb`, `validation_prompt`, `validation_rules`, e risponde `{ data: richiesta, meta: { updated_items: number[] } }`.

Restano quelli della creazione:

- `name` delle voci;
- `is_required`, `min_files`, `max_files`;
- il gruppo della voce (`section`) e quindi la struttura ad albero dei gruppi;
- le voci aggiunte o tolte dalla checklist.

Caso reale: richiesta aperta con 7 voci e nessun file. Dopo la correzione della checklist e l'aggiornamento, la richiesta mostra ancora la voce "Bilanci" (nella checklist ora "Documenti di Bilancio", con più file ammessi) e il gruppo "Documenti dei soci" sotto "Documenti del personale" (nella checklist ora sotto "Documenti Personali").

QNet mostra la richiesta così come la restituisce DocumentiOK e non la ricostruisce in locale: la struttura deve coincidere con quella del portale cliente.

## 2. Cosa cambia nell'endpoint

Stesso endpoint, **corpo facoltativo**:

```
POST /api/v1/requests/{external_id}/refresh-rules

{ "scope": "rules" | "full" }     // facoltativo, default "rules"
```

- Senza corpo o con `"rules"`: comportamento e risposta **identici a oggi**.
- Con `"full"`: si applicano le regole del §3. QNet invierà sempre `"full"`.

Risposta 200, `data` con la forma di oggi (sections, items[] con section_index, documents[], contatori ricalcolati), `meta` estesa:

```json
{
  "data": { "...": "richiesta, forma invariata" },
  "meta": {
    "updated_items": [],
    "added_items": [],
    "removed_items": [],
    "kept_items": []
  }
}
```

| Campo `meta` | Contenuto |
| --- | --- |
| `updated_items` | come oggi: id delle voci con documenti la cui regola o `min_files`/`max_files` è cambiata |
| `added_items` | id nella richiesta delle voci aggiunte |
| `removed_items` | id delle voci rimosse (erano senza documenti) |
| `kept_items` | id delle voci non più nella checklist ma tenute perché hanno documenti |

Con `scope: "rules"` la `meta` contiene solo `updated_items`, come oggi.

Errori:

| Errore | Quando |
| --- | --- |
| 422 `status` | richiesta chiusa: completed, expired o cancelled (invariato) |
| 422 `checklist` | checklist eliminata (invariato) |
| 422 `scope` | valore di `scope` non ammesso (nuovo) |
| 409 | richiesta di un'altra origine (invariato) |
| 404 | richiesta inesistente (invariato) |

## 3. Regole dell'aggiornamento completo

La checklist di riferimento è quella che QNet ha inviato con l'ultimo `PUT /checklists/{external_id}`. Per ogni voce: `external_id`, `name`, `description`, `section` (percorso di nomi dal primo livello, `null` senza gruppo), `is_required`, `allowed_file_types`, `max_file_size_kb`, `min_files`, `max_files`, `validation_prompt`, `validation_rules`.

Le voci della richiesta si abbinano a quelle della checklist per **`external_id`** (l'id della voce in QNet, stabile tra le correzioni).

| Caso | Cosa succede | `meta` |
| --- | --- | --- |
| Voce in tutte e due | Si aggiornano `name`, `description`, `section`, ordine, `is_required`, `min_files`, `max_files` e le regole di oggi. Restano id della voce, documenti, versioni, `status`, `status_reason`, esiti manuali. **Vale anche per le voci con documenti già approvati.** | `updated_items` se ha documenti e regola o min/max_files sono cambiati |
| Voce solo nella checklist | Aggiunta con status `pending`. | `added_items` |
| Voce solo nella richiesta, senza documenti | Rimossa. | `removed_items` |
| Voce solo nella richiesta, con documenti | Resta com'è, con file ed esito. | `kept_items` |

Vincoli:

1. **Nessun file rimosso, mai.** `max_files` non scende sotto il numero di documenti correnti già caricati sulla voce: si tiene il maggiore tra il nuovo valore e quel numero.
2. **Gruppi ricostruiti dai percorsi.** La struttura dei gruppi nasce dai percorsi `section` delle voci; un gruppo senza voci non esiste. Gruppi e voci seguono l'ordine della checklist; le voci in `kept_items` vanno in fondo, nel gruppo che avevano.
3. **Nessuna rivalidazione automatica.** Gli esiti non cambiano da soli; la rivalidazione resta un'azione esplicita (`revalidate`).
4. **Il resto della richiesta non cambia.** Titolo, scadenza, destinatario e link cliente restano gli stessi; nessuna email al cliente.
5. **Tutto o niente, idempotente.** Una sola transazione; due chiamate uguali danno lo stesso risultato. I contatori (`items_count`, `items_uploaded_count`, `items_satisfied_count`) vengono ricalcolati.

## 4. Test da fare

Tutti con `scope: "full"` su una richiesta aperta, salvo dove indicato.

1. Voce rinominata, richiesta senza documenti → nome nuovo, stesso id, riportata nella risposta.
2. Voce spostata in un altro gruppo (es. "Documenti dei soci" da sotto "Documenti del personale" a sotto "Documenti Personali") → nuova struttura di `sections`, la voce punta al nuovo gruppo, un gruppo rimasto vuoto non compare.
3. `is_required`, `min_files` o `max_files` cambiati → la voce li riprende; con documenti caricati `max_files` non scende sotto il loro numero e nessun file viene rimosso.
4. Voce nuova nella checklist → compare con status `pending`, è in `added_items`, contatori ricalcolati.
5. Voce tolta dalla checklist → senza documenti sparisce ed è in `removed_items`; con documenti resta, con file ed esito, ed è in `kept_items`.
6. Voci esistenti con documenti → status, motivo, versioni ed esiti manuali invariati; quelle con regole cambiate sono in `updated_items`.
7. Voce con documenti approvati rinominata e spostata → prende nome e gruppo nuovi, documenti ed esito invariati.
8. Nessun corpo o `scope: "rules"` → risposta e comportamento identici a oggi; `scope` non ammesso → 422 `scope`.
9. Il cliente riapre il portale con lo stesso link → vede nomi, gruppi e voci aggiornati.

## 5. Rilascio

Non serve un rilascio coordinato: finché l'estensione non è pubblicata, QNet continua a chiamare l'endpoint senza corpo. Quando ci confermate il rilascio e la specifica OpenAPI aggiornata, QNet invierà `{ "scope": "full" }` sia per la singola richiesta sia per l'aggiornamento in blocco delle richieste aperte, e avviserà l'utente quando `kept_items` non è vuoto.

## 6. Comportamento del portale (risposta di DocumentiOK, 3 dicembre 2026)

- Il portale aperto non si aggiorna da solo, salvo mentre un documento è in validazione: al prossimo caricamento il cliente vede la nuova struttura con l'avviso "La richiesta è stata aggiornata: l'elenco dei documenti è cambiato".
- Se il cliente carica o rimuove un file su una voce appena tolta, il portale rilegge la richiesta e mostra "Questo documento non è più richiesto" con il nuovo elenco.
- Nessun file si perde: una voce con file non viene mai rimossa.
