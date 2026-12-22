<?php

namespace Hgabka\SimpleContentBundle\Controller;

use Hgabka\SimpleContentBundle\Entity\SimpleContent;
use InvalidArgumentException;
use Sonata\AdminBundle\Controller\CRUDController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

use function strlen;

/**
 * @extends CRUDController<SimpleContent>
 */
class SimpleContentAdminController extends CRUDController
{
    /**
     * @throws InvalidArgumentException
     * @throws NotFoundHttpException
     */
    public function downloadCssAction(int|string $id): Response
    {
        $object = $this->admin->getObject($id);
        if (null === $object) {
            throw $this->createNotFoundException(sprintf('unable to find the object with id: %s', $id));
        }

        $this->admin->checkAccess('edit', $object);

        $content = (string) $object->getCss();
        $response = new Response();
        $response->setContent($content);
        $filename = 'simple-content-' . $object->getId() . '.css';

        $disposition = $response->headers->makeDisposition(
            ResponseHeaderBag::DISPOSITION_INLINE,
            $filename
        );

        $response->headers->set('Content-Disposition', $disposition);
        $response->headers->set('Content-Transfer-Encoding', 'binary');
        $response->headers->set('Pragma', 'public');
        $response->headers->set('Cache-Control', 'must-revalidate, post-check=0, pre-check=0');
        $response->headers->set('Content-type', 'text/css');
        $response->headers->set('Content-length', (string) strlen($content));

        return $response;
    }
}
