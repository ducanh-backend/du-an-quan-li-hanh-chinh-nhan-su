<?php

namespace App\Mail;

use App\Models\CompanySetting;
use App\Models\Contract;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ContractNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public CompanySetting $company;

    /**
     * @param string $event 'sent_for_signature' | 'activated'
     */
    public function __construct(
        public Contract $contract,
        public string $event,
        public string $actionUrl
    ) {
        $this->company = CompanySetting::current();
    }

    public function envelope(): Envelope
    {
        $subject = $this->event === 'activated'
            ? '[' . $this->company->company_short_name . '] Hợp đồng lao động ' . $this->contract->contract_code . ' đã chính thức có hiệu lực'
            : '[' . $this->company->company_short_name . '] Mời kiểm tra & ký Hợp đồng lao động ' . $this->contract->contract_code;

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.contract_notification',
        );
    }
}
