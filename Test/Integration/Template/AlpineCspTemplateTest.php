<?php declare(strict_types=1);

namespace LokiCheckout\Csp\Test\Integration\Template;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\Element\Text;
use Magento\Framework\View\LayoutInterface;
use Magento\TestFramework\Fixture\AppArea;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class AlpineCspTemplateTest extends TestCase
{
    private const SCRIPT_PATTERN = '#<script src="[^"]+/LokiCheckout_Csp/js/alpine-csp\.min\.js"( defer)?></script>#';

    protected function setUp(): void
    {
        ObjectManager::getInstance()->get(DesignInterface::class)->setDesignTheme('Magento/luma', 'frontend');
    }

    public function testRendersDeferredAlpineCspScript(): void
    {
        $html = $this->render($this->createLayout());

        $this->assertMatchesRegularExpression(self::SCRIPT_PATTERN, $html);
        $this->assertStringContainsString('alpine-csp.min.js" defer></script>', $html);
    }

    public function testRespectsDisabledDeferArgument(): void
    {
        $html = $this->render($this->createLayout(), ['defer' => false]);

        $this->assertMatchesRegularExpression(self::SCRIPT_PATTERN, $html);
        $this->assertStringNotContainsString(' defer', $html);
    }

    public function testRendersChildBlocks(): void
    {
        $layout = $this->createLayout();
        $block = $this->createBlock($layout);
        $child = $layout->createBlock(Text::class, 'loki.alpinejs.test-child');
        assert($child instanceof Text);
        $child->setText('<script src="alpine-plugin.js" defer></script>');
        $layout->setChild('loki.alpinejs', 'loki.alpinejs.test-child', 'test-child');

        $html = (string)$block->toHtml();

        $this->assertMatchesRegularExpression(self::SCRIPT_PATTERN, $html);
        $this->assertLessThan(
            strpos($html, 'alpine-csp.min.js'),
            strpos($html, 'alpine-plugin.js'),
            'Child blocks should be rendered before Alpine'
        );
    }

    public function testRendersNothingWhenAlpineLoaderIsPresent(): void
    {
        $layout = $this->createLayout();
        $layout->createBlock(Template::class, 'alpine-js.loader');

        $this->assertSame('', trim($this->render($layout), " \f\n\r\t\v\x00"));
    }

    private function render(LayoutInterface $layout, array $data = []): string
    {
        return (string)$this->createBlock($layout, $data)->toHtml();
    }

    private function createBlock(LayoutInterface $layout, array $data = []): Template
    {
        $data['template'] = 'LokiCheckout_Csp::alpine-csp.phtml';

        $block = $layout->createBlock(Template::class, 'loki.alpinejs', ['data' => $data]);
        assert($block instanceof Template);

        return $block;
    }

    private function createLayout(): LayoutInterface
    {
        return ObjectManager::getInstance()->create(LayoutInterface::class);
    }
}
