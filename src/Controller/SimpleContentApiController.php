<?php

namespace Hgabka\SimpleContentBundle\Controller;

use Hgabka\SimpleContentBundle\Helper\SimpleContentManager;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\EventListener\AbstractSessionListener;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Read-only JSON API of the simple contents (for headless frontends).
 *
 * Opt-in: import "@HgabkaSimpleContentBundle/Resources/config/routing_api.yaml" with the prefix you want (e.g. /api/v1).
 * Every content is given: the values as they are stored, without replaced parameters.
 */
#[AsController]
readonly class SimpleContentApiController
{
    private const int CACHE_MAX_AGE = 300;

    public function __construct(
        private SimpleContentManager $manager,
        private HgabkaUtils $utils,
    ) {
    }

    /**
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     */
    #[Route('/contents/{locale}', name: 'hgabka_simplecontent_api_contents', options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function contents(Request $request, string $locale): JsonResponse
    {
        $this->assertLocale($request, $locale);

        $contents = [];
        foreach ($this->manager->getCacheData() as $name => $values) {
            $contents[$name] = (string) ($values[$locale] ?? '');
        }
        ksort($contents);

        return $this->respond($request, ['locale' => $locale, 'contents' => [] === $contents ? (object) [] : $contents]);
    }

    /**
     * @throws NotFoundHttpException
     * @throws InvalidArgumentException
     * @throws \Psr\Cache\InvalidArgumentException
     */
    #[Route('/contents/{locale}/{name}', name: 'hgabka_simplecontent_api_content', requirements: ['name' => '.+'], options: ['i18n' => false], defaults: ['_format' => 'json'], methods: ['GET'])]
    public function content(Request $request, string $locale, string $name): JsonResponse
    {
        $this->assertLocale($request, $locale);

        $data = $this->manager->getCacheData();
        if (!array_key_exists($name, $data)) {
            throw new NotFoundHttpException('No content: ' . $name);
        }

        return $this->respond($request, ['locale' => $locale, 'name' => $name, 'value' => (string) ($data[$name][$locale] ?? '')]);
    }

    /**
     * @throws NotFoundHttpException
     */
    private function assertLocale(Request $request, string $locale): void
    {
        if (!in_array($locale, $this->utils->getAvailableLocales(), true)) {
            throw new NotFoundHttpException('Locale not enabled: ' . $locale);
        }

        $request->setLocale($locale);
    }

    /**
     * Same for everybody and never part of a session: cacheable, validated by the ETag.
     *
     * @param array<string, mixed> $data
     *
     * @throws InvalidArgumentException
     */
    private function respond(Request $request, array $data): JsonResponse
    {
        $response = new JsonResponse($data);
        $response->headers->set(AbstractSessionListener::NO_AUTO_CACHE_CONTROL_HEADER, 'true');
        $response->setPublic();
        $response->setMaxAge(self::CACHE_MAX_AGE);
        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
