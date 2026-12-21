# Guida per chi corregge il test di livello

Per lo staff con il ruolo «Correttore test di livello» (e per l'amministratore). Tutto si trova nel menu **Test di livello** della bacheca di WordPress.

## 1. Il link per i candidati

- Apri **Test di livello → Tutti i test** e poi il test.
- Nel riquadro **Link per i candidati** trovi il link da mandare (`https://sito/t/codice/`), il pulsante **Apri** e il codice QR da stampare o da mettere in una presentazione (**Scarica il QR**).
- **Apri come prova** apre il test segnando l'invio come prova: non entra in statistiche ed esportazioni, e lo puoi eliminare tu dall'elenco «Prove». Usalo per controllare il test prima di mandarlo.
- Il candidato inserisce nome, email, studi precedenti e conferma di aver letto l'informativa; poi risponde alle parti del test una alla volta. Non è obbligato a rispondere a tutto: le domande senza risposta valgono 0.
- Se il candidato ricarica la pagina, le risposte già date restano nel suo browser (i dati personali no).

## 2. Cosa fa da solo il sistema

- **Scelta multipla**: giusta o sbagliata.
- **Risposta breve**: giusta se coincide con una delle risposte accettate. Non contano maiuscole, spazi in più, apostrofi «curvi» e punteggiatura finale; la differenza é/è non conta. Gli accenti mancanti valgono solo nelle domande dove è attivo «accetta anche senza accento».
- **Risposta lunga**: resta **da correggere** a mano.
- Dal punteggio il sistema propone un **livello stimato**. Il **livello assegnato**, quello che conta, lo scegli sempre tu.

## 3. Correggere un candidato

1. **Test di livello → Candidati.** In alto i filtri: test, stato (da correggere / corretto), livello stimato o assegnato, date, ricerca per nome o email. Di serie vedi solo i candidati veri; «Prove» mostra gli invii di prova.
   - Il segno **doppione ×2** indica che la stessa email ha inviato il test più volte.
   - Il segno **N da correggere** indica le risposte lunghe ancora senza punti.
2. Clicca sul nome per aprire la **scheda**: dati del candidato, punti (automatici e a mano), profilo per fascia (A1…C2) e l'elenco delle risposte con la soluzione accanto.
3. Nella colonna **Punti** scrivi i punti delle risposte lunghe, anche a mezzi punti (es. 1,5). Puoi cambiare i punti di qualsiasi domanda se una risposta segnata sbagliata in realtà va bene (o il contrario); per annullare la modifica spunta **torna alla correzione automatica**.
4. Scegli il **livello assegnato** e, se serve, scrivi una **nota interna** (la vede solo lo staff).
5. **Salva correzione.** Quando non resta niente da correggere, lo stato diventa «Corretto» e la scheda mostra chi ha corretto e quando.
6. **Stampa** stampa la scheda senza menu e pulsanti.

Se la scheda dice che le domande sono cambiate mentre il candidato faceva il test, controlla con attenzione le sue risposte.

## 4. Statistiche

**Test di livello → Statistiche** mostra solo dati aggregati dei candidati veri (nessun nome): numero di candidati, media, mediana, intervallo, percentili, distribuzione dei punteggi, livelli stimati e assegnati, punti per fascia, fin dove arrivano i candidati, domande con più errori e, per ogni domanda, quante risposte giuste e come si distribuiscono le scelte.

- **Accetta questa variante**: accanto alle risposte brevi segnate sbagliate. Aggiunge quella risposta a quelle accettate e ricorregge tutti i candidati del test. Cambia i punti e il livello stimato, **mai** il livello assegnato e mai le correzioni fatte a mano.
- **Ricorreggi tutti**: applica le soluzioni attuali a tutti i candidati del test (dopo una modifica delle soluzioni). Anche qui il livello assegnato e le correzioni a mano restano.
- **Esporta statistiche** ed **Esporta candidati con risposte**: file CSV che Excel apre direttamente. Il secondo contiene dati personali: tienilo solo il tempo necessario e non inoltrarlo.

## 5. Dati personali

- Il sistema non salva indirizzi IP né dati del browser.
- I candidati vengono **cancellati in automatico** dopo il periodo indicato nelle impostazioni del test (di serie 12 mesi).
- Se un candidato chiede di vedere o cancellare i suoi dati, l'amministratore usa **Strumenti → Esporta i dati personali** e **Strumenti → Cancella i dati personali** con la sua email.
- Eliminare un candidato a mano è riservato all'amministratore; le prove le può eliminare anche chi gestisce i test.
- Le soluzioni del test non vanno mai mandate fuori dalla scuola. Il file JSON di esportazione del test contiene le soluzioni.
