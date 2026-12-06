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

function sendJson($status, $data)
{
    http_response_code($status);
    echo json_encode($data);
}

function getProduct($pdo, $id)
{
    $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

$id = $_GET['id'] ?? null;
$notFound = ['error' => 'not found'];

if (($method === 'GET' && $id !== null) || $method === 'PUT' || $method === 'DELETE') {
    if (!is_string($id) || !preg_match('/\A0*[1-9][0-9]*\z/', $id)
        || (string) (int) $id !== ltrim($id, '0')) {
        sendJson(404, $notFound);
        return;
    }

    $id = (int) $id;
}

switch ($method) {
    case 'GET':
        if ($id === null) {
            $stmt = $pdo->prepare('SELECT id, name, price, stock FROM products ORDER BY id');
            $stmt->execute();
            sendJson(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
            break;
        }

        $product = getProduct($pdo, $id);
        if ($product === false) {
            sendJson(404, $notFound);
            break;
        }

        sendJson(200, $product);
        break;

    case 'POST':
    case 'PUT':
        if ($method === 'PUT' && getProduct($pdo, $id) === false) {
            sendJson(404, $notFound);
            break;
        }

        $input = json_decode(file_get_contents('php://input'), true);
        if (!is_array($input)) {
            $input = [];
        }

        $name = $input['name'] ?? null;
        $price = $input['price'] ?? null;
        $stock = array_key_exists('stock', $input) ? $input['stock'] : 0;
        $fields = [];

        if (!is_string($name) || trim($name) === '' || !preg_match('/\A.{1,100}\z/us', $name)) {
            $fields['name'] = 'must be 1 to 100 characters';
        }

        if (!is_numeric($price) || is_string($price) || $price < 0 || !is_finite($price)) {
            $fields['price'] = 'must be a number greater than or equal to 0';
        }

        if (!is_int($stock) || $stock < 0) {
            $fields['stock'] = 'must be an integer greater than or equal to 0';
        }

        if ($fields) {
            sendJson(422, ['error' => 'validation', 'fields' => $fields]);
            break;
        }

        if ($method === 'POST') {
            $stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
            $stmt->execute([$name, $price, $stock]);
            $id = $pdo->lastInsertId();
            sendJson(201, getProduct($pdo, $id));
            break;
        }

        $stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
        $stmt->execute([$name, $price, $stock, $id]);

        $product = getProduct($pdo, $id);
        if ($product === false) {
            sendJson(404, $notFound);
            break;
        }

        sendJson(200, $product);
        break;

    case 'DELETE':
        $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) { 
            sendJson(404, $notFound);
            break;
        }

        sendJson(200, ['deleted' => true]);
        break;

    default:
        header('Allow: GET, POST, PUT, DELETE');
        sendJson(405, ['error' => 'method not allowed']);
}