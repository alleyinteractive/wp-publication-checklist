<?php
/**
 * WP Publication Checklist Tests: Checklist Item
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\WP_Publication_Checklist\Tests\Unit;

use Alley\WP\WP_Publication_Checklist\Checklist_Item;
use Alley\WP\WP_Publication_Checklist\Post_Snapshot;
use Alley\WP\WP_Publication_Checklist\Tests\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use WP_Error;
use WP_Post;

/**
 * Tests how callback results are read.
 */
class ChecklistItemTest extends TestCase {
	/**
	 * Callback results, whether they pass, and the message shown.
	 *
	 * @return array<string, array{mixed, bool, string}>
	 */
	public static function results(): array {
		return [
			'true'     => [ true, true, '' ],
			'false'    => [ false, false, '' ],
			'truthy'   => [ 1, false, '' ],
			'WP_Error' => [ new WP_Error( 'code', 'Fix this.' ), false, 'Fix this.' ],
		];
	}

	/**
	 * Only true passes.
	 *
	 * @param mixed  $value   Callback result.
	 * @param bool   $passed  Whether the item should pass.
	 * @param string $message Expected message.
	 */
	#[DataProvider( 'results' )]
	public function test_only_true_passes( mixed $value, bool $passed, string $message ): void {
		$snapshot = new Post_Snapshot( new WP_Post( (object) [ 'ID' => 0 ] ) );
		$required = new Checklist_Item( 'test/item', 'Item', fn (): mixed => $value );
		$optional = new Checklist_Item( 'test/item', 'Item', fn (): mixed => $value, required: false );

		$this->assertSame( $passed, $required->evaluate( $snapshot )->passed );
		$this->assertSame( $message, $required->evaluate( $snapshot )->message );
		$this->assertSame( ! $passed, $required->evaluate( $snapshot )->is_blocking() );
		$this->assertFalse( $optional->evaluate( $snapshot )->is_blocking() );
	}
}
