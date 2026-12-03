<?php

declare(strict_types=1);

namespace App\Services\Interfaces;

use App\Models\ContactMessage;

interface IMailer
{
    public const ACCEPTED_BY_TRANSPORT = 'accepted_by_transport';
    public const STORED_FALLBACK = 'stored_fallback';
    public const UNCERTAIN = 'uncertain';
    public const FAILED = 'failed';

    /**
     * Attempts delivery or fallback persistence and returns a truthful outcome constant.
     * Transport acceptance does not guarantee recipient inbox delivery.
     */
    public function send(ContactMessage $message): string;
}
