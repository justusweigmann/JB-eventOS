<?php

declare(strict_types=1);

namespace HiEvents\Services\Application\Handlers\Admin;

use HiEvents\Exceptions\CannotDeleteEntityException;
use HiEvents\Repository\Interfaces\AccountConfigurationRepositoryInterface;

class DeleteConfigurationHandler
{
    public function __construct(
        private readonly AccountConfigurationRepositoryInterface $repository,
    ) {
    }

    /**
     * @throws CannotDeleteEntityException
     */
    public function handle(int $configurationId): void
    {
        $configuration = $this->repository->findById($configurationId);

        if ($configuration->isDefault()) {
            throw new CannotDeleteEntityException(
                __('Default configurations cannot be deleted.')
            );
        }

        $this->repository->deleteById($configurationId);
    }
}
