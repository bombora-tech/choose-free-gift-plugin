# Choose Free Gift (WooCommerce)

Zákazník si v košíku vybere **1 ze 3 dárků zdarma**, jakmile hodnota zboží **po slevách** dosáhne prahu (např. 1 800 Kč / 80 EUR). Kombinovaný progress bar ukazuje, kolik zbývá do dárku i do dopravy zdarma.

## Jak to funguje
- **Do částky se počítá jen zboží po slevových kupónech** (bez dopravy a poplatků, volitelně s/bez DPH). 2 000 Kč − kupón 500 Kč = 1 500 Kč → bez dárku.
- Pod prahem jsou dárky vidět **uzamčené** („Nakupte ještě za 300 Kč…“) – motivace přidat zboží.
- U dárků se **nezobrazuje cena** – jen štítek **DÁREK** (výběr, košík, mini košík, blokový košík/pokladna). Přeškrtnutou cenu lze volitelně zapnout v nastavení.
- Nad prahem si zákazník klikne na dárek → přidá se jako samostatný řádek za 0 Kč, množství 1. Výběr lze změnit, nebo zvolit „Nechci dárek“.
- Klesne-li hodnota pod práh (odebrání zboží, kupón), dárek se odebere s upozorněním. Po opětovném překročení se **vrátí sám** (volba se pamatuje v session).
- Ruční odebrání dárku z košíku = „Nechci dárek“.
- Vyprodaný / nepublikovaný dárek se automaticky odebere a ve výběru je označen „Vyprodáno“ (nebo skrytý).
- V objednávce má položka v názvu „– Dárek zdarma“ (viditelné v adminu, e-mailech, fakturách, exportu pro sklad) + skrytou meta `_cfg_gift`. Sklad se odepisuje normálně.

## WPML / více webů
- Dárky se ukládají v **defaultním jazyce** a automaticky se mapují na překlady (`wpml_object_id`). Na jednojazyčném webu (allesgeorgische.de) funguje bez WPML.
- Texty: vestavěné překlady **cs, sk, de, nl, fr, ru, en** podle jazyka stránky. Vlastní text v nastavení se registruje do WPML → String Translation (kontext `choose-free-gift`).
- Prahy podle **měny** (i WCML multi-currency) a volitelně **země doručení** – např. `EUR / DE,AT → doprava 130`, `EUR / NL → doprava 199`.
- Práh dopravy zdarma prázdný = auto-detekce ze zóny dopravy (core „Doprava zdarma“ nebo Flexible Shipping) – jen v základní měně. Jinak vyplnit ručně.

## Nastavení
WooCommerce → **Free Gift**: 3 produkty, tabulka prahů, chování, umístění, barva, texty.

## Bricks Builder
Plugin registruje 2 nativní elementy (kategorie **WooCommerce**):
- **Free Gift – Progress bar** – volba „Kompaktní“ pro mini košík / off-canvas.
- **Free Gift – Chooser** – umístění Košík / Pokladna (na pokladně připomínka, pokud zákazník nárok má a nevybral).

Obě mají v builderu **náhled** i s prázdným košíkem (přepínač „pod limitem / limit dosažen“) a skupinu stylů *Free Gift style*: barvy, radius, typografie titulku/stavu/názvu/tlačítka, pozadí štítku DÁREK, počet sloupců.

Na webu s Bricks jsou automatická umístění v košíku a pokladně ve výchozím stavu **vypnutá** – elementy vložíš do Bricks šablon Košík / Pokladna. Pokud je na stránce element (nebo shortcode), automaticky vložená kopie se sama odstraní, takže nevzniknou duplicity. Bar v mini košíku (Bricks element Mini cart) zůstává automaticky zapnutý.

AJAXové aktualizace Bricks košíku (změna množství, kupón, přidání do košíku, mini košík) obnovují bar i výběr dárku bez reloadu.

## Pop-up „Přidáno do košíku“ / off-canvas
Místo free-shipping shortcodu (např. WPify) vlož `[cfg_progress_bar context="compact"]`. Ukazuje zbývající částku do dárku i do dopravy zdarma a po každém přidání do košíku se sám obnoví (AJAX). Bary v mini košíku, pop-upu a off-canvasu se navzájem neruší.

## Nástroj: náhrada WPify shortcodu
WooCommerce → Free Gift → dole **„Tool: replace WPify free-shipping shortcode“**. Najde WPify shipping shortcody v Bricks šablonách a stránkách (všechny WPML jazykové verze), šablony pokladny předvybere, nahradí je `[cfg_progress_bar context="compact"]` a volitelně vypne automatický bar nahoře na pokladně. Původní obsah se zálohuje – tlačítko „Restore original WPify shortcodes“ vrátí vše zpět.

## Další umístění
Automaticky (bez Bricks): klasický košík, mini košík, pokladna, bloky Košík/Pokladna.
Shortcody pro jiné buildery:
- `[cfg_progress_bar]` – progress bar
- `[cfg_gift_chooser]` – výběr dárku
- `[cfg_free_gift]` – obojí
- volitelně `context="minicart"` pro kompaktní variantu

## Filtry pro vývojáře
`cfg_gift_threshold`, `cfg_free_shipping_threshold`, `cfg_threshold_row`, `cfg_goods_total`, `cfg_gift_is_available`, `cfg_text`.

## Požadavky
WordPress 6.0+, WooCommerce 7.0+ (testováno na WP 7.1.5 + WooCommerce 11.3.1, klasický i blokový košík), PHP 7.4+. HPOS kompatibilní.

## Aktualizace
Plugin se aktualizuje přímo z administrace WordPressu (Pluginy → „K dispozici je nová verze“, odkaz „Zkontrolovat aktualizace“; lze zapnout i automatické aktualizace). Zdroj: GitHub Releases tohoto repa.

**Vydání nové verze:**
1. Zvýšit `Version:` v hlavičce `choose-free-gift.php` a `CFG_VERSION` (např. 1.2.0).
2. Commit + push do `main`.
3. Pushnout tag: `git tag v1.2.0 && git push origin v1.2.0` – nebo na GitHubu vytvořit Release s tagem `v1.2.0`.
4. GitHub Action (`.github/workflows/release.yml`) ověří, že tag odpovídá verzi, vytvoří Release a přiloží `choose-free-gift.zip`.
   *(Bez Releasu to funguje také: updater pak čte verzi přímo z větve `main` – stačí bod 1 a 2. Release s přiloženým ZIPem je čistší a doporučený.)*
5. Weby novou verzi uvidí do 3 hodin, nebo hned: WooCommerce → Free Gift → **Zkontrolovat nyní** → **Aktualizovat na X.Y.Z** (případně odkaz „Zkontrolovat aktualizace“ u pluginu v seznamu Pluginy).

Repo je veřejné, token není potřeba. Kdyby se repo změnilo na soukromé (nebo kvůli limitu GitHub API): do `wp-config.php` přidat `define( 'CFG_GITHUB_TOKEN', 'github_pat_…' );` (fine-grained token, jen čtení Contents tohoto repa).

Složka pluginu na webu může mít libovolný název – updater si ji při aktualizaci sám zachová.
