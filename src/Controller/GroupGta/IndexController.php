<?php

declare(strict_types=1);

namespace App\Controller\GroupGta;

use App\Helper\GroupGtaHelper;
use App\Service\ReferenceListResponder;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|LoaderError|RuntimeError|SyntaxError
     */
    #[Route(path: '/group-gtas', name: 'group-gtas')]
    #[IsGranted(new Expression('is_granted("ROLE_ADMIN")'))]
    public function index(GroupGtaHelper $groupGtaHelper, ReferenceListResponder $referenceListResponder): Response
    {
        return $referenceListResponder->index($groupGtaHelper, 'ROLE_ADMIN');
    }
}
