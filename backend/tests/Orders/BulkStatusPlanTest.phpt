<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\BulkStatusPlan;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


final class BulkStatusPlanTest extends TestCase
{
	public function testSkipsOrdersAlreadyInTargetStatus(): void
	{
		$plan = BulkStatusPlan::create([1, 2, 3], [1 => 'new', 2 => 'done', 3 => 'in_progress'], 'done');

		Assert::same([], $plan->missingIds);
		Assert::same([1, 3], $plan->changeIds);
	}


	public function testOneIdMissing(): void
	{
		$plan = BulkStatusPlan::create([1, 99, 2], [1 => 'new', 2 => 'new'], 'done');

		Assert::same([99], $plan->missingIds);
		Assert::same([1, 2], $plan->changeIds);
	}


	public function testAllIdsMissing(): void
	{
		$plan = BulkStatusPlan::create([13, 99], [], 'cancelled');

		Assert::same([13, 99], $plan->missingIds);
		Assert::same([], $plan->changeIds);
	}


	public function testNothingToChange(): void
	{
		$plan = BulkStatusPlan::create([1, 2], [1 => 'done', 2 => 'done'], 'done');

		Assert::same([], $plan->missingIds);
		Assert::same([], $plan->changeIds);
	}


	public function testMixedMissingAndAlreadyInTarget(): void
	{
		$plan = BulkStatusPlan::create([5, 13, 6, 7, 99], [5 => 'cancelled', 6 => 'new', 7 => 'done'], 'cancelled');

		Assert::same([13, 99], $plan->missingIds);
		Assert::same([6, 7], $plan->changeIds);
	}


	public function testKeepsRequestOrderNotStatusesOrder(): void
	{
		$plan = BulkStatusPlan::create([30, 99, 10, 13, 20], [10 => 'new', 20 => 'new', 30 => 'new'], 'done');

		Assert::same([99, 13], $plan->missingIds);
		Assert::same([30, 10, 20], $plan->changeIds);
	}
}


(new BulkStatusPlanTest)->run();
