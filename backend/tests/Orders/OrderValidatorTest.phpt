<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\OrderValidator;
use Tester\Assert;
use Tester\TestCase;

require __DIR__ . '/../bootstrap.php';


final class OrderValidatorTest extends TestCase
{
	private OrderValidator $validator;


	protected function setUp(): void
	{
		$this->validator = new OrderValidator;
	}


	public function testValidCreate(): void
	{
		Assert::same([], $this->validator->validateCreate($this->validData()));
	}


	public function testCreateRequiresTitleClientAndPrice(): void
	{
		$errors = $this->validator->validateCreate([]);

		Assert::same(['title', 'clientId', 'price'], array_keys($errors));
	}


	public function testCreateRejectsBlankTitle(): void
	{
		$errors = $this->validator->validateCreate(['title' => '   '] + $this->validData());

		Assert::same('Název je povinný.', $errors['title']);
	}


	public function testCreateRejectsTooLongTitle(): void
	{
		$errors = $this->validator->validateCreate(['title' => str_repeat('a', 191)] + $this->validData());

		Assert::true(isset($errors['title']));
	}


	public function testCreateRejectsInvalidStatus(): void
	{
		$errors = $this->validator->validateCreate(['status' => 'archived'] + $this->validData());

		Assert::same('Neplatný stav zakázky.', $errors['status']);
	}


	public function testCreateValidatesPrice(): void
	{
		Assert::true(isset($this->validator->validateCreate(['price' => -1] + $this->validData())['price']));
		Assert::true(isset($this->validator->validateCreate(['price' => '100'] + $this->validData())['price']));
		Assert::true(isset($this->validator->validateCreate(['price' => 10.555] + $this->validData())['price']));
		Assert::false(isset($this->validator->validateCreate(['price' => 0] + $this->validData())['price']));
		Assert::false(isset($this->validator->validateCreate(['price' => 1250.5] + $this->validData())['price']));
	}


	public function testCreateRejectsDueDateInPast(): void
	{
		$errors = $this->validator->validateCreate(['dueDate' => '2020-01-01'] + $this->validData());

		Assert::same('Termín nesmí být v minulosti.', $errors['dueDate']);
	}


	public function testCreateRejectsInvalidDueDate(): void
	{
		Assert::true(isset($this->validator->validateCreate(['dueDate' => '2030-02-30'] + $this->validData())['dueDate']));
		Assert::true(isset($this->validator->validateCreate(['dueDate' => '1. 2. 2030'] + $this->validData())['dueDate']));
	}


	public function testUpdateChecksOnlyPresentFields(): void
	{
		Assert::same([], $this->validator->validateUpdate([]));
		Assert::same([], $this->validator->validateUpdate(['status' => 'done']));
	}


	public function testUpdateRejectsInvalidFields(): void
	{
		$errors = $this->validator->validateUpdate([
			'title' => '',
			'clientId' => 'abc',
			'status' => 'unknown',
			'price' => -5,
		]);

		Assert::same(['title', 'clientId', 'status', 'price'], array_keys($errors));
	}


	public function testUpdateAllowsDueDateInPast(): void
	{
		Assert::same([], $this->validator->validateUpdate(['dueDate' => '2020-01-01']));
	}


	/**
	 * @return array<string, mixed>
	 */
	private function validData(): array
	{
		return [
			'title' => 'Nový web',
			'clientId' => 1,
			'price' => 15000,
			'dueDate' => (new \DateTimeImmutable('+1 month'))->format('Y-m-d'),
		];
	}
}


(new OrderValidatorTest)->run();
