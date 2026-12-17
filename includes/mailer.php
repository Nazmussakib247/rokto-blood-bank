<?php
/**
 * Lightweight, dependency-free mailer.
 *
 * A small SMTP client so the project needs no Composer packages. To switch
 * to PHPMailer later, only send_mail() below needs to change, because the
 * rest of the code calls send_mail() / send_otp_email().
 *
 * Behaviour:
 *   - If APP_ENV === 'dev' OR SMTP_HOST is empty  -> the message is written to
 *     /logs/mail.log (so the OTP flow is fully testable before SMTP is set up).
 *   - Otherwise the mail is delivered over SMTP (EHLO, optional STARTTLS,
 *     AUTH LOGIN, MAIL/RCPT/DATA).
 */

require_once __DIR__ . '/../config.php';

/**
 * Should we actually talk to an SMTP server, or just log?
 */
function mailer_is_live(): bool
{
    return APP_ENV !== 'dev' && SMTP_HOST !== '';
}

/**
 * Append a rendered message to /logs/mail.log (dev transport).
 */
function mailer_log(string $to, string $subject, string $body): void
{
    if (!is_dir(LOG_DIR)) {
        @mkdir(LOG_DIR, 0750, true);
    }
    $entry = sprintf(
        "[%s UTC]\nTo: %s\nSubject: %s\n\n%s\n%s\n",
        gmdate('Y-m-d H:i:s'),
        $to,
        $subject,
        $body,
        str_repeat('-', 60)
    );
    @file_put_contents(LOG_DIR . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
}

/**
 * Send a plain-text email. Returns true on success (or on successful logging
 * in dev). Never throws — failures are logged to the app error log.
 *
 * @param string $to      recipient address
 * @param string $subject subject line
 * @param string $body    plain-text body
 */
function send_mail(string $to, string $subject, string $body): bool
{
    if (!mailer_is_live()) {
        mailer_log($to, $subject, $body);
        return true;
    }

    try {
        return smtp_send($to, $subject, $body);
    } catch (Throwable $e) {
        error_log('send_mail: ' . $e->getMessage());
        // Fall back to logging so the code is never lost.
        mailer_log($to, $subject, $body);
        return false;
    }
}

/**
 * Minimal SMTP delivery over a socket. Supports STARTTLS (SMTP_SECURE=tls),
 * implicit TLS (ssl), or none, with AUTH LOGIN when credentials are present.
 */
function smtp_send(string $to, string $subject, string $body): bool
{
    $host = SMTP_HOST;
    $port = SMTP_PORT ?: 587;
    $secure = SMTP_SECURE; // 'tls' | 'ssl' | ''

    $transport = ($secure === 'ssl') ? "ssl://{$host}" : $host;
    $ctx = stream_context_create([
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'SNI_enabled' => true],
    ]);
    $conn = @stream_socket_client(
        "{$transport}:{$port}",
        $errno,
        $errstr,
        20,
        STREAM_CLIENT_CONNECT,
        $ctx
    );
    if (!$conn) {
        throw new RuntimeException("SMTP connect failed: {$errstr} ({$errno})");
    }
    stream_set_timeout($conn, 20);

    $read = static function () use ($conn): string {
        $data = '';
        while (($line = fgets($conn, 515)) !== false) {
            $data .= $line;
            // Last line of a reply has a space at position 3.
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $data;
    };
    $expect = static function (string $resp, string $code): void {
        if (strpos($resp, $code) !== 0) {
            throw new RuntimeException('SMTP unexpected reply: ' . trim($resp));
        }
    };
    $cmd = static function (string $line) use ($conn): void {
        fwrite($conn, $line . "\r\n");
    };

    $expect($read(), '220');
    $ehloHost = parse_url(BASE_URL, PHP_URL_HOST) ?: 'localhost';
    $cmd('EHLO ' . $ehloHost);
    $ehlo = $read();
    $expect($ehlo, '250');

    if ($secure === 'tls') {
        $cmd('STARTTLS');
        $expect($read(), '220');
        if (!stream_socket_enable_crypto($conn, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            throw new RuntimeException('STARTTLS negotiation failed');
        }
        $cmd('EHLO ' . $ehloHost);
        $expect($read(), '250');
    }

    if (SMTP_USER !== '') {
        $cmd('AUTH LOGIN');
        $expect($read(), '334');
        $cmd(base64_encode(SMTP_USER));
        $expect($read(), '334');
        $cmd(base64_encode(SMTP_PASS));
        $expect($read(), '235');
    }

    $from = SMTP_FROM !== '' ? SMTP_FROM : ('no-reply@' . $ehloHost);
    $cmd('MAIL FROM:<' . $from . '>');
    $expect($read(), '250');
    $cmd('RCPT TO:<' . $to . '>');
    $resp = $read();
    if (strpos($resp, '250') !== 0 && strpos($resp, '251') !== 0) {
        throw new RuntimeException('SMTP RCPT rejected: ' . trim($resp));
    }
    $cmd('DATA');
    $expect($read(), '354');

    // Sender name follows the site name set in admin Settings, so a rename
    // never needs an env.php edit. env.php's SMTP_FROM_NAME is the fallback.
    $fromName = SMTP_FROM_NAME;
    try {
        $siteName = trim((string)setting('site_name', ''));
        if ($siteName !== '') {
            $fromName = $siteName;
        }
    } catch (Throwable $e) {
        // keep the env.php name
    }

    $headers = [
        'From: ' . mb_encode_mimeheader($fromName) . ' <' . $from . '>',
        'To: <' . $to . '>',
        'Subject: ' . mb_encode_mimeheader($subject),
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        'Date: ' . gmdate('r'),
    ];
    // Dot-stuffing for safety on the body.
    $encodedBody = rtrim(chunk_split(base64_encode($body)));
    $message = implode("\r\n", $headers) . "\r\n\r\n" . $encodedBody . "\r\n.";
    $cmd($message);
    $expect($read(), '250');

    $cmd('QUIT');
    fclose($conn);
    return true;
}

/**
 * Send an OTP email (verification or password reset).
 */
function send_otp_email(string $to, string $code, string $purpose): bool
{
    if ($purpose === 'reset') {
        // Code in the subject: each mail gets its own thread in Gmail, so an
        // older code is not mistaken for the newest one.
        $subject = $code . ' is your password reset code';
        $intro   = 'Use this code to reset your password (only the newest code works):';
    } else {
        $subject = 'Verify your email address';
        $intro   = 'Use this code to verify your email address:';
    }
    $body = "রক্ত\n\n{$intro}\n\n    {$code}\n\n"
          . "This code expires in 10 minutes. If you did not request it, you can ignore this email.";
    return send_mail($to, $subject, $body);
}
