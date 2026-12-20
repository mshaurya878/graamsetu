<?php

declare(strict_types=1);

namespace App\Services;

/**
 * MailService
 *
 * Handles outbound transactional emails (e.g. password reset links) via SMTP.
 * Uses PHPMailer automatically when vendor/autoload.php is installed, and falls
 * back to a lightweight STARTTLS/TLS SMTP socket client using .env mail config.
 */
class MailService
{
    /**
     * Send a password reset email to a user.
     *
     * @return array{sent: bool, reason: string}
     */
    public function sendPasswordResetEmail(string $toEmail, string $fullName, string $resetUrl, int $ttlMinutes = 15): array
    {
        $enabled = (bool) config('mail.enabled', false);
        if (!$enabled) {
            return ['sent' => false, 'reason' => 'mail_disabled'];
        }

        $host     = trim((string) config('mail.host', ''));
        $port     = (int) config('mail.port', 587);
        $user     = trim((string) config('mail.user', ''));
        $pass     = (string) config('mail.pass', '');
        $from     = trim((string) config('mail.from', 'noreply@graamsetu.local'));
        $fromName = trim((string) config('mail.from_name', 'GraamSetu'));

        if ($host === '' || $from === '') {
            log_error('SMTP mail enabled but MAIL_HOST or MAIL_FROM is missing.');
            return ['sent' => false, 'reason' => 'missing_smtp_config'];
        }

        $subject   = 'GraamSetu — Password Reset Instructions';
        $safeName  = htmlspecialchars($fullName !== '' ? $fullName : 'Citizen', ENT_QUOTES, 'UTF-8');
        $safeUrl   = htmlspecialchars($resetUrl, ENT_QUOTES, 'UTF-8');

        $htmlBody = "<p>Hello {$safeName},</p>"
            . "<p>We received a request to reset your GraamSetu account password.</p>"
            . "<p><a href=\"{$safeUrl}\">Click here to reset your password</a></p>"
            . "<p>This link will expire in {$ttlMinutes} minutes and can be used once.</p>"
            . "<p>If you did not request this, you can safely ignore this email.</p>";

        $textBody = "Hello " . ($fullName !== '' ? $fullName : 'Citizen') . ",\n\n"
            . "We received a request to reset your GraamSetu account password.\n"
            . "Open this link within {$ttlMinutes} minutes to set a new password:\n"
            . "{$resetUrl}\n\n"
            . "If you did not request this, you can safely ignore this email.\n";

        $autoload = APP_ROOT . '/vendor/autoload.php';
        if (is_file($autoload)) {
            require_once $autoload;
            if (class_exists('\\PHPMailer\\PHPMailer\\PHPMailer')) {
                return $this->sendViaPhpMailer($host, $port, $user, $pass, $from, $fromName, $toEmail, $subject, $htmlBody, $textBody);
            }
        }

        return $this->sendViaSmtpSocket($host, $port, $user, $pass, $from, $fromName, $toEmail, $subject, $textBody);
    }

    /**
     * Send email using PHPMailer when installed via Composer.
     */
    private function sendViaPhpMailer(
        string $host,
        int $port,
        string $user,
        string $pass,
        string $from,
        string $fromName,
        string $toEmail,
        string $subject,
        string $htmlBody,
        string $textBody
    ): array {
        try {
            $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host       = $host;
            $mail->Port       = $port;
            $mail->SMTPAuth   = ($user !== '');
            $mail->Username   = $user;
            $mail->Password   = $pass;
            $mail->SMTPSecure = ($port === 465)
                ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
                : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom($from, $fromName);
            $mail->addAddress($toEmail);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $htmlBody;
            $mail->AltBody = $textBody;

            $mail->send();
            return ['sent' => true, 'reason' => 'phpmailer_ok'];
        } catch (\Throwable $e) {
            log_error('PHPMailer send failed', ['error' => $e->getMessage()]);
            return ['sent' => false, 'reason' => 'smtp_error'];
        }
    }

    /**
     * Minimal RFC-compliant SMTP client supporting STARTTLS/TLS AUTH LOGIN.
     */
    private function sendViaSmtpSocket(
        string $host,
        int $port,
        string $user,
        string $pass,
        string $from,
        string $fromName,
        string $toEmail,
        string $subject,
        string $textBody
    ): array {
        $scheme = ($port === 465) ? 'ssl://' : 'tcp://';
        $fp = @stream_socket_client($scheme . $host . ':' . $port, $errno, $errstr, 10);
        if (!$fp) {
            log_error('SMTP socket connect failed', ['errno' => $errno, 'error' => $errstr]);
            return ['sent' => false, 'reason' => 'connect_failed'];
        }

        stream_set_timeout($fp, 10);

        $read = static function () use ($fp): string {
            $data = '';
            while (($line = fgets($fp, 515)) !== false) {
                $data .= $line;
                if (isset($line[3]) && $line[3] === ' ') {
                    break;
                }
            }
            return $data;
        };

        $cmd = static function (string $command, array $expectCodes) use ($fp, $read): bool {
            fwrite($fp, $command . "\r\n");
            $resp = $read();
            $code = (int) substr(trim($resp), 0, 3);
            return in_array($code, $expectCodes, true);
        };

        try {
            $greet = $read();
            if ((int) substr(trim($greet), 0, 3) !== 220) {
                fclose($fp);
                return ['sent' => false, 'reason' => 'bad_greeting'];
            }

            $serverName = $_SERVER['SERVER_NAME'] ?? 'localhost';
            if (!$cmd("EHLO {$serverName}", [250])) {
                fclose($fp);
                return ['sent' => false, 'reason' => 'ehlo_failed'];
            }

            if ($port !== 465) {
                if ($cmd('STARTTLS', [220])) {
                    if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                        fclose($fp);
                        return ['sent' => false, 'reason' => 'tls_failed'];
                    }
                    $cmd("EHLO {$serverName}", [250]);
                }
            }

            if ($user !== '') {
                if (!$cmd('AUTH LOGIN', [334])
                    || !$cmd(base64_encode($user), [334])
                    || !$cmd(base64_encode($pass), [235])
                ) {
                    fclose($fp);
                    return ['sent' => false, 'reason' => 'auth_failed'];
                }
            }

            if (!$cmd("MAIL FROM:<{$from}>", [250])
                || !$cmd("RCPT TO:<{$toEmail}>", [250, 251])
                || !$cmd('DATA', [354])
            ) {
                fclose($fp);
                return ['sent' => false, 'reason' => 'envelope_failed'];
            }

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $safeFromName   = str_replace(["\r", "\n"], '', $fromName);
            $headers = implode("\r\n", [
                "From: {$safeFromName} <{$from}>",
                "To: <{$toEmail}>",
                "Subject: {$encodedSubject}",
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ]);

            $bodyLines = str_replace("\r\n", "\n", $textBody);
            $bodyLines = str_replace("\n.", "\n..", $bodyLines);
            $bodyLines = str_replace("\n", "\r\n", $bodyLines);

            fwrite($fp, $headers . "\r\n\r\n" . $bodyLines . "\r\n.\r\n");
            $dataResp = $read();
            $cmd('QUIT', [221]);
            fclose($fp);

            return ((int) substr(trim($dataResp), 0, 3) === 250)
                ? ['sent' => true, 'reason' => 'smtp_ok']
                : ['sent' => false, 'reason' => 'data_rejected'];
        } catch (\Throwable $e) {
            @fclose($fp);
            log_error('SMTP transport error', ['error' => $e->getMessage()]);
            return ['sent' => false, 'reason' => 'smtp_exception'];
        }
    }
}
