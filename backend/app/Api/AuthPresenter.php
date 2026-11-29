<?php

declare(strict_types=1);

namespace App\Api;

use App\Model\Auth\TokenAuthenticator;
use Nette\Http\IResponse;


final class AuthPresenter extends BasePresenter
{
	public function __construct(
		private readonly TokenAuthenticator $authenticator,
	) {
		parent::__construct();
	}


	protected function startup(): void
	{
		$this->requiresAuthentication = $this->getAction() !== 'login';
		parent::startup();
	}


	public function actionLogin(): void
	{
		$data = $this->getJsonBody();
		$email = $data['email'] ?? null;
		$password = $data['password'] ?? null;

		if (!is_string($email) || !is_string($password) || $email === '' || $password === '') {
			$this->sendError(IResponse::S422_UnprocessableEntity, 'Zadejte e-mail a heslo.');
		}

		$result = $this->authenticator->login($email, $password);
		if ($result === null) {
			$this->sendError(IResponse::S401_Unauthorized, 'Nesprávný e-mail nebo heslo.');
		}

		$user = $result['user'];
		$this->sendJson([
			'token' => $result['token'],
			'user' => [
				'id' => (int) $user->id,
				'name' => $user->name,
				'email' => $user->email,
				'role' => $user->role,
			],
		]);
	}


	public function actionMe(): void
	{
		assert($this->currentUser !== null);
		$this->sendJson($this->currentUser->toArray());
	}


	public function actionLogout(): void
	{
		$token = $this->getBearerToken();
		if ($token !== null) {
			$this->authenticator->logout($token);
		}

		$this->getHttpResponse()->setCode(IResponse::S204_NoContent);
		$this->terminate();
	}
}
