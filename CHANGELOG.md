# Promjene

## 1.5.0 – 23. 12. 2026.
- Nadogradnja s GitHuba: ekran *Dodaci* nudi zadnje izdanje iz repozitorija `bozooart/langosh` (obavijest, „Pogledaj detalje” s popisom promjena, „Ažuriraj sada”, automatske nadogradnje). Zaglavlje `Update URI`, bez ključeva i dodatnih dodataka.
- Izdanje nastaje oznakom `vX.Y.Z`: GitHub Action provjeri da je ista verzija u `langosh.php`, složi `langosh.zip` i objavi ga s popisom promjena iz ove datoteke.
- `hreflang` na stranicama bez prijevoda (pretraga, arhive po datumu) gradi adresu iz adrese sjedišta, a ne iz zaglavlja `Host` zahtjeva.

## 1.4.2 – 20. 11. 2026.
- Adrese inačica u drugom jeziku (prebacivač jezika, `hreflang`) grade se u jeziku te inačice. Prije je objava s `%category%` u trajnoj vezi dobivala slug kategorije iz jezika zahtjeva (npr. `/article/majcinstvo/` umjesto `/clanak/majcinstvo/`), pa su linkovi išli preko preusmjeravanja.

## 1.4.1 – 4. 11. 2026.
- „Ista vrijednost u svim jezicima" radi i u ugniježđenim ponavljačima, grupama i fleksibilnom sadržaju (kopira se redak po redak u retke koje prijevod ima).
- Na stranicama opcija takvo polje ima jednu vrijednost za sve jezike (npr. glavni video ili logo).
- Stranica opcija u jeziku koji je još nikad nije spremio čita polja s njihovim postavkama i formatom (poveznica na polje uzima se iz zadanog jezika).

## 1.4.0 – 3. 11. 2026.
- *Postavke → Langosh → Tekstovi teme*: svi tekstovi teme i odabranih dodataka (`__()`, `_e()`, `esc_html__()`, `_x()`, `_n()`…) kao polja po jeziku, uključujući zadani. Polja pokazuju tekst koji se sada prikazuje (kôd, odnosno `.mo` datoteka); sprema se samo promijenjeno, u opciju `langosh_gettext`, i ima prednost pred `.mo` datotekom. Tekstovi se pronalaze čitanjem PHP datoteka, bez registracije u kodu.
- Obrazac s javne stranice poslan na `admin-post.php` obrađuje se u jeziku te stranice (prijevodi, lokal, e-mailovi), kao i AJAX.

## 1.3.3 – 29. 10. 2026.
- Preuzimanje iz WPML-a uzima WPML-ov `display_code` kao kôd jezika kad se razlikuje od koda. WPML 5 regionalne jezike drži kao `en-us`, a u adresi ima `/en/`; Langosh kôd koristi kao mapu, pa bi se engleski preselio na `/en-us/`. Novi kôd dobivaju jezik, objave, pojmovi, izbornici, tekstovi, ACF opcije (`options_en-us_…` → `options_en_…`), tekstovi medija i spajanje ACF grupa.

## 1.3.2
- Tekstovi medija po jeziku (`_langosh_media_<kod>`: naslov, opis, dugi opis, alt); `langosh_media_text()`, filtri `wp_get_attachment_caption` i `wp_get_attachment_image_attributes`.
- Uklanjanje WPML-ovih kopija medija čuva te tekstove i ispravlja `[gallery ids]`, `wp-image-N` i blokove slika u tekstu objava.
- Preuzimanje iz WPML-a uzima i prijevode „admin texts" (Yoastovi naslovi i predlošci, nazivi opcija dodataka) te prijevode pojmova taksonomija koje sjedište više ne registrira.

## 1.3.1
- *Postavke → Langosh → Pregled prijevoda*: koliko sadržaja ima prijevod i popis onoga što nedostaje; jezici pojmova s popisa čitaju se jednim upitom.

## 1.3.0
- Taksonomije „s izvornikom"; adrese, popisi i pojmovi sadržaja koji se prikazuje s izvornikom.
- Isti slug u dva jezika i za tipove sadržaja s hijerarhijom; preusmjeravanje pojma u krivom jeziku.
- Rank Math.
- ACF: pravila prikaza za prijevode stranice, kopiranje polja unutar ponavljača, spajanje ACFML-ovih grupa polja.
- Opcije s ID-em stranice (naslovnica, stranice trgovine) u jeziku zahtjeva; potpunije preuzimanje iz WPML-a.

## 1.2.0
- ACF: postavka polja „Ista vrijednost u svim jezicima", polja koja pokazuju na objave vraćaju prijevod, obavijest o jeziku na stranicama opcija.
- `og:locale:alternate`; uklanjanje WPML-ovih kopija medija; WP-CLI `import-wpml` i `wpml-media`.

## 1.1.0
- Preusmjeravanje adrese u krivom jeziku na prijevod; kanonska adresa sadržaja bez jezika; WP-CLI naredbe.

## 1.0.0
- Prva verzija: jezici u mapama, prijevodi objava, stranica i pojmova, izbornici po jeziku, prijevodi tekstova, `hreflang` i sitemap.
