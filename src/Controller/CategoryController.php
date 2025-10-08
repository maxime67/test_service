<?php

namespace App\Controller;

use App\Service\CategoryService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/api/categories')]
class CategoryController extends AbstractController
{
    public function __construct(
        private CategoryService $categoryService
    ) {
    }

    #[Route('', name: 'category_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $categories = $this->categoryService->findAll();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($c) => $this->serializeCategory($c), $categories)
        ]);
    }

    #[Route('/tree', name: 'category_tree', methods: ['GET'])]
    public function tree(): JsonResponse
    {
        $tree = $this->categoryService->getCategoryTree();

        return $this->json([
            'success' => true,
            'data' => $tree
        ]);
    }

    #[Route('/roots', name: 'category_roots', methods: ['GET'])]
    public function roots(): JsonResponse
    {
        $categories = $this->categoryService->findRootCategories();

        return $this->json([
            'success' => true,
            'data' => array_map(fn($c) => $this->serializeCategory($c), $categories)
        ]);
    }

    #[Route('/{id}', name: 'category_show', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return $this->json([
                'success' => false,
                'message' => 'Catégorie non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        return $this->json([
            'success' => true,
            'data' => $this->serializeCategory($category, true)
        ]);
    }

    #[Route('', name: 'category_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        if (!isset($data['name'])) {
            return $this->json([
                'success' => false,
                'message' => 'Le champ name est requis'
            ], Response::HTTP_BAD_REQUEST);
        }

        // Gérer la catégorie parente si fournie
        if (isset($data['parentId'])) {
            $parent = $this->categoryService->findById($data['parentId']);
            if ($parent) {
                $data['parent'] = $parent;
            }
        }

        $category = $this->categoryService->create($data);

        return $this->json([
            'success' => true,
            'message' => 'Catégorie créée avec succès',
            'data' => $this->serializeCategory($category)
        ], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'category_update', methods: ['PUT'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return $this->json([
                'success' => false,
                'message' => 'Catégorie non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);

        // Gérer la catégorie parente si fournie
        if (isset($data['parentId'])) {
            $parent = $this->categoryService->findById($data['parentId']);
            if ($parent) {
                $data['parent'] = $parent;
            }
        }

        $category = $this->categoryService->update($category, $data);

        return $this->json([
            'success' => true,
            'message' => 'Catégorie mise à jour avec succès',
            'data' => $this->serializeCategory($category)
        ]);
    }

    #[Route('/{id}', name: 'category_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return $this->json([
                'success' => false,
                'message' => 'Catégorie non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $this->categoryService->delete($category);

        return $this->json([
            'success' => true,
            'message' => 'Catégorie supprimée avec succès'
        ]);
    }

    #[Route('/{id}/children', name: 'category_children', methods: ['GET'])]
    public function children(int $id): JsonResponse
    {
        $category = $this->categoryService->findById($id);

        if (!$category) {
            return $this->json([
                'success' => false,
                'message' => 'Catégorie non trouvée'
            ], Response::HTTP_NOT_FOUND);
        }

        $children = $this->categoryService->findChildren($category);

        return $this->json([
            'success' => true,
            'data' => array_map(fn($c) => $this->serializeCategory($c), $children)
        ]);
    }

    private function serializeCategory($category, bool $includeRelations = false): array
    {
        $data = [
            'id' => $category->getId(),
            'name' => $category->getName(),
            'description' => $category->getDescription(),
            'parentId' => $category->getParent()?->getId()
        ];

        if ($includeRelations) {
            $data['parent'] = $category->getParent() ? [
                'id' => $category->getParent()->getId(),
                'name' => $category->getParent()->getName()
            ] : null;

            $data['childrenCount'] = $category->getChildren()->count();
            $data['productsCount'] = $category->getCatalogs()->count();
        }

        return $data;
    }
}
