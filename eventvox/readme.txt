=== EventVOX ===
Contributors: eventvox
Tags: events, tickets, webshop, vrijwilligers, sponsoren
Requires at least: 5.8
Tested up to: 6.8
Requires PHP: 7.4
Stable tag: 0.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Zet de EventVOX-webshop, de aanmeldpagina voor vrijwilligers en het Pick-Up formulier op je eigen WordPress-site.

== Description ==

Voor organisaties die met EventVOX werken.

* **Webshop**, **vrijwilligers** en **Pick-Up formulier**: de pagina's van EventVOX zelf in een iframe die meegroeit met
  de inhoud. Inloggen, betalen en aanmelden gebeuren bij EventVOX, zoals altijd.
* **Komende events**, **Pick-Up rondes** en **Vrijwilliger worden**: korte lijsten en oproepen voor een pagina of de
  zijbalk, met een knop naar de webshop, het formulier of de aanmeldpagina.
* **Aanbod**: wat er nog te koop is, per event de tickets met prijs en *Nog 12* of *Uitverkocht*, en de producten,
  met een knop **Kopen** per event. Bezoekers hoeven daarvoor niet in te loggen; dat komt pas bij het kopen. Zijn er
  tickets voor leden, dan staat er dat leden na inloggen meer zien.
* **Sponsoren**: de logo's van je sponsoren van dit jaar, per pakket (Platinum, Goud, Zilver, Brons), met een link naar
  hun site. Een sponsor die je in EventVOX toevoegt of op actief zet, staat er binnen vijf minuten bij.

Alles kan als blok (zoek op "EventVOX"), als shortcode en als widget.

Shortcodes:

* `[eventvox_webshop]`, `[eventvox_vrijwilligers]`, `[eventvox_pickup]` (met `hoogte="900"` voor de starthoogte)
* `[eventvox_webshop event="<ID van het event>"]`: de webshop bij één evenement (het ID en deze code staan in EventVOX
  op de eventpagina bij Delen)
* `[eventvox_aanbod]`, met `event="<ID van het event>"` (alleen dat event, bijvoorbeeld op de pagina van dat evenement),
  `producten="nee"` (zonder producten), `aantal="5"` (events) en `knop="Kaarten kopen"`
* `[eventvox_events aantal="5" knop="Naar de webshop"]`, met `leeg="Kaartverkoop start 1 juli"` (de tekst als er niets
  te koop is) en `event="<ID van het event>"` (alleen dat event; meer kan met komma's)
* `[eventvox_events weergave="kaarten"]`: de weergave van de lijst: `lijst` (standaard, afbeelding links), `kaarten`
  (naast elkaar, afbeelding boven, met een knop Kopen; `kooptekst="Tickets"` voor een andere tekst en
  `uitverkocht_tekst="Wachtlijst"` in plaats van Bekijken bij een uitverkocht event), `compact` (datum
  en naam op één regel, zonder afbeelding) of `zijbalk` (smal: een klein datumvlak, de naam en de tijd; zonder `aantal`
  de eerstvolgende 3)
* `[eventvox_events knop_uitlijning="midden"]`: de knop Naar de webshop in het midden (of `rechts`)
* Een event zonder afbeelding krijgt een vlak met de datum (in de accentkleur van Uiterlijk). Zijn er nog 20 of minder
  tickets, dan staat er *Nog 12 tickets* bij; sluit de verkoop binnen 48 uur, dan *Laatste kans*.
* `[eventvox_events uitverkocht="nee"]`: uitverkochte events niet tonen
* Labels uitzetten: `label_tickets="nee"` (*Nog 12 tickets*), `label_laatste_kans="nee"`, `label_dag="nee"` (*Nu bezig*,
  *Vandaag*, *Morgen*); `datumvlak="nee"`: geen datumvlak bij een event zonder afbeelding
* Komende events geeft Google de gegevens van de events mee (schema.org: naam, datum, plaats, prijs, uitverkocht), zodat
  ze met datum en prijs in de zoekresultaten kunnen staan. Uitzetten met `zoekmachines="nee"` (in het blok: *Gegevens
  voor zoekmachines*).
* `[eventvox_events alle="ja"]`: ook de events zonder tickets in de verkoop (een agenda), zonder prijs en zonder knop,
  met *Meer informatie* om de beschrijving open te klappen; met `zonder_tickets_tekst="Vrij toegankelijk"` staat die
  tekst op de plek van de prijs
* `[eventvox_events weergave="kaarten" kolommen="3"]`: zoveel kaarten naast elkaar (1 tot 4; op een tablet hoogstens 2,
  op een telefoon 1). Zonder `kolommen` zoveel als er passen
* `[eventvox_events plaats="Dorpshuis, Kerk"]`: alleen de events waarvan de plaats dit bevat (per komma meer plaatsen);
  `zoek="concert"`: alleen de events met deze woorden in de naam of plaats. Hoofdletters en accenten tellen niet. Ook in
  het blok en bij Shortcode maken.
* `[eventvox_events niet="Besloten, Bestuursvergadering"]`: die events niet tonen. Per komma het begin van een naam of
  het ID van een event (of de link naar de webshop). Ook in het blok en de widget.
* `bron="<code>"` bij `[eventvox_webshop]`, `[eventvox_aanbod]` en `[eventvox_events]` (ook in die blokken): bestellingen
  via deze pagina tellen in EventVOX bij die bron (Rapportages > Herkomst; de bron maak je bij Delen op de eventpagina).
  `?bron=` in het adres van de pagina gaat voor.
* `[eventvox_pickup_rondes aantal="5" knop="Aanmelden"]`
* `[eventvox_vrijwilliger_worden tekst="..." knop="Word vrijwilliger"]`, met `intro="nee"` voor alleen de knop
* `[eventvox_knop tekst="Kaarten kopen"]`: één knop naar de webshop, in de knopstijl van je thema (zoals een gewone
  WordPress-knop), met `event="<ID van het event>"` naar één evenement en `bron="<code>"`. De knop gaat naar je eigen
  webshoppagina (Instellingen > EventVOX), anders naar de webshop van EventVOX in de stijl van je site.
* `stijl="nee"` bij de lijsten en de knop: een link rechtstreeks naar EventVOX zonder de stijl van je site.
* `[eventvox_sponsoren]`, met `pakketten="goud,platinum"` (alleen die pakketten), `groeperen="nee"` (één raster zonder
  kopjes), `namen="ja"` (naam onder het logo), `jaar="2026"` (een ander jaar dan dit), `aantal="12"` (hoogstens zoveel,
  de hoogste pakketten eerst, bijvoorbeeld een korte selectie op de homepage) en `alleen_logos="ja"` (alleen sponsoren
  met een logo)
* `leeg="..."` bij `[eventvox_pickup_rondes]`, `[eventvox_events]`, `[eventvox_aanbod]` en `[eventvox_sponsoren]`: je eigen
  tekst als er niets is. `leeg=""` toont dan helemaal niets (geen vak met een melding), handig op de homepage of in een
  zijbalk. In de blokken: **Niets tonen als het leeg is**.
* `event_naam="Creatieve"` in plaats van een ID (knop, webshop, Aanbod, Komende events): het eerstvolgende event waarvan
  de naam zo begint (hoofdletters maken niet uit) en dat te koop is of binnenkort in de verkoop komt. Zo hoef je niet elk
  jaar een nieuw ID in te vullen. Bij Komende events: alle events die zo beginnen. Niets gevonden: de hele webshop (of de
  tekst voor leeg); alleen een ingelogde beheerder ziet een melding.
* `event="..."` is overal het ID van het event: in EventVOX op de eventpagina bij Delen (een lange code als
  `3f2a1b4c-…`). Een geplakte link naar de webshop van dat event werkt ook. Iets anders (een naam, een voorbeeldtekst)
  wordt genegeerd; ben je ingelogd als beheerder, dan zie je daar een melding over.

== Installation ==

1. Plugins > Nieuwe plugin > Plugin uploaden: kies eventvox.zip (van de nieuwste release op GitHub).
2. Activeer de plugin.
3. Instellingen > EventVOX: vul het organisatie-ID in. Dat staat in EventVOX bij Webshop > Delen.
4. Maak pagina's met de webshop, de vrijwilligerspagina en het Pick-Up formulier en kies ze bij de instellingen; de
   widgets linken daarnaartoe.

== Frequently Asked Questions ==

= Hoe krijg ik nieuwe versies? =

Zoals bij andere plugins: bij Plugins verschijnt "Er is een nieuwe versie beschikbaar". Automatische updates kun je
daar ook aanzetten. De versies komen van GitHub (Voxxie/eventvox-wordpress), niet van wordpress.org.

= Ik zie niets op de pagina =

Bezoekers zien niets als er niets te tonen is. Ingelogd als beheerder zie je een korte melding waarom (bijvoorbeeld
dat het organisatie-ID ontbreekt of dat Pick-Up uit staat). Die meldingen zet je uit bij Instellingen > EventVOX >
Meldingen voor beheerders.

== Changelog ==

= Volgende versie =
* Komende events: `plaats="Dorpshuis"` en `zoek="concert"` maken een vaste keuze voor die lijst (ook de kalender en het
  blok), bijvoorbeeld een agenda per zaal. Meer plaatsen per komma.
* Is EventVOX even niet bereikbaar, dan toont de site de events die hij de afgelopen week het laatst kreeg, in plaats
  van niets.
* Hulpmiddelen > Sitegezondheid controleert of de site EventVOX bereikt en de organisatie vindt.
* Met Yoast SEO of Rank Math staan de pagina's van de events nu ook in de sitemap (die plugins zetten de sitemap van
  WordPress uit).
* In de blokeditor en bij Shortcode maken is het voorbeeld nu levend: het aftellen loopt, je bladert door de kalender en
  zoeken en filteren werkt, zoals op de site.
* Kalender: bladeren naar een andere maand gaat zonder de pagina opnieuw te laden (het adres gaat mee, zodat een link
  naar die maand werkt).
* Komende events als kalender: `weergave="kalender"` toont een maand met de events op hun dag, met links naar de vorige
  en volgende maand. Op een telefoon staan alleen de dagen met een event onder elkaar.
* Terugblik: `voorbij="ja"` toont de events die voorbij zijn, de laatste eerst, zonder prijs of knop (met `jaar="2026"`
  alleen dat jaar). Dit werkt zodra EventVOX het kent; tot die tijd ziet alleen een beheerder een melding.
* Blokpatronen: in de blokeditor staan bij Patronen > EventVOX kant-en-klare indelingen: een agenda met zoeken, een
  kalender, een voorpagina met aftellen, een terugblik, de sponsoren en een oproep voor vrijwilligers.
* Pagina per event: kies bij Instellingen > EventVOX een pagina (bijvoorbeeld Agenda), dan krijgt elk event daaronder
  een eigen pagina op je site, zoals /agenda/nieuwjaarsconcert/: met de afbeelding, de datum en plaats, de beschrijving
  en de tickets met een knop om te kopen. De titel, de link voor Google en het voorbeeld bij delen zijn die van het
  event, en de events staan in de sitemap. Komende events linkt er dan naartoe (`eventpagina="nee"`: naar de webshop).
  Op die pagina kan `[eventvox_event]` (of het blok EventVOX event) staan: daar komt het event, en zonder event in het
  adres de komende events.
* Aftellen: `[eventvox_aftellen]` (ook als blok en widget) telt af tot het eerstvolgende event, of tot een gekozen event
  (`event="..."`, `event_naam="..."`). Met `tot="verkoop"` tot de start van de kaartverkoop; is het zover, dan staat er
  *Nu bezig* of *De kaartverkoop is begonnen!* (eigen tekst met `klaar="..."`) en de knop. `seconden="nee"` zonder
  seconden.
* Komende events: `filter="ja"` (blok: Zoeken en filteren) zet een zoekveld boven de lijst, en een keuze van plaats en
  maand. Zonder `aantal` dan 20 events.
* Shortcode maken werkt nu voor alle shortcodes: kies bovenaan wat je wilt maken (komende events, aanbod, aftellen, de
  knop, sponsoren, Pick-Up rondes, vrijwilliger worden of een EventVOX-pagina in je pagina).
* Shortcode maken: bij Instellingen > EventVOX klik je de opties van komende events aan, zie je meteen een voorbeeld en
  kopieer je de shortcode.
* Komende events: met `niet="..."` en `uitverkocht="nee"` samen kwamen er soms minder events dan gevraagd.
* Komende events: `zonder_tickets_tekst="Vrij toegankelijk"` zet een eigen tekst bij een event zonder tickets
  (met `alle="ja"`), op de plek van de prijs.
* Komende events: `uitverkocht="nee"` laat uitverkochte events weg.
* Komende events: een label *Laatste kans* als de verkoop binnen 48 uur sluit.
* Komende events: elk label is apart uit te zetten: `label_tickets="nee"` (*Nog 12 tickets*), `label_laatste_kans="nee"`,
  `label_dag="nee"` (*Nu bezig*, *Vandaag*, *Morgen*), en `datumvlak="nee"` voor het datumvlak bij een event zonder
  afbeelding. In het blok en de widget staan ze als schakelaar of vinkje.
* Komende events: weergave `zijbalk`, smal voor een zijbalk: een klein datumvlak, de naam en de tijd (zonder `aantal`
  de eerstvolgende 3).
* Komende events: een label *Nu bezig*, *Vandaag* of *Morgen* bij events die bijna beginnen (in de kleur van de knoppen).
* Komende events als agenda (`alle="ja"`): een event zonder tickets heeft *Meer informatie* om de beschrijving uit
  EventVOX open te klappen.
* Komende events en de andere lijsten staan op een telefoon weer in het midden: sommige thema's laten elke lijst op de
  pagina inspringen (of zetten er een opsommingsteken voor), en dat schoof de kaarten naar rechts.
* Komende events als agenda: `alle="ja"` (blok en widget: *Ook events zonder tickets*) toont ook de gepubliceerde
  events zonder tickets in de verkoop, zonder prijs en knop. Werkt met een EventVOX die dat kent; anders blijven het de
  events in de verkoop.
* Komende events: een vlak met de datum bij een event zonder afbeelding, *Nog 12 tickets* als er bijna geen meer zijn,
  en de gegevens van de events voor Google (schema.org; `zoekmachines="nee"` om dat uit te zetten).
* Komende events: `kolommen="3"` (1 tot 4) voor het aantal kaarten naast elkaar, en `knop_uitlijning="midden"` (of `rechts`) zet de knop Naar de webshop in het midden (of rechts), ook
  in het blok en de widget.
* Komende events als kaarten: `uitverkocht_tekst="..."` voor de knop van een uitverkocht event (standaard Bekijken), en
  beide knopteksten ook in de widget.
* De knoppen van de lijsten (Komende events, Aanbod, Pick-Up rondes, Vrijwilliger worden) hebben een eigen opmaak in de
  kleur en hoeken van Instellingen > EventVOX > Uiterlijk, met witte of donkere tekst (wat leesbaar is). Een thema
  maakte de tekst soms even donker als de knop.
* Komende events: `weergave="kaarten"` of `weergave="compact"` (ook in het blok en de widget), en `niet="..."` om
  events weg te laten op naam of ID.
* Tekstgrootte in de stijl van je site (Instellingen > EventVOX > Uiterlijk): de webshop, de vrijwilligerspagina en het
  Pick-Up formulier krijgen de tekstgrootte van je thema (of die je zelf kiest), met knoppen, velden en kopjes erbij.
* Instellingen > EventVOX > Meldingen voor beheerders: de korte meldingen op de site voor ingelogde beheerders (een
  evenement dat niet gevonden wordt, een ontbrekend organisatie-ID) uit te zetten. Bezoekers zien ze nooit.
* `event_naam="..."`: het event op naam kiezen in plaats van met een ID, bij de knop, de webshop, Aanbod en Komende
  events (ook in de blokken).
* `leeg="..."` op alle lijsten (Pick-Up rondes, Komende events, Aanbod, Sponsoren), en `leeg=""` om niets te tonen als
  er niets is; in de blokken de schakelaar Niets tonen als het leeg is.
* Sponsoren: `aantal="12"` en `alleen_logos="ja"` (ook in het blok), voor een korte selectie op de homepage.
* Komende events: `leeg="..."` voor een eigen tekst als er niets te koop is, en `event="..."` voor alleen dat event (ook
  in het blok en de widget).
* Vrijwilliger worden: `intro="nee"` (in het blok: Tekst tonen uit) voor alleen de knop.
* `event="..."` accepteert ook een geplakte link naar de webshop van het event; een onbekende waarde geeft de
  beheerder een melding in plaats van stil genegeerd te worden.
* Nieuw: EventVOX knop, als blok en shortcode `[eventvox_knop]`. Eén knop naar de webshop of naar één evenement, in de
  knopstijl van je thema.
* Links die rechtstreeks naar EventVOX gaan (Aanbod, Komende events, Pick-Up rondes, Vrijwilliger worden en de knop,
  als je geen eigen pagina hebt gekozen) openen EventVOX nu in de stijl van je site, met *Terug naar <je site>* in de
  webshop. Per blok uit te zetten, of met `stijl="nee"`.
* Nieuw: de webshop, de vrijwilligerspagina en het Pick-Up formulier in de stijl van je site (Instellingen > EventVOX >
  Uiterlijk): de kleuren, het lettertype en de hoeken, automatisch uit het thema of zelf gekozen, en een doorzichtige
  achtergrond zodat je site doorschijnt. Per blok uit te zetten (Stijl van de site toepassen), of met `stijl="nee"`.
* Logt een bezoeker in de webshop op je site in met Google of Apple, dan opent de webshop los (Google en Apple werken
  niet in een kader). Die toont nu bovenaan *Terug naar <je site>*, naar de pagina waar de webshop op stond.

= 0.4.0 =
* Nieuw: `bron="..."` bij de webshop, Aanbod en Komende events (shortcode en blok), en `?bron=` in het adres van de
  pagina: bestellingen via je site tellen in EventVOX bij die bron (Rapportages > Herkomst).
* Aanbod en Komende events: tickets die binnenkort in de verkoop gaan (als dat in EventVOX bij Webshop aan staat), met
  *Te koop vanaf ...*.
* Nieuw: `[eventvox_webshop event="..."]` zet de webshop van één evenement op een pagina, bijvoorbeeld op de pagina
  over dat evenement.
* In de blokken EventVOX webshop en EventVOX aanbod en in de widget Aanbod kies je het evenement uit een lijst (de
  evenementen die nu te koop zijn), in plaats van een ID te plakken.
* Aanbod: producten die in EventVOX bij een evenement horen, staan bij dat evenement; de algemene onderaan.
* Nieuw: Aanbod, als blok, shortcode `[eventvox_aanbod]` en widget. Wat er nog te koop is, met prijs en
  beschikbaarheid, voor bezoekers zonder account. Werkt met EventVOX vanaf eind november 2026.
* Komende events: bij elk event *vanaf € 3,50* (de laagste prijs van wat nog te koop is) of *Uitverkocht*.
* Nieuw: Sponsoren, als blok, shortcode `[eventvox_sponsoren]` en widget. Een pagina met de logo's van je sponsoren
  van dit jaar, per pakket, die zichzelf bijhoudt vanuit EventVOX.
* EventVOX staat nu op eventvox.nl. De adressen worden bij deze update vanzelf overgezet; een zelf ingevuld adres
  (een testomgeving) blijft staan.
* Een adres van EventVOX met www. ervoor wordt zonder www. bewaard. Daarmee groeien de webshop en het Pick-Up formulier
  weer mee met hun inhoud (met www. bleven ze op hun starthoogte).
* De Pick-Up rondes linken zonder eigen pagina naar het losse Pick-Up formulier van EventVOX (lichter en sneller).

= 0.1.0 =
* Eerste versie: webshop, vrijwilligers en Pick-Up in een iframe; komende events, Pick-Up rondes en vrijwilliger worden
  als blok, shortcode en widget; updates via GitHub.
