<?php

namespace App\Controller;

use App\Service\CatalogService;
use App\Service\CategoryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/products')]
class CatalogController extends AbstractController
{
    public function __construct(
        private CatalogService $catalogService,
        private CategoryService $categoryService
    ) {
    }

    #[Route('', name: 'catalog_list', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = $request->query->getInt('page', 1);
        $limit = $request->query->getInt('limit', 10);

        $products = $this->catalogService->findAllPaginated($page, $limit);

        return $this->json([
            'success' => true,
            'data' => array_map(fn($p) => $this->serializeCatalog($p), $products),
            'page' => $page,
            'limit' => $limit
        ]);
    }

    #[Route('/{id}', name: 'catalog_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $product = $this->catalogService->findById($id);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeCatalog($product)
        ]);
    }

    #[Route('', name: 'catalog_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['name']) || !isset($data['price'])) {
            return $this->json([
                'success' => false,
                'message' => 'Les champs name et price sont requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Gérer la catégorie si fournie
        if (isset($data['categoryId'])) {
            $category = $this->categoryService->findById($data['categoryId']);
            if ($category) {
                $data['category'] = $category;
            }
        }

        $product = $this->catalogService->create($data);

        return $this->json([
            'success' => true,
            'message' => 'Produit créé avec succès',
            'data' => $this->serializeCatalog($product)
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'catalog_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->catalogService->findById($id);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        // Gérer la catégorie si fournie
        if (isset($data['categoryId'])) {
            $category = $this->categoryService->findById($data['categoryId']);
            if ($category) {
                $data['category'] = $category;
            }
        }

        $product = $this->catalogService->update($product, $data);

        return $this->json([
            'success' => true,
            'message' => 'Produit mis à jour avec succès',
            'data' => $this->serializeCatalog($product)
        ]);
    }

    #[Route('/{id}', name: 'catalog_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $product = $this->catalogService->findById($id);

        if (!$product) {
            return $this->json([
                'success' => false,
                'message' => 'Produit non trouvé'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->catalogService->delete($product);

        return $this->json([
            'success' => true,
            'message' => 'Produit supprimé avec succès'
        ]);
    }

    #[Route('/category/{categoryId}', name: 'catalog_by_category', methods: ['GET'])]
    public function findByCategory(int $categoryId): JsonResponse
    {
        $category = $this->categoryService->findById($categoryId);

        if (!$category) {
            return $this->json([
                'success' => false,
                'message' => 'Catégorie non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $products = $this->catalogService->findByCategory($category);

        return $this->json([
            'success' => true,
            'data' => array_map(fn($p) => $this->serializeCatalog($p), $products)
        ]);
    }

    #[Route('/name/{name}', name: 'catalog_by_name', methods: ['GET'])]
    public function findByName(string $name): JsonResponse
    {
        $products = $this->catalogService->findByName($name);

        return $this->json([
            'success' => true,
            'data' => array_map(fn($p) => $this->serializeCatalog($p), $products)
        ]);
    }

    private function serializeCatalog($product): array
    {
        return [
            'id' => $product->getId(),
            'name' => $product->getName(),
            'description' => $product->getDescription(),
            'price' => (float) $product->getPrice(),
            'stock' => $product->getStock(),
            'imageUrl' => $product->getImageUrl(),
            'category' => $product->getCategory() ? [
                'id' => $product->getCategory()->getId(),
                'name' => $product->getCategory()->getName()
            ] : null,
            'createdAt' => $product->getCreatedAt()?->format('Y-m-d H:i:s'),
            'updatedAt' => $product->getUpdatedAt()?->format('Y-m-d H:i:s')
        ];
    }
}
