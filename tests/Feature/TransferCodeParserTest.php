<?php

use App\Models\Customer;
use App\Models\Project;
use App\Services\TransferCodeParser;

beforeEach(function () {
    $customer = Customer::query()->create(['name' => 'Thầu Mã', 'phone' => '0988888888']);
    // id cố định để kiểm ranh giới số: CT1 không được ăn vào CT12.
    $this->p1 = Project::query()->forceCreate(['id' => 1, 'customer_id' => $customer->id, 'name' => 'CT một']);
    $this->p12 = Project::query()->forceCreate(['id' => 12, 'customer_id' => $customer->id, 'name' => 'CT mười hai']);
    $this->parser = new TransferCodeParser();
});

it('builds the fixed transfer code of a project', function () {
    expect($this->p12->paymentCode())->toBe('VLXD CT12');
});

it('reads the project from transfer codes', function (?string $code, ?string $description, ?int $expected) {
    expect($this->parser->projectId($code, $description))->toBe($expected);
})->with([
    'SePay code' => ['VLXD CT12', null, 12],
    'lowercase, no space' => [null, 'vlxdct12 thanh toan', 12],
    'dash separator' => [null, 'CK VLXD-CT12', 12],
    'code not ours falls back to description' => ['PAY42', 'VLXD CT12', 12],
    'CT1 is not CT12' => [null, 'VLXD CT1 lan 2', 1],
    'unknown longer id' => [null, 'VLXD CT120', null],
    'project does not exist' => [null, 'VLXD CT999', null],
    'id not merged with a following amount' => [null, 'VLXD CT1 2tr', 1],
    'id not merged with a following phone number' => [null, 'VLXD CT12 0912345678', 12],
    'nothing' => [null, null, null],
    'unrelated text' => ['PAY42', 'Thanh toan PAY42', null],
]);
