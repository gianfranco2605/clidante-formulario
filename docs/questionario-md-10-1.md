# Questionario Qualità Percepita CLIDA (Md-10.1)

Documento del questionario di qualità percepita della scuola (modulo Md-10.1), bilingue italiano/inglese.
È il modello di partenza del plugin **Clidante Surveys**, che lo porta sul sito WordPress in 4 lingue (IT/EN/FR/DE) con statistiche ed export.

## Perché il plugin
- Il modulo attuale non salva le risposte in un archivio centrale della scuola, quindi non si possono fare statistiche.
- Con il plugin le risposte si salvano anonime nel database del sito e le statistiche si vedono dalla bacheca.

## Scala di valutazione (1-5)
| Valore | Italiano | English |
|---|---|---|
| 1 | Insufficiente | Bad |
| 2 | Sufficiente | Enough |
| 3 | Discreto | Quite good |
| 4 | Buono | Good |
| 5 | Ottimo | Very good |

## Sezione 1: profilo dello studente
| # | Campo | Tipo |
|---|---|---|
| 1 | Data e ora di invio (automatica) | sistema |
| 2 | Data | data |
| 3 | Sesso / Gender | scelta |
| 4 | Madrelingua / Mother tongue | testo |
| 5 | Nazionalità / Nationality | testo |
| 6 | Indirizzo alloggio / Accommodation | testo |
| 7 | Età / Age | numero |
| 8 | Come hai conosciuto la scuola | scelta multipla |
| 9 | Perché studi italiano | scelta multipla |
| 10 | Altre lingue straniere | testo |

**Come hai conosciuto la scuola:** Internet, Pubblicità / Advertisement, Amici / Friends, Ist. Italiano di Cultura / Italian Institute, Agenzia / Agency, Università / University, Altro / Something else.

**Perché studi italiano:** Lavoro / Work, Studio / Studying, Piacere / Pleasure, Motivi affettivi / Personal reasons, Fascino per l'Italia / The charm of Italy, Altro / Something else.

## Sezione 2: corso e metodo
| # | Domanda (IT / EN) | Tipo |
|---|---|---|
| 11 | Esprimi un giudizio sul metodo della scuola / Give your opinion on the school's method | scala 1-5 |
| 12 | Esprimi un giudizio sulla qualità dell'insegnamento / How is the quality of the teaching? | scala 1-5 |
| 13 | Esprimi un giudizio sui libri ed il materiale didattico / How are the books and the teaching material? | scala 1-5 |
| 14 | Avresti bisogno di altro materiale didattico? / Do you need further teaching material? | sì/no |
| 15 | Quale livello di soddisfazione, in generale, assegni al corso? / How satisfactory do you feel in regards to do this course? | scala 1-5 |
| 16 | Durante il corso hai avuto dubbi sulla scelta effettuata? / Did you have doubts on your choice during the course? | sì/no |
| 17 | Valuta l'efficacia del corso per le tue esigenze / Evaluate the efficiency of the course according to your needs | scala 1-5 |
| 18 | Valuta il corso rispetto alle tue aspettative / Evaluate the course according to your expectations | scala 1-5 |
| 19 | Suggerimenti sul metodo e l'insegnamento | testo libero |

## Sezione 3: docenti (6 criteri, scala 1-5)
| # | Criterio (IT / EN) |
|---|---|
| 20 | Competenza / Competence |
| 21 | Comunicatività / Communication |
| 22 | Puntualità / Punctuality |
| 23 | Chiarezza nelle spiegazioni / Clearness of explanations |
| 24 | Disponibilità a chiarimenti / Availability to explain |
| 25 | Capacità di suscitare interesse / Ability to raise interest |

## Sezione 3b: staff (3 criteri, scala 1-5)
| # | Criterio (IT / EN) |
|---|---|
| 26 | Correttezza delle informazioni / Accuracy of the information |
| 27 | Gentilezza e disponibilità / Kindness & availability to help |
| 28 | Puntualità / Punctuality |

## Sezione 4: servizi e scuola
| # | Domanda (IT / EN) | Tipo |
|---|---|---|
| 29 | Valutazione attività extra / Evaluation of extra activities | scala 1-5 |
| 30 | Il costo della scuola e dei corsi è / The price for the school and the course is | scelta: Economico / Adeguato / Costoso / Molto costoso |
| 31 | Ti piacerebbe ritornare al CLIDA in futuro? / Would you like to come back to CLIDA in the future? | sì/no |
| 32 | Consiglieresti la scuola ad un amico? / Would you suggest our school to one of your friends? | sì/no |
| 33 | Grado di soddisfazione generale / General satisfaction with the school | scala 1-5 |
| 34 | Suggerimenti sulla gestione generale | testo libero |

## Riepilogo per il plugin
- **34 colonne** in tutto: 1 automatica, 9 profilo, 9 corso, 9 docenti e staff, 6 servizi e chiusura.
- **17 metriche numeriche** (scala 1-5) per le statistiche, raggruppate in 4 categorie: Corso & Metodo (6), Docenti (6), Staff (3), Servizi & Scuola (2).
- **5 domande sì/no o a scelta unica** (14, 16, 30, 31, 32), **2 scelte multiple** e **2 testi liberi**.
- I testi sono in IT/EN; FR e DE vanno aggiunti e controllati da chi conosce le lingue.

## Da confermare con la scuola
- Titoli delle sezioni: nel modulo originale staff e servizi extra sono un'unica sezione 4; nel plugin sono due sezioni separate: «Valutazione dello staff direttivo» (parte 4) e «Attività extra e valutazione generale» (parte 5), come chiesto dalla scuola.
- La data di compilazione: nel plugin è salvata in automatico, quindi la domanda "Data" non serve più.
- Si vuole mantenere il dato nazionalità/alloggio, o rendere il profilo più breve? Sono dati personali e vanno trattati con Complianz.
