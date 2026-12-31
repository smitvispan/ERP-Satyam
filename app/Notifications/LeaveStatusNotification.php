<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveStatusNotification extends Notification
{
    public function __construct(
        public string $event,
        public string $ref,
        public string $employeeName,
        public string $leaveType,
        public string $fromDate,
        public string $toDate,
        public int $days,
        public string $status,
        public string $actorName,
        public ?string $handoverTo = null,
        public ?string $notes = null,
        public ?int $entryId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = match ($this->event) {
            'submitted' => "Satyam Metals | Leave Request Submitted ({$this->ref})",
            'approved' => "Satyam Metals | Leave Request Approved ({$this->ref})",
            'rejected' => "Satyam Metals | Leave Request Rejected ({$this->ref})",
            default => "Satyam Metals | Leave Update ({$this->ref})",
        };

        $actionUrl = url('/?area=Leave'.($this->entryId ? '&mode=view&id='.$this->entryId : ''));

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.leave-status', [
                'event' => $this->event,
                'ref' => $this->ref,
                'employeeName' => $this->employeeName,
                'leaveType' => $this->leaveType,
                'fromDate' => $this->fromDate,
                'toDate' => $this->toDate,
                'days' => $this->days,
                'status' => $this->status,
                'actorName' => $this->actorName,
                'handoverTo' => $this->handoverTo,
                'notes' => $this->notes,
                'actionUrl' => $actionUrl,
                'recipientName' => $notifiable->name ?? 'Team Member',
            ]);
    }
}
