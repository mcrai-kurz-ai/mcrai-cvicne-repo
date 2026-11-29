<?php

declare(strict_types=1);

namespace App\Model;


final class ValidationException extends \RuntimeException
{
	/**
	 * @param array<string, string> $errors název pole => chybová hláška
	 */
	public function __construct(
		public readonly array $errors,
	) {
		parent::__construct('Neplatná data.');
	}
}
