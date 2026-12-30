<?php

namespace HiEvents\Mail\Order;

use Carbon\Carbon;
use HiEvents\DomainObjects\EventDomainObject;
use HiEvents\DomainObjects\EventSettingDomainObject;
use HiEvents\DomainObjects\OrderDomainObject;
use HiEvents\DomainObjects\OrganizerDomainObject;
use HiEvents\Helper\DateHelper;
use HiEvents\Mail\BaseMail;
use HiEvents\Mail\Concerns\ContainsEventContent;
use HiEvents\Mail\Concerns\ProvidesEventContent;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * @uses /backend/resources/views/emails/orders/payment-reminder.blade.php
 */
class PaymentReminderMail extends BaseMail implements ContainsEventContent
{
    use ProvidesEventContent;

    public function __construct(
        private readonly OrderDomainObject $order,
        private readonly EventDomainObject $event,
        private readonly EventSettingDomainObject $eventSettings,
        private readonly OrganizerDomainObject $organizer,
        private readonly string $paymentDueDate,
        private readonly string $paymentUrl,
        private readonly int $hoursUntilExpiry,
    ) {
        parent::__construct();
    }

    public function envelope(): Envelope
    {
        $subject = $this->hoursUntilExpiry >= 72
            ? __('Payment reminder: Your order for :eventTitle is pending', ['eventTitle' => $this->event->getTitle()])
            : __('URGENT: Payment due in 24 hours for :eventTitle', ['eventTitle' => $this->event->getTitle()]);

        return new Envelope(
            replyTo: $this->eventSettings->getSupportEmail(),
            subject: $subject,
        );
    }

    public function content(): Content
    {
        $dueDate = Carbon::parse($this->paymentDueDate)
            ->setTimezone($this->event->getTimezone());

        return new Content(
            markdown: 'emails.orders.payment-reminder',
            with: [
                'event' => $this->event,
                'order' => $this->order,
                'organizer' => $this->organizer,
                'eventSettings' => $this->eventSettings,
                'paymentDueDate' => __(':date at :time', [
                    'date' => DateHelper::formatDate($dueDate),
                    'time' => DateHelper::formatTime($dueDate),
                ]),
                'paymentUrl' => $this->paymentUrl,
                'hoursUntilExpiry' => $this->hoursUntilExpiry,
            ],
        );
    }
}
