<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\Users\UserRepository;


final class UsersPresenter extends BasePresenter
{
	public function __construct(
		private readonly UserRepository $users,
	) {
		parent::__construct();
	}


	public function actionList(): void
	{
		$this->sendJson(['items' => $this->users->findAllForSelect()]);
	}
}
