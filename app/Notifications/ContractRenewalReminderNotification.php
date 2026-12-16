<?php

namespace App\Notifications;

use App\Models\Lead;
use Carbon\CarbonInterface;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent to a lead's Account Manager 6 months before its Contract End
 * Date (CED), by email and in the portal, so the renewal can be
 * started. See ContractRenewalReminderService.
 */
class ContractRenewalReminderNotification extends Notification
{
    public const TYPE = 'contract_renewal_reminder';
    public const EVENT = 'contract_renewal';

    public function __construct(protected Lead $lead)
    {
    }

    /** "database" first so a mail outage never costs the in-app notification. */
    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase($notifiable): array
    {
        return [
            'type' => self::TYPE,
            'event' => self::EVENT,
            'title' => $this->title(),
            'message' => $this->message(),
            'lead_id' => $this->lead->id,
            'lead_display_id' => $this->lead->display_id,
            'lead_name' => $this->leadName(),
            'product_name' => $this->lead->product?->name,
            'contract_start_date' => $this->lead->contract_start_date?->toDateString(),
            'contract_end_date' => $this->lead->contract_end_date?->toDateString(),
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title() . ': ' . LeadAssignedNotification::leadLabel($this->lead))
            ->view('emails.lead-assigned', [
                'lead' => $this->lead,
                'badge' => 'Contract Renewal',
                'title' => $this->title(),
                'messageText' => $this->message(),
                'url' => route('leads.show', $this->lead),
                'assignee' => $notifiable,
            ]);
    }

    private function title(): string
    {
        return 'Contract Renewal Due';
    }

    /**
     * e.g. "The contract for Lead #1500 - Acme Ltd ends on 31 May 2027
     * (CED). Only 6 months remaining - please initiate the renewal
     * process."
     */
    private function message(): string
    {
        $name = $this->leadName();
        $label = filled($name) ? " - {$name}" : '';
        $end = $this->lead->contract_end_date;

        return "The contract for Lead #{$this->lead->display_id}{$label} ends on {$end->format('d M Y')} (CED). "
            . 'Only ' . self::remaining($end) . ' remaining - please initiate the renewal process.';
    }

    /**
     * "6 months" on the day it is due; less when the reminder goes out
     * late (a CED entered with under 6 months to go).
     */
    public static function remaining(CarbonInterface $end): string
    {
        $today = now()->startOfDay();
        $months = (int) $today->diffInMonths($end->copy()->startOfDay());

        if ($months >= 1) {
            return $months . ' ' . ($months === 1 ? 'month' : 'months');
        }

        $days = max(0, (int) $today->diffInDays($end->copy()->startOfDay()));

        return $days . ' ' . ($days === 1 ? 'day' : 'days');
    }

    private function leadName(): ?string
    {
        return $this->lead->company_business_name ?? $this->lead->customer_name;
    }
}
