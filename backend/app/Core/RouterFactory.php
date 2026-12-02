<?php

declare(strict_types=1);

namespace App\Core;

use Nette\Application\Routers\RouteList;


final class RouterFactory
{
	public static function createRouter(): RouteList
	{
		$router = new RouteList;

		$router->add(new ApiRoute('api/auth/login', 'Auth', ['POST' => 'login']));
		$router->add(new ApiRoute('api/auth/logout', 'Auth', ['POST' => 'logout']));
		$router->add(new ApiRoute('api/me', 'Auth', ['GET' => 'me']));

		$router->add(new ApiRoute('api/users', 'Users', ['GET' => 'list']));
		$router->add(new ApiRoute('api/dashboard', 'Dashboard', ['GET' => 'default']));

		$router->add(new ApiRoute('api/orders', 'Orders', ['GET' => 'list', 'POST' => 'create']));
		$router->add(new ApiRoute('api/orders/bulk-status', 'Orders', ['POST' => 'bulkStatus']));
		$router->add(new ApiRoute('api/orders/<id \d+>','Orders', ['GET' => 'detail', 'PUT' => 'update']));
		$router->add(new ApiRoute('api/orders/<id \d+>/notes', 'Notes', ['GET' => 'list', 'POST' => 'create']));

		$router->add(new ApiRoute('api/clients', 'Clients', ['GET' => 'list', 'POST' => 'create']));
		$router->add(new ApiRoute('api/clients/<id \d+>', 'Clients', ['GET' => 'detail', 'PUT' => 'update']));

		return $router;
	}
}
