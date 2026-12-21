# Installazione di Clidante Test di livello su un sito WordPress

Istruzioni generiche per installare il plugin `clidante-placement` su un sito vero. Il pacchetto si crea dalla cartella `clidante-placement/` del repo:

```bash
zip -r -X clidante-placement-1.0.0.zip clidante-placement -x '*.DS_Store'
```

La cartella principale dentro lo zip deve chiamarsi `clidante-placement`. Il plugin è indipendente da Clidante Surveys: si può installare con o senza il questionario.

## Prima di cominciare

1. **Copia di sicurezza** di database e file del sito.
2. Meglio provare **prima su una copia** del sito, mai direttamente sulla produzione.
3. Requisiti: WordPress 6.x, PHP 8.0 o superiore (provato con 8.2), permalink diversi da «Semplice».
4. Il plugin tratta **dati personali** (nome, email, studi precedenti, risposte): prima di usarlo con candidati veri controlla con la scuola il testo dell'informativa e il periodo di conservazione.

## Installazione

**A. Dal pannello WordPress**: Plugin → Aggiungi nuovo → Carica plugin → `clidante-placement-1.0.0.zip` → Installa → Attiva.

**B. Via FTP**: carica la cartella `clidante-placement` in `wp-content/plugins/`, poi in Plugin attiva «Clidante Test di livello».

All'attivazione il plugin crea le tabelle `clpt_attempts` e `clpt_answers` (con il prefisso del sito), il ruolo «Correttore test di livello» e i permessi dell'amministratore. Non tocca altri plugin, il tema né i moduli di contatto.

## Configurazione

1. **Account dei correttori**: Utenti → Aggiungi nuovo, ruolo «Correttore test di livello». Possono gestire i test, correggere e vedere le statistiche; eliminare candidati resta all'amministratore. Se la stessa persona gestisce anche i questionari, scegli come ruolo «Insegnante questionari» e nel suo profilo, sezione «Test di livello», spunta «Anche correttore test di livello»: avrà entrambi i menu.
2. **Domande**: le domande della scuola non sono nel pacchetto. In **Test di livello → Tutti i test** usa il modulo di importazione («Importa») con il file JSON preparato in locale (contiene le soluzioni: non va pubblicato né mandato per email). Il test importato è in bozza: controllalo e pubblicalo. Per provare senza domande vere c'è «Crea il test di esempio».
3. **Impostazioni del test** (nella pagina del test): lingue dell'interfaccia, testo introduttivo, **informativa** e link alla privacy policy, messaggio finale, soglie del livello stimato, livelli assegnabili, **mesi di conservazione** (di serie 12; 0 = mai). Se cambi il testo dell'informativa la versione sale da sola; ogni candidato resta legato alla versione che ha accettato.
4. **Link per i candidati**: nel riquadro «Link per i candidati» del test (`https://sito/t/codice/`), con il codice QR. La pagina non usa header e footer del tema e non è indicizzata. Se il link desse «pagina non trovata», apri Impostazioni → Permalink e premi Salva.
5. **Antispam**: se il sito ha già le chiavi Cloudflare Turnstile di Contact Form 7, il plugin le riusa; altrimenti si inseriscono in **Test di livello → Impostazioni**. In ogni caso funzionano il campo trappola e il limite di invii.
6. **Cache**: la pagina del test viene esclusa dalla cache (LiteSpeed Cache e plugin che rispettano `DONOTCACHEPAGE`). Con un'altra cache, escludi a mano gli indirizzi `/t/`.
7. **Privacy policy**: in Impostazioni → Privacy → «Guida alla policy» c'è un testo suggerito per il test di livello da copiare nella pagina della privacy.

## Prova finale (da una finestra in incognito)

1. Apri il link del test con «Apri come prova», compila con dati finti e invia: l'invio compare in Candidati → Tipo «Prove» e non conta nelle statistiche. Poi eliminalo.
2. Entra come correttore: correggi la prova, assegna un livello, controlla Statistiche ed esportazioni.
3. Apri il link normale da telefono per vedere cosa vedono i candidati.

## Dati personali

- Nessun indirizzo IP né dato del browser viene salvato.
- La cancellazione per conservazione avviene una volta al giorno (WP-Cron o, se è spento, alla prima visita in bacheca dello staff).
- Richieste degli interessati: **Strumenti → Esporta i dati personali** e **Strumenti → Cancella i dati personali** con l'email del candidato.

## Aggiornare

Sostituisci la cartella `clidante-placement` con la nuova versione. Tabelle e permessi si aggiornano da soli.

## Tornare indietro

- **Disattivare**: il link `/t/` smette di funzionare, i dati restano.
- **Cancellare il plugin** (Plugin → Elimina): si eliminano **in modo definitivo** test, candidati, risposte, ruolo «Correttore test di livello», permessi e opzioni del plugin. Prima esporta quello che serve. Per conservare i dati: `define( 'CLPT_KEEP_DATA', true );` in `wp-config.php`. Il questionario Clidante Surveys non viene toccato.
- **Eliminare solo i file via FTP** non esegue la pulizia: tabelle `clpt_*` e ruolo restano nel database.
