<?php

namespace App\Controller\Property;

use App\Entity\Configuration;
use App\Entity\Property;
use App\Helper\ConfigurationHelper;
use App\Helper\PropertyHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class IndexController extends AbstractController
{
    /**
     * @throws DoctrineDBALException|Exception
     */
    #[Route(path: '/properties', name: 'properties')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function index(ConfigurationHelper $configurationHelper, EntityManagerInterface $entityManager, PropertyHelper $propertyHelper): Response
    {
        if (!$this->isGranted(Property::PERMISSION_PROPERTY_VIEW)) {
            throw new AccessDeniedHttpException(ucfirst($configurationHelper->getTranslateLocale("you_are_not_allowed_to_access_this_page")));
        }

        $propertyHelper->addMissingUserRows();

        $filter = $propertyHelper->getFilter();

        return $this->render(
            'Property/index.html.twig',
            array_merge(['configuration' => $entityManager->getRepository(Configuration::class)->find(1)], $propertyHelper->getParameters($filter))
        );
    }
}
