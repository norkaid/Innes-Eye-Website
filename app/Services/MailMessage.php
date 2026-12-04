<?php

namespace App\Services;

/**
 * An email built line by line, like Laravel's MailMessage:
 *   (new MailMessage)->subject('...')->greeting('Hello')->line('**Bold** text')->action('View', $url)
 * **text** becomes bold. Rendered with views/emails/message.php (HTML) and as plain text.
 */
class MailMessage
{
    public string $subject = '';

    public ?string $greeting = null;

    /** @var list<array{type:string,text:string,url?:string}> */
    public array $blocks = [];

    public ?string $salutation = null;

    public function subject(string $subject): static
    {
        $this->subject = $subject;

        return $this;
    }

    public function greeting(string $greeting): static
    {
        $this->greeting = $greeting;

        return $this;
    }

    public function line(string $text): static
    {
        $this->blocks[] = ['type' => 'line', 'text' => $text];

        return $this;
    }

    public function lineIf(bool $condition, string $text): static
    {
        return $condition ? $this->line($text) : $this;
    }

    public function action(string $text, string $url): static
    {
        $this->blocks[] = ['type' => 'action', 'text' => $text, 'url' => $url];

        return $this;
    }

    public function salutation(string $text): static
    {
        $this->salutation = $text;

        return $this;
    }

    public function html(): string
    {
        return view('emails/message', ['message' => $this]);
    }

    public function text(): string
    {
        $out = [];
        if ($this->greeting) {
            $out[] = $this->greeting;
            $out[] = '';
        }
        foreach ($this->blocks as $b) {
            $out[] = str_replace('**', '', $b['text']).($b['type'] === 'action' ? ': '.$b['url'] : '');
            $out[] = '';
        }
        $out[] = $this->salutation ?? "Regards,\n".settings()->get('business_name');

        return implode("\n", $out);
    }

    /** Line text as safe HTML with **bold** support. */
    public static function format(string $text): string
    {
        return (string) preg_replace('/\*\*(.+?)\*\*/', '<strong>$1</strong>', e($text));
    }
}
