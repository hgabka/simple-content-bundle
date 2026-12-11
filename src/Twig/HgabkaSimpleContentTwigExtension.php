<?php

namespace Hgabka\SimpleContentBundle\Twig;

use Hgabka\SimpleContentBundle\Helper\SimpleContentManager;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

class HgabkaSimpleContentTwigExtension extends AbstractExtension
{
    /**
     * PublicTwigExtension constructor.
     */
    public function __construct(protected SimpleContentManager $contentManager)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_simple_content', $this->renderSimpleContent(...), ['is_safe' => ['html']]),
        ];
    }

    /**
     * @param array<string, string> $params
     */
    public function renderSimpleContent(string $name, array $params = [], ?string $locale = null): string
    {
        return $this->contentManager->getContent($name, $params, $locale);
    }
}
