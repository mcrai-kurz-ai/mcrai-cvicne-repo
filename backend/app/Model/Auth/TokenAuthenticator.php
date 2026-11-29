<?php

declare(strict_types=1);

namespace App\Model\Auth;

use Nette\Database\Explorer;
use Nette\Database\Table\ActiveRow;
use Nette\Security\Passwords;


/**
 * Přihlášení e-mailem a heslem a ověřování API tokenů.
 */
final class TokenAuthenticator
{
	private const TokenLifetime = '+8 hours';


	public function __construct(
		private readonly Explorer $database,
		private readonly Passwords $passwords,
	) {
	}


	/**
	 * @return array{token: string, user: ActiveRow}|null
	 */
	public function login(string $email, string $password): ?array
	{
		$user = $this->database->table('users')
			->where('email', mb_strtolower(trim($email)))
			->fetch();

		if ($user === null || !$this->passwords->verify($password, $user->password)) {
			return null;
		}

		$token = bin2hex(random_bytes(32));
		$this->database->table('api_tokens')->insert([
			'user_id' => $user->id,
			'token_hash' => self::hashToken($token),
			'created_at' => new \DateTimeImmutable,
			'expires_at' => new \DateTimeImmutable(self::TokenLifetime),
		]);

		return ['token' => $token, 'user' => $user];
	}


	public function authenticate(?string $token): ?ActiveRow
	{
		if ($token === null || $token === '') {
			return null;
		}

		$row = $this->database->table('api_tokens')
			->where('token_hash', self::hashToken($token))
			->where('expires_at > ?', new \DateTimeImmutable)
			->fetch();

		return $row?->ref('users', 'user_id');
	}


	public function logout(string $token): void
	{
		$this->database->table('api_tokens')
			->where('token_hash', self::hashToken($token))
			->delete();
	}


	public static function hashToken(string $token): string
	{
		return hash('sha256', $token);
	}
}
