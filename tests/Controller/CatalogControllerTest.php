<?php

namespace App\Tests\Controller;

use App\Kernel;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class CatalogControllerTest extends WebTestCase
{
    private $client;

    protected static function getKernelClass(): string
    {
        return Kernel::class;
    }

    protected function setUp(): void
    {
        $this->client = static::createClient();
    }

    public function testListProducts(): void
    {
        $this->client->request('GET', '/api/products');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('content-type', 'application/json');

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('success', $data);
        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('data', $data);
        $this->assertIsArray($data['data']);
    }

    public function testListProductsWithPagination(): void
    {
        $this->client->request('GET', '/api/products?page=1&limit=5');

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertEquals(1, $data['page']);
        $this->assertEquals(5, $data['limit']);
    }

    public function testCreateProduct(): void
    {
        $productData = [
            'name' => 'Test Product',
            'description' => 'Test Description',
            'price' => '99.99',
            'stock' => 10,
            'imageUrl' => 'http://example.com/image.jpg'
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_CREATED);

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertArrayHasKey('data', $data);
        $this->assertEquals('Test Product', $data['data']['name']);
        $this->assertEquals(99.99, $data['data']['price']);
    }

    public function testCreateProductWithoutRequiredFields(): void
    {
        $productData = [
            'description' => 'Test Description'
            // Manque name et price
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        $this->assertResponseStatusCodeSame(Response::HTTP_BAD_REQUEST);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($data['success']);
    }

    public function testShowProduct(): void
    {
        // D'abord créer un produit
        $productData = [
            'name' => 'Product to Show',
            'price' => '149.99',
            'stock' => 5
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $createData['data']['id'];

        // Ensuite le récupérer
        $this->client->request('GET', '/api/products/' . $productId);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertEquals('Product to Show', $data['data']['name']);
    }

    public function testShowNonExistentProduct(): void
    {
        $this->client->request('GET', '/api/products/999999');

        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertFalse($data['success']);
    }

    public function testUpdateProduct(): void
    {
        // Créer un produit
        $productData = [
            'name' => 'Original Name',
            'price' => '99.99',
            'stock' => 10
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $createData['data']['id'];

        // Mettre à jour le produit
        $updateData = [
            'name' => 'Updated Name',
            'price' => '149.99'
        ];

        $this->client->request(
            'PUT',
            '/api/products/' . $productId,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($updateData)
        );

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertEquals('Updated Name', $data['data']['name']);
        $this->assertEquals(149.99, $data['data']['price']);
    }

    public function testDeleteProduct(): void
    {
        // Créer un produit
        $productData = [
            'name' => 'Product to Delete',
            'price' => '99.99',
            'stock' => 10
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        $createData = json_decode($this->client->getResponse()->getContent(), true);
        $productId = $createData['data']['id'];

        // Supprimer le produit
        $this->client->request('DELETE', '/api/products/' . $productId);

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);
        $this->assertTrue($data['success']);

        // Vérifier que le produit n'existe plus
        $this->client->request('GET', '/api/products/' . $productId);
        $this->assertResponseStatusCodeSame(Response::HTTP_NOT_FOUND);
    }

    public function testFindProductByName(): void
    {
        // Créer un produit
        $productData = [
            'name' => 'Unique Product Name',
            'price' => '99.99',
            'stock' => 10
        ];

        $this->client->request(
            'POST',
            '/api/products',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($productData)
        );

        // Rechercher par nom
        $this->client->request('GET', '/api/products/name/Unique');

        $this->assertResponseIsSuccessful();

        $data = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertTrue($data['success']);
        $this->assertGreaterThan(0, count($data['data']));
    }
}
