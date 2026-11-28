<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ContactMessage;
use App\Services\Interfaces\IMailer;
use Closure;
use Throwable;

/**
 * Hands messages to PHP mail() on hosting environments and verifies fallback persistence
 * before logging or reporting any stored outcome. Never claims guaranteed inbox delivery.
 */
final class NativeMailer implements IMailer
{
    private ?Closure $logger = null;

    public function __construct(
        private readonly string $recipient,
        private readonly MailFormatter $formatter,
        private readonly IMailer $fallback,
        private readonly ?Closure $transport = null,
    ) {
    }

    public function withLogger(Closure $logger): self
    {
        $clone = clone $this;
        $clone->logger = $logger;

        return $clone;
    }

    public function send(ContactMessage $message): string
    {
        $accepted = $this->dispatchPrimaryTransport($message);
        if ($accepted === null) {
            $this->log('Contact form: primary mail transport outcome uncertain; automatic retry skipped.');

            return self::UNCERTAIN;
        }
        if ($accepted) {
            return self::ACCEPTED_BY_TRANSPORT;
        }

        return $this->storeInFallback($message);
    }

    private function dispatchPrimaryTransport(ContactMessage $message): ?bool
    {
        try {
            $runner = $this->transport ?? static fn (string $to, string $subject, string $body, array $headers, string $params): bool => mail($to, $subject, $body, $headers, $params);
            $result = $runner(
                $this->recipient,
                $this->formatter->subject($message),
                $this->formatter->body($message),
                $this->formatter->headers($message),
                '-f' . $this->formatter->fromAddress(),
            );

            return is_bool($result) ? $result : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function storeInFallback(ContactMessage $message): string
    {
        $fallbackOutcome = $this->fallback->send($message);
        if ($fallbackOutcome === self::STORED_FALLBACK || $fallbackOutcome === self::ACCEPTED_BY_TRANSPORT) {
            $this->log('Contact form: primary mail transport returned false; message stored in private fallback.');

            return self::STORED_FALLBACK;
        }

        $this->log('Contact form: primary mail transport returned false and private fallback storage failed.');

        return self::FAILED;
    }

    private function log(string $entry): void
    {
        if ($this->logger !== null) {
            ($this->logger)($entry);

            return;
        }
        error_log($entry);
    }
}
