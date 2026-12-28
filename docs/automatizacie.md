# Automatizácie

V appke sa automatizácie volajú **Pomocníci** (anglicky Helpers, adresa `/helpers`). V kóde a databáze ostáva názov `automatization`.

Každý používateľ si ich nastavuje sám v sekcii **Pomocníci**. Spracúvajú sa raz denne o 8:00 (`Europe/Bratislava`).

| Automatizácia | Pomocník v appke | Typ v kóde | Opakovanie |
|---|---|---|---|
| [Automatické generovanie faktúr](#1-automatické-generovanie-faktúr) | Fakturant | `invoice_auto_gen` | mesačne |
| [Mesačný report faktúr](#2-mesačný-report-faktúr) | Reportér | `invoice_report` | mesačne |
| [Upozornenie na faktúry po splatnosti](#3-upozornenie-na-faktúry-po-splatnosti) | Strážca splatnosti | `invoice_due_reminder` | denne |

Všetky posielajú e-mail **používateľovi aplikácie**, nie jeho klientovi.

Označovanie faktúr po splatnosti nie je automatizácia, [robí ho appka sama](#faktúry-po-splatnosti).

## 1. Automatické generovanie faktúr

Vytvorí faktúru pre vybraného klienta a pošle používateľovi e-mail s jej číslom, splatnosťou a sumou. Každý klient môže mať vlastnú automatizáciu s vlastnými cenami.

- **Nastavenie:** klient, dátum prvého spustenia a 1 až 20 položiek. Každá položka má názov, množstvo, jednotku, cenu a DPH.
- **Vytvorená faktúra:** stav Koncept, dátum vystavenia dnes, splatnosť o 14 dní, mena podľa profilu používateľa.

## 2. Mesačný report faktúr

Pošle súhrn faktúr vystavených v predchádzajúcom kalendárnom mesiaci: celkom fakturované, zaplatené, čakajúce na úhradu, po splatnosti, koncepty (ak nejaké sú) a počet faktúr.

- **Nastavenie:** dátum prvého spustenia.

## 3. Upozornenie na faktúry po splatnosti

Pošle zoznam odoslaných faktúr, ktoré prekročili splatnosť a nie sú označené ako uhradené. Appka nevidí platby na účte, preto e-mail vyzýva na kontrolu platby.

- **Nastavenie:** žiadne, len zapnuté alebo vypnuté. Každý používateľ môže mať jedno.
- Na každú faktúru upozorní raz. Prvý beh pošle všetko, čo je v tej chvíli po splatnosti.
- Ak nie je nič nové, e-mail sa neposiela.

## Faktúry po splatnosti

Príkaz `invoices:mark-overdue` každý deň o polnoci prepne odoslané faktúry s uplynutou splatnosťou na Po splatnosti. Platí pre všetkých používateľov a nedá sa vypnúť.

## Ako to funguje

```
scheduler (denne 8:00) → automatizations:process → AutomatizationProcessor → handler → e-mail vo fronte
```

- Spracujú sa aktívne automatizácie, ktorých `date_trigger` je dnes alebo v minulosti.
- Po úspechu sa `date_trigger` posunie na ďalší deň alebo mesiac. Vynechané mesiace sa nedobiehajú po jednom, prebehne len jeden beh.
- Po chybe sa dátum neposunie a automatizácia sa skúsi znova pri ďalšom behu. Chyba sa zapíše do logu.

### Kde je čo v kóde

| Čo | Kde |
|---|---|
| Plán spúšťania | `routes/console.php` |
| Príkazy | `app/Console/Commands/ProcessAutomatizations.php`, `MarkOverdueInvoices.php` |
| Označenie po splatnosti | `InvoiceService::markOverdueInvoices()` |
| Spracovanie a posun dátumu | `app/Services/AutomatizationProcessor.php` |
| Handler pre každý typ | `app/Automatizations/Handlers/` |
| Zoznam typov | `app/Enums/AutomatizationType.php` |
| E-maily | `app/Mail/`, `resources/views/mail/automatization/`, vzhľad `resources/views/vendor/mail/` |
| Texty | `lang/{sk,en}/automatization.php` |
| Postavičky pomocníkov | `resources/js/assets/helpers/`, `resources/js/Components/HelperAvatar.vue` |
| Testy | `tests/Feature/Automatizations/` |

### Spustenie

```bash
php artisan automatizations:process   # spracuje všetko splatné hneď
php artisan invoices:mark-overdue     # označí faktúry po splatnosti
php artisan schedule:work             # scheduler
php artisan queue:work                # odosielanie e-mailov z fronty
```

Na serveri musia trvalo bežať `schedule:work` aj `queue:work` a `MAIL_*` v `.env` musí smerovať na funkčný SMTP server.
