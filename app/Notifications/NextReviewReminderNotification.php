<?php

namespace App\Notifications;

use App\Models\LeadNextReview;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Next Review Period (NFS): on the review date the user who set it is
 * reminded, by email and in the portal, to look at the lead again. See
 * NextReviewReminderService.
 */
class NextReviewReminderNotification extends Notification
{
    public const TYPE = 'next_review_reminder';
    public const EVENT = 'next_review';

    public function __construct(protected LeadNextReview $review)
    {
    }

    /** "database" first so a mail outage never costs the in-app notification. */
    public function via($notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toDatabase($notifiable): array
    {
        $lead = $this->review->lead;

        return [
            'type' => self::TYPE,
            'event' => self::EVENT,
            'title' => $this->title(),
            'message' => $this->message(),
            'lead_id' => $lead->id,
            'lead_display_id' => $lead->display_id,
            'lead_name' => $this->leadName(),
            'product_name' => $lead->product?->name,
            'review_date' => $this->review->review_date->toDateString(),
            'note' => $this->review->note,
        ];
    }

    public function toMail($notifiable): MailMessage
    {
        $lead = $this->review->lead;

        return (new MailMessage)
            ->subject($this->title() . ': ' . LeadAssignedNotification::leadLabel($lead))
            ->view('emails.lead-assigned', [
                'lead' => $lead,
                'badge' => 'Next Review',
                'title' => $this->title(),
                'messageText' => $this->message(),
                'url' => route('leads.show', $lead),
                'assignee' => $notifiable,
            ]);
    }

    private function title(): string
    {
        return 'Lead Due for Review';
    }

    /**
     * e.g. "Lead #1500 - Acme Ltd is due for review today (Next Review
     * Period: 15 Mar 2027). Note: Funding Circle declined - reapply in
     * 6 months."
     */
    private function message(): string
    {
        $lead = $this->review->lead;
        $name = $this->leadName();
        $label = filled($name) ? " - {$name}" : '';
        $date = $this->review->review_date;
        $when = $date->isToday() ? 'today' : 'since ' . $date->format('d M Y');

        return "Lead #{$lead->display_id}{$label} is due for review {$when} (Next Review Period: {$date->format('d M Y')}). Please check the lead."
            . (filled($this->review->note) ? ' Note: ' . trim($this->review->note) : '');
    }

    private function leadName(): ?string
    {
        return $this->review->lead->company_business_name ?? $this->review->lead->customer_name;
    }
}
