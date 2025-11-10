<?php
header("Content-Type: application/json; charset=UTF-8");

// CORS headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: X-API-Key, Content-Type");

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Подключение конфигураций
require_once 'config/Database.php';
require_once 'config/Auth.php';
require_once 'models/CategoryModel.php';

// Инициализация базы данных и аутентификации
$database = new Database();
$db = $database->getConnection();
$auth = new Auth();

// Проверка аутентификации для всех endpoints кроме OPTIONS
if ($_SERVER['REQUEST_METHOD'] != 'OPTIONS') {
    if (!$auth->authenticate()) {
        exit();
    }
}

// Инициализация модели
$category = new CategoryModel($db);

// Получение метода запроса
$method = $_SERVER['REQUEST_METHOD'];

// Получаем путь запроса
$request_uri = $_SERVER['REQUEST_URI'];
$script_name = $_SERVER['SCRIPT_NAME'];

// Извлекаем путь после /index.php
$path = str_replace(dirname($script_name), '', $request_uri);
$path = trim($path, '/');
$path_parts = explode('/', $path);

// Убираем 'index.php' из пути если есть
if (isset($path_parts[0]) && $path_parts[0] === 'index.php') {
    array_shift($path_parts);
}

// Убираем 'api' из пути если есть
if (isset($path_parts[0]) && $path_parts[0] === 'api') {
    array_shift($path_parts);
}

// Получаем данные
$input = json_decode(file_get_contents('php://input'), true);

// Отладочная информация (можно удалить после тестирования)
error_log("Method: " . $method);
error_log("Path parts: " . implode('/', $path_parts));
error_log("Input: " . json_encode($input));

// Маршрутизация
switch ($method) {
    case 'GET':
        handleGetRequest($path_parts, $category);
        break;
    case 'POST':
        handlePostRequest($input, $category);
        break;
    case 'PUT':
        handlePutRequest($path_parts, $input, $category);
        break;
    case 'DELETE':
        handleDeleteRequest($path_parts, $category);
        break;
    default:
        sendResponse(405, ["message" => "Method Not Allowed"]);
        break;
}

// Обработка GET запросов
function handleGetRequest($request, $category) {
    // Проверяем второй элемент массива для ID
    if (isset($request[1]) && is_numeric($request[1])) {
        // GET /api/categories/{id}
        $category->id = $request[1];
        
        if ($category->readOne()) {
            $category_arr = [
                "id" => $category->id,
                "name" => $category->name,
                "slug" => $category->slug,
                "parent_id" => $category->parent_id,
                "created_at" => $category->created_at,
                "updated_at" => $category->updated_at
            ];
            sendResponse(200, $category_arr);
        } else {
            sendResponse(404, ["message" => "Category not found"]);
        }
    } else {
        // GET /api/categories
        $stmt = $category->read();
        $num = $stmt->rowCount();
        
        if ($num > 0) {
            $categories_arr = [];
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $category_item = [
                    "id" => $row['id'],
                    "name" => $row['name'],
                    "slug" => $row['slug'],
                    "parent_id" => $row['parent_id'],
                    "parent_name" => $row['parent_name'],
                    "created_at" => $row['created_at'],
                    "updated_at" => $row['updated_at']
                ];
                array_push($categories_arr, $category_item);
            }
            sendResponse(200, $categories_arr);
        } else {
            sendResponse(404, ["message" => "No categories found"]);
        }
    }
}

// Обработка POST запросов
function handlePostRequest($input, $category) {
    if (!empty($input['name']) && !empty($input['slug'])) {
        $category->name = $input['name'];
        $category->slug = $input['slug'];
        $category->parent_id = $input['parent_id'] ?? null;

        if ($category->create()) {
            sendResponse(201, ["message" => "Category was created"]);
        } else {
            sendResponse(503, ["message" => "Unable to create category"]);
        }
    } else {
        sendResponse(400, ["message" => "Unable to create category. Data is incomplete."]);
    }
}

// Обработка PUT запросов
function handlePutRequest($request, $input, $category) {
    if (isset($request[1]) && is_numeric($request[1])) { 
         $category->id = $request[1]; 
        
        // Проверяем существование категории
        if (!$category->exists()) {
            sendResponse(404, ["message" => "Category not found"]);
            return;
        }

        if (!empty($input['name']) && !empty($input['slug'])) {
            $category->name = $input['name'];
            $category->slug = $input['slug'];
            $category->parent_id = $input['parent_id'] ?? null;

            if ($category->update()) {
                sendResponse(200, ["message" => "Category was updated"]);
            } else {
                sendResponse(503, ["message" => "Unable to update category"]);
            }
        } else {
            sendResponse(400, ["message" => "Unable to update category. Data is incomplete."]);
        }
    } else {
        sendResponse(400, ["message" => "Category ID is required"]);
    }
}

// Обработка DELETE запросов
function handleDeleteRequest($request, $category) {
    if (isset($request[1]) && is_numeric($request[1])) {  // Исправлено здесь
        $category->id = $request[1]; 
        
        if ($category->exists()) {
            if ($category->delete()) {
                sendResponse(200, ["message" => "Category was deleted"]);
            } else {
                sendResponse(503, ["message" => "Unable to delete category"]);
            }
        } else {
            sendResponse(404, ["message" => "Category not found"]);
        }
   } else {
        sendResponse(400, ["message" => "Category ID is required"]);
    }
}

// Функция для отправки ответа
function sendResponse($code, $data) {
    http_response_code($code);
    echo json_encode([
        "status" => $code < 400 ? "success" : "error",
        "data" => $code < 400 ? $data : null,
        "error" => $code >= 400 ? $data : null,
        "timestamp" => date('Y-m-d H:i:s')
    ], JSON_UNESCAPED_UNICODE);
}
?>