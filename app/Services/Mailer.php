<?php
/**
 * Outbound mail. Default transport 'log' writes to storage/logs/mail.log so installs
 * work without an MTA; switch to 'mail' in env config once SMTP/host mail is verified.
 * No external mailer libraries are used.
 */
class Mailer
{
    public static function send(string $to, string $subject, string $body, array $headers = []): array
    {
        $transport = Config::get('mail.transport', 'log');
        $from = Config::get('mail.from', 'no-reply@example.test');
        if ($transport === 'mail' && function_exists('mail')) {
            $head = ["From: $from", 'X-Mailer: PHP/' . PHP_VERSION, 'Content-Type: text/plain; charset=UTF-8'];
            foreach ($headers as $k => $v) {
                $head[] = "$k: $v";
            }
            $sent = mail($to, '=?UTF-8?B?' . base64_encode($subject) . '?=', $body, implode("\r\n", $head));
            return ['transport' => 'mail', 'sent' => $sent, 'id' => $sent ? random_token(8) : null];
        }
        $dir = dirname(__DIR__, 2) . '/storage/logs';
        $entry = sprintf(
            "[%s] transport=log to=%s subject=%s\n%s\n%s\n",
            gmdate('Y-m-d H:i:s'), $to, $subject, str_repeat('-', 40), $body
        );
        @file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
        Logger::info('mail queued (log transport)', ['to' => $to, 'subject' => $subject]);
        return ['transport' => 'log', 'sent' => true, 'id' => random_token(8)];
    }
}
