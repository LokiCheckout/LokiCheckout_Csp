<?php declare(strict_types=1);

namespace LokiCheckout\Csp\Test\Integration\Layout;

use Magento\Framework\App\ObjectManager;
use Magento\Framework\View\DesignInterface;
use Magento\Framework\View\Element\Template;
use Magento\Framework\View\LayoutInterface;
use Magento\Framework\View\Result\Page;
use Magento\Framework\View\Result\PageFactory;
use Magento\TestFramework\Fixture\AppArea;
use Magento\TestFramework\Fixture\AppIsolation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[AppArea('frontend')]
class LumaLokiCheckoutLayoutTest extends TestCase
{
    #[AppIsolation(true)]
    public function testReplacesAlpineWithAlpineCspBuild(): void
    {
        $block = $this->loadLayout(['default', 'loki_base', 'luma_loki_checkout'])->getBlock('loki.alpinejs');

        $this->assertInstanceOf(Template::class, $block);
        $this->assertSame('LokiCheckout_Csp::alpine-csp.phtml', $block->getTemplate());
    }

    #[AppIsolation(true)]
    public function testKeepsLokiBaseAlpineOutsideLumaCheckout(): void
    {
        $block = $this->loadLayout(['default', 'loki_base'])->getBlock('loki.alpinejs');

        $this->assertInstanceOf(Template::class, $block);
        $this->assertSame('Loki_Base::script/alpine-csp.phtml', $block->getTemplate());
    }

    #[AppIsolation(true)]
    #[DataProvider('getKnockoutElementNames')]
    public function testRemovesKnockoutElements(string $name): void
    {
        $this->assertTrue(
            $this->loadLayout(['default', 'loki_base'])->hasElement($name),
            'Element "' . $name . '" should exist on a regular Luma page'
        );

        $this->assertFalse(
            $this->loadLayout(['default', 'loki_base', 'luma_loki_checkout'])->hasElement($name),
            'Element "' . $name . '" should be removed from the Luma checkout'
        );
    }

    public static function getKnockoutElementNames(): array
    {
        return [
            ['header'],
            ['customer'],
            ['catalog.compare.link'],
            ['compare-link-wrapper'],
            ['messages'],
            ['frontend-storage-manager'],
            ['customer.data.invalidation.rules'],
        ];
    }

    private function loadLayout(array $handles): LayoutInterface
    {
        $objectManager = ObjectManager::getInstance();
        $objectManager->get(DesignInterface::class)->setDesignTheme('Magento/luma', 'frontend');

        /** @var Page $page */
        $page = $objectManager->create(PageFactory::class)->create(true);
        $page->getConfig()->setPageLayout('1column');
        $page->addHandle($handles);

        $layout = $page->getLayout();
        $layout->getBlock('root');

        return $layout;
    }
}
