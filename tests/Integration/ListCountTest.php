<?php

declare(strict_types=1);

namespace App\Tests\Integration;

use App\Helper\PropertyHelper;
use App\Helper\VehicleHelper;
use App\Helper\WeaponHelper;
use App\Repository\PropertyListRepository;
use App\Repository\VehicleListRepository;
use App\Repository\WeaponListRepository;
use Doctrine\DBAL\Exception as DoctrineDBALException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class ListCountTest extends KernelTestCase
{
    private const int LOCALE_ID = 1;

    private const int USER_ID = 1;

    /**
     * @return iterable<string, list<class-string>>
     */
    public static function listProvider(): iterable
    {
        yield 'propriétés' => [PropertyHelper::class, PropertyListRepository::class];
        yield 'véhicules' => [VehicleHelper::class, VehicleListRepository::class];
        yield 'armes' => [WeaponHelper::class, WeaponListRepository::class];
    }

    /**
     * @param class-string $helperClass
     * @param class-string $repositoryClass
     * @throws DoctrineDBALException
     */
    #[DataProvider('listProvider')]
    public function testCountMatchesTheListAndTheSummaryIsARow(string $helperClass, string $repositoryClass): void
    {
        $request = new Request();
        $request->setSession(new Session(new MockArraySessionStorage()));
        static::getContainer()->get(RequestStack::class)->push($request);

        $filter     = static::getContainer()->get($helperClass)->getFilter(true);
        $repository = static::getContainer()->get($repositoryClass);
        $rows       = $repository->findList($filter, self::USER_ID, self::LOCALE_ID, 100000);

        $this->assertNotEmpty($rows);
        $this->assertSame(count($rows), $repository->countList($filter, self::USER_ID, self::LOCALE_ID));
        $this->assertCount(2, $repository->findList($filter, self::USER_ID, self::LOCALE_ID, 2));
        $this->assertIsArray($repository->findSummary($filter, self::USER_ID, self::LOCALE_ID));

        $searched = [...$filter, 'search' => (string)$rows[0]['name']];

        $this->assertSame(
            count($repository->findList($searched, self::USER_ID, self::LOCALE_ID, 100000)),
            $repository->countList($searched, self::USER_ID, self::LOCALE_ID)
        );

        if ($repository instanceof PropertyListRepository) {
            $this->assertGreaterThanOrEqual(0, $repository->sumColumn($filter, self::USER_ID, self::LOCALE_ID, 'vehicles_price'));
        }
    }
}
