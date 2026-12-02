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


	public function testValidBulkStatus(): void
	{
		Assert::same([], $this->validator->validateBulkStatus(['ids' => [3, 1, 2], 'status' => 'done']));
		Assert::same([], $this->validator->validateBulkStatus(['ids' => range(1, 50), 'status' => 'cancelled']));
	}


	public function testBulkStatusRejectsTooManyIds(): void
	{
		$errors = $this->validator->validateBulkStatus(['ids' => range(1, 51), 'status' => 'done']);

		Assert::same(['ids' => 'Najednou lze změnit nejvýše 50 zakázek.'], $errors);
	}


	public function testBulkStatusRejectsEmptyIds(): void
	{
		$errors = $this->validator->validateBulkStatus(['ids' => [], 'status' => 'done']);

		Assert::same(['ids' => 'Vyberte alespoň jednu zakázku.'], $errors);
	}


	public function testBulkStatusRejectsIdsThatAreNotList(): void
	{
		foreach ([null, '1,2', ['a' => 1], [1 => 5]] as $ids) {
			$errors = $this->validator->validateBulkStatus(['ids' => $ids, 'status' => 'done']);
			Assert::same(['ids' => 'Vyberte alespoň jednu zakázku.'], $errors);
		}

		Assert::same(
			['ids' => 'Vyberte alespoň jednu zakázku.'],
			$this->validator->validateBulkStatus(['status' => 'done']),
		);
	}


	public function testBulkStatusRejectsInvalidIds(): void
	{
		foreach ([[0], [-1], ['5'], [5.0], [1, 2, 1]] as $ids) {
			$errors = $this->validator->validateBulkStatus(['ids' => $ids, 'status' => 'done']);
			Assert::same(['ids' => 'Neplatné ID zakázek.'], $errors);
		}
	}


	public function testBulkStatusRejectsInvalidOrMissingStatus(): void
	{
		Assert::same(
			['status' => 'Neplatný stav zakázky.'],
			$this->validator->validateBulkStatus(['ids' => [1], 'status' => 'archived']),
		);
		Assert::same(
			['status' => 'Neplatný stav zakázky.'],
			$this->validator->validateBulkStatus(['ids' => [1]]),
		);
		Assert::same(
			['status' => 'Neplatný stav zakázky.'],
			$this->validator->validateBulkStatus(['ids' => [1], 'status' => 1]),
		);
	}


	public function testBulkStatusReportsBothKeys(): void
	{
		Assert::same(['ids', 'status'], array_keys($this->validator->validateBulkStatus([])));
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
