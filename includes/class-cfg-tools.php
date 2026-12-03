<?php
/**
 * Tool: replace a third-party free-shipping shortcode (WPify) in Bricks templates/pages
 * with [cfg_progress_bar context="compact"] – all WPML language versions, with backup + restore.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Tools {

	const REPLACEMENT = '[cfg_progress_bar context="compact"]';
	const BACKUP_KEY  = '_cfg_backup_';
	const META_KEYS   = array( '_bricks_page_content_2', '_bricks_page_header_2', '_bricks_page_footer_2' );

	/** WPify shortcodes about shipping: [wpify_woo_free_shipping…], [wpify-…-shipping…] etc. */
	const PATTERN = '/\[wpify[\w-]*(?:ship|doprav|free)[\w-]*(?:\s[^\]]*)?\](?:[^\[]*\[\/wpify[\w-]*\])?/i';

	public static function init() {
		add_action( 'admin_post_cfg_tool_replace', array( __CLASS__, 'handle_replace' ) );
		add_action( 'admin_post_cfg_tool_restore', array( __CLASS__, 'handle_restore' ) );
	}

	/**
	 * Find all Bricks data containing a matching shortcode (any language, any status except trash).
	 *
	 * @return array<int,array>
	 */
	public static function scan() {
		global $wpdb;
		$keys = "'" . implode( "','", array_map( 'esc_sql', self::META_KEYS ) ) . "'";
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows = $wpdb->get_results(
			"SELECT pm.post_id, pm.meta_key, p.post_title, p.post_type, p.post_status
			 FROM {$wpdb->postmeta} pm JOIN {$wpdb->posts} p ON p.ID = pm.post_id
			 WHERE pm.meta_key IN ({$keys}) AND pm.meta_value LIKE '%[wpify%' AND p.post_status <> 'trash'
			 ORDER BY p.post_type, p.post_title"
		);

		$checkout_ids = self::checkout_page_ids();
		$out          = array();
		foreach ( $rows as $r ) {
			$data  = get_post_meta( $r->post_id, $r->meta_key, true );
			$found = array_values( array_unique( self::collect( $data ) ) );
			if ( ! $found ) {
				continue;
			}
			$tpl_type = (string) get_post_meta( $r->post_id, '_bricks_template_type', true );
			$lang     = '';
			if ( CFG_Settings::wpml_active() ) {
				$details = apply_filters( 'wpml_post_language_details', null, (int) $r->post_id );
				$lang    = is_array( $details ) && ! empty( $details['language_code'] ) ? $details['language_code'] : '';
			}
			$out[] = array(
				'id'          => (int) $r->post_id,
				'key'         => $r->meta_key,
				'title'       => $r->post_title,
				'post_type'   => $r->post_type,
				'status'      => $r->post_status,
				'tpl_type'    => $tpl_type,
				'lang'        => $lang,
				'found'       => $found,
				'is_checkout' => false !== stripos( $tpl_type, 'checkout' ) || in_array( (int) $r->post_id, $checkout_ids, true ),
			);
		}
		return $out;
	}

	private static function checkout_page_ids() {
		$id = (int) wc_get_page_id( 'checkout' );
		if ( $id <= 0 ) {
			return array();
		}
		$ids = array( $id );
		if ( CFG_Settings::wpml_active() ) {
			$trid  = apply_filters( 'wpml_element_trid', null, $id, 'post_page' );
			$trans = $trid ? apply_filters( 'wpml_get_element_translations', null, $trid, 'post_page' ) : array();
			foreach ( (array) $trans as $t ) {
				if ( ! empty( $t->element_id ) ) {
					$ids[] = (int) $t->element_id;
				}
			}
		}
		return array_unique( $ids );
	}

	private static function collect( $data ) {
		$found = array();
		if ( is_string( $data ) ) {
			if ( preg_match_all( self::PATTERN, $data, $m ) ) {
				$found = $m[0];
			}
		} elseif ( is_array( $data ) ) {
			foreach ( $data as $v ) {
				$found = array_merge( $found, self::collect( $v ) );
			}
		}
		return $found;
	}

	private static function replace_in( $data, &$count ) {
		if ( is_string( $data ) ) {
			$new    = preg_replace( self::PATTERN, self::REPLACEMENT, $data, -1, $n );
			$count += $n;
			return $new;
		}
		if ( is_array( $data ) ) {
			foreach ( $data as $k => $v ) {
				$data[ $k ] = self::replace_in( $v, $count );
			}
		}
		return $data;
	}

	public static function handle_replace() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'choose-free-gift' ) );
		}
		check_admin_referer( 'cfg_tool_replace' );

		$targets = isset( $_POST['targets'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_POST['targets'] ) ) : array();
		$done    = 0;
		foreach ( $targets as $t ) {
			list( $post_id, $key ) = array_pad( explode( '|', $t, 2 ), 2, '' );
			$post_id               = absint( $post_id );
			if ( ! $post_id || ! in_array( $key, self::META_KEYS, true ) ) {
				continue;
			}
			$data = get_post_meta( $post_id, $key, true );
			if ( ! $data ) {
				continue;
			}
			$count = 0;
			$new   = self::replace_in( $data, $count );
			if ( $count ) {
				if ( '' === get_post_meta( $post_id, self::BACKUP_KEY . $key, true ) ) {
					update_post_meta( $post_id, self::BACKUP_KEY . $key, wp_slash( $data ) );
				}
				update_post_meta( $post_id, $key, wp_slash( $new ) );
				$done += $count;
				clean_post_cache( $post_id );
			}
		}

		if ( ! empty( $_POST['disable_auto_checkout_bar'] ) ) {
			$s                       = get_option( CFG_Settings::OPTION, array() );
			$s                       = is_array( $s ) ? $s : array();
			$s['place_checkout_bar'] = 'no';
			update_option( CFG_Settings::OPTION, $s );
		}

		self::flush_caches();
		wp_safe_redirect( admin_url( 'admin.php?page=' . CFG_Admin::PAGE . '&cfg_replaced=' . $done . '#cfg-tools' ) );
		exit;
	}

	public static function handle_restore() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Not allowed.', 'choose-free-gift' ) );
		}
		check_admin_referer( 'cfg_tool_restore' );
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$rows     = $wpdb->get_results( $wpdb->prepare( "SELECT post_id, meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( self::BACKUP_KEY ) . '%' ) );
		$restored = 0;
		foreach ( $rows as $r ) {
			$key = substr( $r->meta_key, strlen( self::BACKUP_KEY ) );
			if ( ! in_array( $key, self::META_KEYS, true ) ) {
				continue;
			}
			$backup = get_post_meta( $r->post_id, $r->meta_key, true );
			update_post_meta( $r->post_id, $key, wp_slash( $backup ) );
			delete_post_meta( $r->post_id, $r->meta_key );
			clean_post_cache( $r->post_id );
			++$restored;
		}
		self::flush_caches();
		wp_safe_redirect( admin_url( 'admin.php?page=' . CFG_Admin::PAGE . '&cfg_restored=' . $restored . '#cfg-tools' ) );
		exit;
	}

	public static function backup_count() {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $wpdb->esc_like( self::BACKUP_KEY ) . '%' ) );
	}

	private static function flush_caches() {
		wp_cache_flush();
		do_action( 'cfg_tools_flush_caches' );
		// Perfmatters / common page caches.
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		do_action( 'litespeed_purge_all' );
	}

	/**
	 * Admin UI block (inside settings page, outside the settings form).
	 */
	public static function render() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}
		$items   = self::scan();
		$backups = self::backup_count();
		?>
		<hr>
		<h2 id="cfg-tools"><?php esc_html_e( 'Tool: replace WPify free-shipping shortcode', 'choose-free-gift' ); ?></h2>
		<?php if ( isset( $_GET['cfg_replaced'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline"><p>
				<?php
				/* translators: %d count */
				printf( esc_html__( 'Replaced %d shortcode(s). Backup saved – you can restore it below.', 'choose-free-gift' ), absint( $_GET['cfg_replaced'] ) ); // phpcs:ignore
				?>
			</p></div>
		<?php endif; ?>
		<?php if ( isset( $_GET['cfg_restored'] ) ) : // phpcs:ignore ?>
			<div class="notice notice-success inline"><p>
				<?php
				/* translators: %d count */
				printf( esc_html__( 'Restored %d template part(s) from backup.', 'choose-free-gift' ), absint( $_GET['cfg_restored'] ) ); // phpcs:ignore
				?>
			</p></div>
		<?php endif; ?>
		<p class="description">
			<?php
			/* translators: %s shortcode */
			printf( esc_html__( 'Finds WPify shipping shortcodes in Bricks templates and pages (all WPML languages) and replaces them with %s. Checkout templates are pre-selected.', 'choose-free-gift' ), '<code>' . esc_html( self::REPLACEMENT ) . '</code>' );
			?>
		</p>

		<?php if ( ! $items ) : ?>
			<p><strong><?php esc_html_e( 'No WPify shipping shortcode found in Bricks data.', 'choose-free-gift' ); ?></strong></p>
		<?php else : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="cfg_tool_replace">
				<?php wp_nonce_field( 'cfg_tool_replace' ); ?>
				<table class="widefat striped" style="max-width:1000px">
					<thead><tr>
						<th style="width:30px"></th>
						<th><?php esc_html_e( 'Template / page', 'choose-free-gift' ); ?></th>
						<th><?php esc_html_e( 'Type', 'choose-free-gift' ); ?></th>
						<th><?php esc_html_e( 'Language', 'choose-free-gift' ); ?></th>
						<th><?php esc_html_e( 'Found', 'choose-free-gift' ); ?></th>
					</tr></thead>
					<tbody>
					<?php foreach ( $items as $it ) : ?>
						<tr>
							<td><input type="checkbox" name="targets[]" value="<?php echo esc_attr( $it['id'] . '|' . $it['key'] ); ?>" <?php checked( $it['is_checkout'] ); ?>></td>
							<td>
								<a href="<?php echo esc_url( get_edit_post_link( $it['id'] ) ); ?>"><?php echo esc_html( $it['title'] ? $it['title'] : '#' . $it['id'] ); ?></a>
								<br><small>#<?php echo (int) $it['id']; ?> · <?php echo esc_html( $it['key'] ); ?> · <?php echo esc_html( $it['status'] ); ?></small>
							</td>
							<td><?php echo esc_html( $it['post_type'] . ( $it['tpl_type'] ? ' / ' . $it['tpl_type'] : '' ) ); ?><?php echo $it['is_checkout'] ? ' <strong>✓ checkout</strong>' : ''; ?></td>
							<td><?php echo esc_html( $it['lang'] ? strtoupper( $it['lang'] ) : '–' ); ?></td>
							<td><code><?php echo esc_html( implode( ' ', $it['found'] ) ); ?></code></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
				<p>
					<label><input type="checkbox" name="disable_auto_checkout_bar" value="1" <?php checked( CFG_Settings::is( 'place_checkout_bar' ) ); ?>>
						<?php esc_html_e( 'Also turn off the automatic progress bar at the top of the checkout', 'choose-free-gift' ); ?></label>
				</p>
				<?php submit_button( __( 'Replace in selected', 'choose-free-gift' ), 'primary', 'submit', false ); ?>
			</form>
		<?php endif; ?>

		<?php if ( $backups ) : ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin-top:12px">
				<input type="hidden" name="action" value="cfg_tool_restore">
				<?php wp_nonce_field( 'cfg_tool_restore' ); ?>
				<?php
				/* translators: %d count */
				submit_button( sprintf( __( 'Restore original WPify shortcodes (%d backups)', 'choose-free-gift' ), $backups ), 'secondary', 'submit', false );
				?>
			</form>
		<?php endif; ?>
		<?php
	}
}
