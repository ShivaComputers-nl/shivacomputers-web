<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\Language;
use App\Enums\Page;
use App\Framework\Request;
use App\Framework\Response;
use App\Framework\Translator;
use App\Framework\View;
use App\Models\ContactResult;
use App\Services\ContactFormService;
use App\Services\Interfaces\IContactFormService;
use App\ViewModels\PageViewModelFactory;

final class ContactController extends Controller
{
    private const FIELDS = ['name', 'email', 'phone', 'message', ContactFormService::HONEYPOT_FIELD, 'form_token'];

    public function __construct(
        View $view,
        PageViewModelFactory $pages,
        Translator $translator,
        private readonly IContactFormService $contactForm,
    ) {
        parent::__construct($view, $pages, $translator);
    }

    // GET: /{language}/contact
    public function index(Language $language, Request $request): Response
    {
        $sent = ($request->query['sent'] ?? '') === '1';
        $stored = !$sent && ($request->query['stored'] ?? '') === '1';

        return $this->showForm($language, ['sent' => $sent, 'stored' => $stored]);
    }

    // POST: /{language}/contact
    public function submit(Language $language, Request $request): Response
    {
        $input = $this->extractFields($request);
        $result = $this->contactForm->submit($input, $request->ip, $language);
        $redirect = $this->redirectOutcome($language, $result);
        if ($redirect !== null) {
            return $redirect;
        }

        [$status, $alert] = $this->mapErrorOutcome($result->status);

        return $this->showForm($language, ['old' => $input, 'errors' => $result->errors, 'alert' => $alert], $status);
    }

    /** @return array<string, string> */
    private function extractFields(Request $request): array
    {
        $input = [];
        foreach (self::FIELDS as $field) {
            $input[$field] = $request->input($field);
        }

        return $input;
    }

    private function redirectOutcome(Language $language, ContactResult $result): ?Response
    {
        if ($result->isSent() || $result->isHoneypot()) {
            return Response::redirect(Page::Contact->path($language) . '?sent=1#contact-form', 303);
        }
        if ($result->isStoredFallback()) {
            return Response::redirect(Page::Contact->path($language) . '?stored=1#contact-form', 303);
        }

        return null;
    }

    /** @return array{0: int, 1: string} */
    private function mapErrorOutcome(string $status): array
    {
        return match ($status) {
            ContactResult::INVALID => [422, 'contact.error.summary'],
            ContactResult::INVALID_TOKEN => [422, 'contact.error.invalid_token'],
            ContactResult::TOO_FAST => [422, 'contact.error.too_fast'],
            ContactResult::EXPIRED => [422, 'contact.error.expired'],
            ContactResult::TOO_MANY => [429, 'contact.error.too_many'],
            ContactResult::UNAVAILABLE => [503, 'contact.error.unavailable'],
            ContactResult::UNCERTAIN => [503, 'contact.error.uncertain'],
            default => [503, 'contact.error.failed'],
        };
    }

    /** @param array<string, mixed> $state */
    private function showForm(Language $language, array $state = [], int $status = 200): Response
    {
        return $this->render($language, Page::Contact, [
            'form' => [
                'token' => $this->contactForm->token(),
                'sent' => (bool) ($state['sent'] ?? false),
                'stored' => (bool) ($state['stored'] ?? false),
                'old' => is_array($state['old'] ?? null) ? $state['old'] : [],
                'errors' => is_array($state['errors'] ?? null) ? $state['errors'] : [],
                'alert' => is_string($state['alert'] ?? null) ? $state['alert'] : null,
                'honeypot' => ContactFormService::HONEYPOT_FIELD,
            ],
        ], $status);
    }
}
