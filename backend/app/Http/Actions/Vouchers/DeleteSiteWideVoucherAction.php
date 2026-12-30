<?php

namespace HiEvents\Http\Actions\Vouchers;

use HiEvents\DomainObjects\Generated\PromoCodeDomainObjectAbstract;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Repository\Interfaces\PromoCodeRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class DeleteSiteWideVoucherAction extends BaseAction
{
    public function __construct(
        private readonly PromoCodeRepositoryInterface $repository,
    ) {}

    public function __invoke(int $voucherId): JsonResponse
    {
        $accountId = $this->getAuthenticatedAccountId();

        $voucher = $this->repository->findFirstWhere([
            [PromoCodeDomainObjectAbstract::ID, '=', $voucherId],
            [PromoCodeDomainObjectAbstract::ACCOUNT_ID, '=', $accountId],
        ]);

        if ($voucher === null) {
            throw new NotFoundHttpException(__('Voucher not found'));
        }

        $this->repository->deleteWhere([
            [PromoCodeDomainObjectAbstract::ID, '=', $voucherId],
            [PromoCodeDomainObjectAbstract::ACCOUNT_ID, '=', $accountId],
        ]);

        return $this->deletedResponse();
    }
}
