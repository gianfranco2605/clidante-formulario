# Ambiente di test (WordPress Playground)

Sito WordPress usa e getta, solo in locale, che si azzera a ogni riavvio. Serve Node.js 20.18 o più recente.

Dalla cartella principale del repo:

```bash
npx @wp-playground/cli@latest server --php=8.2 --wp=6.9 --port=9400 --login --mount-before-install="$(pwd)/clidante-surveys:/wordpress/wp-content/plugins/clidante-surveys" --blueprint="$(pwd)/dev/blueprint.json"
```

Poi apri http://127.0.0.1:9400.

- `blueprint.json` attiva il plugin, crea il questionario Md-10.1 pubblicato, la pagina `/questionario/` e un utente di prova con ruolo "Insegnante questionari".
- Admin: accesso automatico.
- Utente di prova: `insegnante` / `clidante-test-locale`. Esiste solo in questo sito di test usa e getta, mai in produzione.
