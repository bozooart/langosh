# Prijevodi

## Stranice, objave i vlastiti tipovi sadržaja

Svaki prijevod je **zasebna objava** povezana s izvornikom u grupu prijevoda. Ima vlastiti naslov, slug, sadržaj, polja i SEO postavke.

- Prijevod se dodaje u popisu (stupac jezika) ili u okviru **Jezik i prijevodi** → **Dodaj prijevod**. Nastaje skica s kopijom svega; prevede se i objavi.
- Za tip „prevodi se, a dok prijevoda nema prikazuje se izvornik", izvornik se u drugom jeziku prikazuje na adresi tog jezika (`/en/proizvod/x/`), a popisi i pojmovi uz njega su u jeziku stranice.
- Opcije koje pokazuju na stranicu (naslovnica, stranica objava, politika privatnosti, stranice WooCommercea) na javnoj strani vraćaju stranicu u jeziku zahtjeva. Popis se proširuje filtrom `langosh_page_options`.

## Kategorije, oznake i taksonomije

Pojam ima jezik i prijevode, kao objava. Taksonomija može biti „s izvornikom": dok pojam nema prijevod, u drugom jeziku se prikazuje izvornik, a popis po prevedenoj kategoriji uključuje i objave svrstane pod izvornu.

## Izbornici

Uz svaku lokaciju izbornika teme postoji lokacija po jeziku, npr. „Glavni izbornik (English)", pod *Izgled → Izbornici → Upravljanje lokacijama*. Za svaki jezik se napravi izbornik i dodijeli lokaciji tog jezika. Tema ne treba izmjene: `wp_nav_menu( array( 'theme_location' => 'primary' ) )` sam uzima izbornik trenutnog jezika.

## Tekstovi

*Postavke → Langosh → Tekstovi*:

- **Naziv i slogan stranice** (`blogname`, `blogdescription`) i formati datuma.
- **Bilo koja opcija ili njezin unos** – npr. Yoastov predložak naslova `wpseo_titles[title-home-wpseo]`. Upisuje se naziv opcije; vrijednost zadanog jezika ostaje u opciji, a ostali jezici su prijevodi.
- **Tekstovi teme** prijavljeni s `langosh_t( 'naziv', 'Tekst na zadanom jeziku' )`. Tekst se pojavi na popisu kad administrator jednom otvori stranicu koja ga koristi.

## Tekstovi teme i dodataka

*Postavke → Langosh → Tekstovi teme* – kao WPML String Translation: svaki tekst koji tema ili dodatak ispisuje funkcijama `__()`, `_e()`, `esc_html__()`, `esc_attr_e()`, `_x()`, `_n()`… ima polje u svakom jeziku, **i u zadanom**. Gumbi, natpisi, poruke obrazaca i e-mailovi mijenjaju se bez diranja koda.

- Tekstovi se pronalaze čitanjem PHP datoteka teme (i dodataka odabranih pod *Izvori tekstova*), pa ih ne treba nigdje prijavljivati. Novi tekst u kodu pojavi se na popisu sam.
- Polje pokazuje tekst koji se sada prikazuje: u zadanom jeziku onaj iz koda, u ostalima prijevod iz `.mo` datoteke (npr. `languages/de_DE.mo` u temi).
- Sprema se samo promijenjeno (oznaka *promijenjeno*) i ima prednost pred kodom i `.mo` datotekom. Polje vraćeno na izvorni tekst ili obrisano ponovno uzima tekst iz koda ili datoteke.
- Tražilica, filtar po datoteci i *samo promijenjeni* olakšavaju dugačke popise. Šalju se samo izmijenjena polja, pa ni tisuće tekstova ne prelaze PHP-ov `max_input_vars`.
- Za `_n()` postoje dva polja: jednina (za 1) i množina (za sve ostale brojeve).
- Promjene vrijede na javnoj strani; admin zadržava tekstove svog jezika.

Primjer: naziv tvrtke napisan drukčije u svim jezicima – u tražilicu se upiše naziv, a zatim se ispravi svako polje u kojem se pojavljuje.

## ACF

- **Stranice opcija** spremljene pod `options` vode se zasebno po jeziku (`options_en_…`). Jezik se bira u gornjoj traci admina, a obavijest na stranici kaže koji se jezik uređuje. Stranica opcija s vlastitim `post_id` zajednička je svim jezicima.
- **Ista vrijednost u svim jezicima** – postavka svakog polja (sprema se uz polje i u `acf-json`; u PHP-u `'langosh_copy' => 1`). Namijenjena slikama, videima, datumima i cijenama: promjena u jednom jeziku vrijedi u svima.
  - Na objavi se vrijednost pri spremanju upisuje u sve prijevode. Polje u ponavljaču (i u ponavljaču unutar ponavljača ili fleksibilnog sadržaja) kopira se redak po redak u retke koje prijevod ima; retke se ne dodaje ni briše, jer nose i tekstove u jeziku prijevoda. Novi redak (npr. još jedna slika u galeriji) dodaje se u svakom jeziku, sa svojim opisom.
  - Na stranici opcija vrijednost postoji jednom, u zadanom jeziku: svi jezici je čitaju i spremaju.
- **Polja koja pokazuju na objave ili pojmove** (post object, relationship, page link, taxonomy) na javnoj strani vraćaju inačicu u trenutnom jeziku. U novom prijevodu takva se polja odmah prebacuju na inačice u jeziku prijevoda.
- **Pravila prikaza grupe polja** koja imenuju stranicu („Stranica je Kontakt", „Roditelj stranice je Usluge") vrijede i za prijevode te stranice.

## Mediji

Datoteka nema jezik – ista slika služi svim jezicima. Tekstovi uz nju (naslov, opis, dugi opis, alt) mogu biti po jeziku: čuvaju se na samom unosu kao `_langosh_media_<kod>`. Uređuju se na ekranu medija s odabranim jezikom u gornjoj traci.

`wp_get_attachment_image()` (alt) i `wp_get_attachment_caption()` sami uzimaju jezik stranice; za ostalo postoji `langosh_media_text( $id, 'title' )`.

## Prebacivač jezika

```php
<?php langosh_switcher(); ?>                                     // HR EN DE
<?php langosh_switcher( array( 'label' => 'name' ) ); ?>         // Hrvatski English Deutsch
<?php langosh_switcher( array( 'skip_missing' => true ) ); ?>    // samo jezici s prijevodom
```

Shortcode: `[langosh_switcher]`. Ispisuje `<ul class="langosh-switcher">` bez stilova – stilizira ga tema. Kad stranica nema prijevod, poveznica vodi na naslovnicu tog jezika. Za vlastiti prebacivač: `langosh_switcher_items()` (vidi [Za programere](za-programere.md)).
