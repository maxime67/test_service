<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class CategoryControllerTest extends WebTestCase
{
    private $client;

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testListCategories(): void
    {
        $this->client->request('GET', '/api/categories');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('success', $data);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('data', $data);
        $this->assertIsArray($data['data']);
    }

    public function testCreateCategory(): void
    {
        $categoryData = [
            'name' => 'Test Category',
            'description' => 'Test Description'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($categoryData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('data', $data);
        $this->assertEquals('Test Category', $data['data']['name']);
    }

    public function testCreateCategoryWithoutName(): void
    {
        $categoryData = [
            'description' => 'Test Description'
            // Manque name
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($categoryData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($data['success']);
    }

    public function testCreateCategoryWithParent(): void
    {
        // Créer une catégorie parente
        $parentData = [
            'name' => 'Parent Category',
            'description' => 'Parent Description'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($parentData)
        );

        $parentResponse = json_decode($this->client->getResponse()->getContent(), true);
        $parentId = $parentResponse['data']['id'];

        // Créer une catégorie enfant
        $childData = [
            'name' => 'Child Category',
            'parentId' => $parentId
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($childData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals('Child Category', $data['data']['name']);
        $this->assertEquals($parentId, $data['data']['parentId']);
    }

    public function testShowCategory(): void
    {
        // Créer une catégorie
        $categoryData = [
            'name' => 'Category to Show',
            'description' => 'Test Description'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($categoryData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $categoryId = $createData['data']['id'];

        // Récupérer la catégorie
        $this->client->request('GET', '/api/categories/' . $categoryId);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertEquals('Category to Show', $data['data']['name']);
    }

    public function testUpdateCategory(): void
    {
        // Créer une catégorie
        $categoryData = [
            'name' => 'Original Category Name',
            'description' => 'Original Description'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($categoryData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $categoryId = $createData['data']['id'];

        // Mettre à jour
        $updateData = [
            'name' => 'Updated Category Name',
            'description' => 'Updated Description'
        ];

        $this->client->request(
            'PUT',
            '/api/categories/' . $categoryId,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($updateData)
        );

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals('Updated Category Name', $data['data']['name']);
    }

    public function testDeleteCategory(): void
    {
        // Créer une catégorie
        $categoryData = [
            'name' => 'Category to Delete',
            'description' => 'Test'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($categoryData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $categoryId = $createData['data']['id'];

        // Supprimer
        $this->client->request('DELETE', '/api/categories/' . $categoryId);

        $this->assertResponseIsSuccessful();

        // Vérifier que la catégorie n'existe plus
        $this->client->request('GET', '/api/categories/' . $categoryId);
        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testGetCategoryTree(): void
    {
        $this->client->request('GET', '/api/categories/tree');

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertIsArray($data['data']);
    }

    public function testGetRootCategories(): void
    {
        $this->client->request('GET', '/api/categories/roots');

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertIsArray($data['data']);
    }

    public function testGetCategoryChildren(): void
    {
        // Créer une catégorie parente
        $parentData = [
            'name' => 'Parent for Children Test'
        ];

        $this->client->request(
            'POST',
            '/api/categories',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($parentData)
        );

        $parentResponse = json_decode($this->client->getResponse()->getContent(), true);
        $parentId = $parentResponse['data']['id'];

        // Créer des enfants
        for ($i = 1; $i <= 3; $i++) {
            $childData = [
                'name' => "Child $i",
                'parentId' => $parentId
            ];

            $this->client->request(
                'POST',
                '/api/categories',
                [],
                [],
                ['CONTENT_TYPE' => 'application/json'],
                json_encode($childData)
            );
        }

        // Récupérer les enfants
        $this->client->request('GET', "/api/categories/{$parentId}/children");

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertCount(3, $data['data']);
    }
}
