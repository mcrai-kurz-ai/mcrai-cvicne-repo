<?php

declare(strict_types=1);

namespace App\Api;

use Nette\Application\BadRequestException;
use Nette\Application\IPresenter;
use Nette\Application\Request;
use Nette\Application\Response;
use Nette\Application\Responses\CallbackResponse;
use Nette\Http\IRequest;
use Nette\Http\IResponse;
use Nette\Utils\Json;
use Tracy\ILogger;


final class ErrorPresenter implements IPresenter
{
	public function __construct(
		private readonly ILogger $logger,
	) {
	}


	public function run(Request $request): Response
	{
		$exception = $request->getParameter('exception');

		if ($exception instanceof BadRequestException) {
			$code = $exception->getHttpCode();
			$message = $code === IResponse::S404_NotFound ? 'Nenalezeno.' : $exception->getMessage();
		} else {
			$code = IResponse::S500_InternalServerError;
			$message = 'Na serveru nastala chyba.';
			$this->logger->log($exception, ILogger::EXCEPTION);
		}

		return new CallbackResponse(function (IRequest $httpRequest, IResponse $httpResponse) use ($code, $message): void {
			$httpResponse->setCode($code);
			$httpResponse->setContentType('application/json', 'utf-8');
			echo Json::encode(['message' => $message, 'errors' => new \stdClass]);
		});
	}
}
