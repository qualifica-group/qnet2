import type { HelpSection } from '../../../types'
import { parentCategoryMenuSection } from './parent-category-menu'

/** List filters of the work-orders guide and its parent category pages (spec 0439), split out to stay under the file-size limit. */
export const listFilterSections: HelpSection[] = [
    {
      id: 'list-filters',
      title: "Filtri predefiniti, categoria e anagrafica",
      blocks: [
        {
          type: 'paragraph',
          text: "Come nel vecchio QNet, i filtri della pagina **Commesse** stanno sopra l'elenco, senza riquadro. Si mostrano e si nascondono, insieme ai **filtri salvati**, con l'icona dell'**imbuto** nell'intestazione della tabella, accanto ai tre puntini, e li ritrovi come li hai lasciati (aperti o chiusi) anche le volte successive, nel browser che stai usando; quando sono nascosti l'imbuto mostra quanti filtri sono attivi. I filtri sono: **Titolo** (le commesse il cui titolo contiene il testo scritto), **Anagrafica** (il cliente), **Mese**, **Categoria madre**, **Sottocategoria**, **Responsabili** e **Partecipanti**. **Sottocategoria** compare solo dopo aver scelto una **Categoria madre** (e sempre nelle pagine per categoria madre) ed elenca solo le categorie sotto quelle scelte, comprese quelle delle categorie vecchie collegate: restringe alle commesse di quelle sottocategorie; svuotando la **Categoria madre** sparisce e non filtra più. In ogni elenco a tendina puoi scrivere per cercare la voce. Non ci sono i pulsanti **Applica** e **Azzera**: l'elenco si aggiorna da solo appena scegli una voce o smetti di scrivere; per togliere un filtro svuota il campo (nelle tendine con la **X**). I filtri applicati compaiono nell'intestazione della tabella, accanto al numero di righe, ognuno con la sua **X**, seguiti da **Azzera tutto**. **Mese** tiene le commesse con la **data di inizio** in quel mese dell'**anno in corso**, come nel vecchio QNet: per un altro anno usa il filtro della colonna **Data inizio**. In questa pagina non c'è la ricerca rapida: per cercare per codice usa il filtro della colonna **Commessa n.**.",
        },
        {
          type: 'paragraph',
          text: "All'apertura la pagina **Commesse** mostra tutti i record che il tuo profilo ti permette di vedere, senza un filtro **Assegnazione**: con il permesso di vedere tutto vedi tutto, altrimenti vedi le commesse dove sei **Responsabile** o **Partecipante** (e quelle della tua sede o della tua competenza, se il profilo lo prevede). La **Categoria madre** parte vuota, e vuota vale per tutte le categorie madri in cui sei abilitato: se sei abilitato a tutte vedi le commesse di ogni categoria, altrimenti le commesse delle tue categorie (con tutte le loro sottocategorie) più quelle, di qualunque categoria, dove sei **Responsabile** o **Partecipante**: una commessa che ti assegnano fuori dalla tua competenza resta in elenco. Aprendo l'elenco del campo trovi solo le categorie madri che puoi scegliere: tutte se sei abilitato a tutto, altrimenti solo le tue. Scegline una o più per restringere (nella pagina **Commesse** l'elenco si aggiorna subito, in **Commesse di Progetto** premi **Applica**): vedi solo le commesse di quelle categorie (anche quelle dove sei Responsabile o Partecipante di altre categorie escono dall'elenco) e la scelta resta salvata.",
        },
        {
          type: 'paragraph',
          text: "Con il permesso di vedere tutto (per esempio il ruolo admin) sei abilitato a tutte le categorie madri, qualunque sia la tua competenza. Altrimenti le categorie in cui sei abilitato sono le categorie di competenza del tuo profilo (l'ambito di assegnazione); se non hai categorie di competenza **Categoria madre** non limita nulla. I filtri non allargano mai ciò che il tuo profilo può vedere.",
        },
        {
          type: 'paragraph',
          text: "In **Anagrafica** puoi scegliere uno o più clienti (in **Commesse di Progetto** c'è anche **Categoria prodotto**, solo quella categoria). I filtri non allargano ciò che puoi vedere: restano valide le regole di visibilità del tuo profilo. Una commessa rientra in una categoria se la categoria è tra i prodotti delle **righe di ricavo delle offerte da cui nasce**: l'offerta collegata e, per una commessa multi-offerta, le offerte delle righe che contiene. Le righe di costo non contano. Per una commessa multi-offerta vale anche il cliente di ciascuna offerta.",
        },
        {
          type: 'paragraph',
          text: "Le colonne dei campi flessibili compaiono in fondo all'elenco quando la **Categoria madre** indica una sola categoria madre attuale (per esempio ISO). Nella pagina **Commesse** (e nelle sue pagine per categoria madre) sono i campi della categoria madre **e di tutte le sue sottocategorie**, perché molti campi stanno solo su una sottocategoria (per esempio **Totale Ricevuto Regione** sulle classi GOL di Formazione): la cella resta vuota, e in sola lettura, sulle commesse a cui quel campo non si applica. Scegliendo una o più **Sottocategorie** vedi solo i campi di quelle. Scegliendo una categoria madre attuale entrano nell'elenco anche i record delle categorie vecchie collegate (per esempio [OLD] ISO), che nel filtro non compaiono come voci a parte, e le colonne sono prima quelle della categoria attuale, poi quelle delle vecchie. Con due categorie madri attuali diverse vedi i record di entrambe ma nessuna colonna; lo stesso con la **Categoria madre** vuota. Scegliendo una categoria vecchia collegata valgono la sua categoria attuale e tutto il gruppo. Un campo vecchio collegato al suo **Campo attuale** (vedi la guida Attributi) sta nella colonna del campo attuale: mostra il valore del campo nuovo sulle commesse nuove e quello del campo vecchio sulle commesse vecchie, e filtro, ordinamento ed esportazione valgono su entrambi; modificando la cella il valore va nel campo che quella commessa ha. Due campi con lo stesso nome non collegati compaiono in due colonne. Sono i campi della commessa: si ordinano, si filtrano e si esportano; se hai il permesso di modificare le commesse si modificano nella cella, tranne quando il campo non riguarda quella commessa (la cella resta in sola lettura). I valori restano leggibili anche nel dettaglio. Le **Verifiche ispettive** compaiono come colonna **Data verifica ispettiva**: la data della verifica segnata come attiva, vuota se nessuna riga è attiva; le verifiche si gestiscono nel dettaglio della commessa.",
        },
        {
          type: 'note',
          text: "Il limite alle tue categorie con la **Categoria madre** vuota vale solo nella pagina **Commesse**: in **Commesse di Progetto** il campo vuoto non filtra (il suo elenco mostra comunque solo le categorie madri in cui sei abilitato), e nelle sezioni **Commesse** di un contratto o di un'anagrafica il campo non compare. L'esportazione segue i filtri attivi.",
        },
      ],
    },
    parentCategoryMenuSection({ list: 'Commesse', records: 'le commesse', attributeColumns: true }),
]
