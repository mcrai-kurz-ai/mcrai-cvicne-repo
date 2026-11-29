<?php

declare(strict_types=1);

namespace App\Model\Mail;

use Nette\Bridges\ApplicationLatte\LatteFactory;
use Nette\Mail\Mailer;
use Nette\Mail\Message;


/**
 * Odesílání e-mailů podle Latte šablon v templates/mail.
 */
final class MailSender
{
	public function __construct(
		private readonly string $templateDir,
		private readonly string $from,
		private readonly Mailer $mailer,
		private readonly LatteFactory $latteFactory,
	) {
	}


	/**
	 * @param array<string, mixed> $params
	 */
	public function send(string $to, string $template, array $params): void
	{
		$latte = $this->latteFactory->create();
		$html = $latte->renderToString($this->templateDir . '/' . $template . '.latte', $params);

		$message = new Message;
		$message->setFrom($this->from)
			->addTo($to)
			->setHtmlBody($html);

		$this->mailer->send($message);
	}
}
