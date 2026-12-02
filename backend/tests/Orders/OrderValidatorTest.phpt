<?php

declare(strict_types=1);

namespace Tests\Orders;

use App\Model\Orders\OrderStatus;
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


	public function testCreateReturnsAllErrorsInFieldOrderWithMessages(): void
	{
		$errors = $this->validator->validateCreate([
			'title' => 123,
			'description' => ['x'],
			'clientId' => 0,
			'assigneeId' => 'abc',
			'status' => 5,
			'price' => '100',
			'dueDate' => 20300101,
		]);

		Assert::same([
			'title' => 'Název je povinný.',
			'description' => 'Popis musí být text.',
			'clientId' => 'Vyberte klienta.',
			'assigneeId' => 'Neplatná odpovědná osoba.',
			'status' => 'Neplatný stav zakázky.',
			'price' => 'Cena musí být číslo.',
			'dueDate' => 'Termín musí být datum ve tvaru RRRR-MM-DD.',
		], $errors);
	}


	public function testCreateTitleLengthBoundary(): void
	{
		Assert::same([], $this->validator->validateCreate(['title' => str_repeat('a', 190)] + $this->validData()));
		Assert::same([], $this->validator->validateCreate(['title' => '  ' . str_repeat('á', 190) . '  '] + $this->validData()));
		Assert::same(
			'Název může mít nejvýše 190 znaků.',
			$this->validator->validateCreate(['title' => str_repeat('á', 191)] + $this->validData())['title'],
		);
	}


	public function testCreateDescription(): void
	{
		Assert::same([], $this->validator->validateCreate(['description' => null] + $this->validData()));
		Assert::same([], $this->validator->validateCreate(['description' => ''] + $this->validData()));
		Assert::same([], $this->validator->validateCreate(['description' => str_repeat('ž', 5000)] + $this->validData()));
		Assert::same(
			'Popis může mít nejvýše 5000 znaků.',
			$this->validator->validateCreate(['description' => str_repeat('ž', 5001)] + $this->validData())['description'],
		);
		Assert::same(
			'Popis musí být text.',
			$this->validator->validateCreate(['description' => 42] + $this->validData())['description'],
		);
	}


	public function testCreateClientId(): void
	{
		Assert::same('Vyberte klienta.', $this->validator->validateCreate(['clientId' => -1] + $this->validData())['clientId']);
		Assert::same('Vyberte klienta.', $this->validator->validateCreate(['clientId' => '1'] + $this->validData())['clientId']);
		Assert::same('Vyberte klienta.', $this->validator->validateCreate(['clientId' => null] + $this->validData())['clientId']);
	}


	public function testCreateAssigneeId(): void
	{
		Assert::same([], $this->validator->validateCreate(['assigneeId' => null] + $this->validData()));
		Assert::same([], $this->validator->validateCreate(['assigneeId' => 3] + $this->validData()));
		Assert::same('Neplatná odpovědná osoba.', $this->validator->validateCreate(['assigneeId' => 0] + $this->validData())['assigneeId']);
		Assert::same('Neplatná odpovědná osoba.', $this->validator->validateCreate(['assigneeId' => 1.0] + $this->validData())['assigneeId']);
	}


	public function testCreateStatus(): void
	{
		foreach (OrderStatus::cases() as $status) {
			Assert::same([], $this->validator->validateCreate(['status' => $status->value] + $this->validData()));
		}
		// chybějící i null stav se doplní na výchozí
		Assert::same([], $this->validator->validateCreate(['status' => null] + $this->validData()));
	}


	public function testCreatePriceMessages(): void
	{
		Assert::same('Cena nesmí být záporná.', $this->validator->validateCreate(['price' => -0.5] + $this->validData())['price']);
		Assert::same('Cena může mít nejvýše dvě desetinná místa.', $this->validator->validateCreate(['price' => 1.001] + $this->validData())['price']);
		Assert::same('Cena musí být číslo.', $this->validator->validateCreate(['price' => null] + $this->validData())['price']);
		Assert::same([], $this->validator->validateCreate(['price' => 99.99] + $this->validData()));
	}


	public function testCreateDueDateOptionalAndTodayAllowed(): void
	{
		Assert::same([], $this->validator->validateCreate(['dueDate' => null] + $this->validData()));

		$data = $this->validData();
		unset($data['dueDate']);
		Assert::same([], $this->validator->validateCreate($data));

		Assert::same([], $this->validator->validateCreate(['dueDate' => (new \DateTimeImmutable('today'))->format('Y-m-d')] + $this->validData()));
	}


	public function testCreateRejectsDueDateWithTime(): void
	{
		Assert::same(
			'Termín musí být datum ve tvaru RRRR-MM-DD.',
			$this->validator->validateCreate(['dueDate' => '2030-01-01 10:00'] + $this->validData())['dueDate'],
		);
	}


	public function testUpdateAcceptsAllValidFields(): void
	{
		Assert::same([], $this->validator->validateUpdate([
			'title' => 'Upravený název',
			'description' => null,
			'clientId' => 2,
			'assigneeId' => null,
			'status' => OrderStatus::New->value,
			'price' => 0.5,
			'dueDate' => null,
		]));
	}


	public function testUpdateReturnsAllErrorsInFieldOrderWithMessages(): void
	{
		$errors = $this->validator->validateUpdate([
			'dueDate' => '2030-13-01',
			'price' => 1.234,
			'status' => null,
			'assigneeId' => -1,
			'clientId' => null,
			'description' => str_repeat('a', 5001),
			'title' => str_repeat('a', 191),
		]);

		Assert::same([
			'title' => 'Název může mít nejvýše 190 znaků.',
			'description' => 'Popis může mít nejvýše 5000 znaků.',
			'clientId' => 'Vyberte klienta.',
			'assigneeId' => 'Neplatná odpovědná osoba.',
			'status' => 'Neplatný stav zakázky.',
			'price' => 'Cena může mít nejvýše dvě desetinná místa.',
			'dueDate' => 'Termín musí být datum ve tvaru RRRR-MM-DD.',
		], $errors);
	}


	public function testUpdateRejectsNullTitleAndPrice(): void
	{
		$errors = $this->validator->validateUpdate(['title' => null, 'price' => null]);

		Assert::same([
			'title' => 'Název je povinný.',
			'price' => 'Cena musí být číslo.',
		], $errors);
	}


	public function testUpdateRejectsNonStringFields(): void
	{
		$errors = $this->validator->validateUpdate(['description' => 1, 'dueDate' => 20300101]);

		Assert::same([
			'description' => 'Popis musí být text.',
			'dueDate' => 'Termín musí být datum ve tvaru RRRR-MM-DD.',
		], $errors);
	}


	public function testUnknownFieldsAreIgnored(): void
	{
		Assert::same([], $this->validator->validateCreate(['foo' => 'bar'] + $this->validData()));
		Assert::same([], $this->validator->validateUpdate(['foo' => 'bar']));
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
