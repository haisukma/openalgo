<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class   Common extends Mailable
{
    use Queueable, SerializesModels;
    public $data;
    public function __construct($data)
    {
        $this->data = $data;
    }
    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        $data       = $this->data;
        $module     = $data['module'];
        $settings   = $data['settings'];
        $subject    = $data['subject'];

            $data = [
                'message'       => $this->data,
            ];
            
            return  $this->from($settings['FROM_EMAIL'], $settings['FROM_NAME'])
                ->markdown('email.owner_create')
                ->subject($subject)
                ->with('content', $data);
    }
}
