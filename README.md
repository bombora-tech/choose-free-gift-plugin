# Choose Free Gift (WooCommerce)

Zákazník si v košíku vybere **1 ze 3 dárků zdarma**, jakmile hodnota zboží **po slevách** dosáhne prahu (např. 1 800 Kč / 80 EUR). Kombinovaný progress bar ukazuje, kolik zbývá do dárku i do dopravy zdarma.

## Jak to funguje
- **Do částky se počítá jen zboží po slevových kupónech** (bez dopravy a poplatků, volitelně s/bez DPH). 2 000 Kč − kupón 500 Kč = 1 500 Kč → bez dárku.
- Pod prahem jsou dárky vidět **uzamčené** („Nakupte ještě za 300 Kč…“) – motivace přidat zboží.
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

## Umístění
Automaticky: klasický košík (bar nad košíkem, výběr nad součty), mini košík (bar), pokladna, bloky Košík/Pokladna.
**Bricks / page builder** – shortcody (a vypnout odpovídající automatické umístění):
- `[cfg_progress_bar]` – progress bar
- `[cfg_gift_chooser]` – výběr dárku
- `[cfg_free_gift]` – obojí
- volitelně `context="minicart"` pro kompaktní variantu

## Filtry pro vývojáře
`cfg_gift_threshold`, `cfg_free_shipping_threshold`, `cfg_threshold_row`, `cfg_goods_total`, `cfg_gift_is_available`, `cfg_text`.

## Požadavky
WordPress 6.0+, WooCommerce 7.0+ (testováno na WP 7.1.5 + WooCommerce 11.3.1, klasický i blokový košík), PHP 7.4+. HPOS kompatibilní.
