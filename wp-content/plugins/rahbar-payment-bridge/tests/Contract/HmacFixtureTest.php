<?php
/**
 * Contract fixture integrity tests.
 *
 * @package RahbarPaymentBridgeTests
 */

declare(strict_types=1);

namespace Rahbar\PaymentBridge\Tests\Contract;

use JsonException;
use PHPUnit\Framework\TestCase;

final class HmacFixtureTest extends TestCase {

	/**
	 * @var array<string, mixed>
	 */
	private array $fixture;

	protected function setUp(): void {
		$this->fixture = $this->read_json( dirname( __DIR__, 2 ) . '/docs/contracts/v1/test-vectors.json' );
	}

	public function test_all_body_hashes_and_hmac_signatures_are_stable(): void {
		foreach ( $this->fixture['vectors'] as $vector ) {
			self::assertIsArray( $vector );
			self::assertSame( $vector['body_sha256'], hash( 'sha256', $vector['raw_body'] ), $vector['name'] );

			$key_name = 'create-payment-request' === $vector['name'] ? 'store_to_partner' : 'partner_to_store';
			$key      = base64_decode( $this->fixture['keys'][ $key_name ]['secret_base64'], true );

			self::assertIsString( $key );
			self::assertSame(
				$vector['signature'],
				hash_hmac( 'sha256', $vector['canonical'], $key ),
				$vector['name']
			);
		}
	}

	public function test_raw_fixture_bodies_match_the_human_readable_examples(): void {
		$pairs = array(
			'create-payment-request'  => 'create-request.json',
			'create-payment-response' => 'create-response.json',
			'paid-notification'       => 'notification-paid.json',
		);

		foreach ( $pairs as $vector_name => $example_file ) {
			$vector = $this->vector_named( $vector_name );
			self::assertSame(
				$this->read_json_string( $vector['raw_body'] ),
				$this->read_json( dirname( __DIR__, 2 ) . '/docs/contracts/v1/examples/' . $example_file )
			);
		}
	}

	/**
	 * @return array<string, mixed>
	 */
	private function vector_named(string $name): array {
		foreach ( $this->fixture['vectors'] as $vector ) {
			if ( is_array( $vector ) && $name === $vector['name'] ) {
				return $vector;
			}
		}

		self::fail( 'Missing fixture vector: ' . $name );
	}

	/**
	 * @return array<string, mixed>
	 */
	private function read_json(string $file): array {
		$contents = file_get_contents( $file );
		self::assertIsString( $contents );

		return $this->read_json_string( $contents );
	}

	/**
	 * @return array<string, mixed>
	 * @throws JsonException When JSON is invalid.
	 */
	private function read_json_string(string $json): array {
		$data = json_decode( $json, true, 512, JSON_THROW_ON_ERROR );
		self::assertIsArray( $data );
		return $data;
	}
}

