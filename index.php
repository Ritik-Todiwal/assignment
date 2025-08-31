<?php
require __DIR__ . '/vendor/autoload.php';

use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Slim\Factory\AppFactory;

$app = AppFactory::create();

// Storage file
define("PRODUCTS_FILE", "products.json");

// Read products
function readProducts() {
    if (!file_exists(PRODUCTS_FILE)) {
        file_put_contents(PRODUCTS_FILE, json_encode([]));
    }
    return json_decode(file_get_contents(PRODUCTS_FILE), true);
}

// Write products
function writeProducts($products) {
    file_put_contents(PRODUCTS_FILE, json_encode($products, JSON_PRETTY_PRINT));
}


// API 1: Create Product (POST)

$app->post('/products', function (Request $request, Response $response) {
    $input = json_decode($request->getBody()->getContents(), true);

    // Validation
    if (!isset($input['name']) || !isset($input['price']) || !isset($input['quantity'])) {
        $response->getBody()->write(json_encode(["error" => "Missing required fields: name, price, quantity"]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    if (!is_string($input['name']) || strlen($input['name']) > 255) {
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json')
                        ->withBody(new \Slim\Psr7\Stream(fopen('php://temp', 'r+')))
                        ->write(json_encode(["error" => "Invalid name"]));
    }

    if (!is_numeric($input['price']) || $input['price'] <= 0) {
        $response->getBody()->write(json_encode(["error" => "Price must be positive number"]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }
    if (!is_int($input['quantity']) || $input['quantity'] < 0) {
        $response->getBody()->write(json_encode(["error" => "Quantity must be non-negative integer"]));
        return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
    }

    $products = readProducts();
    $newProduct = [
        "id" => count($products) + 1,
        "name" => $input['name'],
        "description" => $input['description'] ?? "",
        "price" => (float)$input['price'],
        "quantity" => (int)$input['quantity']
    ];

    $products[] = $newProduct;
    writeProducts($products);

    $response->getBody()->write(json_encode($newProduct));
    return $response->withStatus(201)->withHeader('Content-Type', 'application/json');
});

// API 2: Get Product by ID (GET)

$app->get('/products/{id}', function (Request $request, Response $response, $args) {
    $id = (int)$args['id'];
    $products = readProducts();

    foreach ($products as $product) {
        if ($product['id'] === $id) {
            $response->getBody()->write(json_encode($product));
            return $response->withHeader('Content-Type', 'application/json');
        }
    }
    $response->getBody()->write(json_encode(["error" => "Product not found"]));
    return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
});

// API 3: Update Product (PUT)

$app->put('/products/{id}', function (Request $request, Response $response, $args) {
    $id = (int)$args['id'];
    $products = readProducts();

    $input = json_decode($request->getBody()->getContents(), true);
    $found = false;

    foreach ($products as &$product) {
        if ($product['id'] === $id) {
            $found = true;

            if (isset($input['name'])) {
                if (!is_string($input['name']) || strlen($input['name']) > 255) {
                    $response->getBody()->write(json_encode(["error" => "Invalid name"]));
                    return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
                }
                $product['name'] = $input['name'];
            }
            if (isset($input['description'])) {
                if (!is_string($input['description'])) {
                    $response->getBody()->write(json_encode(["error" => "Invalid description"]));
                    return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
                }
                $product['description'] = $input['description'];
            }
            if (isset($input['price'])) {
                if (!is_numeric($input['price']) || $input['price'] <= 0) {
                    $response->getBody()->write(json_encode(["error" => "Invalid price"]));
                    return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
                }
                $product['price'] = (float)$input['price'];
            }
            if (isset($input['quantity'])) {
                if (!is_int($input['quantity']) || $input['quantity'] < 0) {
                    $response->getBody()->write(json_encode(["error" => "Invalid quantity"]));
                    return $response->withStatus(400)->withHeader('Content-Type', 'application/json');
                }
                $product['quantity'] = (int)$input['quantity'];
            }

            writeProducts($products);
            $response->getBody()->write(json_encode($product));
            return $response->withHeader('Content-Type', 'application/json');
        }
    }

    if (!$found) {
        $response->getBody()->write(json_encode(["error" => "Product not found"]));
        return $response->withStatus(404)->withHeader('Content-Type', 'application/json');
    }
});

$app->run();
