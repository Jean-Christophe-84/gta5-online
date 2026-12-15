<?php

declare(strict_types=1);

namespace App\Controller\BountyTarget;

use App\Entity\BountyTarget;
use App\Helper\BountyTargetHelper;
use App\Helper\ConfigurationHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/bounty-targets', name: 'bounty-targets')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(BountyTargetHelper $bountyTargetHelper, ConfigurationHelper $configurationHelper): Response
    {
        if (!$this->isGranted(BountyTarget::PERMISSION_BOUNTY_TARGET_VIEW)) {
            throw new AccessDeniedHttpException(ucfirst($configurationHelper->getTranslateLocale("you_are_not_allowed_to_access_this_page")));
        }

        $bountyTargetHelper->addMissingUserRows();

        return $this->render('BountyTarget/index.html.twig', $bountyTargetHelper->getParameters($bountyTargetHelper->getFilter()));
    }
}
