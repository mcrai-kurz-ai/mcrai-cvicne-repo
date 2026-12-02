<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\OrderListQuery;
use App\Model\Orders\OrderStatus;
use App\Model\ValidationException;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


final class OrderListQueryTest extends TestCase
{
	public function testDefaults(): void
	{
		$query = OrderListQuery::fromArray([]);

		Assert::same(1, $query->page);
		Assert::same(20, $query->perPage);
		Assert::null($query->search);
		Assert::null($query->clientId);
		Assert::null($query->assignedUserId);
		Assert::null($query->status);
		Assert::null($query->createdFrom);
		Assert::null($query->createdTo);
	}


	public function testParsesQueryString(): void
	{
		$query = OrderListQuery::fromArray([
			'page' => '3',
			'perPage' => '50',
			'q' => '  web ',
			'clientId' => '7',
			'assignedTo' => '2',
			'status' => 'in_progress',
			'createdFrom' => '2026-11-01',
			'createdTo' => '2026-11-30',
		]);

		Assert::same(3, $query->page);
		Assert::same(50, $query->perPage);
		Assert::same('web', $query->search);
		Assert::same(7, $query->clientId);
		Assert::same(2, $query->assignedUserId);
		Assert::same(OrderStatus::InProgress, $query->status);
		Assert::same('2026-11-01 00:00:00', $query->createdFrom?->format('Y-m-d H:i:s'));
		Assert::same('2026-11-30 00:00:00', $query->createdTo?->format('Y-m-d H:i:s'));
	}


	public function testEmptySearchIsIgnored(): void
	{
		Assert::null(OrderListQuery::fromArray(['q' => '   '])->search);
	}


	public function testEmptyStatusAndDatesAreIgnored(): void
	{
		$query = OrderListQuery::fromArray(['status' => '', 'createdFrom' => '', 'createdTo' => '']);

		Assert::null($query->status);
		Assert::null($query->createdFrom);
		Assert::null($query->createdTo);
	}


	public function testCreatedRangeCanBeSingleDay(): void
	{
		$query = OrderListQuery::fromArray(['createdFrom' => '2026-11-15', 'createdTo' => '2026-11-15']);

		Assert::same('2026-11-15', $query->createdFrom?->format('Y-m-d'));
		Assert::same('2026-11-15', $query->createdTo?->format('Y-m-d'));
	}


	/**
	 * @dataProvider getInvalidParams
	 * @param array<string, mixed> $params
	 */
	public function testRejectsInvalidParams(array $params, string $field): void
	{
		$e = Assert::exception(
			fn() => OrderListQuery::fromArray($params),
			ValidationException::class,
		);
		Assert::true(isset($e->errors[$field]));
	}


	/**
	 * @return list<array{array<string, mixed>, string}>
	 */
	public function getInvalidParams(): array
	{
		return [
			[['page' => '0'], 'page'],
			[['page' => '-1'], 'page'],
			[['page' => 'abc'], 'page'],
			[['perPage' => '15'], 'perPage'],
			[['perPage' => '1000'], 'perPage'],
			[['clientId' => 'x'], 'clientId'],
			[['assignedTo' => '1.5'], 'assignedTo'],
			[['q' => ['a', 'b']], 'q'],
			[['status' => 'open'], 'status'],
			[['status' => 'IN_PROGRESS'], 'status'],
			[['status' => ['new']], 'status'],
			[['createdFrom' => '2026-13-01'], 'createdFrom'],
			[['createdFrom' => '2026-02-30'], 'createdFrom'],
			[['createdFrom' => '1.11.2026'], 'createdFrom'],
			[['createdTo' => '2026-11-1'], 'createdTo'],
			[['createdTo' => '2026-11-30T10:00'], 'createdTo'],
			[['createdTo' => ['2026-11-30']], 'createdTo'],
			[['createdFrom' => '2026-11-30', 'createdTo' => '2026-11-01'], 'createdTo'],
		];
	}
}


(new OrderListQueryTest)->run();
