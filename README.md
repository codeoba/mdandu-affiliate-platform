# Mdandu Affiliate & Commission Platform

Mfumo kamili unaojitegemea (Standalone PHP 8+ & SQLite) wa kuwawezesha **Wafanyabiashara (Merchants)** kuweka bidhaa zao na **Ma-Affiliate / Promoters** kuziuza kwa link za kipekee na kulipwa kamisheni.

## Jinsi ya Kuwasha (Local au Server)
1. Hakikisha una **PHP 8.0+** yenye `pdo_sqlite`.
2. Kwenye terminal ndani ya folda hili, washa:
   ```bash
   php -S localhost:8080 -t public
   ```
3. Fungua kivinjari: `http://localhost:8080`
   - Database (`storage/app.sqlite`) na data za majaribio zinajiunda zenyewe mara ya kwanza!

## Akaunti za Majaribio (Demo)
- **Admin:** `admin@mdandu.co.tz` / `Admin123!`
- **Merchant:** `merchant@mdandu.co.tz` / `Merchant123!`
- **Affiliate:** `affiliate@mdandu.co.tz` / `Affiliate123!`

## Majaribio ya Kiotomatiki (Tests)
```bash
php tests/run_tests.php
```
