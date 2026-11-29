<?php

declare(strict_types=1);

namespace App\Core;

use Nette\Application\Routers\Route;
use Nette\Http\IRequest;


/**
 * Route, která podle HTTP metody vybere akci presenteru.
 */
final class ApiRoute extends Route
{
	/**
	 * @param array<string, string> $actions HTTP metoda => akce, např. ['GET' => 'list']
	 */
	public function __construct(
		string $mask,
		string $presenter,
		private readonly array $actions,
	) {
		parent::__construct($mask, ['presenter' => $presenter]);
	}


	public function match(IRequest $httpRequest): ?array
	{
		$params = parent::match($httpRequest);
		if ($params === null) {
			return null;
		}

		$action = $this->actions[$httpRequest->getMethod()] ?? null;
		if ($action === null) {
			return null;
		}

		$params['action'] = $action;
		return $params;
	}
}
