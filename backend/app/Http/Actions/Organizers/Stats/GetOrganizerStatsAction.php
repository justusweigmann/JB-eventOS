<?php

namespace HiEvents\Http\Actions\Organizers\Stats;

use HiEvents\DomainObjects\Enums\Permission;
use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\Http\Actions\BaseAction;
use HiEvents\Services\Application\Handlers\Organizer\DTO\GetOrganizerStatsRequestDTO;
use HiEvents\Services\Application\Handlers\Organizer\GetOrganizerStatsHandler;
use HiEvents\Services\Domain\Auth\Access\FinancialStatsRedactor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GetOrganizerStatsAction extends BaseAction
{
    public function __construct(
        private readonly GetOrganizerStatsHandler $getOrganizerStatsHandler,
    )
    {
    }

    public function __invoke(Request $request, int $organizerId): JsonResponse
    {
        $this->isActionAuthorized($organizerId, OrganizerDomainObject::class);

        $organizerStats = $this->getOrganizerStatsHandler->handle(new GetOrganizerStatsRequestDTO(
            organizerId: $organizerId,
            accountId: $this->getAuthenticatedAccountId(),
            currencyCode: $request->get('currency_code'),
        ));

        return $this->jsonResponse(
            data: $this->isWithheldFromCurrentUser(Permission::VIEW_FINANCIALS)
                ? app(FinancialStatsRedactor::class)->redact($organizerStats)
                : $organizerStats,
            wrapInData: true,
        );
    }
}
