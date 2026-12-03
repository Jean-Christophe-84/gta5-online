<?php

declare(strict_types=1);

namespace App\Controller\TitleUpdate;

use App\Entity\TitleUpdate;
use App\Helper\TitleUpdateHelper;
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
    #[Route(path: '/title-updates', name: 'title-updates')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ReferenceListResponder $referenceListResponder, TitleUpdateHelper $titleUpdateHelper): Response
    {
        return $referenceListResponder->index($titleUpdateHelper, TitleUpdate::PERMISSION_TITLE_UPDATE_VIEW);
    }
}
