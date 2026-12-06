<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

// TODO: implement GET (list + ?id=), POST, PUT ?id=, DELETE ?id=
// Return the correct HTTP status codes and JSON per the contract.

$id = $_GET['id'] ?? null;

if ($method == 'GET') {

    if ($id === null) {
        $stmt = $pdo->prepare("SELECT * FROM products");
        $stmt->execute();
        echo json_encode($stmt->fetchAll());

    } else {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);
        $product = $stmt->fetch();

        if ($product) {
            echo json_encode($product);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        }
    }

} elseif ($method == 'POST' || $method == 'PUT') {

    if ($method == 'PUT') {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }
    }

    $data = json_decode(file_get_contents('php://input'), true);

    $name = $data['name'] ?? '';
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    $errors = [];

    if (!is_string($name) || trim($name) == '' || strlen($name) > 100) {
        $errors['name'] = 'Invalid name';
    }

    if (!is_numeric($price) || $price < 0) {
        $errors['price'] = 'Invalid price';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Invalid stock';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);
        exit;
    }

    if ($method == 'POST') {
        $stmt = $pdo->prepare("INSERT INTO products (name, price, stock) VALUES (?, ?, ?)");
        $stmt->execute([$name, $price, $stock]);

        $id = $pdo->lastInsertId();
        http_response_code(201);

    } else {
        $stmt = $pdo->prepare("UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?");
        $stmt->execute([$name, $price, $stock, $id]);
    }

    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$id]);

    echo json_encode($stmt->fetch());

} elseif ($method == 'DELETE') {

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['deleted' => true]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }

} else {
    http_response_code(405);
    echo json_encode(['error' => 'method not allowed']);
}
