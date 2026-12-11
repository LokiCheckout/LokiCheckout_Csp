<?php declare(strict_types=1);

namespace LokiCheckout\Csp\Test\Unit\Plugin;

use LokiCheckout\Csp\Plugin\AddCspInlineScripts;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yireo\CspUtilities\Util\ReplaceInlineScripts;

class AddCspInlineScriptsTest extends TestCase
{
    private const HTML = '<script>console.log(1)</script>';
    private const TEMPLATES = [
        'head.js' => 'Hyva_Theme::page/js/variables.phtml',
        'head.hyva-scripts' => 'Hyva_Theme::page/js/hyva.phtml',
        'init.external.scripts' => 'Hyva_Theme::page/js/init-external-scripts.phtml',
        'form-submit.set-uenc' => 'Hyva_Theme::page/js/set-uenc.phtml',
        'script-private-content' => 'Hyva_Theme::page/js/private-content.phtml',
        'script-cookies' => 'Hyva_Theme::page/js/cookies.phtml',
        'script-alpine-js' => 'Hyva_Theme::page/js/alpinejs.phtml',
    ];

    public function testAddsNoncesToAllowedBlockInCheckout(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, true);
        $this->assertSame('replaced', $plugin->afterToHtml($this->getBlock('head.js'), self::HTML));
    }

    #[DataProvider('getAllowedBlockNames')]
    public function testAddsNoncesToEveryAllowedBlock(string $name): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, true);
        $this->assertSame('replaced', $plugin->afterToHtml($this->getBlock($name), self::HTML));
    }

    public static function getAllowedBlockNames(): array
    {
        return [
            ['head.js'],
            ['head.hyva-scripts'],
            ['init.external.scripts'],
            ['form-submit.set-uenc'],
            ['script-private-content'],
            ['script-cookies'],
        ];
    }

    #[DataProvider('getRemovedBlockNames')]
    public function testSkipsBlocksRemovedFromAllowlist(string $name): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock($name), self::HTML));
    }

    public static function getRemovedBlockNames(): array
    {
        return [
            ['script-alpine-js'],
            ['head.intersection-observer-polyfill'],
            ['mobile-safari-bug-workaround'],
        ];
    }

    public function testAddsNoncesToAlternativeTemplateOfAllowedBlock(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, true);
        $block = $this->getBlock(
            'init.external.scripts',
            'Hyva_Theme::page/js/init-external-scripts-user-interaction-bypass.phtml'
        );
        $this->assertSame('replaced', $plugin->afterToHtml($block, self::HTML));
    }

    public function testSkipsAllowedBlockWithOtherTemplate(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $block = $this->getBlock('head.js', 'Vendor_Module::injected.phtml');
        $this->assertSame(self::HTML, $plugin->afterToHtml($block, self::HTML));
    }

    public function testSkipsAllowedBlockWithoutTemplate(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $block = $this->getBlock('head.js', '');
        $this->assertSame(self::HTML, $plugin->afterToHtml($block, self::HTML));
    }

    public function testSkipsAllowedBlockWithChildBlocks(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $block = $this->getBlock('head.js', null, ['injected.child']);
        $this->assertSame(self::HTML, $plugin->afterToHtml($block, self::HTML));
    }

    #[DataProvider('getProductPageBlockNames')]
    public function testSkipsProductPageBlocks(string $name): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock($name), self::HTML));
    }

    public static function getProductPageBlockNames(): array
    {
        return [
            ['product.info.options.configurable.js'],
            ['product.info.options.swatch.js'],
        ];
    }

    public function testReadsEnabledFlagOfStoreScope(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->once())
            ->method('isSetFlag')
            ->with('loki_checkout/general/enable', ScopeInterface::SCOPE_STORE)
            ->willReturn(true);

        $request = $this->createStub(HttpRequest::class);
        $request->method('getFullActionName')->willReturn('checkout_index_index');

        $replaceInlineScripts = $this->createStub(ReplaceInlineScripts::class);
        $replaceInlineScripts->method('replace')->willReturn('replaced');

        $plugin = new AddCspInlineScripts($replaceInlineScripts, $scopeConfig, $request);
        $this->assertSame('replaced', $plugin->afterToHtml($this->getBlock('head.js'), self::HTML));
    }

    public function testDoesNotReadRequestOrConfigForOtherBlocks(): void
    {
        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->expects($this->never())->method('isSetFlag');

        $request = $this->createMock(HttpRequest::class);
        $request->expects($this->never())->method('getFullActionName');

        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->expects($this->never())->method('replace');

        $plugin = new AddCspInlineScripts($replaceInlineScripts, $scopeConfig, $request);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock('content'), self::HTML));
    }

    public function testCastsNullHtmlOfAllowedBlockToString(): void
    {
        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->expects($this->once())->method('replace')->with('')->willReturn('');

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn(true);

        $request = $this->createStub(HttpRequest::class);
        $request->method('getFullActionName')->willReturn('checkout_index_index');

        $plugin = new AddCspInlineScripts($replaceInlineScripts, $scopeConfig, $request);
        $this->assertSame('', $plugin->afterToHtml($this->getBlock('head.js'), null));
    }

    public function testSkipsMessagesBlock(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock('messages'), self::HTML));
    }

    public function testSkipsNonCheckoutPages(): void
    {
        $plugin = $this->getPlugin('catalog_product_view', true, false);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock('head.js'), self::HTML));
    }

    public function testSkipsWhenLokiCheckoutIsDisabled(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', false, false);
        $this->assertSame(self::HTML, $plugin->afterToHtml($this->getBlock('head.js'), self::HTML));
    }

    public function testReturnsStringForNullHtmlOfOtherBlocks(): void
    {
        $plugin = $this->getPlugin('checkout_index_index', true, false);
        $this->assertSame('', $plugin->afterToHtml($this->getBlock('messages'), null));
    }

    private function getPlugin(string $fullActionName, bool $enabled, bool $expectReplace): AddCspInlineScripts
    {
        $replaceInlineScripts = $this->createMock(ReplaceInlineScripts::class);
        $replaceInlineScripts->expects($expectReplace ? $this->once() : $this->never())
            ->method('replace')
            ->willReturn('replaced');

        $scopeConfig = $this->createStub(ScopeConfigInterface::class);
        $scopeConfig->method('isSetFlag')->willReturn($enabled);

        $request = $this->createStub(HttpRequest::class);
        $request->method('getFullActionName')->willReturn($fullActionName);

        return new AddCspInlineScripts($replaceInlineScripts, $scopeConfig, $request);
    }

    private function getBlock(string $name, ?string $template = null, array $childNames = []): Template
    {
        $block = $this->createStub(Template::class);
        $block->method('getNameInLayout')->willReturn($name);
        $block->method('getTemplate')->willReturn($template ?? self::TEMPLATES[$name] ?? 'Vendor_Module::block.phtml');
        $block->method('getChildNames')->willReturn($childNames);

        return $block;
    }
}
