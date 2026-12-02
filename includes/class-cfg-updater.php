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
			'choose-free-gift'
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
