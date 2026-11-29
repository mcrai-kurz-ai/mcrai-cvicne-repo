<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\OrderNumberGenerator;
use Tester\Assert;

require __DIR__ . '/../bootstrap.php';


test('formats order number', function () {
	Assert::same('Z-2026-0001', OrderNumberGenerator::format(2026, 1));
	Assert::same('Z-2026-0137', OrderNumberGenerator::format(2026, 137));
	Assert::same('Z-2027-12345', OrderNumberGenerator::format(2027, 12345));
});


test('parses sequence number', function () {
	Assert::same(1, OrderNumberGenerator::parseSequence('Z-2026-0001'));
	Assert::same(137, OrderNumberGenerator::parseSequence('Z-2026-0137'));
});


test('rejects invalid number', function () {
	Assert::exception(
		fn() => OrderNumberGenerator::parseSequence('2026-0001'),
		\InvalidArgumentException::class,
	);
});
