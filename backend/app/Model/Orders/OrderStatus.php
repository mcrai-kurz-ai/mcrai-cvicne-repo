<?php

declare(strict_types=1);

namespace App\Model\Orders;


enum OrderStatus: string
{
	case New = 'new';
	case InProgress = 'in_progress';
	case Done = 'done';
	case Cancelled = 'cancelled';


	/**
	 * @return list<string>
	 */
	public static function values(): array
	{
		return array_map(fn(self $status) => $status->value, self::cases());
	}


	/**
	 * @return list<string>
	 */
	public static function openValues(): array
	{
		return [self::New->value, self::InProgress->value];
	}
}
