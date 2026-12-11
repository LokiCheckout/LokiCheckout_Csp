<?php declare(strict_types=1);

namespace LokiCheckout\Csp\Plugin;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Framework\View\Element\Template;
use Magento\Store\Model\ScopeInterface;
use Yireo\CspUtilities\Util\ReplaceInlineScripts;

class AddCspInlineScripts
{
    private readonly ReplaceInlineScripts $replaceInlineScripts;
    private readonly ScopeConfigInterface $scopeConfig;
    private readonly HttpRequest $request;

    public function __construct(
        ReplaceInlineScripts $replaceInlineScripts,
        ScopeConfigInterface $scopeConfig,
        HttpRequest $request
    ) {
        $this->replaceInlineScripts = $replaceInlineScripts;
        $this->scopeConfig = $scopeConfig;
        $this->request = $request;
    }

    public function afterToHtml(Template $block, $html): string
    {
        if (false === $this->isAllowedBlock($block)) {
            return (string)$html;
        }

        if (false === $this->isApplicable()) {
            return (string)$html;
        }

        return $this->replaceInlineScripts->replace((string)$html);
    }

    /**
     * Every script in the output of an allowed block receives a valid CSP nonce, so a block is only trusted when it
     * still renders its original template and has no child blocks whose output would be included as well
     */
    private function isAllowedBlock(Template $block): bool
    {
        $templates = $this->allowedBlocks()[(string)$block->getNameInLayout()] ?? [];
        if ($templates === []) {
            return false;
        }

        if (false === in_array((string)$block->getTemplate(), $templates, true)) {
            return false;
        }

        return $block->getChildNames() === [];
    }

    private function isApplicable(): bool
    {
        if ($this->request->getFullActionName() !== 'checkout_index_index') {
            return false;
        }

        return $this->scopeConfig->isSetFlag('loki_checkout/general/enable', ScopeInterface::SCOPE_STORE);
    }

    /**
     * Only add blocks here that render static, developer-authored scripts. Never add blocks that may contain
     * request, quote, customer or admin data (like the "messages" block), because every script in their
     * output receives a valid CSP nonce.
     *
     * @return array<string, string[]>
     */
    private function allowedBlocks(): array
    {
        return [
            'head.js' => ['Hyva_Theme::page/js/variables.phtml'],
            'head.hyva-scripts' => ['Hyva_Theme::page/js/hyva.phtml'],
            'init.external.scripts' => [
                'Hyva_Theme::page/js/init-external-scripts.phtml',
                'Hyva_Theme::page/js/init-external-scripts-user-interaction-bypass.phtml',
            ],
            'form-submit.set-uenc' => ['Hyva_Theme::page/js/set-uenc.phtml'],
            'script-private-content' => ['Hyva_Theme::page/js/private-content.phtml'],
            'script-cookies' => ['Hyva_Theme::page/js/cookies.phtml'],
        ];
    }
}
