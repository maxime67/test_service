<?php

namespace App\Tests\Service;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use App\Service\CategoryService;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;

class CategoryServiceTest extends TestCase
{
    private CategoryService $categoryService;
    private CategoryRepository|MockObject $categoryRepository;
    private EntityManagerInterface|MockObject $entityManager;

    protected function setUp(): void
    {
        $this->categoryRepository = $this->createMock(CategoryRepository::class);
        $this->entityManager = $this->createMock(EntityManagerInterface::class);

        $this->categoryService = new CategoryService(
            $this->categoryRepository,
            $this->entityManager
        );
    }

    public function testFindAll(): void
    {
        $categories = [
            $this->createCategory('Category 1'),
            $this->createCategory('Category 2')
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('findAll')
            ->willReturn($categories);

        $result = $this->categoryService->findAll();

        $this->assertCount(2, $result);
        $this->assertEquals('Category 1', $result[0]->getName());
    }

    public function testCreate(): void
    {
        $data = [
            'name' => 'New Category',
            'description' => 'Test description'
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('save')
            ->with(
                $this->isInstanceOf(Category::class),
                $this->equalTo(true)
            );

        $result = $this->categoryService->create($data);

        $this->assertInstanceOf(Category::class, $result);
        $this->assertEquals('New Category', $result->getName());
    }

    public function testCreateWithParent(): void
    {
        $parent = $this->createCategory('Parent Category');

        $data = [
            'name' => 'Child Category',
            'parent' => $parent
        ];

        $this->categoryRepository
            ->expects($this->once())
            ->method('save');

        $result = $this->categoryService->create($data);

        $this->assertEquals('Child Category', $result->getName());
        $this->assertEquals($parent, $result->getParent());
    }

    public function testUpdate(): void
    {
        $category = $this->createCategory('Old Name');

        $data = [
            'name' => 'Updated Name',
            'description' => 'Updated description'
        ];

        $this->entityManager
            ->expects($this->once())
            ->method('flush');

        $result = $this->categoryService->update($category, $data);

        $this->assertEquals('Updated Name', $result->getName());
        $this->assertEquals('Updated description', $result->getDescription());
    }

    public function testGetCategoryTree(): void
    {
        // Créer une structure de catégories
        $parent1 = $this->createCategory('Parent 1');
        $child1 = $this->createCategory('Child 1');
        $child2 = $this->createCategory('Child 2');

        $parent1->addChild($child1);
        $parent1->addChild($child2);

        $this->categoryRepository
            ->expects($this->once())
            ->method('findRootCategories')
            ->willReturn([$parent1]);

        $tree = $this->categoryService->getCategoryTree();

        $this->assertIsArray($tree);
        $this->assertCount(1, $tree);
        $this->assertEquals('Parent 1', $tree[0]['name']);
        $this->assertCount(2, $tree[0]['children']);
        $this->assertEquals('Child 1', $tree[0]['children'][0]['name']);
    }

    private function createCategory(string $name): Category
    {
        $category = new Category();
        $category->setName($name);

        return $category;
    }
}
