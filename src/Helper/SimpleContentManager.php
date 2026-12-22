<?php

namespace Hgabka\SimpleContentBundle\Helper;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SimpleContentBundle\Entity\SimpleContent;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Psr\Cache\InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceCircularReferenceException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;

use function array_key_exists;
use function is_array;

class SimpleContentManager
{
    public const string CACHE_KEY = 'simplecontent';

    /** @var null|array<string, array<string, null|string>> */
    protected ?array $settings = null;

    protected ?FilesystemAdapter $cache = null;

    /** @var array<string, mixed> */
    protected array $types = [];

    /**
     * SettingsManager constructor.
     */
    public function __construct(
        protected Registry $doctrine,
        protected HgabkaUtils $utils,
        protected string $cacheDir,
    ) {
    }

    /**
     * Az összes beállítás lekérdezése a cache-ből.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws ParameterNotFoundException
     *
     * @return array<string, array<string, null|string>>
     */
    public function getCacheData(): array
    {
        $cache = $this->getCache();
        if (!$cache->hasItem(self::CACHE_KEY)) {
            return $this->regenerateCache();
        }

        return $cache->getItem(self::CACHE_KEY)->get() ?? [];
    }

    /**
     * Beállítás hozzáadása a cache-hez.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws ParameterNotFoundException
     */
    public function addContentToCache(SimpleContent $simpleContent): bool
    {
        $cache = $this->getCache();
        if ($cache->hasItem(self::CACHE_KEY)) {
            $item = $cache->getItem(self::CACHE_KEY);

            $data = $item->get() ?? [];
            $value = [];
            foreach ($this->getLocales() as $locale) {
                $value[$locale] = $simpleContent->translate($locale)->getValue();
            }
            $data[$simpleContent->getName()] = $value;

            $item->set($data);

            return $cache->save($item);
        }

        return true;
    }

    /**
     * Beállítás törlése a cache-ből.
     *
     * @throws InvalidArgumentException
     */
    public function removeFromCache(?string $name): bool
    {
        $cache = $this->getCache();
        if ($cache->hasItem(self::CACHE_KEY)) {
            $item = $cache->getItem(self::CACHE_KEY);
            $data = $item->get() ?? [];
            if (array_key_exists($name, $data)) {
                unset($data[$name]);
            }
            $item->set($data);

            return $cache->save($item);
        }

        return true;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function deleteContentFromCache(SimpleContent $content): void
    {
        $this->removeFromCache($content->getName());
    }

    /**
     * Újraépíti a teljes cache-t az adatbázisból.
     */
    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     * @throws ParameterNotFoundException
     *
     * @return array<string, array<string, null|string>>
     */
    public function regenerateCache(): array
    {
        $this->clearCache();

        $data = [];
        foreach ($this->doctrine->getRepository(SimpleContent::class)->findAll() as $content) {
            $value = [];
            foreach ($this->getLocales() as $locale) {
                $value[$locale] = $content->translate($locale)->getValue();
            }
            $data[$content->getName()] = $value;
        }

        $item = $this->getCache()->getItem(self::CACHE_KEY);
        $item->set($data);
        $this->getCache()->save($item);

        return $data;
    }

    /**
     * @throws InvalidArgumentException
     */
    public function clearCache(): void
    {
        $cache = $this->getCache();

        $cache->clear();
    }

    /**
     * @throws ParameterNotFoundException
     *
     * @return array<string>
     */
    public function getLocales(): array
    {
        return $this->utils->getAvailableLocales();
    }

    /**
     * @param array<string, string> $params
     *
     * @throws ParameterNotFoundException
     * @throws RuntimeException
     * @throws ServiceCircularReferenceException
     * @throws ServiceNotFoundException
     * @throws InvalidArgumentException
     */
    public function getContent(string $name, array $params = [], ?string $locale = null): string
    {
        $locale = $this->utils->getCurrentLocale($locale);
        $cachedValue = $this->getCachedValue($name);

        if (is_array($cachedValue) && array_key_exists($locale, $cachedValue)) {
            return strtr((string) $cachedValue[$locale], $params);
        }

        $content = $this->doctrine->getRepository(SimpleContent::class)->findOneBy(['name' => $name]);

        if (!$content) {
            return '';
        }

        $this->addContentToCache($content);

        return strtr((string) $content->translate($locale)->getValue(), $params);
    }

    /**
     * @throws InvalidArgumentException
     */
    protected function getCache(): ?FilesystemAdapter
    {
        if (null === $this->cache) {
            $this->cache = new FilesystemAdapter(self::CACHE_KEY, 0, $this->cacheDir);
            if (!$this->cache->hasItem(self::CACHE_KEY)) {
                $item = $this->cache->getItem(self::CACHE_KEY);
                $item->set([]);
                $this->cache->save($item);
            }
        }

        return $this->cache;
    }

    /**
     * @throws InvalidArgumentException
     *
     * @return null|array<string, null|string>
     */
    protected function getCachedValue(string $name): ?array
    {
        $cache = $this->getCache();
        if ($cache->hasItem(self::CACHE_KEY)) {
            $item = $cache->getItem(self::CACHE_KEY);
            $data = $item->get() ?? [];

            return $data[$name] ?? null;
        }

        return null;
    }
}
