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

Klikni na ikonu vozu MHD. V detailu uvidíš evidenční číslo, model a linku. Pokud má vůz přiřazenou známou trasu, mapa ji vykreslí červeně a vlevo dole zobrazí seznam zastávek. Zvýrazněná je následující zastávka. Detail trasy zavřeš křížkem, klávesou Esc nebo kliknutím do mapy.

- Časy v seznamu odpovídají jízdnímu řádu. Červené `+3` znamená aktuální zpoždění vozu o tři minuty, `+<1` méně než minutu.
- Stejný údaj se opakuje u všech časů včetně projetých zastávek. Historické zpoždění jednotlivých odjezdů mapa nesleduje.
- Pokud nelze přiřadit úplný jízdní řád ke všem zastávkám spoje, místo časů se zobrazí pomlčky.

### Moje poloha

Tlačítko pod ovládáním přiblížení jednorázově zjistí polohu po udělení oprávnění v prohlížeči. Mapa se na ni vycentruje. Modrý bod označuje polohu a kruh její odhadovanou přesnost. Použij HTTPS nebo localhost.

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

RTD endpoint vrací pro každé vozidlo objekt s řadou zkratek.  
Část polí má jasný význam a aplikace je aktivně používá, část jsou interní
telemetrické hodnoty, které nejsou oficiálně dokumentované.

### Ukázka jednoho vozidla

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
````

## Význam hlavních polí (RTD vozidlo)

### Identifikace vozidla

- **`vid`** – interní ID vozidla  
  Primární identifikátor vozidla, stabilní mezi jednotlivými refreshi dat.

- **`b`** – evidenční číslo vozu  
  Číslo běžně viditelné na vozidle.

- **`tv`** – typ vozidla (číselný kód):
  - `63` → autobus  
  - `1742` → trolejbus  
  - `1034` → tramvaj  <-- EmTest to má opravdu přidané :D

---

### Linka a spoj

- **`ln`** – číslo / označení linky  
  Např. `"6"`.

- **`li`** – interní identifikátor linky

- **`rn`** – identifikátor trasy / kurzu

- **`tn`** – číslo spoje (trip number)

- **`spi`** – identifikátor bodu / segmentu na trase  
  Udává aktuální pozici vozidla v rámci trasy.

---

### Poloha a pohyb

- **`la`**, **`lo`** – zeměpisná poloha vozidla v integer formátu  
  Souřadnice je nutné přepočítat na stupně.

- **`az`** – azimut / směr jízdy  
  Hodnota v rozsahu `0–359°`.

- **`l`** – čas posledního vzorku polohy  
  ISO timestamp v UTC.

Přepočet souřadnic používaný v aplikaci:

```js
lat = la / 100000;
lon = lo / 100000;
````

---

### Provozní stav

* **`d`** – zpoždění v sekundách

  * kladná hodnota = zpoždění
  * záporná hodnota = náskok

* **`com`** – stav komunikace vozidla

  * `1` = vozidlo komunikuje
  * `0` = vozidlo nekomunikuje

* **`com24h`**, **`comd1h`** – pomocné indikátory komunikace
  Informace o komunikaci vozidla za posledních 24 hodin / 1 hodinu.

* **`pdf`** – vozidlo má přiřazený spoj, ale ještě nezačalo jízdu

* **`np`** – počet cestujících

---

### Další identifikátory

* **`o`** – číslo palubní jednotky (OBU)

* **`on`**, **`du`** – interní identifikátory související s provozem vozidla

* **`sid1` … `sid6`** – interní identifikátory stanic / bodů trasy

---

### Jméno řidiče

Pole `dr` může obsahovat jméno řidiče. V této verzi je v [proxy.php](proxy.php) nastaveno `$ANONYMIZE_DRIVER_NAMES = false`, takže se jméno může objevit v odpovědi proxy i v detailu vozu. Pro nahrazení jmen v odpovědích JSON nastav před nasazením `$ANONYMIZE_DRIVER_NAMES = true`.

### Nezdokumentovaná / interní pole

Některé položky (např. `a`, `de`, `dn`, `fc`, `g`, `psi`, `vt`, `vc`, `vce`, …)
jsou součástí RTD feedu, ale jejich význam není z veřejně dostupných podkladů
jednoznačně doložen.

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
