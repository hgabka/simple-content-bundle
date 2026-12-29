<?php

namespace Hgabka\SimpleContentBundle\Tests\Controller;

use Hgabka\SimpleContentBundle\Controller\SimpleContentApiController;
use Hgabka\SimpleContentBundle\Helper\SimpleContentManager;
use Hgabka\UtilsBundle\Helper\HgabkaUtils;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @coversNothing
 */
class SimpleContentApiControllerTest extends TestCase
{
    public function testTheContentsOfALanguage(): void
    {
        $data = json_decode((string) $this->controller()->contents(Request::create('/'), 'en')->getContent(), true);

        $this->assertSame(['footer' => 'Footer', 'intro' => ''], $data['contents']);
    }

    public function testAnUnknownContentIsA404(): void
    {
        $this->expectException(NotFoundHttpException::class);

        $this->controller()->content(Request::create('/'), 'en', 'nope');
    }

    private function controller(): SimpleContentApiController
    {
        $manager = $this->createStub(SimpleContentManager::class);
        $manager->method('getCacheData')->willReturn(['intro' => ['hu' => 'Bevezető'], 'footer' => ['hu' => 'Lábléc', 'en' => 'Footer']]);

        return new SimpleContentApiController($manager, $this->utils());
    }

    private function utils(): HgabkaUtils
    {
        $utils = $this->createStub(HgabkaUtils::class);
        $utils->method('getAvailableLocales')->willReturn(['hu', 'en']);
        $utils->method('getDefaultLocale')->willReturn('hu');

        return $utils;
    }
}
