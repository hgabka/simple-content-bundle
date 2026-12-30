# hgabka/simple-content-bundle

Egyszerű, névvel azonosított, nyelvenként szerkeszthető szöveges (HTML) tartalmak kezelése Sonata Adminból, és megjelenítésük Twigből. Tipikus felhasználás: kisebb statikus szövegrészek, láblécek, üzenetek, amiket a szerkesztők a CMS-ben módosítanak, anélkül hogy külön oldalt kellene készíteni nekik.

## Telepítés

```bash
composer require hgabka/simple-content-bundle
```

```php
// config/bundles.php
Hgabka\SimpleContentBundle\HgabkaSimpleContentBundle::class => ['all' => true],
```

Függőségek: Symfony 7/8, `hgabka/utils-bundle`, `hgabka/doctrine-translatable-bundle`, Sonata Admin (az admin felülethez). Az entitások (`hg_simple_content`, `hg_simple_content_translation`) táblái Doctrine migrációval/schema update-tel hozhatók létre.

### Repók

A hgabka csomagok nem szerepelnek a Packagiten, ezért a projekt `composer.json`-jában fel kell venni a repóikat (a függőségek saját `repositories` mezőjét a Composer nem olvassa). A repók nyilvánosak, az `https` url-ekhez nem kell SSH kulcs. Aki GitHub SSH kulccsal dolgozik, használhatja a `git@github.com:hgabka/<név>.git` url-eket is. Kulcs nélkül az anonim GitHub API kérés-limit (60/óra) miatt a Composer előbb-utóbb tokent kérhet.

```json
"repositories": [
    {"type": "vcs", "url": "https://github.com/hgabka/utils-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/doctrine-translatable-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/acl-bundle.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/security-acl.git"},
    {"type": "vcs", "url": "https://github.com/hgabka/simple-content-bundle.git"}
]
```

## Konfiguráció

```yaml
# config/packages/hgabka_simple_content.yaml
hgabka_simple_content:
    editor_mode: ~    # a WYSIWYG mező "type" attribútuma (pl. egyszerűsített szerkesztőhöz)
```

## Használat

### Twig

```twig
{{ render_simple_content('footer_text') }}
{{ render_simple_content('welcome', {'%name%': user.name}, 'en') }}
```

Paraméterek: a tartalom neve, opcionális behelyettesítő tömb (`strtr`-rel kerül alkalmazásra), opcionális nyelv (alapból az aktuális). Ha a tartalom nem létezik, üres stringet ad vissza.

### PHP

A `Hgabka\SimpleContentBundle\Helper\SimpleContentManager` szolgáltatás (`getContent($name, $params = [], $locale = null)`) ugyanezt végzi. Az értékek `FilesystemAdapter` cache-ben (`<cache_dir>/simplecontent`) tárolódnak nyelvenként; az admin mentéskor/törléskor frissíti, ill. törli a megfelelő cache-elemet (`addContentToCache`, `removeFromCache`, `clearCache`, `regenerateCache`).

### Admin

A `SimpleContentAdmin` Sonata admin (csoport: `hg_simple_content.group`) listázza és szerkeszti a tartalmakat:

- minden szerkesztő látja a `description` és `value` (WYSIWYG, CKEditor) mezőket nyelvenként;
- `ROLE_SUPER_ADMIN` esetén ezenfelül szerkeszthető a `name` (az azonosító, egyedi), a `css`, a `cssFiles` (a szerkesztő tartalmához betöltött stíluslapok) és a `width` (a szerkesztő szélessége, > 50);
- a lista kereshető névre és leírásra; extra route: `downloadCss` (a tartalom CSS-ének letöltése).

## Entitások

- `SimpleContent` – `name`, `css`, `cssFiles`, `width`, időbélyegek (`TimestampableEntity`), fordítható (`TranslatableTrait`)
- `SimpleContentTranslation` – `description`, `value`

Fordítások: `Resources/translations` (`hu`, `en`).

## Headless JSON API

Opt-in: az útvonalakat a kívánt prefixszel kell importálni.

```yaml
hgabka_simplecontent_api:
    resource: '@HgabkaSimpleContentBundle/Resources/config/routing_api.yaml'
    prefix: /api/v1
```

| Végpont | Válasz |
| --- | --- |
| `GET /contents/{locale}` | `{locale, contents: {név: érték}}` |
| `GET /contents/{locale}/{name}` | `{locale, name, value}` |

Az útvonal importálásával **minden** egyszerű tartalom publikus. Az értékek a tárolt formában jönnek, paraméter-behelyettesítés nélkül.

Ha a node-bundle (8.24) is telepítve van, a végpontok bekerülnek a `GET /openapi.json` leírásba, a hibák JSON-ok és a válaszok sütimentesek.

## Tesztek

A `require-dev` tartalmazza a szükséges csomagokat, a hgabka bundle-ök repóit a `composer.json` `repositories` szekciója adja, így a bundle önmagában is telepíthető és tesztelhető (a `git@github.com:...` url-ekhez SSH kulcs kell, kulcs nélkül cseréld őket `https://github.com/...`-ra):

```bash
composer install
vendor/bin/phpunit
```

## 8.1.0: PHP 8.4 és típusos property-k

- Minimum PHP 8.4.
- Az osztályok property-i natív típust kaptak (ahol a kód ezt megengedi), a konstruktorban csak értékül adott paraméterek konstruktor-promóciót.
- BC: ha egy osztály felülír egy ilyen property-t, a felülíró deklarációnak ugyanazt a típust kell viselnie (a PHP property-típusok invariánsak). Minimum `hgabka/utils-bundle` ^8.5.

## 8.2.0: típusos osztálykonstansok és további típusok

- Minden literális értékű osztálykonstans natív típust kapott (`public const string X = ...`, PHP 8.3+).
- További visszatérési, paraméter- és property-típusok (PHPStan-nal levezetve, a docblockokból és az alapértékekből).
- BC: ha egy osztály felülír egy típusos konstanst, a típusnak egyeznie vagy szűkebbnek kell lennie; a felülíró metódusok paramétere nem lehet szűkebb a szülőnél. Minimum `hgabka/utils-bundle` ^8.8.

## 8.9.4

- Nincs funkcionális változás: a bundle-ök közös verziót kaptak. Minimum: `hgabka/utils-bundle` ^8.9.4.

## 8.10.0

- Kódkarbantartás: PHPStan 5-7. szint hibamentes; javítás: a `downloadCssAction` a `getObject($id)`-t használja.

## 8.11.0

- A `SimpleContent` és a `SimpleContentTranslation` típusos (`@implements TranslatableInterface<SimpleContentTranslation>`, `TranslationInterface<SimpleContent>`), a felesleges `@phpstan-ignore` megjegyzések kikerültek. Követelmény: `hgabka/utils-bundle` ^8.12.0.

## 8.11.1

- Javítás: a fordítható entitások `$translations` és `$translatable` property-jei `protected` láthatóságúak (PHPStan 7-es szint).
- Új: GitHub Actions CI (tesztek és PHPStan 7-es szint), a fejlesztői függőségek között a vizsgált csomagokkal.

## 8.12.0

- Headless API: az egyszerű tartalmak (lásd [Headless JSON API](#headless-json-api)).

## Licenc

MIT, lásd: [LICENSE](LICENSE).
