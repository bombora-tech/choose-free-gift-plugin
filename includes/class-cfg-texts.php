<?php
/**
 * Customer-facing texts.
 *
 * Resolution order:
 *  1. Admin override (Settings → Texts), translated via WPML String Translation when available.
 *  2. Built-in default for the current language (cs, sk, de, nl, fr, ru, en).
 *
 * Placeholders: {threshold}, {remaining}, {gift_threshold}, {gift_remaining},
 *               {shipping_threshold}, {shipping_remaining}
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Texts {

	const WPML_CONTEXT = 'choose-free-gift';

	public static function labels() {
		return array(
			'chooser_title'               => 'Chooser – heading',
			'chooser_locked'              => 'Chooser – below threshold',
			'chooser_unlocked'            => 'Chooser – unlocked, nothing chosen',
			'chooser_selected'            => 'Chooser – gift chosen',
			'none_label'                  => '"No gift" option',
			'choose_label'                => 'Button – choose',
			'selected_label'              => 'Button – chosen',
			'locked_label'                => 'Locked gift label',
			'out_of_stock'                => 'Out of stock label',
			'price_label'                 => 'Gift price label (instead of price)',
			'gift_badge'                  => 'Gift badge (cart line / order item)',
			'bar_gift_and_shipping'       => 'Bar – both remaining',
			'bar_gift_done_shipping_left' => 'Bar – gift reached, shipping remaining',
			'bar_shipping_done_gift_left' => 'Bar – shipping reached, gift remaining',
			'bar_all_done'                => 'Bar – both reached',
			'bar_gift_left'               => 'Bar – only gift configured, remaining',
			'bar_gift_done'               => 'Bar – only gift configured, reached',
			'bar_shipping_left'           => 'Bar – only shipping configured, remaining',
			'bar_shipping_done'           => 'Bar – only shipping configured, reached',
			'milestone_gift'              => 'Bar milestone – gift',
			'milestone_shipping'          => 'Bar milestone – free shipping',
			'removed_notice'              => 'Notice – gift removed',
			'checkout_reminder'           => 'Notice – eligible but nothing chosen (checkout)',
		);
	}

	public static function builtin() {
		return array(
			'cs' => array(
				'chooser_title'               => 'Vyberte si dárek zdarma',
				'chooser_locked'              => 'Dárky se odemknou při nákupu nad {threshold}. Chybí vám už jen {remaining}.',
				'chooser_unlocked'            => 'Hurá! Váš nákup přesáhl {threshold} – vyberte si jeden dárek zdarma.',
				'chooser_selected'            => 'Skvělá volba! Dárek máte v košíku zdarma.',
				'none_label'                  => 'Nechci dárek',
				'choose_label'                => 'Vybrat',
				'selected_label'              => 'Vybráno',
				'locked_label'                => 'Od {threshold}',
				'out_of_stock'                => 'Vyprodáno',
				'price_label'                 => 'DÁREK',
				'gift_badge'                  => 'Dárek zdarma',
				'bar_gift_and_shipping'       => 'Do dárku zdarma zbývá {gift_remaining}, do dopravy zdarma {shipping_remaining}.',
				'bar_gift_done_shipping_left' => 'Dárek zdarma odemčen! Do dopravy zdarma zbývá už jen {shipping_remaining}.',
				'bar_shipping_done_gift_left' => 'Doprava zdarma je vaše! Do dárku zdarma zbývá {gift_remaining}.',
				'bar_all_done'                => 'Máte dárek i dopravu zdarma!',
				'bar_gift_left'               => 'Do dárku zdarma zbývá {gift_remaining}.',
				'bar_gift_done'               => 'Dárek zdarma odemčen!',
				'bar_shipping_left'           => 'Do dopravy zdarma zbývá {shipping_remaining}.',
				'bar_shipping_done'           => 'Doprava zdarma je vaše!',
				'milestone_gift'              => 'Dárek zdarma',
				'milestone_shipping'          => 'Doprava zdarma',
				'removed_notice'              => 'Dárek zdarma byl odebrán z košíku – hodnota zboží klesla pod {threshold}.',
				'checkout_reminder'           => 'Máte nárok na dárek zdarma – vyberte si ho.',
			),
			'sk' => array(
				'chooser_title'               => 'Vyberte si darček zadarmo',
				'chooser_locked'              => 'Darčeky sa odomknú pri nákupe nad {threshold}. Chýba vám už len {remaining}.',
				'chooser_unlocked'            => 'Hurá! Váš nákup presiahol {threshold} – vyberte si jeden darček zadarmo.',
				'chooser_selected'            => 'Skvelá voľba! Darček máte v košíku zadarmo.',
				'none_label'                  => 'Nechcem darček',
				'choose_label'                => 'Vybrať',
				'selected_label'              => 'Vybrané',
				'locked_label'                => 'Od {threshold}',
				'out_of_stock'                => 'Vypredané',
				'price_label'                 => 'DARČEK',
				'gift_badge'                  => 'Darček zadarmo',
				'bar_gift_and_shipping'       => 'Do darčeka zadarmo zostáva {gift_remaining}, do dopravy zadarmo {shipping_remaining}.',
				'bar_gift_done_shipping_left' => 'Darček zadarmo odomknutý! Do dopravy zadarmo zostáva už len {shipping_remaining}.',
				'bar_shipping_done_gift_left' => 'Doprava zadarmo je vaša! Do darčeka zadarmo zostáva {gift_remaining}.',
				'bar_all_done'                => 'Máte darček aj dopravu zadarmo!',
				'bar_gift_left'               => 'Do darčeka zadarmo zostáva {gift_remaining}.',
				'bar_gift_done'               => 'Darček zadarmo odomknutý!',
				'bar_shipping_left'           => 'Do dopravy zadarmo zostáva {shipping_remaining}.',
				'bar_shipping_done'           => 'Doprava zadarmo je vaša!',
				'milestone_gift'              => 'Darček zadarmo',
				'milestone_shipping'          => 'Doprava zadarmo',
				'removed_notice'              => 'Darček zadarmo bol odobraný z košíka – hodnota tovaru klesla pod {threshold}.',
				'checkout_reminder'           => 'Máte nárok na darček zadarmo – vyberte si ho.',
			),
			'de' => array(
				'chooser_title'               => 'Wählen Sie Ihr Gratis-Geschenk',
				'chooser_locked'              => 'Die Geschenke werden ab {threshold} freigeschaltet. Es fehlen nur noch {remaining}.',
				'chooser_unlocked'            => 'Super! Ihr Einkauf liegt über {threshold} – wählen Sie ein Gratis-Geschenk.',
				'chooser_selected'            => 'Gute Wahl! Ihr Geschenk liegt gratis im Warenkorb.',
				'none_label'                  => 'Kein Geschenk',
				'choose_label'                => 'Auswählen',
				'selected_label'              => 'Ausgewählt',
				'locked_label'                => 'Ab {threshold}',
				'out_of_stock'                => 'Ausverkauft',
				'price_label'                 => 'GESCHENK',
				'gift_badge'                  => 'Gratis-Geschenk',
				'bar_gift_and_shipping'       => 'Noch {gift_remaining} bis zum Gratis-Geschenk und {shipping_remaining} bis zum kostenlosen Versand.',
				'bar_gift_done_shipping_left' => 'Gratis-Geschenk freigeschaltet! Nur noch {shipping_remaining} bis zum kostenlosen Versand.',
				'bar_shipping_done_gift_left' => 'Kostenloser Versand erreicht! Noch {gift_remaining} bis zum Gratis-Geschenk.',
				'bar_all_done'                => 'Gratis-Geschenk und kostenloser Versand – beides gehört Ihnen!',
				'bar_gift_left'               => 'Noch {gift_remaining} bis zum Gratis-Geschenk.',
				'bar_gift_done'               => 'Gratis-Geschenk freigeschaltet!',
				'bar_shipping_left'           => 'Noch {shipping_remaining} bis zum kostenlosen Versand.',
				'bar_shipping_done'           => 'Kostenloser Versand erreicht!',
				'milestone_gift'              => 'Gratis-Geschenk',
				'milestone_shipping'          => 'Gratis-Versand',
				'removed_notice'              => 'Das Gratis-Geschenk wurde entfernt – der Warenwert liegt unter {threshold}.',
				'checkout_reminder'           => 'Sie haben Anspruch auf ein Gratis-Geschenk – bitte wählen Sie es aus.',
			),
			'nl' => array(
				'chooser_title'               => 'Kies je gratis cadeau',
				'chooser_locked'              => 'De cadeaus worden ontgrendeld vanaf {threshold}. Je mist nog maar {remaining}.',
				'chooser_unlocked'            => 'Top! Je bestelling is meer dan {threshold} – kies een gratis cadeau.',
				'chooser_selected'            => 'Goede keuze! Je cadeau zit gratis in je winkelwagen.',
				'none_label'                  => 'Geen cadeau',
				'choose_label'                => 'Kiezen',
				'selected_label'              => 'Gekozen',
				'locked_label'                => 'Vanaf {threshold}',
				'out_of_stock'                => 'Uitverkocht',
				'price_label'                 => 'CADEAU',
				'gift_badge'                  => 'Gratis cadeau',
				'bar_gift_and_shipping'       => 'Nog {gift_remaining} tot je gratis cadeau en {shipping_remaining} tot gratis verzending.',
				'bar_gift_done_shipping_left' => 'Gratis cadeau ontgrendeld! Nog maar {shipping_remaining} tot gratis verzending.',
				'bar_shipping_done_gift_left' => 'Gratis verzending is binnen! Nog {gift_remaining} tot je gratis cadeau.',
				'bar_all_done'                => 'Je hebt een gratis cadeau én gratis verzending!',
				'bar_gift_left'               => 'Nog {gift_remaining} tot je gratis cadeau.',
				'bar_gift_done'               => 'Gratis cadeau ontgrendeld!',
				'bar_shipping_left'           => 'Nog {shipping_remaining} tot gratis verzending.',
				'bar_shipping_done'           => 'Gratis verzending is binnen!',
				'milestone_gift'              => 'Gratis cadeau',
				'milestone_shipping'          => 'Gratis verzending',
				'removed_notice'              => 'Het gratis cadeau is verwijderd – de waarde van je producten is lager dan {threshold}.',
				'checkout_reminder'           => 'Je hebt recht op een gratis cadeau – kies het hieronder.',
			),
			'fr' => array(
				'chooser_title'               => 'Choisissez votre cadeau offert',
				'chooser_locked'              => 'Les cadeaux se débloquent dès {threshold} d’achat. Il ne vous manque que {remaining}.',
				'chooser_unlocked'            => 'Bravo ! Votre commande dépasse {threshold} – choisissez un cadeau offert.',
				'chooser_selected'            => 'Excellent choix ! Votre cadeau est offert dans le panier.',
				'none_label'                  => 'Pas de cadeau',
				'choose_label'                => 'Choisir',
				'selected_label'              => 'Choisi',
				'locked_label'                => 'Dès {threshold}',
				'out_of_stock'                => 'Épuisé',
				'price_label'                 => 'CADEAU',
				'gift_badge'                  => 'Cadeau offert',
				'bar_gift_and_shipping'       => 'Plus que {gift_remaining} pour le cadeau offert et {shipping_remaining} pour la livraison gratuite.',
				'bar_gift_done_shipping_left' => 'Cadeau débloqué ! Plus que {shipping_remaining} pour la livraison gratuite.',
				'bar_shipping_done_gift_left' => 'Livraison gratuite obtenue ! Plus que {gift_remaining} pour le cadeau offert.',
				'bar_all_done'                => 'Cadeau offert et livraison gratuite !',
				'bar_gift_left'               => 'Plus que {gift_remaining} pour le cadeau offert.',
				'bar_gift_done'               => 'Cadeau offert débloqué !',
				'bar_shipping_left'           => 'Plus que {shipping_remaining} pour la livraison gratuite.',
				'bar_shipping_done'           => 'Livraison gratuite obtenue !',
				'milestone_gift'              => 'Cadeau offert',
				'milestone_shipping'          => 'Livraison gratuite',
				'removed_notice'              => 'Le cadeau offert a été retiré – le montant des articles est inférieur à {threshold}.',
				'checkout_reminder'           => 'Vous avez droit à un cadeau offert – choisissez-le ci-dessous.',
			),
			'ru' => array(
				'chooser_title'               => 'Выберите подарок бесплатно',
				'chooser_locked'              => 'Подарки откроются при заказе от {threshold}. Осталось всего {remaining}.',
				'chooser_unlocked'            => 'Ура! Сумма заказа превысила {threshold} – выберите один подарок бесплатно.',
				'chooser_selected'            => 'Отличный выбор! Подарок уже в корзине бесплатно.',
				'none_label'                  => 'Без подарка',
				'choose_label'                => 'Выбрать',
				'selected_label'              => 'Выбрано',
				'locked_label'                => 'От {threshold}',
				'out_of_stock'                => 'Нет в наличии',
				'price_label'                 => 'ПОДАРОК',
				'gift_badge'                  => 'Подарок',
				'bar_gift_and_shipping'       => 'До подарка осталось {gift_remaining}, до бесплатной доставки {shipping_remaining}.',
				'bar_gift_done_shipping_left' => 'Подарок открыт! До бесплатной доставки осталось всего {shipping_remaining}.',
				'bar_shipping_done_gift_left' => 'Доставка бесплатно! До подарка осталось {gift_remaining}.',
				'bar_all_done'                => 'У вас подарок и бесплатная доставка!',
				'bar_gift_left'               => 'До подарка осталось {gift_remaining}.',
				'bar_gift_done'               => 'Подарок открыт!',
				'bar_shipping_left'           => 'До бесплатной доставки осталось {shipping_remaining}.',
				'bar_shipping_done'           => 'Доставка бесплатно!',
				'milestone_gift'              => 'Подарок бесплатно',
				'milestone_shipping'          => 'Бесплатная доставка',
				'removed_notice'              => 'Подарок удалён из корзины – сумма товаров меньше {threshold}.',
				'checkout_reminder'           => 'Вам положен подарок – выберите его.',
			),
			'en' => array(
				'chooser_title'               => 'Choose your free gift',
				'chooser_locked'              => 'Gifts unlock at {threshold}. You are only {remaining} away.',
				'chooser_unlocked'            => 'Yay! Your order is over {threshold} – pick one free gift.',
				'chooser_selected'            => 'Great choice! Your gift is in the cart for free.',
				'none_label'                  => 'No gift, thanks',
				'choose_label'                => 'Choose',
				'selected_label'              => 'Chosen',
				'locked_label'                => 'From {threshold}',
				'out_of_stock'                => 'Sold out',
				'price_label'                 => 'GIFT',
				'gift_badge'                  => 'Free gift',
				'bar_gift_and_shipping'       => '{gift_remaining} to your free gift, {shipping_remaining} to free shipping.',
				'bar_gift_done_shipping_left' => 'Free gift unlocked! Only {shipping_remaining} to free shipping.',
				'bar_shipping_done_gift_left' => 'Free shipping unlocked! {gift_remaining} to your free gift.',
				'bar_all_done'                => 'You get a free gift and free shipping!',
				'bar_gift_left'               => '{gift_remaining} to your free gift.',
				'bar_gift_done'               => 'Free gift unlocked!',
				'bar_shipping_left'           => '{shipping_remaining} to free shipping.',
				'bar_shipping_done'           => 'Free shipping unlocked!',
				'milestone_gift'              => 'Free gift',
				'milestone_shipping'          => 'Free shipping',
				'removed_notice'              => 'The free gift was removed – your goods total dropped below {threshold}.',
				'checkout_reminder'           => 'You qualify for a free gift – choose it below.',
			),
		);
	}

	public static function default_for( $key, $lang = null ) {
		$lang = $lang ? $lang : CFG_Settings::current_language();
		$all  = self::builtin();
		$set  = isset( $all[ $lang ] ) ? $all[ $lang ] : $all['en'];
		return isset( $set[ $key ] ) ? $set[ $key ] : ( isset( $all['en'][ $key ] ) ? $all['en'][ $key ] : '' );
	}

	/**
	 * Get a text, with placeholders replaced (values are expected to be safe HTML, e.g. wc_price()).
	 */
	public static function get( $key, array $vars = array() ) {
		$text      = '';
		$overrides = (array) CFG_Settings::get( 'texts' );
		$override  = isset( $overrides[ $key ] ) ? trim( (string) $overrides[ $key ] ) : '';

		if ( '' !== $override ) {
			$text = $override;
			if ( CFG_Settings::wpml_active() ) {
				$translated = apply_filters( 'wpml_translate_single_string', $override, self::WPML_CONTEXT, $key );
				$is_default = CFG_Settings::current_language() === CFG_Settings::default_language();
				// Not translated in String Translation for a secondary language → use built-in translation.
				$text = ( $translated === $override && ! $is_default ) ? '' : $translated;
			}
		}

		if ( '' === $text ) {
			$text = self::default_for( $key );
		}

		$text = apply_filters( 'cfg_text', $text, $key, $vars );

		foreach ( $vars as $name => $value ) {
			$text = str_replace( '{' . $name . '}', (string) $value, $text );
		}
		return $text;
	}

	public static function register_wpml_strings( array $texts ) {
		foreach ( $texts as $key => $value ) {
			if ( '' !== trim( (string) $value ) ) {
				do_action( 'wpml_register_single_string', self::WPML_CONTEXT, $key, $value );
			}
		}
	}
}
