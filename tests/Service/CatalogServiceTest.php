<?php

namespace App\Tests\Service;

use App\Entity\Catalog;
use App\Entity\Category;
use App\Repository\CatalogRepository;
use App\Service\CatalogService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class CatalogServiceTest extends TestCase
{
    private CatalogService $catalogService;
    private CatalogRepository|MockObject $catalogRepository;
    private EntityManagerInterface|MockObject $entityManager;

    protected function setUp(): void
    {
        $this->catalogRepository = $this->createMock(CatalogRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->catalogService = new CatalogService(
            $this->catalogRepository,
            $this->entityManager
        );
    }

    public function testFindAll(): void
    {
        $catalogs = [
            $this->createCatalog('Product 1', '99.99'),
            $this->createCatalog('Product 2', '149.99')
        ];

        $this->catalogRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($catalogs);

        $result = $this->catalogService->findAll();

        $this->assertCount(2, $result);
        $this->assertEquals('Product 1', $result[0]->getName());
    }

    public function testFindById(): void
    {
        $catalog = $this->createCatalog('Test Product', '99.99');

        $this->catalogRepository
            ->expects($this->once())
            ->method('find')
            ->with(1)
            ->willReturn($catalog);

        $result = $this->catalogService->findById(1);

        $this->assertInstanceOf(Catalog::class, $result);
        $this->assertEquals('Test Product', $result->getName());
    }

    public function testCreate(): void
    {
        $data = [
            'name' => 'New Product',
            'description' => 'Test description',
            'price' => '199.99',
            'stock' => 10,
            'imageUrl' => 'http://example.com/image.jpg'
        ];

        $this->catalogRepository
            ->expects($this->once())
            ->method('save')
            ->with(
                $this->isInstanceOf(Catalog::class),
                $this->equalTo(true)
            );

        $result = $this->catalogService->create($data);

        $this->assertInstanceOf(Catalog::class, $result);
        $this->assertEquals('New Product', $result->getName());
        $this->assertEquals('199.99', $result->getPrice());
        $this->assertEquals(10, $result->getStock());
    }

    public function testUpdate(): void
    {
        $catalog = $this->createCatalog('Old Name', '99.99');

        $data = [
            'name' => 'Updated Name',
            'price' => '149.99',
            'stock' => 20
        ];

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->catalogService->update($catalog, $data);

        $this->assertEquals('Updated Name', $result->getName());
        $this->assertEquals('149.99', $result->getPrice());
        $this->assertEquals(20, $result->getStock());
    }

    public function testDelete(): void
    {
        $catalog = $this->createCatalog('To Delete', '99.99');

        $this->catalogRepository
            ->expects($this->once())
            ->method('remove')
            ->with($catalog, true);

        $this->catalogService->delete($catalog);
    }

    public function testUpdateStock(): void
    {
        $catalog = $this->createCatalog('Product', '99.99');
        $catalog->setStock(10);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->catalogService->updateStock($catalog, 5);

        $this->assertEquals(15, $catalog->getStock());
    }

    public function testUpdateStockNegative(): void
    {
        $catalog = $this->createCatalog('Product', '99.99');
        $catalog->setStock(5);

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $this->catalogService->updateStock($catalog, -10);

        // Le stock ne peut pas être négatif
        $this->assertEquals(0, $catalog->getStock());
    }

    public function testIsInStock(): void
    {
        $catalogInStock = $this->createCatalog('Product 1', '99.99');
        $catalogInStock->setStock(5);

        $catalogOutOfStock = $this->createCatalog('Product 2', '99.99');
        $catalogOutOfStock->setStock(0);

        $this->assertTrue($this->catalogService->isInStock($catalogInStock));
        $this->assertFalse($this->catalogService->isInStock($catalogOutOfStock));
    }

    private function createCatalog(string $name, string $price): Catalog
    {
        $catalog = new Catalog();
        $catalog->setName($name);
        $catalog->setPrice($price);
        $catalog->setStock(0);

        return $catalog;
    }
}
