<?php

namespace Tests\Unit\Services\Application\Handlers\Admin;

use HiEvents\Models\Account;
use HiEvents\Repository\Interfaces\AccountRepositoryInterface;
use HiEvents\Services\Application\Handlers\Admin\GetAccountHandler;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Mockery;
use Tests\TestCase;

class GetAccountHandlerTest extends TestCase
{
    private AccountRepositoryInterface $repository;

    private GetAccountHandler $handler;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = Mockery::mock(AccountRepositoryInterface::class);
        $this->handler = new GetAccountHandler($this->repository);
    }

    public function test_handle_returns_account_with_details(): void
    {
        $accountId = 123;
        $account = Mockery::mock(Account::class);

        $this->repository
            ->shouldReceive('getAccountWithDetails')
            ->with($accountId)
            ->once()
            ->andReturn($account);

        $result = $this->handler->handle($accountId);

        $this->assertSame($account, $result);
    }

    public function test_handle_throws_exception_when_account_not_found(): void
    {
        $accountId = 999;

        $this->repository
            ->shouldReceive('getAccountWithDetails')
            ->with($accountId)
            ->once()
            ->andThrow(new ModelNotFoundException);

        $this->expectException(ModelNotFoundException::class);

        $this->handler->handle($accountId);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
