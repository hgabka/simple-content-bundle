<?php

namespace Hgabka\SimpleContentBundle\Admin;

use A2lix\TranslationFormBundle\Form\Type\TranslationsType;
use Hgabka\SimpleContentBundle\Entity\SimpleContent;
use Hgabka\SimpleContentBundle\Helper\SimpleContentManager;
use Hgabka\UtilsBundle\Form\WysiwygType;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use LogicException;
use Psr\Cache\InvalidArgumentException;
use RuntimeException;
use Sonata\AdminBundle\Admin\AbstractAdmin;
use Sonata\AdminBundle\Datagrid\DatagridMapper;
use Sonata\AdminBundle\Datagrid\ListMapper;
use Sonata\AdminBundle\Datagrid\ProxyQueryInterface;
use Sonata\AdminBundle\Filter\Model\FilterData;
use Sonata\AdminBundle\Form\FormMapper;
use Sonata\AdminBundle\Route\RouteCollectionInterface;
use Sonata\DoctrineORMAdminBundle\Datagrid\ProxyQuery;
use Sonata\DoctrineORMAdminBundle\Filter\CallbackFilter;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Validator\Constraints\GreaterThan;
use Symfony\Component\Validator\Constraints\NotBlank;

/**
 * @extends AbstractAdmin<SimpleContent>
 */
class SimpleContentAdmin extends AbstractAdmin
{
    protected ?SimpleContentManager $manager = null;

    protected ?Security $security = null;

    protected ?HgabkaUtils $utils = null;

    /** @var null|string * */
    protected ?string $editorMode = null;

    public function setManager(SimpleContentManager $manager): self
    {
        $this->manager = $manager;

        return $this;
    }

    public function setEditorMode(?string $editorMode): self
    {
        $this->editorMode = $editorMode;

        return $this;
    }

    public function setSecurity(Security $security): self
    {
        $this->security = $security;

        return $this;
    }

    public function setUtils(HgabkaUtils $utils): self
    {
        $this->utils = $utils;

        return $this;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function preRemove(object $object): void
    {
        $this->manager->deleteContentFromCache($object);
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws ParameterNotFoundException
     */
    public function postPersist(object $object): void
    {
        $this->manager->addContentToCache($object);
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws ParameterNotFoundException
     */
    public function postUpdate(object $object): void
    {
        $this->manager->addContentToCache($object);
    }

    /**
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     */
    public function toString(object $object): string
    {
        return (string) $object->translate($this->utils->getCurrentLocale())->getDescription();
    }

    protected function configureBatchActions(array $actions): array
    {
        return [];
    }

    protected function configureQuery(ProxyQueryInterface $query): ProxyQueryInterface
    {
        if ($query instanceof ProxyQuery) {
            $alias = current($query->getRootAliases());

            $query->leftJoin($alias . '.translations', 'tr');
        }

        return $query;
    }

    protected function configureRoutes(RouteCollectionInterface $collection): void
    {
        $collection->remove('export');
        $collection->add('downloadCss', $this->getRouterIdParameter() . '/downloadCss');
    }

    /**
     * @throws LogicException
     */
    protected function configureDatagridFilters(DatagridMapper $filter): void
    {
        $filter
            ->add('search', CallbackFilter::class, [
                'label' => 'hg_simple_content.label.search',
                'callback' => static function (ProxyQueryInterface $query, string $alias, string $field, FilterData $data) {
                    if (!$query instanceof ProxyQuery || !$data->hasValue() || empty($data->getValue())) {
                        return false;
                    }

                    $query
                        ->andWhere($alias . '.name LIKE :search OR tr.description LIKE :search')
                        ->setParameter('search', '%' . $data->getValue() . '%')
                    ;

                    return true;
                },
            ]);
    }

    /**
     * @throws LogicException
     */
    protected function configureListFields(ListMapper $list): void
    {
        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            $list
                ->add('name', null, [
                    'label' => 'hg_simple_content.label.name',
                ])
            ;
        }

        $list
            ->add('description', null, [
                'label' => 'hg_simple_content.label.description',
            ])
            ->add(ListMapper::NAME_ACTIONS, null, [
                'actions' => [
                    'edit' => [],
                    'delete' => [],
                ],
            ])
        ;
    }

    /**
     * @throws ParameterNotFoundException
     */
    protected function configureFormFields(FormMapper $form): void
    {
        if ($this->security->isGranted('ROLE_SUPER_ADMIN')) {
            $form
                ->add('name', TextType::class, [
                    'label' => 'hg_simple_content.label.name',
                    'required' => true,
                    'constraints' => new NotBlank(),
                ])
                ->add('css', TextareaType::class, [
                    'label' => 'hg_simple_content.label.css',
                    'required' => false,
                ])
                ->add('cssFiles', TextareaType::class, [
                    'label' => 'hg_simple_content.label.css_files',
                    'required' => false,
                ])
                ->add('width', IntegerType::class, [
                    'label' => 'hg_simple_content.label.width',
                    'required' => false,
                    'constraints' => new GreaterThan(50),
                ])
            ;
        }

        $config = [
            'allowedContent' => true,
            'extraAllowedContent' => '*[*](*){*}',
        ];

        $obj = $this->getSubject();
        if ($obj->getId()) {
            if ($obj->getWidth()) {
                $config['width'] = $obj->getWidth();
            }
            $css = $this->getCssFilesArray($obj);
            if (!empty($css)) {
                array_unshift($css, '/ckeditor/contents.css');
                $config['contentsCss'] = $css;
            }
        }
        $valueParams = [
            'child_type' => WysiwygType::class,
            'required' => false,
            'config' => $config,
            'label' => 'hg_simple_content.label.value',
        ];

        $editorMode = $this->editorMode;
        if (!empty($editorMode)) {
            $valueParams['attr'] = ['type' => $editorMode];
        }

        $form
            ->add('translations', TranslationsType::class, [
                'label' => false,
                'translatable_class' => SimpleContent::class,
                'enabled_locales' => $this->manager->getLocales(),
                'required' => false,
                'children_excluded' => '*',
                'children' => [
                    'description' => [
                        'label' => 'hg_simple_content.label.description',
                        'required' => false,
                        'child_type' => TextType::class,
                    ],
                    'value' => $valueParams,
                ],
            ]);
    }

    /**
     * Visszaadja tömbben a simplecontenthez rögzített css fájlokat.
     */
    /**
     * @return list<string>
     */
    protected function getCssFilesArray(SimpleContent $scc): array
    {
        $cssFiles = $scc->getCssFiles();
        $cssFiles = empty($cssFiles) ? [] : explode("\n", trim($cssFiles));
        $css = [];

        foreach ($cssFiles as $file) {
            $file = trim($file);
            if ('' === $file) {
                continue;
            }
            if ('/' === $file[0] || str_starts_with($file, 'http://') || str_starts_with($file, 'https://')) {
                $css[] = $file;
            }
        }

        // Ha szabály is van, akkor a downloadcss action url-je is kell
        $cssRules = $scc->getCss();
        if (!empty($cssRules)) {
            $css[] = $this->generateObjectUrl('downloadCss', $scc);
        }

        return $css;
    }
}
