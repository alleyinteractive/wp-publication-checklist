<?php
/**
 * WP Publication Checklist Tests: Base Test Class
 *
 * @package wp-publication-checklist
 */

declare(strict_types=1);

namespace Alley\WP\PublicationChecklist\Tests;

use Mantle\Testing\Concerns\Prevent_Remote_Requests;
use Mantle\Testkit\Test_Case as TestkitTestCase;

/**
 * WP Publication Checklist Base Test Case
 */
abstract class TestCase extends TestkitTestCase {
	use Prevent_Remote_Requests;
}
