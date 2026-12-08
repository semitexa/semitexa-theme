<?php

declare(strict_types=1);

namespace Semitexa\Theme\Tests\Unit\Twig;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Semitexa\Core\Server\ShadowHosts;
use Semitexa\Core\Support\CoroutineLocal;
use Semitexa\Ssr\Application\Service\Asset\ShadowAssetPaths;
use Semitexa\Theme\Application\Service\Runtime\ThemeContextStore;
use Semitexa\Theme\Application\Service\Twig\ThemeTwigExtension;
use Semitexa\Theme\Domain\Model\ThemeAssignment;

/**
 * On a shadow host the skin's tokens.css and the theme's own files are linked
 * at semitexa/ssr's neutral paths: `/assets/skins/default/tokens.css` was the
 * one framework URL left on the demo home there (tk-shadow-ssr-plain-render).
 */
final class ThemeUrlsOnShadowHostTest extends TestCase
{
    private string|false $previousSecret = false;

    private ?ThemeAssignment $previousAssignment = null;

    /** ShadowHosts' coroutine-local entry; only it is cleared and put back. */
    private const SHADOW_HOST_KEY = 'semitexa.shadow_host';

    private mixed $previousShadowHost = null;

    protected function setUp(): void
    {
        $this->previousSecret = getenv('APP_SECRET');
        putenv('APP_SECRET=theme-shadow-test-secret-0123456789abcdef');
        $this->previousAssignment = ThemeContextStore::getOrNull();
        ShadowAssetPaths::reset();
        $this->previousShadowHost = CoroutineLocal::get(self::SHADOW_HOST_KEY);
        CoroutineLocal::set(self::SHADOW_HOST_KEY, null);
        ThemeContextStore::set(new ThemeAssignment(
            theme: 'theme-sky',
            skin: 'default',
            layoutNamespace: 'project-layouts-theme-sky',
            skinCssUrl: '/assets/skins/default/tokens.css',
            assetBasePath: '/assets/theme-sky/',
            matchedRuleIdx: 7,
            matchedRuleLabel: 'default',
        ));
    }

    protected function tearDown(): void
    {
        CoroutineLocal::set(self::SHADOW_HOST_KEY, $this->previousShadowHost);
        ThemeContextStore::reset();
        if ($this->previousAssignment !== null) {
            ThemeContextStore::set($this->previousAssignment);
        }
        ShadowAssetPaths::reset();
        $this->previousSecret === false ? putenv('APP_SECRET') : putenv('APP_SECRET=' . $this->previousSecret);
    }

    #[Test]
    public function another_host_keeps_the_module_paths(): void
    {
        $twig = new ThemeTwigExtension();

        self::assertSame('/assets/skins/default/tokens.css', $twig->skinCss());
        self::assertSame('/assets/theme-sky/img/logo.svg', $twig->asset('img/logo.svg'));
    }

    #[Test]
    public function a_shadow_host_links_the_skin_and_the_theme_files_by_neutral_paths(): void
    {
        ShadowHosts::enter('landing.test');
        $twig = new ThemeTwigExtension();

        self::assertSame('/_/' . ShadowAssetPaths::id('skins') . '/default/tokens.css', $twig->skinCss());
        self::assertSame('/_/' . ShadowAssetPaths::id('theme-sky') . '/img/logo.svg', $twig->asset('img/logo.svg'));
        $info = $twig->info();
        self::assertIsString($info['skin_css_url']);
        self::assertIsString($info['asset_base_path']);
        self::assertStringStartsWith('/_/', $info['skin_css_url']);
        self::assertStringStartsWith('/_/', $info['asset_base_path']);
    }
}
