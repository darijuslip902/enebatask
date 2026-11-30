# Pasiruošimo pokalbiui gidas (GameVault / Eneba praktika 2027)

Šis gidas paaiškina **šį konkretų projektą** paprasta kalba. Kiekviena tema turi tą pačią struktūrą:

- paprastą paaiškinimą;
- pavyzdį iš projekto;
- failus, kuriuos verta atsidaryti;
- tikėtiną pokalbio klausimą ir atsakymą.

**Patarimas:** skaitydamas atsidaryk minimus failus ir susirask aprašytas funkcijas. Per pokalbį daug geriau atrodo „parodysiu, kur tai kode“ negu iškalta teorija.

---

## Projekto žemėlapis per 1 minutę

```
Naršyklė (React)  ──fetch('/api/...')──►  PHP API  ──SQL──►  PostgreSQL
  frontend/src/                          backend/src/        backend/database/
```

- **frontend/** – tai, ką mato vartotojas (puslapiai, mygtukai, krepšelis).
- **backend/** – serveris: tikrina slaptažodžius, skaičiuoja kainas, parduoda raktus.
- **PostgreSQL** – duomenų bazė: produktai, pardavėjai, pasiūlymai, raktai, užsakymai.
- Viskas paleidžiama viename Docker konteineryje (Render), o duomenų bazė yra Neon serveryje.
- **Gyva svetainė:** https://enebatask-xtob.onrender.com

---

## 1. Ką daro React

**Paprastai:** React yra JavaScript biblioteka, kuria vartotojo sąsaja dėliojama iš mažų dalių – **komponentų**. Komponentas yra funkcija, kuri grąžina HTML panašų kodą (JSX). Kai pasikeičia duomenys (**state**), React pats atnaujina ekraną.

**Pavyzdys:** `ProductCard` (`frontend/src/components/ProductCard.tsx`) gauna vieną produktą ir nupiešia kortelę su paveikslėliu, pavadinimu, kaina ir nuolaida. Ta pati kortelė naudojama pradžios puslapyje, parduotuvėje ir paieškos rezultatuose.

**Failai:** `frontend/src/main.tsx` (programos pradžia), `frontend/src/App.tsx` (maršrutai), `frontend/src/pages/*`.

**Klausimas:** *Kas yra state ir kuo jis skiriasi nuo props?*
**Atsakymas:** Props yra duomenys, kuriuos komponentas gauna iš tėvinio komponento. Jų pats komponentas nekeičia (pvz., `ProductCard` gauna `product`). State yra komponento vidiniai duomenys, kurie keičiasi laikui bėgant. Pavyzdžiui, `ProductPage` turi `selectedId` – kuris pardavėjo pasiūlymas pasirinktas. Paspaudus kitą pasiūlymą, `setSelectedId` pakeičia state ir React perpiešia pirkimo bloką.

---

## 2. Ką daro TypeScript

**Paprastai:** TypeScript yra JavaScript su **tipais**. Aprašai, kokios formos yra duomenys, ir klaidos pagaunamos dar prieš paleidžiant programą. Naršyklė TypeScript nesupranta, todėl build metu jis paverčiamas į JavaScript.

**Pavyzdys:** `frontend/src/types.ts` aprašo, ką grąžina API, pvz., `ProductSummary` turi `price_cents: number | null`. `null` reiškia „išparduota“. Todėl TypeScript priverčia `ProductCard` patikrinti `soldOut` prieš formatuojant kainą.

**Failai:** `frontend/src/types.ts`, `frontend/tsconfig.json` (`"strict": true`).

**Klausimas:** *Kodėl TypeScript, o ne paprastas JavaScript?*
**Atsakymas:** Frontend'as ir backend'as keičiasi JSON duomenimis. Kai `types.ts` aprašo jų formą, redaktorius pasiūlo laukus ir pagauna klaidas, pvz., jei parašau `product.price` vietoj `product.price_cents`. Didesniame projekte tai sutaupo daug laiko.

---

## 3. Ką daro PHP

**Paprastai:** PHP yra serverio kalba. Ji priima HTTP užklausą (pvz., „duok produktų sąrašą“), paklausia duomenų bazės ir grąžina atsakymą, mūsų atveju JSON. Kiekviena užklausa prasideda nuo `backend/public/index.php`.

**Pavyzdys:** užklausa `GET /api/products/elden-ring-steam-global` keliauja taip:

1. `index.php`
2. `App.php` (randa maršrutą)
3. `ProductController::show()`
4. `ProductService::findBySlug()` (SQL)
5. JSON atsakymas

**Failai:** `backend/public/index.php`, `backend/src/App.php`, `backend/src/Router.php`.

**Klausimas:** *Kodėl nenaudojai Laravel ar Slim?*
**Atsakymas:** Kūrimo aplinkoje Composer paketų atsisiųsti nebuvo galima. Užduočiai framework'o ir nereikia: maršrutizatorius yra apie 35 eilutės (`Router.php`). Privalumas – matau ir galiu paaiškinti kiekvieną žingsnį nuo užklausos iki atsakymo. Didesniam projektui rinkčiausi Slim arba Laravel: jie turi middleware, validaciją ir testavimo įrankius.

---

## 4. Kas yra API

**Paprastai:** API yra „meniu“, kurį backend'as siūlo frontend'ui: sąrašas adresų (**endpoint'ų**) ir ką kiekvienas daro. Mes naudojame **REST** – adresai žymi resursus, o HTTP metodas (GET, POST) – veiksmą.

**Pavyzdys:** visi endpoint'ai surašyti vienoje vietoje – `backend/src/App.php`:

- `GET /api/products` – sąrašas su filtrais;
- `GET /api/products/{slug}` – vienas produktas su pasiūlymais;
- `POST /api/checkout` – pirkimas;
- `GET /api/orders` – mano užsakymai.

**Klausimas:** *Kokius HTTP statuso kodus grąžini ir kodėl?*
**Atsakymas:**

- 200 / 201 – sėkmė (201 – sukurtas naujas užsakymas ar vartotojas);
- 401 – neprisijungęs;
- 404 – nerasta (taip pat svetimas užsakymas, kad neišduotume, jog jis egzistuoja);
- 409 – konfliktas (baigėsi raktai arba pasikeitė kaina);
- 415 – užklausa ne JSON formatu (CSRF apsauga);
- 422 – blogi įvesties duomenys;
- 500 – serverio klaida, be techninių detalių vartotojui.

---

## 5. Ką daro PostgreSQL

**Paprastai:** PostgreSQL yra reliacinė duomenų bazė. Duomenys laikomi lentelėse, kurios susietos ryšiais (**foreign key**). Ji pati užtikrina taisykles (unikalumas, teigiamos kainos) ir palaiko **transakcijas**.

**Pavyzdys:** lentelė `offers` susieja `products` ir `sellers`. Taisyklė `UNIQUE (product_id, seller_id)` neleidžia vienam pardavėjui turėti dviejų pasiūlymų tam pačiam produktui.

**Failai:** `backend/database/migrations/001_initial_schema.sql`, `docs/DATABASE.md`.

**Klausimas:** *Kodėl kainos saugomos centais (INTEGER)?*
**Atsakymas:** Skaičiai su kableliu (float) kompiuteryje neturi tikslios reikšmės, pvz., 0.1 + 0.2 ≠ 0.3. Su pinigais tokios paklaidos nepriimtinos. 21,49 € saugau kaip `2149`, o eurais formatuoju tik rodydamas (`formatPrice` faile `frontend/src/utils.ts`).

---

## 6. Kaip frontend'as kalbasi su backend'u

**Paprastai:** naršyklė siunčia HTTP užklausą su `fetch()`, serveris atsako JSON, React jį parodo. Kartu su užklausa naršyklė automatiškai siunčia ir sesijos slapuką (cookie).

**Pavyzdys:** visi kvietimai yra viename faile `frontend/src/services/api.ts`. Funkcija `request()`:

- prideda `credentials: 'include'` (slapukas keliauja kartu);
- POST užklausoms prideda `Content-Type: application/json`;
- klaidą paverčia `ApiError`, kurioje yra serverio žinutė.

Puslapiai patys `fetch` nerašo – jie kviečia, pvz., `api.product(slug)`.

**Klausimas:** *Kodėl frontend'as ir API yra tame pačiame domene?*
**Atsakymas:** Tada slapukas yra „first-party“: nereikia CORS ir naršyklės (ypač Safari) jo neblokuoja. Docker'yje Apache patiekia ir React failus, ir `/api`. Jei frontend'as būtų Vercel'yje, `vercel.json` peradresuoja `/api/*` į Render, ir naršyklei vis tiek atrodo, kad tai vienas domenas.

---

## 7. Kaip įsikrauna pradžios puslapio blokai

**Paprastai:** pradžios puslapis susideda iš 4 nepriklausomų blokų. Kiekvienas turi **savo backend servisą ir savo endpoint'ą**. Frontend'e nėra jokio įrašyto produkto ar reklamos teksto – viskas ateina iš duomenų bazės.

**Pavyzdys:**

| Blokas | Endpoint | Servisas | Iš kur duomenys |
|---|---|---|---|
| Banneriai | `/api/home/banners` | `BannerService` | lentelė `homepage_banners` |
| Akcijos | `/api/home/deals` | `DealsService` | produktai, kurių pigiausias pasiūlymas ≥ 40 % pigesnis už bazinę kainą |
| Perkamiausi | `/api/home/bestsellers` | `BestsellerService` | parduotų raktų skaičius, po to `popularity` |
| Rekomenduojami | `/api/home/featured` | `FeaturedProductsService` | lentelė `homepage_featured` |

`HomePage.tsx` kiekvieną bloką piešia atskiru komponentu su savo `useApi()`. Todėl kiekvienas blokas turi savo „skeleton“ įkėlimą, klaidos žinutę ir „Try again“ mygtuką.

**Failai:** `backend/src/Services/BannerService.php`, `BestsellerService.php`, `DealsService.php`, `FeaturedProductsService.php`, `backend/src/Controllers/HomeController.php`, `frontend/src/pages/HomePage.tsx`.

**Klausimas:** *Ar tai mikroservisai? Kodėl ne?*
**Atsakymas:** Ne. Tai **modulinis monolitas**: viena PHP programa, bet kiekvienas blokas yra atskira klasė su atskiru endpoint'u. Jei vienas blokas sugenda, kiti vis tiek veikia. Atskiri serveriai šiam projektui pridėtų tik infrastruktūros ir kainos. Jei prireiktų, bet kurį servisą galima iškelti atskirai – frontend'as jau kreipiasi į kiekvieną bloką atskiru adresu.

Įrodymas teste (`backend/tests/run.php`, testas 15): pakeitus banerio pavadinimą duomenų bazėje, API iškart grąžina naują tekstą.

---

## 8. Kaip veikia produktų paieška

**Paprastai:** paieška randa produktą, net jei įvestas tik pavadinimo gabalas arba su rašybos klaida. Tam naudojamas PostgreSQL plėtinys **pg_trgm**. Jis žodžius suskaido į trigramas (3 raidžių gabalus) ir lygina, kiek jų sutampa.

**Pavyzdys:** `witcer` ir `Witcher` turi daug bendrų trigramų (`wit`, `itc` ir kt.), todėl panašumas viršija ribą 0.35. SQL sąlyga faile `ProductService::list()`:

```sql
(p.name ILIKE '%witcer%' OR word_similarity('witcer', p.name) >= 0.35)
```

- `ILIKE` – tikslus arba dalinis atitikimas, nepaisant didžiųjų ir mažųjų raidžių.
- `word_similarity` – tolerancija rašybos klaidoms.

Rūšiavimas pagal tinkamumą: tikslus pavadinimas > prasideda žodžiu > turi žodį > tik panašus.

Antraštės paieška (`SearchBar.tsx`) laukia 200 ms po paskutinio klavišo (**debounce**) ir parodo iki 6 pasiūlymų. Enter atidaro `/search?q=...`.

**Failai:** `backend/src/Services/ProductService.php` (`list`, `SIMILARITY_THRESHOLD`), `frontend/src/components/SearchBar.tsx`, indeksas `products_name_trgm_idx` migracijoje.

**Klausimas:** *Kodėl ne Elasticsearch?*
**Atsakymas:** 32 produktams ir net tūkstančiams įrašų `pg_trgm` su GIN indeksu pakanka. Nereikia papildomos sistemos, kurią reikėtų sinchronizuoti su duomenų baze. Testai rodo, kad `witcer`, `cyberpnk`, `eldn ring`, `hogwarts legcy` ir `stardew vally` randa teisingą žaidimą pirmoje vietoje, o `qwxzv` neranda nieko.

---

## 9. Kaip veikia filtravimas

**Paprastai:** kiekvienas filtras prideda vieną sąlygą į SQL `WHERE`, ir visos jos sujungiamos su `AND`. Todėl filtrai veikia kartu.

**Pavyzdys:** `/store?q=witcher&platform=Steam&region=Europe&sort=price_asc` grąžina tik Steam Europe Witcher. Filtrai saugomi **URL adrese**: `CatalogPage.tsx` juos skaito per `useSearchParams()`, o keičia per `update()`. Todėl atnaujinus puslapį filtrai išlieka, o nuorodą galima nusiųsti kitam.

- Kainos filtras įvedamas eurais, bet lyginamas centais.
- Galima rinktis kelias platformas iš karto (`platform=GOG,Steam` → SQL `IN (...)`).
- Kortelės kaina yra **pigiausias pasiūlymas, kurio raktų dar yra** (`ProductSummary::FROM`), o ne ranka įrašyta reikšmė.

**Failai:** `backend/src/Services/ProductService.php` (`list`, `filterOptions`), `backend/src/Services/ProductSummary.php`, `frontend/src/pages/CatalogPage.tsx`.

**Klausimas:** *Kaip apsisaugai nuo SQL injection, kai filtras ateina iš URL?*
**Atsakymas:** Vartotojo reikšmės niekada neįklijuojamos į SQL tekstą. Visur naudojami **prepared statements** su parametrais (`:platform0`, `:min_price`). Rūšiavimas parenkamas iš leistinų reikšmių sąrašo (`SORTS`) per `match`, todėl į `ORDER BY` patenka tik mano parašytas tekstas.

---

## 10. Kaip veikia pardavėjų pasiūlymai

**Paprastai:** kaip Eneba, vienas produktas (pvz., „Elden Ring Steam Global“) turi kelis pasiūlymus iš skirtingų pardavėjų su skirtingomis kainomis. Pirkėjas pats renkasi, iš kurio pirkti.

**Pavyzdys:**

- Lentelė `offers` = produktas + pardavėjas + kaina.
- Atsargos skaičiuojamos kaip `available` raktų kiekis lentelėje `digital_keys`.
- `ProductPage.tsx` pagal nutylėjimą pažymi pigiausią turimą pasiūlymą. Paspaudus kitą eilutę, keičiasi `selectedId`, ir dešinysis „buy box“ rodo tą pasiūlymą.
- Išparduoti pasiūlymai rodomi, bet jų pasirinkti negalima.

**Failai:** `ProductService::findBySlug()`, `frontend/src/pages/ProductPage.tsx`.

**Klausimas:** *Kas yra „produktas“ tavo modelyje?*
**Atsakymas:** Produktas yra konkretus leidimas: žaidimas + platforma + regionas, kaip Eneba („Cyberpunk 2077 Steam Key GLOBAL“). Todėl „The Witcher 3“ turi du produktus: Steam Europe ir GOG Global. Produkto puslapyje jie susieti per „Other editions“.

---

## 11. Kaip veikia krepšelis

**Paprastai:** krepšelis laikomas naršyklėje – React Context + `localStorage`. Todėl jis veikia ir neprisijungus, ir išlieka atnaujinus puslapį.

**Pavyzdys:**

- `CartContext.tsx` saugo eilutes. Kiekviena eilutė yra **vienas pasiūlymas** (`offerId`), todėl krepšelis prisimena pasirinktą pardavėją.
- Kiekis ribojamas iki turimų raktų ir maks. 5.
- Atidarius krepšelį, `CartPage.tsx` paklausia serverio (`GET /api/offers?ids=...`) dabartinių kainų ir atsargų. Jei kas pasikeitė, rodomas įspėjimas.

**Failai:** `frontend/src/context/CartContext.tsx`, `frontend/src/pages/CartPage.tsx`.

**Klausimas:** *Ar galima pakeisti kainą localStorage ir nusipirkti pigiau?*
**Atsakymas:** Ne. Į serverį siunčiami tik `offer_id` ir `quantity`. `CheckoutService` kainą ima **iš duomenų bazės**. Jei naršyklės parodyta suma (`expected_total_cents`) nesutampa su serverio suma, grąžinama 409 `price_changed`. Tai patikrinta teste „checkout ignores frontend prices“.

---

## 12. Kaip veikia registracija ir prisijungimas

**Paprastai:** slaptažodis saugomas tik kaip **hash'as** (`password_hash`, bcrypt), todėl net duomenų bazės savininkas jo nemato. Prisijungus serveris sukuria **sesiją** ir naršyklei duoda atsitiktinį žetoną **HttpOnly** slapuke.

**Pavyzdys:**

- `AuthService::register()` tikrina vardą, el. paštą ir slaptažodžio ilgį. Klaidos grąžinamos prie konkrečių laukų (422).
- `verifyCredentials()` naudoja `password_verify`. Neteisingam el. paštui ir neteisingam slaptažodžiui rodoma **ta pati** žinutė, kad nebūtų galima išsiaiškinti, kurie el. paštai užregistruoti.
- Jei el. pašto nėra, vis tiek tikrinamas „netikras“ bcrypt hash'as. Taip abu atvejai užtrunka panašiai, ir atsakymo laikas neišduoda, kad paskyra egzistuoja.
- Jei du žmonės tuo pačiu momentu registruoja tą patį el. paštą, duomenų bazės unikalus indeksas praleidžia tik vieną, o kitam grąžinama 409 (ne 500).
- `createSession()` sukuria 64 simbolių žetoną. Duomenų bazėje (`sessions`) saugomas tik jo SHA-256 hash'as. Sesija galioja 7 dienas.
- Frontend'e `AuthContext.tsx` puslapio įkėlimo metu klausia `/api/auth/me`, kas prisijungęs.

**Failai:** `backend/src/Services/AuthService.php`, `backend/src/Controllers/AuthController.php`, `frontend/src/context/AuthContext.tsx`, `frontend/src/pages/AuthPages.tsx`.

**Klausimas:** *Kodėl ne JWT localStorage'e?*
**Atsakymas:** localStorage gali perskaityti bet kuris JavaScript kodas puslapyje. Jei atsirastų XSS spraga, žetonas būtų pavogtas. HttpOnly slapuko JavaScript nemato. Be to, serverio sesiją galima iš karto panaikinti (logout ištrina eilutę), o JWT galioja iki savo pabaigos laiko.

**Papildomas klausimas:** *Kaip apsaugai nuo CSRF?*
**Atsakymas:** Dvi priemonės:

1. Slapukas turi `SameSite=Lax`, todėl naršyklė jo nesiunčia su kitos svetainės POST užklausomis.
2. `App::handle()` priima tik JSON POST užklausas. Kita svetainė JSON kitam domenui gali išsiųsti tik po CORS preflight, o mes jo neleidžiame.

---

## 13. Kaip veikia apmokėjimas (checkout)

**Paprastai:** mokėjimas yra **simuliuotas** – kortelės duomenų nėra. Mygtukas vadinasi „Complete Demo Purchase“. Bet visa serverio logika veikia kaip tikrame pirkime.

**Pavyzdys (`CheckoutService::checkout()`):**

1. Patikrinama, ar vartotojas prisijungęs (`requireUser` → 401).
2. Patikrinama krepšelio forma (`validateItems`): sveikieji skaičiai, ne daugiau 20 eilučių ir 5 vienetų.
3. `BEGIN` transakcija.
4. Jei toks `idempotency_key` jau yra, grąžinamas tas pats užsakymas (apsauga nuo dvigubo paspaudimo).
5. Kiekvienam pasiūlymui kaina imama iš duomenų bazės, o laisvi raktai užrakinami (`FOR UPDATE SKIP LOCKED`).
6. Jei raktų trūksta → 409 `out_of_stock`. Jei suma kita → 409 `price_changed`.
7. Sukuriamas užsakymas ir eilutės, raktai pažymimi `sold`.
8. `COMMIT`. Bet kokia klaida → `ROLLBACK`.

Frontend'as (`CheckoutPage.tsx`) sugeneruoja `idempotency_key` vienam bandymui. Po sėkmės išvalo krepšelį ir nukreipia į `/order/:id`.

**Klausimas:** *Kas nutiks, jei vartotojas du kartus paspaus mygtuką?*
**Atsakymas:** Abi užklausos turi tą patį `idempotency_key`. Antroji randa jau sukurtą užsakymą ir grąžina jį (200, `replayed: true`). Jei abi ateina tą pačią milisekundę, duomenų bazės `UNIQUE (user_id, idempotency_key)` leidžia įrašyti tik vieną, o antroji sugauna 23505 klaidą ir grąžina pirmąjį užsakymą. Patikrinta: 5 lygiagrečios užklausos sukūrė 1 užsakymą.

---

## 14. Kaip priskiriami aktyvavimo raktai

**Paprastai:** kiekvienas raktas yra viena eilutė lentelėje `digital_keys` su būsena `available` arba `sold`. Pirkimas = laisvą raktą pažymėti `sold` ir susieti su užsakymo eilute.

**Pavyzdys:**

```sql
SELECT id, key_code FROM digital_keys
WHERE offer_id = :offer AND status = 'available'
ORDER BY id LIMIT :qty FOR UPDATE SKIP LOCKED
```

- `FOR UPDATE` užrakina pasirinktas eilutes iki `COMMIT`.
- `SKIP LOCKED` reiškia: jei kitas pirkėjas jas jau užrakino, imk kitas, o ne lauk.
- Papildomai `order_items.digital_key_id` yra `UNIQUE`, todėl duomenų bazė fiziškai neleis to paties rakto įrašyti dviem užsakymams.

**Failai:** `backend/src/Services/CheckoutService.php`, migracija (`digital_keys`, `order_items`), seed raktai `DEMO-XXXXX-XXXXX-XXXXX` (`bin/setup-db.php`).

**Klausimas:** *Įrodyk, kad raktas neparduodamas du kartus.*
**Atsakymas:** Paleidau 8 lygiagrečius pirkėjus vienam paskutiniam raktui per serverį su 8 darbininkais. Rezultatas: 1 atsakymas 201, 7 atsakymai 409, parduotas 1 raktas. Be to, testas „11 + 12“ tikrina, kad po pakartotinės užklausos parduoti lygiai 2 raktai ir nė vienas nesikartoja.

**Papildomas klausimas:** *Ar raktai matomi viešai?*
**Atsakymas:** Ne. Produkto API raktų negrąžina (testas tikrina, kad atsakyme nėra „DEMO-“). Raktai grąžinami tik `/api/orders` endpoint'uose, ir tik užsakymo savininkui.

---

## 15. Kaip saugomi užsakymai

**Paprastai:** `orders` yra užsakymo „antraštė“: kas pirko, kada, suma, būsena. `order_items` yra eilutės: po vieną kiekvienam raktui. Eilutėse **nukopijuojamas** produkto pavadinimas, pardavėjas ir kaina, kad istorija nepasikeistų, jei vėliau pasikeis katalogas.

**Pavyzdys:** `OrderService::findForUser($orderId, $userId)` visada filtruoja `WHERE id = :id AND user_id = :user`. Jei užsakymas svetimas, grąžinama 404, ne 403 – taip neišduodama, kad toks užsakymas apskritai egzistuoja.

**Failai:** `backend/src/Services/OrderService.php`, `backend/src/Controllers/OrderController.php`, `frontend/src/pages/OrderPages.tsx` (su „Copy“ mygtuku – `CopyButton.tsx`).

**Klausimas:** *Ką darytum, jei vartotojas pakeistų URL į `/order/5`, o užsakymas 5 – ne jo?*
**Atsakymas:** Nieko papildomai daryti nereikia, nes serveris tai jau tikrina. Užklausa į `/api/orders/5` grąžina 404, nes SQL ieško užsakymo tik tarp prisijungusio vartotojo užsakymų. Tai patikrinta teste 14 („intruder“ gauna 404).

---

## 16. Kodėl svarbios duomenų bazės transakcijos

**Paprastai:** transakcija yra „viskas arba nieko“. Jei pirkimo metu kažkas nepavyksta pusiaukelėje (pvz., antrojo žaidimo raktų nebeliko), negali likti situacijos, kai pirmasis raktas jau pažymėtas parduotu, bet užsakymo nėra.

**Pavyzdys:** testas 13 bando nupirkti krepšelį su 2 eilutėmis, kur antroje prašoma daugiau raktų nei yra. Rezultatas: 409, **nė vienas raktas neparduotas ir užsakymas nesukurtas**. Tai `ROLLBACK` nuopelnas.

**Failai:** `CheckoutService.php` (`beginTransaction`, `commit`, `rollBack`), `bin/setup-db.php` (migracijos irgi vyksta transakcijoje).

**Klausimas:** *Kas yra ACID?*
**Atsakymas:**

- **Atomicity** – viskas arba nieko.
- **Consistency** – po transakcijos galioja visos taisyklės (UNIQUE, CHECK, FK).
- **Isolation** – lygiagrečios transakcijos netrukdo viena kitai (čia padeda `FOR UPDATE`).
- **Durability** – po `COMMIT` duomenys neprarandami.

---

## 17. Kaip programa diegiama (deploy)

**Paprastai:** `Dockerfile` turi du etapus:

1. Node subuildina React programą į statinius failus.
2. PHP 8.3 + Apache vaizdas gauna backend'ą ir tuos failus.

Paleidžiant `docker/start.sh` nustato Render duotą portą, paleidžia migracijas ir seed'ą (iki 5 bandymų, nes Neon gali „miegoti“), tada paleidžia Apache.

**Pavyzdys:**

- `.htaccess`: jei failas egzistuoja (JS, CSS) – atiduodamas tiesiai. Kitu atveju užklausa keliauja į `index.php`.
- `index.php`: `/api/*` → API, visa kita → `index.html`. Todėl atnaujinus `/product/...` puslapis neveda į 404.

**Failai:** `Dockerfile`, `docker/start.sh`, `render.yaml`, `docker-compose.yml`, `frontend/vercel.json`, `docs/DEPLOYMENT.md`.

**Klausimas:** *Kodėl Render + Neon?*
**Atsakymas:** Abu turi nemokamus planus. Render paleidžia Docker konteinerį (PHP su Apache). Neon suteikia PostgreSQL su `pg_trgm`. Render nemokama duomenų bazė turi ribotą galiojimo laiką, o Neon nemokamas planas jo neturi, todėl duomenų bazei pasirinktas Neon. Trūkumas: nemokamas Render servisas „užmiega“ po 15 min., todėl pirmas atidarymas gali užtrukti apie minutę.

---

## 18. Kuriuose failuose svarbiausia verslo logika

Perskaityk šia tvarka:

1. `backend/src/Services/CheckoutService.php` – pirkimas, transakcija, raktų užrakinimas.
2. `backend/src/Services/ProductService.php` – paieška, filtrai, rūšiavimas, pasiūlymai.
3. `backend/src/Services/AuthService.php` – slaptažodžiai, sesijos.
4. `backend/database/migrations/001_initial_schema.sql` – duomenų modelis ir taisyklės.
5. `backend/src/App.php` – visi endpoint'ai ir klaidų tvarkymas.
6. `backend/src/Services/*Service.php` (4 pradžios puslapio servisai).
7. `frontend/src/context/CartContext.tsx` ir `frontend/src/pages/CheckoutPage.tsx`.
8. `frontend/src/pages/CatalogPage.tsx` – filtrai URL'e.
9. `frontend/src/services/api.ts` ir `frontend/src/router.tsx`.
10. `backend/tests/run.php` – ką tiksliai patikrina testai.

---

## 19. Kokius architektūrinius supaprastinimus pasirinkome ir kodėl

| Supaprastinimas | Kodėl | Ką daryčiau didesniame projekte |
|---|---|---|
| Vienas PHP monolitas su moduliniais servisais | Paprasta paleisti ir paaiškinti; blokai vis tiek nepriklausomi | Atskiri servisai tik jei skirtųsi apkrova ar komandos |
| Be framework'o (savas Router) | Composer neprieinamas; kodas skaidrus | Slim / Laravel: middleware, validacija, DI konteineris |
| esbuild vietoj Vite, savas router vietoj React Router | npm neprieinamas kūrimo aplinkoje | Vite + React Router |
| Paprastas CSS vietoj Tailwind | Tas pats; visos spalvos – CSS kintamieji | Tailwind arba CSS moduliai |
| Simuliuotas mokėjimas | Užduotis to prašo; jokių kortelių | Stripe test mode + webhook, užsakymas `pending` → `paid` |
| Vienas raktas = viena užsakymo eilutė | Paprasta pristatyti ir saugoti | Tas pats modelis tinka ir realiai |
| Atsargos = raktų eilutės | Natūralu skaitmeninėms prekėms | Raktai šifruoti, išduodami tik po apmokėjimo |
| Paveikslėliai iš Steam CDN | Nereikia saugoti failų | Savas CDN / S3 su leidimais |
| Savas PHP testų „runner'is“ | PHPUnit neprieinamas | PHPUnit + CI (GitHub Actions) |

**Klausimas:** *Ko trūksta, kad tai būtų produkcinė sistema?*
**Atsakymas:**

- tikras mokėjimų tiekėjas su webhook'ais;
- el. pašto patvirtinimas ir slaptažodžio atkūrimas;
- „rate limiting“ prisijungimui;
- raktų šifravimas duomenų bazėje;
- administravimo panelė pardavėjams;
- CI/CD, stebėsena ir logai;
- daugiau frontend testų.

---

## 20. Kaip kūrimo metu buvo naudojamas AI

**Sąžiningai:** projektą kūrė AI agentas (Claude) pagal mano detalų nurodymą ir Eneba užduoties PDF. Eneba tai skatina. Agentas:

- patikrino aplinką;
- priėmė sprendimus dėl apribojimų (npm blokuotas → esbuild, savas router);
- parašė kodą;
- paleido backend testus (dabar 23) ir naršyklės E2E testą;
- pats peržiūrėjo ekrano nuotraukas ir ištaisė 3 rastas problemas;
- atliko lygiagretumo testą;
- antroje sesijoje, kai programa jau buvo įdiegta, atliko galutinę peržiūrą:
  - rado ir ištaisė TypeScript 6 klaidą (`npm run typecheck` būtų sustojęs ties CSS importu);
  - pridėjo saugumo antraštes;
  - pridėjo testą, kad naujas deploy'us neištrina vartotojų ir užsakymų;
- įkėlė kodą į GitHub.

Mano darbas buvo:

- suformuluoti reikalavimus;
- peržiūrėti ir suprasti kodą (šis gidas tam ir skirtas);
- įdiegti programą į Render / Neon;
- pateikti pilną pokalbio istoriją.

**Failai:** `docs/AI_DEVELOPMENT_LOG.md` (sprendimai ir testų rezultatai), `docs/AI_CONVERSATION_LOG.md` (pilnas pokalbis).

**Klausimas:** *Kaip įsitikinai, kad AI parašytas kodas teisingas?*
**Atsakymas:** Testais, o ne pasitikėjimu:

- 23 integraciniai testai su tikra PostgreSQL duomenų baze;
- Playwright testas, kuris naršyklėje praeina visą pirkimą;
- lygiagretumo testas su 8 pirkėjais.

Be to, pats perskaičiau pagrindinius failus (18 skyrius) ir galiu paaiškinti kiekvieną žingsnį. *(Šį sakinį sakyk tik tada, kai tai bus tiesa!)*

---

## 20 tikėtinų techninių klausimų su atsakymais

**1. Papasakok trumpai apie projektą.**
Eneba stiliaus žaidimų raktų parduotuvė. React + TypeScript frontend'as, PHP REST API, PostgreSQL. Galima naršyti, filtruoti, ieškoti su klaidų tolerancija, palyginti pardavėjų pasiūlymus, pirkti su simuliuotu mokėjimu ir gauti raktą. Svarbiausia dalis – saugus pirkimas transakcijoje.

**2. Kas nutinka, kai įvedu „cyberpnk“ ir paspaudžiu Enter?**
`SearchBar` nukreipia į `/search?q=cyberpnk`. `CatalogPage` kviečia `GET /api/products?q=cyberpnk`. `ProductService::list` prideda `ILIKE` arba `word_similarity ≥ 0.35` sąlygą ir rikiuoja pagal tinkamumą. Atsako JSON, o React nupiešia korteles.

**3. Kodėl kortelėje rodoma kaina „From €25.19“, o ne fiksuota?**
Tai pigiausias pasiūlymas, kurio raktų dar yra. Jis apskaičiuojamas SQL `LATERAL` subužklausa (`ProductSummary::FROM`). Jei pigiausias pardavėjas išparduoda, kaina automatiškai pakyla.

**4. Kaip veikia puslapiavimas?**
`LIMIT per_page OFFSET (page-1)*per_page`, ir atskira `COUNT(*)` užklausa su tomis pačiomis sąlygomis bendram kiekiui. API grąžina `total` ir `total_pages`. Komponentas `Pagination` rodo mygtukus.

**5. Kaip frontend'as žino, ar esu prisijungęs, jei slapuko JavaScript nemato?**
`AuthContext` įkėlimo metu kviečia `GET /api/auth/me`. Naršyklė automatiškai prideda slapuką, o serveris atsako `{ user }` arba `{ user: null }`.

**6. Ar `RequireAuth` komponentas yra saugumo priemonė?**
Ne, tai tik patogumas – jis nukreipia į prisijungimą. Saugumas yra serveryje: `requireUser()` kiekviename apsaugotame endpoint'e. Net apėjus React, API grąžintų 401.

**7. Kas yra prepared statement?**
SQL užklausa su vietos žymekliais (`:email`), kurių reikšmės siunčiamos atskirai nuo SQL teksto. Duomenų bazė jų nevykdo kaip kodo, todėl SQL injection neįmanomas. `Database.php` išjungia emuliaciją (`ATTR_EMULATE_PREPARES => false`).

**8. Kodėl `password_hash`, o ne `md5`?**
`md5` yra greitas ir be „druskos“ (salt), todėl jį lengva nulaužti. `password_hash` naudoja bcrypt: jis lėtas tyčia ir kiekvienam slaptažodžiui prideda atsitiktinę druską.

**9. Kas yra idempotency key?**
Unikalus kiekvieno pirkimo bandymo ID. Pakartojus tą pačią užklausą su tuo pačiu ID, serveris nesukuria naujo užsakymo, o grąžina esamą.

**10. Ką reiškia `FOR UPDATE SKIP LOCKED`?**
Užrakina pasirinktus raktus iki transakcijos pabaigos. Kiti pirkėjai užrakintus praleidžia ir ima kitus, o ne laukia. Taip vienas raktas niekada neparduodamas dviem.

**11. Ką darytum, jei du pirkėjai nori paskutinio rakto?**
Taip ir veikia dabar: vienas gauna raktą (201), kitas – 409 „Not enough stock“. Frontend'as parodo klaidą ir atnaujina atsargas krepšelyje.

**12. Kaip saugai krepšelį ir kodėl ne duomenų bazėje?**
`localStorage` per `CartContext`. Taip krepšelis veikia neprisijungus, ir serveriui nereikia saugoti anoniminių krepšelių. Kainos krepšelyje yra tik informacinės – serveris perskaičiuoja.

**13. Kodėl filtrai laikomi URL'e, o ne state'e?**
Kad puslapį būtų galima atnaujinti, pažymėti ir pasidalinti, ir kad veiktų „Atgal“ mygtukas. `useSearchParams` naudoja `history.replaceState`, kad kiekvienas pažymėtas langelis nesukurtų naujo įrašo naršyklės istorijoje.

**14. Kaip veikia tavo React router'is?**
`navigate()` iškviečia `history.pushState` ir paskelbia įvykį. `useLocation()` jo klauso ir atnaujina state. `App.tsx` turi maršrutų sąrašą: pirmas atitikęs šabloną (`matchPath`, pvz., `/product/:slug`) yra rodomas. `Link` sustabdo pilną puslapio perkrovimą.

**15. Kaip tvarkai klaidas?**
Backend'e `HttpException` virsta `{ error }` su statuso kodu. Kitos klaidos įrašomos į logą, o vartotojui grąžinama bendra 500 žinutė be SQL detalių. Frontend'e `ApiError` turi žinutę, o kiekvienas puslapis rodo `ErrorState` su „Try again“ mygtuku.

**16. Kas yra CORS ir ar tau jo reikia?**
Naršyklės taisyklė, kuri riboja užklausas į kitą domeną. Kadangi frontend'as ir API yra tame pačiame domene, CORS nereikia. `index.php` jį palaiko tik pasirinktinai (`CORS_ORIGINS`), jei frontend'as būtų kitur.

**17. Kaip testavai?**

- `backend/tests/run.php`: 23 testai kviečia `App::handle()` su tikra test duomenų baze, kuri prieš testus išvaloma ir užpildoma iš naujo.
- `e2e/purchase-flow.mjs`: Playwright naršyklėje atlieka visą pirkimą (11 žingsnių) ir daro ekrano nuotraukas.
- Lygiagretumas tikrintas su `curl` lygiagrečiomis užklausomis.

**18. Kaip pakartotinai paleidžiamas seed'as nesukuria dublikatų?**
`INSERT ... ON CONFLICT (slug) DO UPDATE` ir `ON CONFLICT (key_code) DO NOTHING`. Raktų kodai deterministiniai (hash iš produkto, pardavėjo ir numerio), todėl pakartojus tie patys raktai neįterpiami antrą kartą, o parduoti netampa vėl laisvi.

**19. Ką patobulintum turėdamas daugiau laiko?**

- Tikras Stripe test mode su webhook'ais.
- Pardavėjų reitingai iš atsiliepimų.
- Wishlist.
- Rate limiting prisijungimui.
- Raktų šifravimas.
- React komponentų testai.
- CI su GitHub Actions.
- Vite ir React Router, kai nebus aplinkos apribojimų.

**20. Kuri dalis buvo sunkiausia ir kodėl?**
Pirkimo patikimumas: reikėjo sujungti 4 dalykus – serverio kainų tikrinimą, raktų užrakinimą, dvigubų paspaudimų apsaugą ir pilną atšaukimą klaidos atveju – ir visa tai įrodyti testais, įskaitant lygiagretų.

---

## Papildomi klausimai apie galutinę versiją

**21. Ar naujas deploy'us gali ištrinti vartotojus ar nupirktus raktus?**
Ne. Paleidžiant konteinerį `docker/start.sh` vykdo `php bin/setup-db.php` **be** `--fresh`.
- Migracijos, kurios jau yra lentelėje `schema_migrations`, praleidžiamos.
- Seed'as naudoja tik `INSERT … ON CONFLICT DO UPDATE / DO NOTHING`. Jis nieko netrina ir neliečia lentelių `users`, `orders`, `order_items`, o parduoto rakto būsenos nekeičia.

Tai įrodo testas „re-running setup-db … keeps users, orders and sold keys“ (`backend/tests/run.php`): jis palygina duomenis prieš ir po.

**22. Kokias HTTP saugumo antraštes siunčia serveris ir kam jos?**
`backend/public/index.php` siunčia tris antraštes:
- `X-Content-Type-Options: nosniff` – naršyklė nespėlioja failo tipo;
- `X-Frame-Options: DENY` – svetainės negalima įdėti į kitos svetainės `<iframe>` (apsauga nuo „clickjacking“);
- `Referrer-Policy: strict-origin-when-cross-origin` – kitoms svetainėms neperduodamas pilnas adresas.

**23. Kas yra `frontend/src/env.d.ts`?**
Vienos eilutės failas `declare module '*.css'`. Jis TypeScript'ui pasako, kad `import './styles/global.css'` yra leistinas: CSS failą sujungia esbuild, o ne TypeScript. Be jo TypeScript 6 tikrinimas (`npm run typecheck`) baigtųsi klaida TS2882.

---

## Greita „špargalkė“ prieš pokalbį

- **Paleidimas lokaliai:** `php backend/bin/setup-db.php` → `cd frontend && npm run dev` → `cd backend && php -S localhost:8000 -t public public/router.php`.
- **Testai:** `php backend/tests/run.php` (23/23).
- **Gyva svetainė:** https://enebatask-xtob.onrender.com (pirmas atidarymas po pertraukos gali užtrukti iki minutės).
- **Svarbiausi skaičiai:**
  - 32 produktai, 5 pardavėjai, 127 pasiūlymai, ~900 demo raktų;
  - paieškos riba 0.35;
  - sesija 7 d.;
  - maks. 5 raktai vienam pasiūlymui krepšelyje.
- **Spalvos:** antraštė `#4618AC` (Eneba „theme-color“), mygtukai geltoni `#FAD318`.
