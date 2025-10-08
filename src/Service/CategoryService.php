<?php

namespace App\Service;

use App\Entity\Category;
use App\Repository\CategoryRepository;
use Doctrine\ORM\EntityManagerInterface;

class CategoryService
{
    public function __construct(
        private CategoryRepository $categoryRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function findAll(): array
    {
        return $this->categoryRepository->findAll();
    }

    public function findById(int $id): ?Category
    {
        return $this->categoryRepository->find($id);
    }

    public function findRootCategories(): array
    {
        return $this->categoryRepository->findRootCategories();
    }

    public function findChildren(Category $parent): array
    {
        return $this->categoryRepository->findChildren($parent);
    }

    public function findByName(string $name): array
    {
        return $this->categoryRepository->findByName($name);
    }

    public function create(array $data): Category
    {
        $category = new Category();
        $category->setName($data['name']);
        $category->setDescription($data['description'] ?? null);

        if (isset($data['parent'])) {
            $category->setParent($data['parent']);
        }

        $this->categoryRepository->save($category, true);

        return $category;
    }

    public function update(Category $category, array $data): Category
    {
        if (isset($data['name'])) {
            $category->setName($data['name']);
        }

        if (isset($data['description'])) {
            $category->setDescription($data['description']);
        }

        if (isset($data['parent'])) {
            $category->setParent($data['parent']);
        }

        $this->entityManager->flush();

        return $category;
    }

    public function delete(Category $category): void
    {
        $this->categoryRepository->remove($category, true);
    }

    /**
     * Retourne l'arbre hiérarchique des catégories
     */
    public function getCategoryTree(): array
    {
        $rootCategories = $this->findRootCategories();
        $tree = [];

        foreach ($rootCategories as $category) {
            $tree[] = $this->buildCategoryBranch($category);
        }

        return $tree;
    }

    private function buildCategoryBranch(Category $category): array
    {
        $branch = [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'children' => []
        ];

        foreach ($category->getChildren() as $child) {
            $branch['children'][] = $this->buildCategoryBranch($child);
        }

        return $branch;
    }
}
