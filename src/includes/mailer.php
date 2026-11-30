<?php
/**
 * Tiny SMTP mailer (no external library).
 *
 * In Docker, emails go to the "mailpit" container (a fake mail server for
 * testing). Open http://localhost:8025 to read every email the app sends:
 * password reset links, claim notifications, etc.
 *
 * Settings come from environment variables MAIL_HOST / MAIL_PORT / MAIL_FROM.
 */

function send_mail(string $to, string $subject, string $body): bool
{
    $host = getenv('MAIL_HOST') ?: 'mailpit';
    $port = (int) (getenv('MAIL_PORT') ?: 1025);
    $from = getenv('MAIL_FROM') ?: 'no-reply@reclaim.local';

    $socket = @fsockopen($host, $port, $errno, $errstr, 5);
    if (!$socket) {
        error_log("[mail] Cannot connect to {$host}:{$port} - {$errstr}");
        return false;
    }

    $read = function () use ($socket): string {
        $response = '';
        while (($line = fgets($socket, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;   // last line of the reply
        }
        return $response;
    };
    $send = function (string $cmd) use ($socket, $read): string {
        fwrite($socket, $cmd . "\r\n");
        return $read();
    };

    $read();                                  // server greeting
    $send('HELO reclaim.local');
    $send("MAIL FROM:<{$from}>");
    $send("RCPT TO:<{$to}>");
    $send('DATA');

    $headers = [
        'From: ReClaim Lost & Found <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'Date: ' . date('r'),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: 8bit',
    ];
    // Lines starting with "." must be doubled in SMTP
    $safeBody = preg_replace('/^\./m', '..', str_replace(["\r\n", "\r"], "\n", $body));
    $result = $send(implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n", "\r\n", $safeBody) . "\r\n.");
    $send('QUIT');
    fclose($socket);

    $ok = str_starts_with($result, '250');
    if (!$ok) {
        error_log('[mail] Send failed: ' . trim($result));
    }
    return $ok;
}
