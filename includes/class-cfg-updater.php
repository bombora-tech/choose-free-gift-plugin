<?php
/**
 * Updates from GitHub Releases (bombora-tech/choose-free-gift-plugin) via Plugin Update Checker.
 *
 * Release flow: bump "Version" in choose-free-gift.php + CFG_VERSION, push, publish a GitHub Release
 * tagged vX.Y.Z. The GitHub Action attaches choose-free-gift.zip; WordPress then shows the update.
 *
 * Optional (private repo / API rate limit): define( 'CFG_GITHUB_TOKEN', 'github_pat_…' ); in wp-config.php.
 *
 * @package ChooseFreeGift
 */

defined( 'ABSPATH' ) || exit;

class CFG_Updater {

	const REPO = 'https://github.com/bombora-tech/choose-free-gift-plugin/';

	/** @var object|null Plugin Update Checker instance. */
	public static $checker = null;

	/**
	 * Force a check now; returns update object or null.
	 */
	public static function check_now() {
		if ( ! self::$checker ) {
			return null;
		}
		self::$checker->checkForUpdates();
		delete_site_transient( 'update_plugins' ); // WP rebuilds it, PUC injects the update again.
		return self::$checker->getUpdate();
	}

	/**
	 * @return array{installed:string,latest:?string,last_check:int,update:?object}
	 */
	public static function status() {
		$c      = self::$checker;
		$update = $c ? $c->getUpdate() : null;
		$state  = $c ? $c->getUpdateState() : null;
		return array(
			'installed'  => CFG_VERSION,
			'latest'     => $update ? $update->version : null,
			'last_check' => $state ? (int) $state->getLastCheck() : 0,
			'update'     => $update,
		);
	}

	public static function upgrade_url() {
		$file = plugin_basename( CFG_FILE );
		return wp_nonce_url( self_admin_url( 'update.php?action=upgrade-plugin&plugin=' . rawurlencode( $file ) ), 'upgrade-plugin_' . $file );
	}

	public static function init() {
		$loader = CFG_PATH . 'lib/plugin-update-checker/plugin-update-checker.php';
		if ( ! file_exists( $loader ) ) {
			return;
		}
		require_once $loader;

		if ( ! class_exists( '\YahnisElsts\PluginUpdateChecker\v5\PucFactory' ) ) {
			return;
		}

		$checker = \YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
			apply_filters( 'cfg_update_repository', self::REPO ),
			CFG_FILE,
			'choose-free-gift',
			(int) apply_filters( 'cfg_update_check_hours', 3 )
		);
		self::$checker = $checker;

		$api = $checker->getVcsApi();
		if ( $api && method_exists( $api, 'enableReleaseAssets' ) ) {
			// Prefer the built ZIP attached to the release; fall back to the source zipball.
			$api->enableReleaseAssets( '/choose-free-gift\.zip$/i' );
		}

		$token = defined( 'CFG_GITHUB_TOKEN' ) ? CFG_GITHUB_TOKEN : apply_filters( 'cfg_github_token', '' );
		if ( $token ) {
			$checker->setAuthentication( $token );
		}
	}
}
