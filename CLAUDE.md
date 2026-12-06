# Clidante Formulario

Questionario di qualità percepita (Md-10.1) di Clidante, portato sul sito WordPress con il plugin `clidante-surveys` e relative statistiche.

## Dove sta il lavoro
- Plugin: `clidante-surveys/`.
- Documento del questionario: `docs/questionario-md-10-1.md`.
- Ambiente di test: WordPress Playground, vedi `dev/README.md`.

## Regole
- Rispondere in italiano.
- Prefisso `clsv_`, text domain `clidante-surveys`, compatibile PHP 8.2, guard `ABSPATH` in ogni file.
- Il sito di produzione non si modifica mai direttamente: ogni modifica si prova prima in locale.
- Non interferire con i moduli di contatto esistenti del sito.
- Risposte anonime: mai salvare IP o dati personali. Nei test solo dati finti.
- Repo pubblico: niente credenziali, dati del cliente o dettagli dell'infrastruttura nei file versionati (le note private vanno in `CLAUDE.local.md`, escluso da git).
