# MCP server

Cez MCP server môže Claude pracovať s klientmi a faktúrami používateľa. Sú dve verzie s rovnakými nástrojmi:

| | Lokálna | Verejná |
|---|---|---|
| Spustenie | `php artisan mcp:start invoicius`, len v prostredí `local` | adresa `/mcp`, ak je `MCP_WEB_ENABLED=true` |
| Používateľ | z `MCP_LOCAL_USER_EMAIL`, bez prihlásenia | prihlási sa cez OAuth, potrebuje overený e-mail |
| `get-invoice-pdf` | uloží súbor a vráti cestu | vráti odkaz platný 10 minút |

## Pripojenie

- **claude.ai:** v nastaveniach konektorov pridať vlastný konektor s adresou `https://<doména>/mcp`.
- **Claude Code:** `claude mcp add --transport http invoicius https://<doména>/mcp`, potom `/mcp` a prihlásiť sa.

Pripojené aplikácie vidí používateľ v profile a môže ich tam odpojiť. Zmena hesla a zmazanie účtu odpoja všetky.

Pripojiť sa dá len Claude. Ďalšie aplikácie sa povoľujú v `config/mcp.php`.

## Zapnutie na serveri

1. Vygenerovať kľúče, každý na jeden riadok:

   ```sh
   openssl genrsa -out private.key 4096
   openssl rsa -in private.key -pubout -out public.key
   awk '{printf "%s\\n", $0}' private.key
   awk '{printf "%s\\n", $0}' public.key
   ```

2. Vložiť ich do `.env` na serveri v úvodzovkách ako `PASSPORT_PRIVATE_KEY` a `PASSPORT_PUBLIC_KEY`. Súbory s kľúčmi potom zmazať. Kľúče nepatria do gitu a nesmú sa meniť, inak sa odpoja všetky aplikácie.
3. Overiť, že appka beží za Caddy v privátnej sieti a jej port nie je dostupný z internetu. Hlavičkám `X-Forwarded-*` verí len z privátnych adries.
4. Overiť, že na serveri chodia overovacie e-maily.
5. Nastaviť `MCP_WEB_ENABLED=true` a znovu vytvoriť kontajner.

Vypnutie: `MCP_WEB_ENABLED=false` a znovu vytvoriť kontajner. Aplikácie ostanú pripojené a po zapnutí budú fungovať ďalej, kým neuplynie 30 dní.

Na vývoj stačí `php artisan passport:keys`, kľúče sa uložia do `storage/`.
