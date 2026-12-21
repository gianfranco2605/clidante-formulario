# Ambiente di test (WordPress Playground)

Sito WordPress usa e getta, solo in locale, che si azzera a ogni riavvio. Serve Node.js 20.18 o più recente.

Dalla cartella principale del repo:

```bash
npx @wp-playground/cli@latest server --php=8.2 --wp=6.9 --port=9400 --login --mount-before-install="$(pwd)/clidante-surveys:/wordpress/wp-content/plugins/clidante-surveys" --blueprint="$(pwd)/dev/blueprint.json"
```

Poi apri http://127.0.0.1:9400.

- `blueprint.json` installa Contact Form 7 6.1.5 (stessa versione della produzione) con le chiavi Turnstile di test di Cloudflare, attiva il plugin, crea il questionario Md-10.1 pubblicato, la pagina `/questionario/` e un utente di prova con ruolo "Insegnante questionari".
- Admin: accesso automatico al primo avvio; altrimenti `admin` / `clidante-test-locale`.
- Utente di prova: `insegnante` / `clidante-test-locale`.
- Queste password esistono solo in questo sito di test usa e getta, mai in produzione.

## Test di livello (`clidante-placement`)

La configurazione `wp-test` di `.claude/launch.json` monta anche `clidante-placement` e usa `blueprint-placement.json`, che fa tutto quello di `blueprint.json` e in più attiva il test di livello, crea e pubblica il test di esempio (5 domande finte) e l'utente `correttore` (ruolo «Correttore test di livello», stessa password di prova). Comando equivalente:

```bash
npx @wp-playground/cli@latest server --php=8.2 --wp=6.9 --port=9400 --login --mount-before-install="$(pwd)/clidante-surveys:/wordpress/wp-content/plugins/clidante-surveys" --mount-before-install="$(pwd)/clidante-placement:/wordpress/wp-content/plugins/clidante-placement" --blueprint="$(pwd)/dev/blueprint-placement.json"
```

Non usare mai Plugin → Elimina in Playground: cancellerebbe la cartella montata, cioè i sorgenti.

**Domande vere del test**: non sono nel repository. Dal file privato `_privato/test-clida-domande-soluzioni.md` (escluso da git) si genera il file da importare:

```bash
php dev/clida-json.php
```

Le consegne complete delle abbreviazioni («Completa…», «Riscrivi…», «Scegli l'alternativa…») stanno in `_privato/clida-espansioni.json` (anch'esso escluso da git). Scrive `_privato/clida-85.json` e stampa solo i conteggi (85 domande, 100 punti). Il file si importa da Test di livello → «Crea un test da un file JSON», solo su siti locali o sul sito vero: mai in un file versionato.
