<?php

namespace HiEvents\Services\Domain\Mail;

use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\Helper\Url;
use HiEvents\Mail\Order\PaymentReminderMail;
use HiEvents\Repository\Eloquent\Value\Relationship;
use HiEvents\Repository\Interfaces\EventRepositoryInterface;
use HiEvents\Services\Domain\Order\PaymentLink\OrderPaymentLinkTokenService;
use Illuminate\Mail\Mailer;

class SendPaymentReminderService
{
    public function __construct(
        private readonly EventRepositoryInterface $eventRepository,
        private readonly OrderPaymentLinkTokenService $paymentLinkTokenService,
        private readonly Mailer $mailer,
    ) {}

    public function sendPaymentReminderEmail(
        OrderDomainObject $order,
        string $paymentDueDate,
        int $hoursUntilExpiry,
    ): void {
        $event = $this->eventRepository
            ->loadRelation(new Relationship(OrganizerDomainObject::class, name: 'organizer'))
            ->loadRelation(new Relationship(EventSettingDomainObject::class))
            ->findById($order->getEventId());

        $organizer = $event->getOrganizer();
        $eventSettings = $event->getEventSettings();

        if ($organizer === null || $eventSettings === null) {
            return;
        }

        $mailer = $this->mailer
            ->to($order->getEmail())
            ->locale($order->getLocale());

        if (trim($organizer->getEmail()) !== '') {
            $mailer = $mailer->cc($organizer->getEmail());
        }

        $mailer->send(new PaymentReminderMail(
            order: $order,
            event: $event,
            eventSettings: $eventSettings,
            organizer: $organizer,
            paymentDueDate: $paymentDueDate,
            paymentUrl: $this->buildPaymentUrl($order),
            hoursUntilExpiry: $hoursUntilExpiry,
        ));
    }

    private function buildPaymentUrl(OrderDomainObject $order): string
    {
        $url = $this->paymentLinkTokenService->urlFor($order);

        if ($url !== null) {
            return $url;
        }

        $queryParams = $order->getSessionId() !== null
            ? ['session_identifier' => $order->getSessionId()]
            : [];

        return sprintf(
            Url::getFrontEndUrlFromConfig(Url::ORDER_SUMMARY, $queryParams),
            $order->getEventId(),
            $order->getShortId(),
        );
    }
}
