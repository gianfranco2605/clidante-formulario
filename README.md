# Clidante Surveys

Plugin WordPress per questionari di qualità percepita, sviluppato per una scuola di lingua italiana.
L'insegnante crea e modifica i questionari dalla bacheca, gli studenti li compilano in 4 lingue e la scuola vede subito le statistiche.

## Funzioni
- **Questionari illimitati** creati dalla bacheca: aggiungi, riordina, duplica domande e questionari.
- **6 tipi di domanda**: scala 1-5, sì/no, scelta singola, scelta multipla, testo breve (una riga, risposte uguali raggruppate nelle statistiche), testo libero.
- **Pensato per il telefono**: il modulo si adatta agli schermi stretti anche con le etichette lunghe in tedesco o francese.
- **4 lingue** (IT/EN/FR/DE) per ogni domanda; lo studente sceglie la lingua nel modulo e il builder segnala le traduzioni mancanti.
- **Link per gli studenti**: ogni questionario ha il suo link, senza dover creare pagine.
- **Statistiche**: media e distribuzione per domanda, percentuali, commenti, filtri per periodo e lingua, stampa.
- **Export CSV** pronto per Excel (UTF-8, separatore `;`, protezione dalle formule).
- **Ruolo "Insegnante questionari"**: gestisce solo i questionari, non il resto del sito.
- **Anti-spam**: honeypot, limite di invii (60 all'ora per rete e browser, modificabile con il filtro `clsv_rate_limit`) e Cloudflare Turnstile. Se Contact Form 7 ha già le chiavi Turnstile, il plugin le riusa; altrimenti si inseriscono in **Questionari → Impostazioni**.
- **Privacy**: risposte anonime, nessun IP salvato (nemmeno verso Cloudflare), pagina non indicizzata e fuori dalla cache. Con Turnstile attivo il browser dello studente contatta Cloudflare, da indicare nella privacy policy del sito.
- **Modello Md-10.1** già pronto (34 campi), vedi `docs/questionario-md-10-1.md`.

## Installazione
1. Copia la cartella `clidante-surveys/` in `wp-content/plugins/` e attiva il plugin.
2. Crea una pagina con lo shortcode `[clidante_survey]`: diventa la pagina dei link per gli studenti.
3. In **Questionari** usa **Crea dal modello Md-10.1** oppure **Nuovo questionario**, poi pubblica e copia il link.

Per mostrare un questionario preciso in una pagina: `[clidante_survey id="123"]`.

## Guida per l'insegnante
Guida illustrata in italiano: [PDF](docs/guida/guida-insegnante.pdf) · [HTML](docs/guida/guida-insegnante.html).
Spiega come creare un questionario, tradurlo, dare il link agli studenti, leggere le statistiche e scaricare l'Excel.

## Requisiti
WordPress 6.0+, PHP 8.0+ (testato su PHP 8.2 e WordPress 6.9).

## Sviluppo
Ambiente di test locale con WordPress Playground: vedi `dev/README.md`.

## Stato
Versione 0.4.0, in sviluppo. Da fare: revisione dei testi FR/DE, prova sulla copia completa del sito (WPML, Elementor).
