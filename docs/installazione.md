# Installazione di Clidante Surveys su un sito WordPress

Istruzioni generiche per installare il plugin su un sito vero. Il pacchetto si crea dalla cartella `clidante-surveys/` del repo:

```bash
zip -r -X clidante-surveys-0.9.4.zip clidante-surveys -x '*.DS_Store'
```

La cartella principale dentro lo zip deve chiamarsi `clidante-surveys`.

## Prima di cominciare

1. **Copia di sicurezza** di database e file del sito (anche solo `wp-content/plugins` e un dump del DB).
2. Meglio provare **prima su una copia** del sito, mai direttamente sulla produzione.
3. Requisiti: WordPress 6.x, PHP 8.2 o superiore.

## Installazione

Scegli una delle due strade.

**A. Dal pannello WordPress**
1. Plugin → Aggiungi nuovo → Carica plugin.
2. Scegli `clidante-surveys-0.9.4.zip` e clicca Installa.
3. Clicca Attiva.

**B. Via FTP**
1. Scompatta lo zip sul computer.
2. Carica la cartella `clidante-surveys` in `wp-content/plugins/`.
3. In Plugin, attiva «Clidante Surveys».

All'attivazione il plugin crea da solo le tabelle (`clsv_responses`, `clsv_answers`, `clsv_visits`, con il prefisso del sito) e il ruolo «Insegnante questionari». Non tocca altri plugin né i moduli di contatto.

## Configurazione

1. **Account dell'insegnante**: Utenti → Aggiungi nuovo, ruolo «Insegnante questionari». Se è disponibile l'italiano, la bacheca parte in italiano. Dopo l'accesso va direttamente nei questionari.
2. **Questionario**: Questionari → Aggiungi. Per partire dal modello già pronto in 4 lingue usa il pulsante «Crea dal modello Md-10.1» (è l'avviso in cima all'elenco dei questionari).
3. **Link per gli studenti**: non serve creare nessuna pagina. Il link (`https://sito/q/codice/`) è nel riquadro «Link per gli studenti» del questionario, con il codice QR. La pagina mostra solo logo e modulo, senza header e footer del tema; il logo è quello impostato nel tema. Dopo l'attivazione le regole degli indirizzi si aggiornano da sole; se il link `/q/…` desse «pagina non trovata», apri Impostazioni → Permalink e premi Salva.
   Facoltativo: lo shortcode `[clidante_survey]` in una pagina continua a funzionare con il vecchio indirizzo `?qs=codice`.
4. **Antispam**: se il sito ha già le chiavi Cloudflare Turnstile (per esempio dei moduli di contatto), il plugin le riusa da solo. Se non ci sono, funzionano comunque l'esca antispam e i limiti del server.
5. **Cache**: la pagina del questionario viene esclusa dalla cache dal plugin (LiteSpeed Cache e plugin che rispettano `DONOTCACHEPAGE`). Se usi un'altra cache, escludi a mano quella pagina.

## Prova finale (da una finestra in incognito)

1. Apri il link del questionario con «Apri come prova», compila e invia una risposta: non conta nelle statistiche e si elimina dal riquadro «Prove».
2. Entra come insegnante: Questionari → Statistiche. Controlla che compaia il riquadro «Prove» con la risposta, poi eliminala. Apri anche il link normale da una finestra in incognito, senza «Apri come prova», per vedere cosa vedono gli studenti.
3. Prova anche da telefono (tasto «indietro» e pulsanti fissi in basso).

Usa solo dati finti: le risposte sono anonime, il plugin non salva IP né dati personali.

## Aggiornare

Sostituisci la cartella `clidante-surveys` con la nuova versione (stessa procedura via pannello o FTP). Le tabelle si aggiornano da sole solo se cambia lo schema.

## Tornare indietro

- **Disattivare**: Plugin → Disattiva. Il modulo sparisce dalla pagina, i dati restano.
- **Cancellare il plugin** (Plugin → Elimina): oltre ai file, si eliminano **in modo definitivo** questionari, risposte, contatori, ruolo «Insegnante questionari» e opzioni del plugin. Prima fai l'esportazione Excel delle statistiche. Per conservare i dati anche alla cancellazione, aggiungi in `wp-config.php`: `define( 'CLSV_KEEP_DATA', true );`.
- **Eliminare solo i file via FTP** non esegue la pulizia: le tabelle `clsv_*` e il ruolo restano nel database.
