<?php

namespace App\Services;

use App\Core\Log;

/**
 * Sends email over SMTP (MAIL_MAILER=smtp), writes it to storage/logs/app.log (log), or keeps it in memory (array, tests).
 * Supports implicit TLS (MAIL_SCHEME=smtps, port 465) and STARTTLS (smtp, port 587) with AUTH LOGIN.
 */
class Mailer
{
    /** @var list<array{to:string,subject:string,html:string,text:string}> messages kept by the array mailer (tests) */
    public array $sent = [];

    public function driver(): string
    {
        return strtolower((string) config('mail.mailer', ''));
    }

    /** Email is switched on (smtp, log or array). */
    public function configured(): bool
    {
        return in_array($this->driver(), ['smtp', 'log', 'array'], true);
    }

    /** Messages really leave the server. */
    public function delivers(): bool
    {
        return $this->driver() === 'smtp';
    }

    /** @return string "sent", "logged" or "kept" (array). Throws on failure. */
    public function send(string $to, MailMessage $message): string
    {
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new \RuntimeException('The email address is not valid.');
        }
        $html = $message->html();
        $text = $message->text();

        switch ($this->driver()) {
            case 'array':
                $this->sent[] = ['to' => $to, 'subject' => $message->subject, 'html' => $html, 'text' => $text];

                return 'kept';
            case 'log':
                Log::info('Email (log mailer – not delivered)', ['to' => $to, 'subject' => $message->subject, 'text' => $text]);

                return 'logged';
            case 'smtp':
                $this->smtp($to, $message->subject, $html, $text);

                return 'sent';
        }
        throw new \RuntimeException('Email is switched off (MAIL_MAILER is not set).');
    }

    private function smtp(string $to, string $subject, string $html, string $text): void
    {
        $c = config('mail');
        $host = (string) $c['host'];
        $port = (int) $c['port'];
        $implicitTls = strtolower((string) $c['scheme']) === 'smtps' || $port === 465;
        $context = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true]]);
        $socket = @stream_socket_client(($implicitTls ? 'ssl://' : 'tcp://').$host.':'.$port, $errno, $errstr, (int) $c['timeout'], STREAM_CLIENT_CONNECT, $context);
        if (! $socket) {
            throw new \RuntimeException("Email failed: cannot connect to {$host}:{$port} ({$errstr})");
        }
        stream_set_timeout($socket, (int) $c['timeout']);
        try {
            $this->expect($socket, 220);
            $ehloHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost';
            $ehlo = $this->command($socket, "EHLO {$ehloHost}", 250);
            if (! $implicitTls && str_contains($ehlo, 'STARTTLS')) {
                $this->command($socket, 'STARTTLS', 220);
                if (! stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new \RuntimeException('Email failed: could not start TLS.');
                }
                $this->command($socket, "EHLO {$ehloHost}", 250);
            }
            if ($c['username']) {
                $this->command($socket, 'AUTH LOGIN', 334);
                $this->command($socket, base64_encode((string) $c['username']), 334);
                $this->command($socket, base64_encode((string) $c['password']), 235, 'Email failed: the mailbox username or password was refused.');
            }
            $from = (string) $c['from']['address'];
            $this->command($socket, "MAIL FROM:<{$from}>", 250);
            $this->command($socket, "RCPT TO:<{$to}>", [250, 251]);
            $this->command($socket, 'DATA', 354);
            $body = $this->mime($from, (string) $c['from']['name'], $to, $subject, $html, $text);
            // Dot-stuffing: lines starting with "." get an extra ".".
            $body = preg_replace('/^\./m', '..', $body);
            fwrite($socket, $body."\r\n.\r\n");
            $this->expect($socket, 250);
            $this->command($socket, 'QUIT', 221);
        } finally {
            fclose($socket);
        }
    }

    private function mime(string $from, string $fromName, string $to, string $subject, string $html, string $text): string
    {
        $boundary = 'b'.bin2hex(random_bytes(12));
        $encode = fn (string $s) => '=?UTF-8?B?'.base64_encode($s).'?=';
        $domain = substr(strrchr($from, '@') ?: '@localhost', 1);
        $headers = [
            'Date: '.date('r'),
            'From: '.$encode($fromName).' <'.$from.'>',
            'To: <'.$to.'>',
            'Subject: '.$encode($subject),
            'Message-ID: <'.bin2hex(random_bytes(16)).'@'.$domain.'>',
            'MIME-Version: 1.0',
            'Content-Type: multipart/alternative; boundary="'.$boundary.'"',
        ];

        return implode("\r\n", $headers)."\r\n\r\n"
            ."--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($text))
            ."--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n".chunk_split(base64_encode($html))
            ."--{$boundary}--";
    }

    /** @param int|list<int> $expected */
    private function command($socket, string $command, int|array $expected, ?string $error = null): string
    {
        fwrite($socket, $command."\r\n");

        return $this->expect($socket, $expected, $error);
    }

    /** @param int|list<int> $expected */
    private function expect($socket, int|array $expected, ?string $error = null): string
    {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (! in_array($code, (array) $expected, true)) {
            throw new \RuntimeException($error ?? 'Email failed: '.trim(mb_substr($response, 0, 200)));
        }

        return $response;
    }
}
