<?php

namespace Hgabka\SimpleContentBundle\Twig;

use Hgabka\SimpleContentBundle\Helper\SimpleContentManager;
use Psr\Cache\InvalidArgumentException;
use RuntimeException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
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
     *
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     * @throws ServiceNotFoundException
     * @throws InvalidArgumentException
     */
    public function renderSimpleContent(string $name, array $params = [], ?string $locale = null): string
    {
        return $this->contentManager->getContent($name, $params, $locale);
    }
}
