# dpmhk_map

Neoficiální webová mapa pro **orientační sledování polohy vozidel MHD v Hradci Králové**  
+ volitelné vrstvy **vlaků a linkových autobusů** z portálu IREDO.

> ⚠️ **Koncepční test / prototyp** – slouží pouze pro orientační zobrazení,  
> bez garance přesnosti, úplnosti nebo dostupnosti dat.  
>  
> Nejedná se o oficiální aplikaci **DPmHK** ani **IREDO**.

---

## Jak používat mapu

Mapa obnovuje polohy vozů MHD každých pět sekund. Tlačítkem **Zobrazit panel** otevřeš filtry, nastavení popisků a vrstvy zastávek, vlaků a linkových autobusů IREDO. Při spuštění je panel skrytý.

### Trasa a jízdní řád

Klikni na ikonu vozu MHD. Mapa se na něj zaměří a během jízdy ho plynule sleduje při stejném přiblížení. Mapou můžeš volně pohybovat i při otevřeném detailu. Po posunu, změně přiblížení nebo použití tlačítek polohy se sledování na pět sekund pozastaví. Každý další zásah odpočet obnoví. Tlačítkem **Vycentrovat** se k vozu vrátíš hned. Zavřením detailu sledování ukončíš. Na počítači se zleva vysune panel se seznamem zastávek. Vedle konečné najdeš ikonu a evidenční číslo vozu. Na mobilu se dole objeví bílá lišta s číslem linky na červeném pozadí, směrem a zpožděním. Klepnutím nebo tahem nahoru ji rozbalíš. Tahem za lištu dolů detail sbalíš. Na počítači i mobilu se jako první otevřou **Informace o trase**. Podrobnosti o vozidle najdeš na záložce **Data vozu**.

V detailu uvidíš evidenční číslo, model a linku. Pokud má vůz přiřazenou známou trasu, mapa ji vykreslí a v panelu zobrazí seznam zastávek. Zvýrazněná je následující zastávka. Detail trasy zavřeš křížkem, klávesou Esc nebo kliknutím do mapy.

- Šedá část trasy ukazuje projetý úsek. Od poslední polohy vozu se prodlužuje podle poslední známé rychlosti nejvýše k další zastávce. Jde o odhad. Pokud je vůz dál než 40 metrů od aktuálního úseku, šedá končí u poslední zastávky. Zbytek trasy je červený.
- Časy v seznamu odpovídají jízdnímu řádu. Červené `+3` znamená aktuální zpoždění vozu o tři minuty, `+<1` méně než minutu.
- Stejný údaj se opakuje u všech časů včetně projetých zastávek. Historické zpoždění jednotlivých odjezdů mapa nesleduje.
- Pokud nelze přiřadit úplný jízdní řád ke všem zastávkám spoje, místo časů se zobrazí pomlčky.

### Predikce polohy všech vozidel MHD

Ve výchozím stavu mapa postupně načítá trasy všech linek kromě přejezdů. Přednost mají varianty s komunikujícími vozy. Počet načtených tras najdeš v panelu. Prohlížeč může data tras uchovat až šest hodin pro další návštěvy.

Jakmile je trasa dostupná, ikony jedoucích vozů se mezi aktualizacemi GPS pohybují podle poslední známé rychlosti nejvýše k další zastávce. Pokud chybí trasa nebo vůz není do 40 metrů od aktuálního úseku, zůstane na hlášené poloze. Vypnutím volby **Predikce polohy všech vozidel MHD** zastavíš načítání na pozadí a vrátíš ostatní vozy na polohy GPS.

### Predikce polohy sledovaného vozu

V panelu MHD jsou obě volby ve výchozím stavu zapnuté. **Predikce pomocí linkové trasy** prodlužuje šedou část trasy. **Predikce posouváním samotné ikonky** navíc posouvá vybraný vůz podle stejného odhadu. Zapnutí pohybu ikonky zapne i predikci trasy. Vypnutím predikce trasy vypneš obě volby.

U linky **Přejezd** se obě predikce vypínají automaticky. Šedá čára vede z poslední zastávky k vozidlu a červená od vozidla k další zastávce. Spojnice nezobrazuje skutečný průběh silnic.

U vybraného vozu mají tyto dvě volby přednost. Po zavření detailu se vůz opět řídí nastavením pro všechna vozidla. Souřadnice v datech vozu vždy pocházejí z GPS.

### Moje poloha

Tlačítko vedle ovládání přiblížení nahoře uprostřed mapy jednorázově zjistí polohu po udělení oprávnění v prohlížeči. Mapa se na ni vycentruje. Modrý bod označuje polohu a kruh její odhadovanou přesnost. Použij HTTPS nebo localhost.

### Filtry a počty vozidel

Hledej podle linky nebo evidenčního čísla. Psaním do jednoho pole se druhé vymaže. Více hodnot odděl čárkou, například `37, 402, 203`. Hvězdička uvnitř výrazu zastupuje jeden znak a na konci libovolný počet znaků. Například `4*` vybere čísla začínající čtyřkou a `*6` dvouznaková čísla končící šestkou.

V části **Model vozidla MHD** můžeš kombinovat více modelů s vyhledáváním a provozními filtry.

- **Autobusy** zahrnují i hybridy. Další skupiny jsou **Elektrobusy** a **Trolejbusy**.
- Zaškrtnutím skupiny vybereš všechny její modely. Částečný výběr poznáš podle pomlčky.
- **Všechny** zruší omezení podle modelu a zahrne i vozy bez známého modelu.
- Čísla v závorkách udávají počet vozů po použití filtrů na celé mapě, včetně vozů mimo aktuální výřez. Součet počtů u modelů může být nižší než počet v kategorii kvůli vozům bez přiřazeného modelu.

### Modely a ikonky

Ikonky konkrétních vozů jsou ilustrace vygenerované pomocí AI. Ve výchozím stavu jsou zapnuté. Po vypnutí volby **Zapnout ikonky podle konkrétního vozu** se použijí univerzální symboly. Filtrování a názvy modelů v detailu zůstanou dostupné.

Mapování je v [vehicle-models.json](vehicle-models.json). Každý záznam obsahuje název `name`, kategorii `category` (`bus`, `electro` nebo `trolley`) a pole evidenčních čísel `numbers`. Každé číslo přiřaď jen jednomu modelu. Volitelné pole `icon` obsahuje cestu `url` k obrázku v `/_icons/` a rozměry `size` v pixelech jako dvojici šířky a výšky. Bez obrázku se použije symbol kategorie.

## Zdroje dat

- [QRbus DPmHK](https://dpmhk.qrbus.me/) poskytuje polohy, linky a zastávky přes `proxy.php`. Pro trasu a jízdní řád mapa volá přes stejnou proxy metodou POST `getRoute` a `getTripsOnPlatform`.
- [IREDO](https://iredo.online/) poskytuje přes `iredo-proxy.php` údaje o vlacích a linkových autobusech.
- Mapové podklady poskytuje [Mapy.com](https://mapy.com/). Mapa používá knihovnu [Leaflet](https://leafletjs.com/).

## Formát RTD vozidla (struktura JSON)

Po kliknutí na vůz MHD můžeš v detailu přepnout mezi pohledy **Originál** a **Formátovaná**. Volba zůstává stejná při aktualizaci dat i při přechodu na jiný vůz do obnovení stránky.

Mění se pouze názvy klíčů. Hodnoty, datové typy, znaménka i jednotky zůstávají stejné. Například `delay: 124` znamená zpoždění 124 sekund a `latitude: 5022081` odpovídá 50,22081°.

### Originál

```json
{
  "a": 237,
  "az": 55,
  "b": 61,
  "com": 1,
  "com24h": 1,
  "comd1h": 1,
  "d": 124,
  "de": 0,
  "dn": 1047,
  "dr": "Jan Novák",
  "du": 6111,
  "end": "1970-01-01T01:00:00Z",
  "fc": 0,
  "g": 0,
  "gdev": 0,
  "gpsi": 0,
  "gs": 0,
  "l": "2026-02-17T09:31:41Z",
  "la": 5022081,
  "lbs": "1970-01-01T01:02:04Z",
  "lcd": 0,
  "li": "061",
  "ln": "6",
  "lo": 1585871,
  "nbs": "1970-01-01T01:02:04Z",
  "np": 0,
  "o": 2702972,
  "obuS": 1,
  "oc": "1970-01-01T01:00:00Z",
  "on": 6111,
  "orc": 0,
  "pdf": 0,
  "pro": 0,
  "psi": 508000028,
  "psp": 0,
  "rn": "6001",
  "s": 31,
  "sid1": 44,
  "sid2": 41,
  "sid3": 40,
  "sid4": 36,
  "sid5": 33,
  "sid6": 32,
  "spi": 287508,
  "str": "1970-01-01T01:00:00Z",
  "tc": 2,
  "td": "NULL",
  "tdi": 0,
  "tn": 914,
  "tv": 63,
  "vc": 2,
  "vce": 2,
  "vid": 19,
  "vp": 1,
  "vt": 0
}
```

### Formátovaná

> **Co znamenají hvězdičky?** U klíčů bez ověřeného překladu aplikace ponechá původní název a obklopí ho hvězdičkami. Například `"nbs"` se zobrazí jako `"*nbs*"`. Hodnota pole zůstane stejná.

```json
{
  "altitude": 237,
  "azimuth": 55,
  "vin": 61,
  "communication": 1,
  "communication24h": 1,
  "communicationDuty1h": 1,
  "delay": 124,
  "deviation": 0,
  "driverNumber": 1047,
  "driverName": "Jan Novák",
  "*du*": 6111,
  "*end*": "1970-01-01T01:00:00Z",
  "*fc*": 0,
  "garageNumber": 0,
  "deviationGps": 0,
  "invalidGps": 0,
  "garageStatus": 0,
  "lastCommunication": "2026-02-17T09:31:41Z",
  "latitude": 5022081,
  "*lbs*": "1970-01-01T01:02:04Z",
  "lastCommunicationDays": 0,
  "licence": "061",
  "line": "6",
  "longitude": 1585871,
  "*nbs*": "1970-01-01T01:02:04Z",
  "passengerNumber": 0,
  "obu": 2702972,
  "obuState": 1,
  "*oc*": "1970-01-01T01:00:00Z",
  "order": 6111,
  "orderColor": 0,
  "timeToTripStart": 0,
  "*pro*": 0,
  "stopId": 508000028,
  "*psp*": 0,
  "routeNumber": "6001",
  "speed": 31,
  "statusIdGarage": 44,
  "statusIdObuState": 41,
  "statusIdOccupacy": 40,
  "statusIdTripRoute": 36,
  "statusIdGpsValidation": 33,
  "statusIdCommunication": 32,
  "segmentPointId": 287508,
  "*str*": "1970-01-01T01:00:00Z",
  "tripColor": 2,
  "tripDate": "NULL",
  "tripDateId": 0,
  "trip": 914,
  "vehicleType": 63,
  "stateColor": 2,
  "stateColorExtended": 2,
  "vehicleId": 19,
  "planned": 1,
  "*vt*": 0
}
```

### Přehled klíčů

Aplikace používá [slovník názvů](vehicle-fields.json). Hodnota `null` ve slovníku označuje klíč bez ověřeného překladu. Časové údaje s datem 1. ledna 1970 nelze bez dalšího považovat za skutečné časy příjezdu.

| Klíč QRbus JSON | Formátovaný název | Význam |
|---|---|---|
| `a` | `altitude` | Nadmořská výška v metrech |
| `az` | `azimuth` | Azimut ve stupních |
| `b` | `vin` | Evidenční číslo vozu v tomto datovém toku, nikoli 17místné VIN |
| `com` | `communication` | Stav komunikace vozu |
| `com24h` | `communication24h` | Komunikace za posledních 24 hodin |
| `comd` | `*comd*` | Volitelný příznak komunikace ve službě, přesné období nepotvrzeno |
| `comd1h` | `communicationDuty1h` | Komunikace ve službě za poslední hodinu |
| `d` | `delay` | Zpoždění v sekundách, kladně zpoždění a záporně náskok |
| `de` | `deviation` | Odchylka, jednotka nepotvrzena |
| `dn` | `driverNumber` | Číslo řidiče |
| `dr` | `driverName` | Jméno řidiče |
| `du` | `*du*` | Číslo služby, ve vzorku shodné s číslem pořadí |
| `end` | `*end*` | Časový údaj o cílové zastávce, přiřazení nepotvrzeno |
| `fc` | `*fc*` | Význam nepotvrzen |
| `g` | `garageNumber` | Číslo vozovny |
| `gdev` | `deviationGps` | Odchylka GPS |
| `gpsi` | `invalidGps` | Příznak neplatné polohy GPS |
| `gs` | `garageStatus` | Stav vozovny |
| `l` | `lastCommunication` | Čas poslední komunikace |
| `la` | `latitude` | Zeměpisná šířka ve stupních násobená 100 000 |
| `lbs` | `*lbs*` | Časový údaj, přesný význam nepotvrzen |
| `lcd` | `lastCommunicationDays` | Počet dní od poslední komunikace |
| `li` | `licence` | Textové označení vozu včetně počátečních nul |
| `ln` | `line` | Označení linky |
| `lo` | `longitude` | Zeměpisná délka ve stupních násobená 100 000 |
| `nbs` | `*nbs*` | Časový údaj, ve vzorku shodný s `lbs`. Přesný význam nepotvrzen |
| `np` | `passengerNumber` | Počet cestujících |
| `o` | `obu` | Číslo palubní jednotky |
| `obuS` | `obuState` | Stav palubní jednotky |
| `oc` | `*oc*` | Časový údaj, přesný význam nepotvrzen |
| `on` | `order` | Číslo pořadí |
| `orc` | `orderColor` | Kód barvy pořadí |
| `pdf` | `timeToTripStart` | Čas do zahájení spoje v sekundách |
| `pro` | `*pro*` | Kód dopravce, přiřazení nepotvrzeno |
| `psi` | `stopId` | Identifikátor zastávky |
| `psp` | `*psp*` | Nástupiště, přiřazení nepotvrzeno |
| `rn` | `routeNumber` | Číslo varianty trasy |
| `s` | `speed` | Rychlost v km/h |
| `sid1` | `statusIdGarage` | Identifikátor stavu vozovny |
| `sid2` | `statusIdObuState` | Identifikátor stavu palubní jednotky |
| `sid3` | `statusIdOccupacy` | Identifikátor stavu obsazenosti |
| `sid4` | `statusIdTripRoute` | Identifikátor stavu spoje a trasy |
| `sid5` | `statusIdGpsValidation` | Identifikátor stavu ověření GPS |
| `sid6` | `statusIdCommunication` | Identifikátor stavu komunikace |
| `spi` | `segmentPointId` | Identifikátor bodu úseku trasy |
| `str` | `*str*` | Časový údaj, přesný význam nepotvrzen |
| `tc` | `tripColor` | Kód barvy spoje |
| `td` | `tripDate` | Datum spoje |
| `tdi` | `tripDateId` | Identifikátor data spoje |
| `tn` | `trip` | Číslo spoje |
| `tv` | `vehicleType` | Kód typu vozidla |
| `vc` | `stateColor` | Kód barvy stavu vozu |
| `vce` | `stateColorExtended` | Rozšířený kód barvy stavu vozu |
| `vid` | `vehicleId` | Identifikátor vozidla |
| `vp` | `planned` | Příznak plánovaného nasazení |
| `vt` | `*vt*` | Význam nepotvrzen |

### Jméno řidiče

Pole `dr` může obsahovat jméno řidiče. V této verzi je v [proxy.php](proxy.php) nastaveno `$ANONYMIZE_DRIVER_NAMES = false`, takže se jméno může objevit v odpovědi proxy i v detailu vozu. Pro nahrazení jmen v odpovědích JSON nastav před nasazením `$ANONYMIZE_DRIVER_NAMES = true`.

## Lokální spuštění

Potřebuješ PHP 8 s rozšířením cURL a přístup k internetu. Příkazy spusť z adresáře, kam chceš projekt naklonovat.

```bash
git clone https://github.com/djnejk/dpmhk_map.git
cd dpmhk_map
php -S 127.0.0.1:3000
```

Otevři [mapu na portu 3000](http://127.0.0.1:3000). PHP načítá konfiguraci modelů a obsluhuje obě proxy.

### Nasazení a řešení potíží

- Při nasazení na vlastní doméně přidej její původ (protokol, doménu a případný port) do `$ALLOWED_ORIGINS` v [iredo-proxy.php](iredo-proxy.php). Pro vývoj jsou povolené `localhost` a `127.0.0.1` na portu 3000 přes HTTP.
- Pro vlastní nasazení nastav v `index.php` vlastní klientský klíč Mapy.com v konstantě `API_KEY`. Klíč je viditelný v prohlížeči.
- Pokud proxy vrací HTTP 502 s chybou ověření certifikátu, zkontroluj `curl.cainfo` v aktivním `php.ini`. Na Windows obě proxy při prázdném `curl.cainfo` použijí systémové certifikáty, pokud cURL podporuje `CURLSSLOPT_NATIVE_CA`. Ověřování certifikátů zůstává zapnuté.

## Licence a poznámky

* Projekt je **neoficiální** a slouží primárně pro edukační účely, experimenty a vizualizaci dat
* Data nejsou garantována jako přesná ani úplná
* Použití na vlastní riziko 🙂
