<?php

declare(strict_types=1);

namespace App\Controller\Weapon;

use App\Entity\Weapon;
use App\Helper\ConfigurationHelper;
use App\Helper\WeaponHelper;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\ExpressionLanguage\Expression;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class FilterController extends AbstractController
{
    /**
     * @throws DoctrineDBALException
     */
    #[Route(path: '/weapon/filter', name: 'filter_weapon')]
    #[IsGranted(new Expression('is_granted("ROLE_USER")'))]
    public function filter(ConfigurationHelper $configurationHelper, Request $request, WeaponHelper $weaponHelper): Response
    {
        if (!$this->isGranted(Weapon::PERMISSION_WEAPON_VIEW)) {
            return new JsonResponse(
                ['message' => ucfirst($configurationHelper->getTranslateLocale('you_are_not_allowed_to_access_this_page')), 'success' => false]
            );
        }

        $weaponHelper->saveFilter($request->query);

        $parameters = $weaponHelper->getParameters($weaponHelper->getFilter());

        return new JsonResponse(
            [
                'filter'    => $this->renderView('Weapon/_partial/filter.html.twig', $parameters),
                'filterTwo' => $this->renderView('Weapon/_partial/filter_two.html.twig', $parameters),
                'success'   => true,
                'summary'   => $this->renderView('_partial/summary.html.twig', ['entity' => 'weapons', 'summary' => $parameters['summary']]),
                'template'  => $this->renderView('Weapon/_partial/template.html.twig', $parameters),
                'weapons'   => $parameters['weapons']
            ]
        );
    }
}
