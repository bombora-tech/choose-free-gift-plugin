/* Choose Free Gift – frontend */
(function ($) {
	'use strict';

	var cfg = window.cfgData;
	if (!cfg) {
		return;
	}

	var nonce = cfg.nonce;
	var refreshXhr = null;
	var refreshTimer = null;

	function endpoint(action) {
		return cfg.ajaxUrl.toString().replace('%%endpoint%%', action);
	}

	function widgetKeys() {
		var keys = [];
		$('[data-cfg-widget]').each(function () {
			var key = $(this).attr('data-cfg-widget') + '|' + $(this).attr('data-cfg-context');
			if (keys.indexOf(key) === -1) {
				keys.push(key);
			}
		});
		return keys;
	}

	/**
	 * Bricks element / shortcode wins over automatic placement → drop auto copies.
	 */
	function dedupe() {
		$('[data-cfg-auto]').each(function () {
			var $a = $(this);
			var type = $a.attr('data-cfg-widget');
			var isMini = function (ctx) {
				return ctx === 'minicart' || ctx === 'compact';
			};
			var mini = isMini($a.attr('data-cfg-context'));
			if (mini) {
				return; // mini cart, popups, off-canvas can legitimately show their own bar.
			}
			var explicit = $('[data-cfg-widget="' + type + '"]:not([data-cfg-auto])').filter(function () {
				return isMini($(this).attr('data-cfg-context')) === mini;
			});
			if (explicit.length) {
				$a.remove();
			}
		});
	}

	function apply(data) {
		if (!data) {
			return;
		}
		if (data.nonce) {
			nonce = data.nonce;
		}
		if (!data.html) {
			return;
		}
		$('[data-cfg-widget]').each(function () {
			var $w = $(this);
			var key = $w.attr('data-cfg-widget') + '|' + $w.attr('data-cfg-context');
			if (Object.prototype.hasOwnProperty.call(data.html, key)) {
				$w.html(data.html[key]).toggleClass('cfg-empty', !data.html[key]);
			}
		});
	}

	function refresh() {
		var keys = widgetKeys();
		if (!keys.length) {
			return;
		}
		if (refreshXhr) {
			refreshXhr.abort();
		}
		refreshXhr = $.post(endpoint('cfg_refresh'), { widgets: keys })
			.done(function (r) {
				if (r && r.success) {
					apply(r.data);
				}
			})
			.always(function () {
				refreshXhr = null;
			});
	}

	function scheduleRefresh() {
		clearTimeout(refreshTimer);
		refreshTimer = setTimeout(refresh, 150);
	}

	function hasBlocks() {
		return $('.wp-block-woocommerce-cart, .wp-block-woocommerce-checkout').length > 0;
	}

	function setLoading(on) {
		$('[data-cfg-widget="chooser"]').toggleClass('is-loading', !!on);
	}

	/** Let WooCommerce re-render cart/checkout totals after the gift line changed. */
	function afterChange() {
		var $body = $(document.body);
		$body.trigger('wc_fragment_refresh');

		if ($('form.woocommerce-cart-form').length) {
			$body.trigger('wc_update_cart');
		} else if ($('form.checkout').length) {
			$body.trigger('update_checkout');
		} else if (cfg.isCart || cfg.isCheckout) {
			// Page-builder cart without WooCommerce cart scripts.
			window.location.reload();
		}
	}

	function choose(value, retried) {
		setLoading(true);

		var blocks = window.wc && window.wc.blocksCheckout && window.wc.blocksCheckout.extensionCartUpdate;
		if (hasBlocks() && blocks) {
			window.wc.blocksCheckout
				.extensionCartUpdate({ namespace: 'choose-free-gift', data: { gift: value } })
				.then(refresh)
				.finally(function () {
					setLoading(false);
				});
			return;
		}

		$.post(endpoint('cfg_choose_gift'), { gift: value, nonce: nonce, widgets: widgetKeys() })
			.done(function (r) {
				if (r && r.success) {
					apply(r.data);
					afterChange();
				} else if (r && r.data && r.data.code === 'nonce' && !retried) {
					// Stale nonce from a cached page → retry once with a fresh one.
					nonce = r.data.nonce;
					choose(value, true);
				}
			})
			.always(function () {
				setLoading(false);
			});
	}

	$(document).on('change', '[data-cfg-widget="chooser"] .cfg-gift__input', function () {
		if (this.checked) {
			choose(this.value, false);
		}
	});

	// Classic cart / checkout / mini cart events.
	$(document.body).on(
		'updated_cart_totals updated_wc_div removed_from_cart added_to_cart updated_checkout wc_cart_emptied',
		scheduleRefresh
	);

	// Cart & Checkout blocks: CSS class on gift lines (price replaced by the GIFT label via CSS).
	if (window.wc && window.wc.blocksCheckout && window.wc.blocksCheckout.registerCheckoutFilters) {
		var isGift = function (extensions) {
			return !!(extensions && extensions['choose-free-gift'] && extensions['choose-free-gift'].is_gift);
		};
		window.wc.blocksCheckout.registerCheckoutFilters('choose-free-gift', {
			cartItemClass: function (value, extensions) {
				return isGift(extensions) ? (value ? value + ' ' : '') + 'cfg-gift-item' : value;
			}
		});
	}

	$(dedupe);
	$(document.body).on('wc_fragments_refreshed wc_fragments_loaded', dedupe);

	// Cart & Checkout blocks: refresh when the store cart totals change.
	$(function () {
		if (!hasBlocks() || !window.wp || !window.wp.data || !window.wp.data.subscribe) {
			return;
		}
		var last = null;
		window.wp.data.subscribe(function () {
			var store = window.wp.data.select('wc/store/cart');
			if (!store || !store.getCartTotals) {
				return;
			}
			var t = store.getCartTotals();
			var sig = t ? [t.total_items, t.total_discount, t.total_price, t.currency_code].join('|') : '';
			if (last !== null && sig !== last) {
				scheduleRefresh();
			}
			last = sig;
		});
	});
})(jQuery);
