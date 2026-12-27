<?php

namespace Hgabka\SimpleContentBundle\DependencyInjection;

use Exception;
use Hgabka\SimpleContentBundle\Api\SimpleContentApiDescription;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaSimpleContentExtension extends Extension
{
    /**
     * {@inheritdoc}
     */
    /**
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('hgabka_simple_content.editor_mode', $config['editor_mode']);

        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        // the endpoints in the OpenAPI description of the node bundle (8.23)
        if (interface_exists('Hgabka\\NodeBundle\\Api\\OpenApi\\OpenApiProviderInterface')) {
            $container->register(SimpleContentApiDescription::class)->addTag('hgabka_node.openapi_provider');
        }
    }
}
