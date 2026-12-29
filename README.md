# Sustainablejobs.be

Vacaturebank voor duurzaam werk in België, in het Nederlands (`/nl`) en Frans (`/fr`). Gebouwd naar het voorbeeld van Sustainablejobs.com: zelfde huisstijl, header, footer en paginaopbouw.

## Lokaal starten

```sh
composer install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed   # maakt lokaal ook voorbeeldvacatures
php artisan storage:link
npm install && npm run build
php artisan serve --port=8126
```

Tests: `php artisan test`

## Hoe het werkt

- **Geen accounts.** Werkgevers plaatsen via een formulier. De beheerder (`ADMIN_EMAIL`) krijgt een mail met een ondertekende link om de vacature goed te keuren of af te wijzen.
- **Solliciteren** gaat per mail naar de contactpersoon van de vacature. Cv's staan op `PRIVATE_DISK` en zijn nooit publiek.
- **Talen.** Teksten in de code zijn Engelse sleutels; de vertalingen staan in `lang/nl.json` en `lang/fr.json`. URL-delen staan in `config/localized-routes.php`. Controleren: `php artisan translations:missing`.
- **Job alerts en nieuwsbrief** worden alleen opgeslagen. Versturen is nog niet gebouwd.
