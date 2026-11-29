<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\OrderListQuery;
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
	}


	public function testParsesQueryString(): void
	{
		$query = OrderListQuery::fromArray([
			'page' => '3',
			'perPage' => '50',
			'q' => '  web ',
			'clientId' => '7',
			'assignedTo' => '2',
		]);

		Assert::same(3, $query->page);
		Assert::same(50, $query->perPage);
		Assert::same('web', $query->search);
		Assert::same(7, $query->clientId);
		Assert::same(2, $query->assignedUserId);
	}


	public function testEmptySearchIsIgnored(): void
	{
		Assert::null(OrderListQuery::fromArray(['q' => '   '])->search);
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
		];
	}
}


(new OrderListQueryTest)->run();
