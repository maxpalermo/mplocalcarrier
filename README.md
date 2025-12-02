# MP Corriere Locale (`mplocalcarrier`)

Modulo PrestaShop per la gestione dei corrieri disponibili in base alla **località di consegna** (CAP, città, provincia).

Consente di collegare una o più modalità di spedizione a ciascuna località presente nel database BRT (file `data/brt_localita.json`) e di **filtrare automaticamente** l’elenco dei corrieri mostrati al cliente in checkout, in base all’indirizzo inserito.

---

## Autore

-   **Nome:** Massimiliano Palermo
-   **Email:** maxx.palermo@gmail.com
-   **Copyright:** Since 2016 Massimiliano Palermo

---

## Licenza

Questo modulo è rilasciato sotto licenza **Academic Free License 3.0 (AFL-3.0)**.

Il testo completo della licenza è disponibile all’indirizzo:

-   https://opensource.org/licenses/AFL-3.0

oppure nel file `LICENSE.md` incluso nel pacchetto.

---

## Requisiti

-   **PrestaShop:** dalla versione **8.0.0** in su
-   **Database:** MySQL con supporto a campi JSON (usati per alias e lista corrieri)

Per la funzionalità di import da file Excel (XLSX) è necessaria la libreria **PhpSpreadsheet**, installata tramite Composer.

---

## Installazione

1. Copiare la cartella `mplocalcarrier` nella directory `modules/` della propria installazione PrestaShop.
2. Nel back office, andare in **"Moduli → Gestione moduli"** e installare il modulo **"MP Corriere Locale"**.
3. In fase di installazione viene creata la tabella `PREFIX_carrier_brt_localita` e vengono importati i dati dal file `data/brt_localita.json`.
4. (Opzionale, ma consigliato se si vuole usare l’import XLSX)
    - Entrare nella cartella del modulo `mplocalcarrier`.
    - Eseguire `composer install` per installare le dipendenze (in particolare PhpSpreadsheet).  
      In assenza del file `vendor/autoload.php`, l’upload dei file XLSX verrà bloccato con un messaggio di errore.

---

## Configurazione

### 1. Impostazione del corriere di default

Il modulo utilizza un **corriere di default** che resta sempre disponibile, anche quando non esiste alcuna regola specifica per la località del cliente.

1. Nel back office andare su **"Moduli → Gestione moduli"**.
2. Cercare **"MP Corriere Locale"** e cliccare su **Configura**.
3. Selezionare il **corriere predefinito** dal campo dedicato e salvare.

Internamente il valore è salvato nella configurazione `MP_LOCAL_CARRIER_DEFAULT_CARRIER`.

### 2. Gestione delle località BRT e dei corrieri

All’installazione il modulo crea una voce di menu sotto **Spedizione**:

-   **Spedizione → MP Corriere Locale**

Da qui è possibile:

-   **Visualizzare l’elenco delle località** (CAP, Località, Provincia, Zona, Tempi) derivato dal file `brt_localita.json`.
-   **Abilitare/disabilitare** le righe (campo `active`).
-   **Associare o rimuovere corrieri** alle singole località.
-   **Gestire gli alias** delle località per migliorare la corrispondenza con i nomi città inseriti dal cliente.

I campi principali della tabella `carrier_brt_localita` sono:

-   `cap` – CAP della località.
-   `localita` – Nome della città/località.
-   `prov` – Sigla provincia.
-   `zone` – Zona logistica (come da file BRT).
-   `tempi` – Tempi di consegna.
-   `alias` – JSON contenente un array di alias normalizzati per la località.
-   `carrier` – JSON contenente un array di **nomi di corrieri PrestaShop** associati alla località.
-   `active` – Flag di attivazione della riga.

### 3. Importazione alias da file Excel (XLSX)

Nella pagina amministrativa del modulo è possibile **caricare un file XLSX** per aggiornare gli alias delle località:

-   Il modulo utilizza `PhpOffice\PhpSpreadsheet` per leggere il file.
-   La **prima riga** è interpretata come intestazione (header).
-   È prevista una colonna `ALIAS` che contiene gli alias separati da virgola.
-   Per ogni riga, gli alias vengono:
    -   divisi per virgola,
    -   convertiti in minuscolo,
    -   ripuliti da spazi e caratteri speciali,
    -   salvati nel campo JSON `alias`.

Gli alias vengono poi usati in fase di ricerca corrieri per aumentare le possibilità di match tra il nome città inserito dal cliente e la località presente in tabella.

---

## Funzionamento in front office

Il cuore del comportamento front office è il filtro sui corrieri disponibili in base all’indirizzo di consegna.

Durante il checkout:

1. PrestaShop calcola la lista dei corrieri disponibili normalmente.
2. Il modulo intercetta questa lista tramite l’hook `actionFilterDeliveryOptionList`.
3. Per l’indirizzo di consegna del carrello:
    - legge CAP, città e provincia,
    - interroga la tabella `carrier_brt_localita` tramite `ModelCarrierBrtLocalita::getCarriersByAddress($address)`.
4. Il metodo `getCarriersByAddress` effettua il match in questo modo:
    - match per **CAP**,
    - match per **nome località normalizzato** (rimozione di spazi e punteggiatura, confronto in minuscolo),
    - match per **alias** (ricerca JSON in campo `alias`).
5. Se viene trovata almeno una riga, il campo `carrier` (JSON) restituisce l’elenco dei **nomi di corriere** ammessi per quella località.

Di conseguenza, nel dropdown dei metodi di spedizione il cliente vedrà:

-   il **corriere di default** configurato nel modulo (se non cancellato o disattivato),
-   solo i corrieri i cui nomi sono presenti nella lista associata alla località corrente,
-   tutti gli altri corrieri vengono rimossi dalla lista per quella località.

Se non viene trovata nessuna corrispondenza in tabella, resterà visibile soltanto il corriere di default (se configurato).

---

## Uso tipico

1. **Installare** il modulo e verificare che la tabella `carrier_brt_localita` sia popolata dai dati BRT.
2. **Configurare il corriere di default**.
3. Da **Spedizione → MP Corriere Locale**:
    - abilitare/disabilitare le località da usare,
    - associare ai CAP/località i corrieri effettivamente disponibili per quella zona,
    - facoltativamente caricare un file XLSX per completare/aggiornare gli alias.
4. Effettuare un **test di checkout** inserendo un indirizzo di consegna con CAP e città reali e verificare che l’elenco dei corrieri mostrato sia coerente con le regole configurate.

In questo modo il negozio mostrerà al cliente soltanto i corrieri realmente disponibili per la sua località, riducendo errori di spedizione e necessità di intervento manuale.
