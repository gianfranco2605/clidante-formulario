# Clidante Surveys e Test di livello

Due plugin WordPress sviluppati per una scuola di lingua italiana, nello stesso repository e indipendenti tra loro:

- **`clidante-surveys/`** (Clidante Surveys): questionari di qualità percepita, anonimi. Descritto qui sotto.
- **`clidante-placement/`** (Clidante Test di livello): test di livello di italiano per i nuovi studenti. Tratta dati personali dei candidati, separati dal questionario anonimo (tabelle, ruolo, permessi e disinstallazione propri). Descritto in fondo, in «Test di livello».

# Clidante Surveys

Plugin WordPress per questionari di qualità percepita, sviluppato per una scuola di lingua italiana.
L'insegnante crea e modifica i questionari dalla bacheca, gli studenti li compilano in 4 lingue e la scuola vede subito le statistiche.

## Funzioni
- **Questionari illimitati** creati dalla bacheca: aggiungi, riordina, duplica domande e questionari.
- **6 tipi di domanda**: scala 1-5, sì/no, scelta singola, scelta multipla, testo breve (una riga, risposte uguali raggruppate nelle statistiche), testo libero.
- **Grafica del modulo**: niente riquadri, solo filetti; numeri delle domande in una colonna a sinistra; scala 1-5 a cerchi con un filo che si colora fino al voto e la parola sotto (es. «Buono»); sì/no e scelte a pastiglie; avanzamento a tratti (uno per sezione); pulsanti sempre in basso mentre si scorre (barra «sticky»).
- **Una sezione per pagina**: lo studente risponde una sezione alla volta, con barra di avanzamento («Parte 2 di 5») e pulsanti Indietro / Avanti; anche il tasto indietro del telefono torna alla parte precedente senza perdere le risposte. In cima c'è il tempo stimato («Circa 4 minuti»), calcolato dalle domande. Un questionario senza sezioni resta su una pagina sola.
- **Pensato per il telefono**: il modulo si adatta agli schermi stretti anche con le etichette lunghe in tedesco o francese.
- **4 lingue** (IT/EN/FR/DE) per ogni domanda; lo studente sceglie la lingua nel modulo e il builder segnala le traduzioni mancanti.
- **Link e codice QR**: ogni questionario ha il suo link, senza dover creare pagine, e un codice QR da scaricare (PNG) o stampare, disegnato nel browser senza servizi esterni.
- **Statistiche**: media e distribuzione per domanda, percentuali, commenti, filtri per periodo e lingua, stampa.
- **Percorso degli studenti**: quanti aprono il link, iniziano, arrivano a ogni parte e inviano, con il tasso di completamento e il punto in cui si perdono più studenti. Solo contatori anonimi per giorno: niente cookie, IP o identificativi (un segno nella sessione della scheda evita di contare due volte chi ricarica la pagina).
- **Prove separate dai dati veri**: «Apri come prova» (`?prova=1`, solo per chi gestisce i questionari) invia risposte segnate come prova, escluse da statistiche ed export e senza contare nel percorso; si eliminano con un pulsante nelle Statistiche. I dati veri non si cancellano da lì: solo l'amministratore può eliminare per data.
- **Pagina senza header e footer**: il link `/q/codice/` è una pagina a sé (logo del tema + modulo), indipendente da pagine, tema e WPML (niente prefisso della lingua).
- **«Preferisco non rispondere»**: casella opzionale su ogni domanda (accesa di default, spegnibile nel builder); salvata come segnaposto, esclusa da medie e percentuali, contata a parte nelle statistiche e indicata come «Non risponde» nell'export.
- **Lingue per questionario**: casella per ogni lingua nelle impostazioni del questionario; con una lingua sola i pulsanti spariscono.
- **Export CSV** pronto per Excel (UTF-8, separatore `;`, protezione dalle formule).
- **Ruolo "Insegnante questionari"**: gestisce solo i questionari, non il resto del sito. Entra in bacheca anche con WooCommerce attivo (che normalmente la blocca a chi non scrive articoli) e, per i nuovi utenti, la bacheca è in italiano.
- **Si adatta al tema**: i controlli del modulo non prendono gli stili globali di tema ed Elementor; colori modificabili con le variabili CSS `--clsv-accent` (rosso del sito) e `--clsv-selected` (risposta scelta, uguale all'accento se non la cambi).
- **Anti-spam**: honeypot, limite di invii (60 all'ora per rete e browser, modificabile con il filtro `clsv_rate_limit`) e Cloudflare Turnstile (il riquadro compare solo se serve un clic dello studente). Se Contact Form 7 ha già le chiavi Turnstile, il plugin le riusa; altrimenti si inseriscono in **Questionari → Impostazioni**.
- **Cache e ottimizzazioni**: la pagina del modulo resta fuori dalla cache (anche LiteSpeed Cache) e lo script funziona anche se LiteSpeed rinvia o ritarda il JavaScript.
- **Privacy**: risposte anonime, nessun IP salvato (nemmeno verso Cloudflare), pagina non indicizzata, fuori dalla sitemap di Yoast e fuori dalla cache. Con Turnstile attivo il browser dello studente contatta Cloudflare, da indicare nella privacy policy del sito.
- **Modello Md-10.1** già pronto (34 campi), vedi `docs/questionario-md-10-1.md`.

## Installazione
1. Copia la cartella `clidante-surveys/` in `wp-content/plugins/` e attiva il plugin.
2. In **Questionari** usa **Crea dal modello Md-10.1** oppure **Nuovo questionario**, poi pubblica e copia il link (`/q/codice/`).

Facoltativo: per mostrare un questionario preciso in una pagina, `[clidante_survey id="123"]`; il vecchio link con pagina e `?qs=codice` continua a funzionare.

## Licenze di terze parti
`clidante-surveys/assets/vendor/jquery.qrcode.js`: generatore di codici QR di Kazuhiko Arase, licenza MIT (il testo è nell'intestazione del file). «QR Code» è un marchio registrato di DENSO WAVE INCORPORATED.

## Guida per l'insegnante
Guida illustrata in italiano: [PDF](docs/guida/guida-insegnante.pdf) · [HTML](docs/guida/guida-insegnante.html).
Spiega come creare un questionario, tradurlo, dare il link agli studenti, leggere le statistiche e scaricare l'Excel.

## Requisiti
WordPress 6.0+, PHP 8.0+ (testato su PHP 8.2 e WordPress 6.9).

Provato anche su una copia completa del sito della scuola, con PHP 8.2 e MySQL 8.0: WordPress 6.9.4, WPML 4.8 (4 lingue, con String Translation e WooCommerce Multilingual), Elementor 4.0 + Elementor Pro 3.35 e altri componenti aggiuntivi di Elementor, WooCommerce 10.7, Contact Form 7 6.1.5, Yoast SEO 27.4, ACF Pro 6.8.

## Licenza e autore
Creato da [ElPuas Digital Crafts](https://elpuasdigitalcrafts.com/). Licenza GPL-2.0-or-later (la stessa di WordPress). Il testo è nel file `LICENSE`: puoi usare, modificare e ridistribuire il plugin alle stesse condizioni.

## Sviluppo
Ambiente di test locale con WordPress Playground: vedi `dev/README.md`.

## Stato
Versione 0.9.4, in sviluppo. Provato con LiteSpeed Cache (impostazioni del sito vero; l'ottimizzazione non gira sul server di prova), Complianz e Solid Security attivi. Da fare: revisione dei testi FR/DE e prova sul sito vero da una finestra in incognito.

# Test di livello (`clidante-placement`)

Plugin a sé, prefisso `clpt_`, text domain `clidante-placement`. Versione 1.0.1: lo stato dei lavori è in `docs/PLACEMENT-STATE.md`, l'installazione in `docs/installazione-test-di-livello.md`.

- **Tipo di contenuto «Test di livello»** (`clpt_test`), privato e fuori dalle API REST, con permessi propri.
- **Tabelle** `clpt_attempts` (un candidato che invia) e `clpt_answers` (le sue risposte). Nessun IP, nessun user agent.
- **Ruolo «Correttore test di livello»** (`clpt_grader`): gestisce i test, vede le statistiche, vede e corregge i candidati; l'eliminazione dei candidati resta all'amministratore. Il ruolo «Insegnante questionari» non riceve nessun permesso del test; per chi fa tutte e due le cose, nel profilo dell'utente l'amministratore spunta «Anche correttore test di livello», che aggiunge il ruolo del test a quello principale.
- **Disinstallazione**: elimina solo test, tabelle, ruolo, permessi e opzioni `clpt_`; per conservarli, `define( 'CLPT_KEEP_DATA', true );` in `wp-config.php`. Il questionario non viene toccato.
- **Costruttore del test**: domande a scelta singola (con la risposta giusta), a risposta breve (con le risposte accettate e, se serve, «accetta anche senza accento») e a risposta lunga (corrette a mano); punti a mezzi punti, parte della pagina e fascia (A1…C2) per ogni domanda; riordina, duplica, elimina.
- **Impostazioni per test**: lingue dell'interfaccia (IT/EN), testo introduttivo, informativa con versione e link alla privacy policy, messaggio finale, cosa vede il candidato alla fine (di serie solo «grazie»), soglie del livello stimato, livelli assegnabili, mesi di conservazione.
- **Importa ed esporta in JSON** (il file contiene le soluzioni: non va pubblicato); test di esempio con 5 domande inventate in `clidante-placement/examples/`.
- **Pagina del candidato** `/t/<codice>/` (link nella pagina del test, con «Apri come prova»): pagina pulita senza tema, non indicizzata e non messa in cache; prima i dati (nome, email, studi precedenti, presa visione dell'informativa), poi le parti del test una alla volta con barra di avanzamento; IT/EN; le risposte (mai i dati) restano nel browser se la pagina si ricarica; invio con doppio clic di conferma. La pagina non contiene soluzioni né punti.
- **Correzione sul server**: scelte per indice; risposte brevi senza differenza di maiuscole, spazi, apostrofi tipografici, é/è e punteggiatura finale, accenti ignorati solo dove la domanda lo permette; risposte lunghe «da correggere». Livello stimato dalle soglie; quello assegnato lo decide sempre una persona.
- **Antispam**: campo trappola, limite di 30 invii l'ora per browser (solo un'impronta cifrata, mai l'IP; filtro `clpt_rate_limit`), Cloudflare Turnstile con le chiavi di Contact Form 7 o con chiavi proprie in «Impostazioni». Punteggio o livello a fine test si mostrano solo con Turnstile attivo.
- **Modalità prova** (`?prova=1`, solo per chi gestisce i test): l'invio è segnato come prova e resta fuori da statistiche ed export.
- **Candidati**: elenco con filtri (test, stato, livello stimato e assegnato, date, candidati veri o prove, ricerca per nome o email), segnalazione delle email doppie e delle risposte da correggere; scheda del candidato con dati, punti, profilo per fascia, risposte con soluzione, correzione a mezzi punti delle risposte lunghe e modifica dei punti di qualsiasi domanda (con ritorno alla correzione automatica), livello assegnato, nota interna, chi ha corretto e quando, stampa. Eliminare candidati veri richiede il permesso `clpt_delete_candidates` (di serie solo l'amministratore); le prove le elimina anche chi gestisce i test.
- **Statistiche** (solo candidati veri, nessun nome): media, mediana, intervallo, percentili, distribuzione dei punteggi, livelli stimati e assegnati, punti per fascia, fin dove arrivano i candidati, domande con più errori, giuste e scelte per ogni domanda. «Accetta questa variante» sulle risposte brevi e «Ricorreggi tutti» ricorreggono i candidati senza toccare le correzioni a mano né il livello assegnato.
- **Esportazioni CSV** per Excel (UTF-8, «;», protette dalle formule): statistiche per domanda e candidati con le risposte.
- **Codice QR** del link, disegnato dal plugin (il link non passa da servizi esterni), scaricabile in SVG.
- **Privacy**: cancellazione automatica dei candidati dopo i mesi di conservazione del test (una volta al giorno; 0 = mai); esportazione e cancellazione dei dati di un candidato da Strumenti → Esporta / Cancella i dati personali; testo suggerito per la privacy policy; versione dell'informativa che sale da sola quando cambia il testo, con lo storico dei testi e il testo accettato nella scheda del candidato.
- **Guide**: `docs/guida-correttori.md` per lo staff, `docs/installazione-test-di-livello.md` per installare lo zip.
- **Domande vere**: non sono nel repository. Il file JSON con le domande della scuola si prepara in locale e si importa dalla bacheca.
