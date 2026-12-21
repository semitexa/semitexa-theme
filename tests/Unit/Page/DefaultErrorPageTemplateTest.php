<?php

declare(strict_types=1);

namespace Semitexa\Theme\Tests\Unit\Page;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

/**
 * Semitexa Cloud, 2026-12-21: a live site with no error.404 of its own showed
 * its visitors the developer's page: a "Default SSR Error Page" badge, a
 * sentence about matching a route, and a table of the request.
 *
 * The variables are the ones semitexa/ssr's DefaultErrorPageResource sets:
 * `homeHref` outside APP_DEBUG, the badge and the request with it on.
 */
final class DefaultErrorPageTemplateTest extends TestCase
{
    public function test_a_visitor_sees_plain_words_and_a_link_home(): void
    {
        $body = $this->body([
            'statusCode' => 404,
            'reasonPhrase' => 'Not Found',
            'headline' => 'Page not found',
            'summary' => 'This page does not exist. It may have been moved, or the address may have a typo.',
            'homeHref' => '/',
            'homeLabel' => 'Go to the home page',
        ]);

        self::assertSame(
            '<div class="shell"> <article class="card">'
            . ' <section class="hero">'
            . ' <h1 class="headline">Page not found</h1>'
            . ' <p class="summary">This page does not exist. It may have been moved, or the address may have a typo.</p>'
            . ' </section>'
            . ' <section class="panel"> <a href="/">Go to the home page</a> </section>'
            . ' </article> </div>',
            $body,
        );
    }

    public function test_the_developer_page_is_the_one_it_was(): void
    {
        $body = $this->body([
            'statusCode' => 404,
            'reasonPhrase' => 'Not Found',
            'eyebrow' => 'Default SSR Error Page',
            'headline' => 'The page you requested does not exist.',
            'summary' => 'Semitexa could not match this browser request to an application route.',
            'requestDetails' => ['Method' => 'GET', 'Path' => '/missing'],
            'debugDetails' => null,
        ]);

        self::assertSame(
            '<div class="shell"> <article class="card">'
            . ' <section class="hero">'
            . ' <div class="eyebrow">Default SSR Error Page</div>'
            . ' <h1 class="headline">The page you requested does not exist.</h1>'
            . ' <p class="summary">Semitexa could not match this browser request to an application route.</p>'
            . ' </section>'
            . ' <section class="grid">'
            . ' <div class="panel"> <p class="section-title">HTTP Status</p>'
            . ' <div class="code"> <div class="code-number">404</div> <div class="code-text">Not Found</div> </div>'
            . ' </div>'
            . ' <div class="panel"> <p class="section-title">Request</p>'
            . ' <div class="request-list">'
            . ' <div class="request-item"> <div class="request-key">Method</div> <div class="request-value">GET</div> </div>'
            . ' <div class="request-item"> <div class="request-key">Path</div> <div class="request-value">/missing</div> </div>'
            . ' </div> </div>'
            . ' </section>'
            . ' </article> </div>',
            $body,
        );
    }

    public function test_a_page_given_nothing_keeps_the_developer_layout(): void
    {
        // What a project's own resource on this template, or an older
        // semitexa/ssr, renders: it never heard of homeHref.
        $body = $this->body([]);

        self::assertStringContainsString('<div class="eyebrow">Semitexa SSR</div>', $body);
        self::assertStringContainsString('<div class="code-number">500</div>', $body);
        self::assertSame(0, substr_count($body, '<a '));
    }

    /**
     * The page between <body> and its scripts, whitespace runs folded to one space.
     *
     * @param array<string, mixed> $context
     */
    private function body(array $context): string
    {
        // No compiled cache: a stale compiled template passes for the edited one.
        $twig = new Environment(
            new FilesystemLoader(__DIR__ . '/../../../src/Application/View/templates'),
            ['cache' => false, 'autoescape' => 'html', 'strict_variables' => false],
        );
        foreach (['page_title', 'meta', 'semantic_head', 'asset_head', 'asset_body'] as $function) {
            $twig->addFunction(new TwigFunction($function, static fn (): string => ''));
        }

        $html = $twig->render('pages/error-page.html.twig', $context);
        self::assertSame(1, preg_match('~<body>(.*)</body>~s', $html, $m));

        return trim((string) preg_replace('/\s+/', ' ', $m[1]));
    }
}
