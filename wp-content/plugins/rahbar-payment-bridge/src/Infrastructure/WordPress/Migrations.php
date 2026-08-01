<?php
/**
 * Versioned migration entry point.
 *
 * @package RahbarPaymentBridge
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Infrastructure\WordPress;

/**
 * Phase 1 migration shell. No payment table is created in this phase.
 */
final class Migrations {

	public const SCHEMA_VERSION = '0.0.0';

	public function run(): void {
		$installed_version = get_option( RPB_DB_VERSION_OPTION, null );

		if ( null === $installed_version ) {
			add_option( RPB_DB_VERSION_OPTION, self::SCHEMA_VERSION, '', false );
			return;
		}

		if ( version_compare( (string) $installed_version, self::SCHEMA_VERSION, '<' ) ) {
			update_option( RPB_DB_VERSION_OPTION, self::SCHEMA_VERSION, false );
		}
	}
}

