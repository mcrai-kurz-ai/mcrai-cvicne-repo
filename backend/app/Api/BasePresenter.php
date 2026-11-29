<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\Auth\TokenAuthenticator;
use Nette\Application\UI\Presenter;
use Nette\Database\Table\ActiveRow;
use Nette\Http\IResponse;
use Nette\Utils\Json;
use Nette\Utils\JsonException;


/**
 * Společný základ JSON API. Každý požadavek kromě přihlášení musí mít
 * hlavičku Authorization: Bearer <token>.
 */
abstract class BasePresenter extends Presenter
{
	public bool $autoCanonicalize = false;

	protected bool $requiresAuthentication = true;

	protected ?ActiveRow $currentUser = null;

	private TokenAuthenticator $tokenAuthenticator;


	public function injectTokenAuthenticator(TokenAuthenticator $tokenAuthenticator): void
	{
		$this->tokenAuthenticator = $tokenAuthenticator;
	}


	protected function startup(): void
	{
		parent::startup();

		if ($this->requiresAuthentication) {
			$this->currentUser = $this->tokenAuthenticator->authenticate($this->getBearerToken());
			if ($this->currentUser === null) {
				$this->sendError(IResponse::S401_Unauthorized, 'Nejste přihlášeni.');
			}
		}
	}


	protected function getBearerToken(): ?string
	{
		$header = $this->getHttpRequest()->getHeader('Authorization');
		if ($header === null || !str_starts_with($header, 'Bearer ')) {
			return null;
		}

		return substr($header, 7);
	}


	protected function getCurrentUserId(): int
	{
		assert($this->currentUser !== null);
		return (int) $this->currentUser->id;
	}


	/**
	 * @return array<string, mixed>
	 */
	protected function getJsonBody(): array
	{
		try {
			$data = Json::decode($this->getHttpRequest()->getRawBody() ?? '', forceArrays: true);
		} catch (JsonException) {
			$this->sendError(IResponse::S400_BadRequest, 'Tělo požadavku není platný JSON.');
		}

		if (!is_array($data)) {
			$this->sendError(IResponse::S400_BadRequest, 'Tělo požadavku musí být JSON objekt.');
		}

		return $data;
	}


	/**
	 * @param array<string, string> $errors
	 */
	protected function sendError(int $code, string $message, array $errors = []): never
	{
		$this->getHttpResponse()->setCode($code);
		$this->sendJson(['message' => $message, 'errors' => (object) $errors]);
	}


	/**
	 * @param array<mixed> $data
	 */
	protected function sendCreated(array $data): never
	{
		$this->getHttpResponse()->setCode(IResponse::S201_Created);
		$this->sendJson($data);
	}
}
