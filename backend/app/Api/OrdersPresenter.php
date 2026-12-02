<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\NotFoundException;
use App\Model\Orders\OrderListQuery;
use App\Model\Orders\OrderMapper;
use App\Model\Orders\OrderRepository;
use App\Model\Orders\OrderService;
use App\Model\ValidationException;
use Nette\Http\IResponse;


final class OrdersPresenter extends BasePresenter
{
	public function __construct(
		private readonly OrderRepository $orders,
		private readonly OrderService $orderService,
	) {
		parent::__construct();
	}


	public function actionList(): void
	{
		try {
			$query = OrderListQuery::fromArray($this->getHttpRequest()->getQuery());
		} catch (ValidationException $e) {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Neplatné parametry filtru.', $e->errors);
		}

		$result = $this->orders->findPage($query);
		$paginator = $result['paginator'];

		$this->sendJson([
			'items' => array_map(OrderMapper::toApi(...), $result['items']),
			'total' => $paginator->getItemCount(),
			'page' => $paginator->getPage(),
			'perPage' => $paginator->getItemsPerPage(),
			'pages' => $paginator->getPageCount(),
		]);
	}


	public function actionDetail(int $id): void
	{
		$order = $this->orders->get($id);
		if ($order === null) {
			$this->sendError(IResponse::S404_NotFound, 'Zakázka neexistuje.');
		}

		$this->sendJson(OrderMapper::toApi($order));
	}


	public function actionCreate(): void
	{
		try {
			$order = $this->orderService->create($this->getJsonBody());
		} catch (ValidationException $e) {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Zakázku nelze uložit.', $e->errors);
		}

		$this->sendCreated(OrderMapper::toApi($order));
	}


	public function actionUpdate(int $id): void
	{
		try {
			$order = $this->orderService->update($id, $this->getJsonBody());
		} catch (NotFoundException) {
			$this->sendError(IResponse::S404_NotFound, 'Zakázka neexistuje.');
		} catch (ValidationException $e) {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Zakázku nelze uložit.', $e->errors);
		}

		$this->sendJson(OrderMapper::toApi($order));
	}


	public function actionBulkStatus(): void
	{
		try {
			$changed = $this->orderService->bulkChangeStatus($this->getJsonBody());
		} catch (ValidationException $e) {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Stav zakázek nelze změnit.', $e->errors);
		}

		$this->sendJson(['changed' => $changed]);
	}
}
