<?php

namespace App\Repository;

use App\Entity\Catalog;
use App\Entity\Category;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Catalog>
 */
class CatalogRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Catalog::class);
    }

    public function save(Catalog $catalog, bool $flush = false): void
    {
        $this->getEntityManager()->persist($catalog);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    public function remove(Catalog $catalog, bool $flush = false): void
    {
        $this->getEntityManager()->remove($catalog);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Recherche les produits par catégorie
     */
    public function findByCategory(Category $category): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.category = :category')
            ->setParameter('category', $category)
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche les produits par nom (recherche partielle)
     */
    public function findByName(string $name): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.name LIKE :name')
            ->setParameter('name', '%' . $name . '%')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve les produits en stock
     */
    public function findInStock(): array
    {
        return $this->createQueryBuilder('c')
            ->andWhere('c.stock > 0')
            ->orderBy('c.name', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Trouve tous les produits avec pagination
     */
    public function findAllPaginated(int $page = 1, int $limit = 10): array
    {
        $offset = ($page - 1) * $limit;

        return $this->createQueryBuilder('c')
            ->orderBy('c.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->setFirstResult($offset)
            ->getQuery()
            ->getResult();
    }
}
