<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\Orders\OrderMapper;
use App\Model\Orders\OrderRepository;
use Nette\Http\IResponse;


final class NotesPresenter extends BasePresenter
{
	private const MaxLength = 2000;


	public function __construct(
		private readonly OrderRepository $orders,
	) {
		parent::__construct();
	}


	public function actionList(int $id): void
	{
		$this->checkOrderExists($id);

		$this->sendJson([
			'items' => array_map(OrderMapper::noteToApi(...), $this->orders->findNotes($id)),
		]);
	}


	public function actionCreate(int $id): void
	{
		$this->checkOrderExists($id);

		$text = $this->getJsonBody()['text'] ?? null;
		if (!is_string($text) || trim($text) === '') {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Poznámku nelze uložit.', ['text' => 'Text poznámky je povinný.']);
		} elseif (mb_strlen($text) > self::MaxLength) {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Poznámku nelze uložit.', ['text' => 'Poznámka může mít nejvýše ' . self::MaxLength . ' znaků.']);
		}

		$note = $this->orders->addNote($id, $this->getCurrentUserId(), trim($text));
		$this->sendCreated(OrderMapper::noteToApi($note));
	}


	private function checkOrderExists(int $id): void
	{
		if ($this->orders->get($id) === null) {
			$this->sendError(IResponse::S404_NotFound, 'Zakázka neexistuje.');
		}
	}
}
