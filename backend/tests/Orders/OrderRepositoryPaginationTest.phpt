<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Bootstrap;
use App\Model\Orders\OrderListQuery;
use App\Model\Orders\OrderRepository;
use Tester\Assert;
use Tester\Environment;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';

if (getenv('DB_HOST') === false) {
	Environment::skip('Test vyžaduje databázi (DB_HOST).');
}


final class OrderRepositoryPaginationTest extends TestCase
{
	private OrderRepository $repository;


	protected function setUp(): void
	{
		$container = Bootstrap::boot()->createContainer();
		$this->repository = $container->getByType(OrderRepository::class);
	}


	/**
	 * @return list<array{int}>
	 */
	public function providePerPage(): array
	{
		return array_map(fn(int $perPage) => [$perPage], OrderListQuery::AllowedPerPage);
	}


	/**
	 * @dataProvider providePerPage
	 */
	public function testEveryOrderAppearsExactlyOnceAcrossPages(int $perPage): void
	{
		$ids = [];
		$page = 1;
		do {
			$result = $this->repository->findPage(new OrderListQuery(page: $page, perPage: $perPage));
			foreach ($result['items'] as $row) {
				$ids[] = $row->id;
			}
			$page++;
		} while (!$result['paginator']->isLast());

		Assert::same($result['paginator']->getItemCount(), count($ids));
		Assert::same(count($ids), count(array_unique($ids)));
	}


	public function testOrdersWithSameDueDateAreSortedById(): void
	{
		$result = $this->repository->findPage(new OrderListQuery(page: 1, perPage: 50));

		$keys = array_map(fn($row) => [$row->due_date?->format('Y-m-d'), $row->id], $result['items']);
		$sorted = $keys;
		usort($sorted, fn(array $a, array $b) => $a <=> $b);

		Assert::same($sorted, $keys);
	}
}


(new OrderRepositoryPaginationTest)->run();
