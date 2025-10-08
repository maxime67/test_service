<?php

namespace App\Service;

use App\Entity\Catalog;
use App\Entity\Category;
use App\Repository\CatalogRepository;
use Doctrine\ORM\EntityManagerInterface;

class CatalogService
{
    public function __construct(
        private CatalogRepository $catalogRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    public function findAll(): array
    {
        return $this->catalogRepository->findAll();
    }

    public function findById(int $id): ?Catalog
    {
        return $this->catalogRepository->find($id);
    }

    public function findByCategory(Category $category): array
    {
        return $this->catalogRepository->findByCategory($category);
    }

    public function findByName(string $name): array
    {
        return $this->catalogRepository->findByName($name);
    }

    public function findInStock(): array
    {
        return $this->catalogRepository->findInStock();
    }

    public function findAllPaginated(int $page = 1, int $limit = 10): array
    {
        return $this->catalogRepository->findAllPaginated($page, $limit);
    }

    public function create(array $data): Catalog
    {
        $catalog = new Catalog();
        $catalog->setName($data['name']);
        $catalog->setDescription($data['description'] ?? null);
        $catalog->setPrice($data['price']);
        $catalog->setStock($data['stock'] ?? 0);
        $catalog->setImageUrl($data['imageUrl'] ?? null);

        if (isset($data['category'])) {
            $catalog->setCategory($data['category']);
        }

        $this->catalogRepository->save($catalog, true);

        return $catalog;
    }

    public function update(Catalog $catalog, array $data): Catalog
    {
        if (isset($data['name'])) {
            $catalog->setName($data['name']);
        }

        if (isset($data['description'])) {
            $catalog->setDescription($data['description']);
        }

        if (isset($data['price'])) {
            $catalog->setPrice($data['price']);
        }

        if (isset($data['stock'])) {
            $catalog->setStock($data['stock']);
        }

        if (isset($data['imageUrl'])) {
            $catalog->setImageUrl($data['imageUrl']);
        }

        if (isset($data['category'])) {
            $catalog->setCategory($data['category']);
        }

        $this->entityManager->flush();

        return $catalog;
    }

    public function delete(Catalog $catalog): void
    {
        $this->catalogRepository->remove($catalog, true);
    }

    public function updateStock(Catalog $catalog, int $quantity): void
    {
        $newStock = $catalog->getStock() + $quantity;
        $catalog->setStock(max(0, $newStock));
        $this->entityManager->flush();
    }

    public function isInStock(Catalog $catalog): bool
    {
        return $catalog->getStock() > 0;
    }
}
