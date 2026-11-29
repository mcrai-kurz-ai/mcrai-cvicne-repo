<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\Dashboard\DashboardStats;


final class DashboardPresenter extends BasePresenter
{
	public function __construct(
		private readonly DashboardStats $stats,
	) {
		parent::__construct();
	}


	public function actionDefault(): void
	{
		$this->sendJson($this->stats->forUser($this->getCurrentUserId()));
	}
}
