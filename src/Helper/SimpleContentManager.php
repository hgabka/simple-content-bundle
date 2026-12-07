<?php

namespace Hgabka\SimpleContentBundle\Helper;

use Doctrine\Bundle\DoctrineBundle\Registry;
use Hgabka\SimpleContentBundle\Entity\SimpleContent;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use Symfony\Component\Cache\Adapter\FilesystemAdapter;

use function array_key_exists;
use function is_array;

class SimpleContentManager
{
    public const CACHE_KEY = 'simplecontent';

    /**
     * @var Registry
     */
    protected $doctrine;

    /** @var HgabkaUtils */
    protected $utils;

    /**
     * @var string
     */
    protected $cacheDir;

    /**
     * @var array
     */
    protected $settings;

    /**
     * @var null|FilesystemAdapter
     */
    protected $cache;

    /**
     * @var array
     */
    protected $types = [];

    /**
     * SettingsManager constructor.
     *
     * @param Registry $doctrine
     * @param          $cacheDir
     */
    public function __construct(Registry $doctrine, HgabkaUtils $utils, string $cacheDir)
    {
        $this->doctrine = $doctrine;
        $this->cacheDir = $cacheDir;
        $this->utils = $utils;
    }

    /**
     * Az összes beállítás lekérdezése a cache-ből.
     *
     * @return array
     */
    public function getCacheData()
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
     * @param string $name
     * @param mixed  $value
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
     * @param string $name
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

    public function deleteContentFromCache(SimpleContent $content): void
    {
        $this->removeFromCache($content->getName());
    }

    /**
     * Újraépíti a teljes cache-t az adatbázisból.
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

    public function clearCache(): void
    {
        $cache = $this->getCache();

        $cache->clear();
    }

    public function getLocales(): array
    {
        return $this->utils->getAvailableLocales();
    }

    public function getContent(string $name, array $params = [], ?string $locale = null): string
    {
        $locale = $this->utils->getCurrentLocale($locale);
        $cachedValue = $this->getCachedValue($name);

        if (is_array($cachedValue) && array_key_exists($locale, $cachedValue)) {
            return strtr($cachedValue[$locale], $params);
        }

        $content = $this->doctrine->getRepository(SimpleContent::class)->findOneBy(['name' => $name]);

        if (!$content) {
            return '';
        }

        $this->addContentToCache($content);

        return strtr($content->translate($locale)->getValue(), $params);
    }

    /**
     * @return FilesystemAdapter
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

    protected function getCachedValue(string $name)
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
