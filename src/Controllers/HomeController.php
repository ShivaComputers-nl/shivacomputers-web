<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Enums\Language;
use App\Enums\Page;
use App\Framework\Response;

final class HomeController extends Controller
{
    // GET: /
    public function redirectToDefaultLanguage(): Response
    {
        return Response::redirect(Page::Home->path(Language::DEFAULT));
    }

    // GET: /{language}
    public function index(Language $language): Response
    {
        return $this->render($language, Page::Home);
    }
}
