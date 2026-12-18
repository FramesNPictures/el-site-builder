<?php

namespace Fnp\ElSiteBuilder\Livewire\Embeds;

use Fnp\ElSiteBuilder\Events\ContactFormSubmitted;
use Fnp\ElSiteBuilder\Site;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

/**
 * A contact form that emails sites/site.yaml `contact.to` (or SITE_CONTACT_TO), and dispatches
 * ContactFormSubmitted for the project's own listeners. A hidden field and a rate limit keep bots out.
 *
 *     <livewire:contact-form subject="Website enquiry" />
 */
class ContactForm extends Component
{
    #[Validate('required|string|max:120')]
    public string $name = '';

    #[Validate('required|email:rfc|max:200')]
    public string $email = '';

    #[Validate('required|string|min:10|max:5000')]
    public string $message = '';

    /** Left empty by people; bots fill it in. */
    public string $website = '';

    #[Locked]
    public string $subject = 'Message from the website';

    #[Locked]
    public string $thanks = 'Thank you, your message has been sent.';

    public bool $sent = false;

    public function send(Site $site): void
    {
        $this->validate();

        if ($this->website !== '') {
            $this->sent = true;

            return;
        }

        $key = 'site-contact:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('message', 'Too many messages, please try again later.');

            return;
        }

        RateLimiter::hit($key, 3600);

        $to = $site->setting('contact.to', config('site.contact.to'));
        $body = "From: {$this->name} <{$this->email}>\nPage: ".url()->previous()."\n\n{$this->message}";

        if ($to) {
            Mail::raw($body, fn ($mail) => $mail->to($to)->replyTo($this->email, $this->name)->subject($this->subject));
        } else {
            Log::info('Contact form (no recipient: set contact.to in sites/site.yaml)', ['body' => $body]);
        }

        event(new ContactFormSubmitted($this->name, $this->email, $this->message, url()->previous()));

        $this->reset('name', 'email', 'message');
        $this->sent = true;
    }

    public function render(): View
    {
        return view('livewire.site.contact-form');
    }
}
