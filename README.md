# EventVOX voor WordPress

WordPress-plugin voor organisaties die met EventVOX werken. De plugin zelf staat in `eventvox/`; de uitleg voor de
gebruikers in `eventvox/readme.txt` en op de docs-site.

## Wat zit erin

| Onderdeel | Blok / shortcode / widget | Hoe |
|-----------|---------------------------|-----|
| Webshop | `[eventvox_webshop]` | iframe van `<EventVOX>/shop/?t=<organisatie>`; met `?evx_event=<event>` in het adres van de pagina opent hij dat event (`shop/buy`), anders met `event="<uuid>"` (shortcode, blok) het event van die pagina; met `bron="<code>"` (of `?bron=` in het adres van de pagina, dat gaat voor) krijgt het adres `&bron=` (herkomst, `EventVOX_Settings::link_bron`); en altijd `&terug=<deze pagina>` (`EventVOX_Embeds::page_url`): moet de webshop het kader uit (inloggen met Google of Apple), dan toont hij *Terug naar <site>* |
| Keuze van een event | blokken webshop en aanbod, widget Aanbod | `EventVOX_Lists::event_choices()` uit `GET /public/shop/{tenant}/events?limit=50` (alleen in de beheeromgeving opgehaald); een eerder gekozen event dat niet meer te koop is, blijft gekozen (*Eerder gekozen evenement*) |
| Vrijwilligers | `[eventvox_vrijwilligers]` | iframe van `shop/volunteer?t=` |
| Pick-Up formulier | `[eventvox_pickup]` | iframe van `pickup-embed/?tenant=` (de losse, inlijstbare versie van het formulier) |
| Aanbod | `[eventvox_aanbod]`, widget, blok | `GET /public/shop/{tenant}/offer` (60 s cache): per event de types die iedereen mag kopen (`price_cents`, `available`, `can_buy`, `reason`), `products`, `members_only`; per event **Kopen** zoals bij Komende events; `event=` voor één event, `producten="nee"` |
| Komende events | `[eventvox_events]`, widget, blok | `GET /public/shop/{tenant}/events` (met `event=` of `niet=` om 50 gevraagd, dan gefilterd; `niet=`: per komma een ID of het begin van een naam; `weergave=` lijst, kaarten, compact of zijbalk; `uitverkocht="nee"`: om 50 gevraagd, de uitverkochte weg; `zonder_tickets_tekst=` bij een event met `on_sale` false; *Laatste kans* als de laatste `sale_ends_at` van wat te koop is binnen 48 uur valt; `label_tickets=`, `label_laatste_kans=`, `label_dag=`, `datumvlak=` ("nee": uit; blok `label_left`, `label_last`, `label_day`, `date_tile`, standaard aan; widget omgekeerd als vinkje `no_...`, zodat een bestaande widget ze houdt); `alle="ja"`: `&all=1`, ook events zonder tickets met `on_sale` false, zonder link, prijs en knop; een oudere EventVOX negeert `all`); `leeg=` eigen tekst als er niets is; per event *vanaf € 3,50* (laagste prijs van wat te koop is), *Gratis* of *Uitverkocht* uit `GET /public/shop/{tenant}/offer` (geen regel als dat niet antwoordt of het event alleen ledentickets heeft) |
| Pick-Up rondes | `[eventvox_pickup_rondes]`, widget, blok | `GET /public/pickups/{tenant}` |
| Vrijwilliger worden | `[eventvox_vrijwilliger_worden]`, widget, blok | `GET /public/shop/{tenant}` (`volunteer_signup`, `volunteer_intro`); `intro="nee"` alleen de knop |
| Knop | `[eventvox_knop]`, blok | één knop (`tekst=`, `event=`, `bron=`) met de opmaak van het core-blok Knoppen (`wp-block-buttons` > `wp-block-button` > `a.wp-block-button__link.wp-element-button`), zodat het thema er zijn knopstijl op zet; de stijlen `wp-block-button(s)` worden geladen als ze geregistreerd zijn (blokthema's laden ze anders alleen bij een echt Knoppen-blok). Link zoals bij Aanbod (`shop_link`) |
| Aftellen | `[eventvox_aftellen]`, widget, blok | `includes/class-countdown.php`: uit `GET /public/shop/{tenant}/events?limit=50&all=1` het gekozen event (`event=`, `event_naam=` in die lijst), anders het eerste dat te koop is; `tot="verkoop"`: tot de vroegste `sale_starts_at` (status `soon` van `offer_state`), anders het eerste event met die status; de server tekent de tegels, `assets/countdown.js` telt in de browser verder vanaf `data-until` (UTC), toont daarna de tekst van `klaar=` (en bij de verkoop de knop) en haalt die tekst na `data-over` (het einde) weer weg |
| Pagina per event | Instelling *Pagina per event*, `[eventvox_event]`, blok | `includes/class-event-page.php`: rewrite-regel `^<pad van de pagina>/([^/]+)/?$` → `page_id=<pagina>&eventvox_event=<naam>` (opnieuw geflusht als `eventvox_rewrite` niet meer klopt: andere pagina, ander pad of andere permalinks; zonder mooie permalinks `?eventvox_event=`); de naam is `sanitize_title()` van het event uit `events?limit=50&all=1`, met de datum (en zo nodig het begin van het ID) als een eerder event dezelfde naam heeft, een ID werkt ook; een onbekende naam geeft een 404; titel (`the_title`, `document_title_parts`, Yoast `wpseo_*`, Rank Math), canonical, description en `og:` van het event (zonder SEO-plugin eigen tags, `rel_canonical` van WordPress weg); zonder `[eventvox_event]` of het blok op de pagina vervangt `the_content` de inhoud door het event; de events in `wp-sitemap.xml` (`includes/class-sitemap.php`, alleen als WordPress sitemaps heeft); Komende events (naam en afbeelding), Aftellen en de JSON-LD (`url`) linken naar de pagina, de knop Kopen blijft naar de webshop gaan |
| Sponsoren | `[eventvox_sponsoren]`, widget, blok | `GET /public/sponsors/{tenant}[?year=]` (de actieve sponsoren van het jaar: `name`, `package` 0–4, `website`, `logo_url`); per pakket van hoog naar laag, logo met link naar `website` (`rel="sponsored"`), zonder logo de naam; `aantal=` (na het sorteren), `alleen_logos="ja"` |

- De iframes groeien mee met hun inhoud: de EventVOX-pagina's sturen `{ source: 'eventvox-shop', type: 'height' }`
  (en `type: 'top'` om naar boven te scrollen); `assets/embed.js` luistert alleen naar het frame zelf en naar het
  adres van EventVOX. EventVOX staat dat inlijsten toe op https-sites (`frame-ancestors 'self' https:`).
- De lijsten worden op de server opgehaald (`wp_remote_get`, zonder login) en een paar minuten bewaard in een
  transient; een fout één minuut. Bezoekers zien niets als er niets te tonen is, beheerders een korte melding.
  Antwoordt EventVOX niet (geen verbinding, time-out, 5xx, 408, 429), dan het laatste goede antwoord van de afgelopen
  week (`eventvox_api_last_<md5>`, `EventVOX_API::$stale`); een 400/403/404 is een antwoord en krijgt geen oude kopie.
  De eerste storing staat in de optie `eventvox_api_problem` (weg na het volgende goede antwoord).
- Sitegezondheid (`includes/class-health.php`): test *Koppeling met EventVOX* vraagt `events?limit=1` zonder cache;
  goed, niet ingesteld (aanbevolen), organisatie onbekend (404) of niet bereikbaar (kritiek, met *Gemerkt sinds*).
- Sitemap met Yoast SEO of Rank Math (`includes/class-seo-sitemap.php`): die zetten `wp-sitemap.xml` uit; de plugin
  dient zelf `/eventvox-sitemap.xml` (zonder mooie permalinks `/?eventvox_sitemap=1`) met de pagina's van de events en
  zet die in hun index (`wpseo_sitemap_index`, `rank_math/sitemap/index`). Alleen met een pagina per event.
- Komende events met `plaats=` (per komma, de plaats bevat het) en `zoek=` (alle woorden in naam of plaats), zonder
  hoofdletters en accenten (`EventVOX_Lists::fixed_filter`): uit een lijst van 50, daarna zoveel als gevraagd.
- Instellingen > EventVOX: organisatie-ID (tenant-UUID, in EventVOX bij Webshop > Delen), de pagina's met de
  iframes (daar linken de widgets naartoe), en onder Geavanceerd de adressen van EventVOX en de API.
- Shortcode maken (`includes/class-builder.php`, `assets/builder.js`): onderaan Instellingen > EventVOX eerst *Wat wil
  je maken?* (een shortcode uit `EventVOX_Builder::SHORTCODES`), dan de opties daarvan; het script bouwt de shortcode
  (alleen wat van de standaard afwijkt) en vraagt na 400 ms een voorbeeld via admin-ajax `eventvox_preview` (alleen
  `manage_options` met nonce; alleen een shortcode uit die lijst met zijn attributen, als tekst, zonder `"` en `[]`),
  dat de plugin zelf met `do_shortcode` tekent.
- Komende events met `weergave="kalender"` (`EventVOX_Lists::calendar()`): de komende events (50, met `alle=` zoals
  de lijst) per maand in een raster van weken (maandag eerst); de maand uit `?evx_maand=2027-02` (tussen deze maand en
  de laatste met een event), anders de eerste maand met een event; een event van meer dagen op elke dag (hoogstens 31,
  een einde tot 06:00 telt niet als dag); smal (CSS) alleen de dagen met een event onder elkaar. De server tekent elke
  maand van deze tot de laatste met een event (hoogstens 24) als `.eventvox-cal-month`, de gekozen zichtbaar;
  `assets/calendar.js` wisselt bij een klik op de pijl zonder te laden en zet `?evx_maand=` met `replaceState` in het
  adres (niet in de beheeromgeving); zonder script zijn de pijlen gewone links.
- Levend voorbeeld: `countdown.js`, `filter.js` en `calendar.js` (`EventVOX_Blocks::LIVE_SCRIPTS`) zoeken bij elke
  tik of klik opnieuw in het hele document (of luisteren op `document`), zodat inhoud die later komt ook werkt; ze
  worden in de beheeromgeving geladen via `enqueue_block_assets` (de blokeditor, ook in zijn frame) en op de pagina
  van Shortcode maken. Op de site laadt alleen de pagina met dat blok het script.
- Komende events met `voorbij="ja"` (`jaar=`): `GET /public/shop/{tenant}/events?past=1[&year=]`, de laatste eerst,
  zonder prijs, labels, knoppen, link naar de webshop of eventpagina en zonder JSON-LD; een event met een beschrijving
  krijgt *Meer informatie*. Zonder `past: true` in het antwoord (een oudere EventVOX, die de komende events geeft)
  niets, en een beheerder een melding.
- Blokpatronen (`includes/class-patterns.php`): categorie EventVOX met agenda, kalender, voorpagina, terugblik,
  sponsoren en vrijwilliger worden; alleen core-blokken en blokken van de plugin.
- Komende events met `filter="ja"`: boven de lijst een zoekveld en (bij meer dan één) een keuze van plaats en maand
  (`filter_bar()`); elk event heeft `data-evx-text`, `data-evx-place` en `data-evx-month`, `assets/filter.js` zet
  `hidden` op wat niet past (hoofdletters en accenten tellen niet) en toont *Geen events gevonden*.
- De adressen van EventVOX (`https://eventvox.nl`) en de API (`https://api.eventvox.nl`) staan als standaard in
  `EventVOX_Settings::DEFAULTS` en worden alleen opgeslagen als iemand een ander adres invult (een testomgeving): zo
  krijgt elke site een nieuw adres met een update. Verhuist EventVOX weer, zet dan het oude adres in `OLD_DEFAULTS` en
  verhoog `SETTINGS_VERSION`: `migrate()` maakt een opgeslagen oud adres eenmalig leeg (versie 0.1 sloeg de standaard
  `frontend.ingestel.nl` / `backend.ingestel.nl` wel op).
- Blokken zonder build-stap: de server tekent ze (`render_callback`); `assets/blocks.js` geeft alleen de voorvertoning
  en de instellingen in de editor.

## Niets te tonen

De lijsten (Pick-Up rondes, Komende events, Aanbod, Sponsoren) tonen zonder inhoud een standaardtekst
(`EventVOX_Lists::nothing`). `leeg="Tekst"` vervangt die; `leeg=""` (aanwezig en leeg, `hide_empty`) geeft een lege
string, dus geen omhulsel en geen melding. Blokken: `empty` en `hide_empty`.

## Meldingen voor beheerders

Meldingen op de site (`eventvox-notice`: organisatie-ID ontbreekt, module uit, `event=` zonder ID, `event_naam` niet
gevonden) alleen via `EventVOX_Settings::admin_notes()`: `manage_options` en de instelling `admin_notices` (standaard
aan; Instellingen > EventVOX > Meldingen voor beheerders). Bezoekers zien ze nooit.

## Het ID van een event

`event_naam=` (knop, webshop, aanbod, komende events; blokken `event_name`): `EventVOX_Lists::events_named()` zoekt in
`GET /public/shop/{tenant}/events?limit=50` (wat de webshop toont, op datum) de events waarvan de naam zo begint
(`mb_stripos === 0`); `chosen_event()` neemt het eerste, tenzij `event=` een ID geeft (dat gaat voor). Niets gevonden:
de hele webshop, voor een beheerder een melding.

`event=` (webshop, aanbod, komende events, knop) is het ID van het event, zoals EventVOX het bij Delen toont.
`EventVOX_Settings::event_id()` haalt het ook uit een geplakte webshoplink (`?event=` of `?evx_event=`); iets anders
geeft leeg (dus alle events) en voor een beheerder een melding (`EventVOX_Lists::event_note`), nooit stil.

## Stijl van de site

`includes/class-style.php` (`EventVOX_Style`) geeft de iframes van de webshop, de vrijwilligerspagina en het Pick-Up
formulier `?stijl=<json>` mee: `{ a: accent, t: tekst, b: achtergrond, f: lettertype, u: lettertypebestand, r: hoeken px, z: tekstgrootte px }`.
EventVOX (`js/site-style.js` in eventvox-frontend) controleert en past dat toe; in het kader schijnt de site door.

- **Instellingen > EventVOX > Uiterlijk** (`style_mode`): `theme` (standaard; uit `wp_get_global_settings()` /
  `wp_get_global_styles()`: de knopkleur (anders de linkkleur of de palette-kleur primary/accent), tekst en
  achtergrond, het lettertype van de body met het eerste bestand, de afronding van knoppen), met eigen waarden die
  voorgaan (`style_accent`, `style_text`, `style_background`, `style_font`, `style_font_url`, `style_radius`);
  `custom` (alleen de eigen waarden) of `off`. Een klassiek thema geeft niets door: dan eigen waarden.
- **Lettertype van het thema**: browsers laden een lettertype van een andere site alleen met CORS. De plugin levert
  het daarom zelf: `/?eventvox_font=<pad in het thema>` met `Access-Control-Allow-Origin: *`, alleen .woff2/.woff/.ttf/.otf
  binnen de map van het (hoofd)thema (`realpath`), anders 404.
- **Tekstgrootte** (`z`, 12-24 px): `style_size`, anders uit het thema (`styles.typography.fontSize`, een preset uit
  `settings.typography.fontSizes`; meeschalend (`fluid` of `clamp()`): het midden van klein en groot,
  `EventVOX_Style::px()`). EventVOX schaalt de pagina in het kader zo dat de gewone tekst die grootte krijgt.
- **Per blok**: `site_style` (standaard aan) in de blokken webshop, vrijwilligers en Pick-Up; shortcode `stijl="nee"`.
- **Links rechtstreeks naar EventVOX** (geen eigen pagina gekozen; Aanbod, Komende events, Pick-Up rondes, Vrijwilliger
  worden, Knop): ook `?stijl=` (`EventVOX_Lists::styled`; daar zonder kader, dus met de achtergrond van de site), naar
  de webshop en de vrijwilligerspagina ook `&terug=<deze pagina>`. Per blok `site_style`, shortcode `stijl="nee"`. Een
  link naar een eigen pagina krijgt geen `stijl=`: het kader op die pagina zet hem zelf.

## Updates via GitHub Releases

WordPress kijkt standaard alleen op wordpress.org. Deze plugin doet het via GitHub:

- In de kop van `eventvox/eventvox.php` staat `Update URI: https://github.com/Voxxie/eventvox-wordpress`. Daardoor
  vraagt WordPress (5.8+) het filter `update_plugins_github.com` om updates, en nooit wordpress.org.
- `includes/class-updater.php` beantwoordt dat met de nieuwste release
  (`https://api.github.com/repos/Voxxie/eventvox-wordpress/releases/latest`, 6 uur bewaard). WordPress vergelijkt de
  versie zelf en toont dan "Er is een nieuwe versie beschikbaar" bij Plugins, met "Details bekijken" (de release notes)
  en automatische updates als die aan staan. Dashboard > Updates > Opnieuw controleren vraagt meteen opnieuw.
- **De repository moet openbaar zijn.** GitHub geeft anders een 404 aan de sites.

### Een release uitbrengen

Met één knop: **Actions > Release maken > Run workflow** (op `main`). Kies welk deel omhoog gaat (patch, minor of
major) en eventueel een korte titel en eigen notities. De workflow (`.github/workflows/new-release.yml`):

1. draait eerst de controle (`check.yml`: PHP 7.4 en 8.3, de zip bouwen); is die rood, dan komt er geen release;
2. kiest het volgende versienummer na de hoogste tag (`v0.4.0` wordt `v0.4.1`, `v0.5.0` of `v1.0.0`);
3. maakt de release, met als notities de pull requests die sinds de vorige versie gemerged zijn (of je eigen tekst);
4. maakt meteen `eventvox.zip` en hangt die aan de release (`release.yml`).

Werk eerst `eventvox/readme.txt` bij (Changelog, *Volgende versie*), via een pull request; dat is optioneel, maar
handig voor de beheerders.

Met de hand kan het ook:

1. Zet je wijzigingen op `main` (via een pull request).
2. Vul in `eventvox/readme.txt` onder Changelog de nieuwe versie in (optioneel, maar handig).
3. GitHub > Releases > **Draft a new release** > **Choose a tag** > typ de nieuwe versie, bijvoorbeeld `v0.2.0`
   (hoger dan de vorige) > **Create new tag on publish**. Schrijf in de beschrijving wat er nieuw is: dat zien de
   beheerders bij "Details bekijken".
4. **Publish release**. De workflow `Release` (`.github/workflows/release.yml`) maakt dan `eventvox.zip` met dat
   versienummer erin en hangt hem aan de release. Na een minuut staat hij onder Assets.
5. De sites zien de update binnen 6 uur (of meteen met Opnieuw controleren).

Een release zonder `eventvox.zip` wordt niet aangeboden; een pre-release of concept ook niet. Het versienummer in de
code hoef je niet zelf aan te passen: de workflow zet de tag erin (`bin/build-zip.sh`).

### Eerste installatie op een site

Download `eventvox.zip` van de nieuwste release, en in WordPress: Plugins > Nieuwe plugin > Plugin uploaden. Daarna
komen updates vanzelf.

## Lokaal proberen

`bin/build-zip.sh 0.1.0` maakt `eventvox.zip`. Of zet een symlink van `eventvox/` in `wp-content/plugins/` van een
test-WordPress. Onder Instellingen > EventVOX > Geavanceerd kun je een lokale EventVOX (`http://localhost:...`) kiezen.
