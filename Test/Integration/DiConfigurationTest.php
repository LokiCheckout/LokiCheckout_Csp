<?php declare(strict_types=1);

namespace LokiCheckout\Csp\Test\Integration;

use LokiCheckout\Csp\Plugin\AddCspInlineScripts;
use LokiCheckout\Csp\Plugin\EnableCspConfigPlugin;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ObjectManager;
use Magento\Framework\App\Request\Http\Proxy as HttpRequestProxy;
use Magento\Framework\ObjectManager\Config\Reader\Dom as DiConfigReader;
use Magento\Framework\View\Element\Template;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DiConfigurationTest extends TestCase
{
    #[DataProvider('getPluginData')]
    public function testPluginIsOnlyRegisteredInFrontend(string $type, string $name, string $instance): void
    {
        $frontendConfig = $this->readDiConfig('frontend');
        $this->assertSame($instance, $frontendConfig[$type]['plugins'][$name]['instance'] ?? null);

        foreach (['global', 'adminhtml', 'webapi_rest', 'graphql'] as $scope) {
            $config = $this->readDiConfig($scope);
            $this->assertArrayNotHasKey($name, $config[$type]['plugins'] ?? [], 'Plugin "' . $name . '" in ' . $scope);
        }
    }

    public static function getPluginData(): array
    {
        return [
            [Template::class, 'LokiCheckout_Csp::addCspInlineScripts', AddCspInlineScripts::class],
            [ScopeConfigInterface::class, 'LokiCheckout_Csp::enableCspConfig', EnableCspConfigPlugin::class],
        ];
    }

    public function testConfigPluginReceivesRequestProxy(): void
    {
        $arguments = $this->readDiConfig('frontend')[EnableCspConfigPlugin::class]['arguments'] ?? [];

        $this->assertSame(HttpRequestProxy::class, $arguments['request']['instance'] ?? null);
    }

    private function readDiConfig(string $scope): array
    {
        return ObjectManager::getInstance()->get(DiConfigReader::class)->read($scope);
    }
}
