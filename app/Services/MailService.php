<?php
/**
 * Meme Studio — MailService (M1). THE one mail path (FR-MAIL-01/02/03).
 * PHPMailer over SMTP from settings + env password. On failure: log to
 * mail_logs AND still create the in-app notice (FR-MAIL-02) — a failed
 * email must never hide the event from the shop. Graceful no-op (log only)
 * when PHPMailer is absent (composer install not yet run).
 *
 * Templates are simple keyed subjects/bodies; M6 owns the Admin email-text
 * editor. $vars are escaped by the caller into plain text / HTML as needed.
 */
declare(strict_types=1);

class MailService
{
    /** @var array<string, array{subject: string, body: string}> */
    private static array $templates = [
        'welcome' => [
            'subject' => 'Welcome to Meme Studio — your trial has started',
            'body'    => "Hello :name,\n\nWelcome to Meme Studio! Your shop \":shop\" is active and your :days-day free trial has started.\n\nSign in here: :url\n\n— Meme Studio",
        ],
        'password_reset' => [
            'subject' => 'Reset your Meme Studio password',
            'body'    => "Hello,\n\nUse this link to reset your password (valid for 60 minutes):\n:reset_url\n\nIf you did not ask for this, ignore this email.\n\n— Meme Studio",
        ],
        'payment_received' => [
            'subject' => 'Payment received — waiting for verification',
            'body'    => "Hello :name,\n\nWe received your payment submission of :amount for the :plan plan (:duration). It is now waiting for Admin verification.\n\n— Meme Studio",
        ],
        'payment_verified' => [
            'subject' => 'Payment verified — your membership is active',
            'body'    => "Hello :name,\n\nYour payment of :amount was verified. Your :plan membership is now active until :expires.\n\n— Meme Studio",
        ],
        'payment_rejected' => [
            'subject' => 'Payment rejected — please check and resubmit',
            'body'    => "Hello :name,\n\nYour payment submission was rejected. Reason: :reason\n\nPlease correct it and submit again.\n\n— Meme Studio",
        ],
        'trial_ending' => [
            'subject' => 'Your Meme Studio trial ends in :days days',
            'body'    => "Hello :name,\n\nYour free trial ends in :days days. Choose a plan and pay to keep using Meme Studio without interruption.\n\n— Meme Studio",
        ],
        'subscription_expired' => [
            'subject' => 'Your Meme Studio subscription has expired',
            'body'    => "Hello :name,\n\nYour subscription has expired. Your data is safe and visible read-only — renew to unlock creating jobs and downloads.\n\n— Meme Studio",
        ],
        'shop_notice' => [
            'subject' => 'Notice from Meme Studio: :notice_type',
            'body'    => "Hello :name,\n\n:notice_body\n\nEffective date: :effective_date\n\n— Meme Studio",
        ],
    ];

    /**
     * Send a templated email. Returns true on success, false on failure
     * (failure is logged to mail_logs; the caller must still notify in-app).
     */
    public static function send(string $to, string $templateKey, array $vars = [], ?int $shopId = null): bool
    {
        $template = self::$templates[$templateKey] ?? null;
        if ($template === null) {
            self::log($to, $templateKey, 'error', 'Unknown mail template: ' . $templateKey, $shopId);
            return false;
        }
        $subject = self::fill($template['subject'], $vars);
        $body = self::fill($template['body'], $vars);

        $mailerFile = BASE_PATH . '/vendor/phpmailer/phpmailer/src/PHPMailer.php';
        if (!is_file($mailerFile)) {
            // Graceful fallback: PHPMailer not installed (composer install pending).
            self::log($to, $templateKey, 'error', 'PHPMailer not installed — run composer install. Email not sent.', $shopId);
            return false;
        }
        require_once $mailerFile;
        require_once BASE_PATH . '/vendor/phpmailer/phpmailer/src/SMTP.php';
        require_once BASE_PATH . '/vendor/phpmailer/phpmailer/src/Exception.php';

        $host = (string) Settings::get('smtp_host', (string) config('mail.host', ''));
        $fromAddress = (string) Settings::get('smtp_from_address', (string) config('mail.from_address', ''));
        $fromName = (string) Settings::get('smtp_from_name', (string) config('mail.from_name', 'Meme Studio'));
        if ($host === '' || $fromAddress === '') {
            self::log($to, $templateKey, 'error', 'SMTP not configured (smtp_host / from address empty). Email not sent.', $shopId);
            return false;
        }

        try {
            $mail = new PHPMailer\PHPMailer\PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = (int) Settings::get('smtp_port', (string) config('mail.port', 587));
            $mail->SMTPAuth = true;
            $mail->Username = (string) Settings::get('smtp_username', (string) config('mail.username', ''));
            // SMTP password: env ONLY, never the DB, never code (FR-MAIL-01).
            $mail->Password = (string) config('mail.password', '');
            $encryption = (string) Settings::get('smtp_encryption', (string) config('mail.encryption', 'tls'));
            if ($encryption === 'ssl') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
            } elseif ($encryption === 'tls') {
                $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            }
            $mail->CharSet = 'UTF-8';
            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = nl2br(esc($body));
            $mail->AltBody = $body;
            $mail->isHTML(true);
            $mail->send();
            self::log($to, $templateKey, 'sent', null, $shopId);
            return true;
        } catch (Throwable $e) {
            self::log($to, $templateKey, 'error', $e->getMessage(), $shopId);
            return false;
        }
    }

    /** Send + always create the in-app notice, even when mail fails (FR-MAIL-02). */
    public static function sendWithNotice(int $shopId, string $to, string $templateKey, array $vars, string $noticeType, string $noticeTitle, string $noticeBody, ?string $reason = null): bool
    {
        $sent = self::send($to, $templateKey, $vars, $shopId);
        Notifier::notice($shopId, $noticeType, $noticeTitle, $noticeBody, $reason);
        return $sent;
    }

    private static function fill(string $text, array $vars): string
    {
        foreach ($vars as $name => $value) {
            $text = str_replace(':' . $name, (string) $value, $text);
        }
        return $text;
    }

    private static function log(string $to, string $templateKey, string $status, ?string $error, ?int $shopId): void
    {
        try {
            Database::execute(
                'INSERT INTO mail_logs (shop_id, recipient, template_key, status, error_message)
                 VALUES (:shop_id, :recipient, :template_key, :status, :error)',
                [
                    'shop_id' => $shopId,
                    'recipient' => $to,
                    'template_key' => $templateKey,
                    'status' => $status,
                    'error' => $error,
                ]
            );
        } catch (Throwable) {
            error_log('Meme Studio mail log failed for ' . $to . ' / ' . $templateKey . ': ' . ($error ?? ''));
        }
    }
}
