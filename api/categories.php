<?php
/**
 * Categories API
 * Daybook Application
 */

$api = $GLOBALS['api'];
$method = $api['method'];
$resourceId = $api['resource_id'];

$user = requireAuth();
$userId = $user['id'];

switch ($method) {
    case 'GET':
        $resourceId ? getCategory($userId, $resourceId) : getCategories($userId);
        break;
    case 'POST':
        createCategory($userId);
        break;
    case 'PUT':
    case 'PATCH':
        $resourceId ? updateCategory($userId, $resourceId) : errorResponse('ID required', 400);
        break;
    case 'DELETE':
        $resourceId ? deleteCategory($userId, $resourceId) : errorResponse('ID required', 400);
        break;
    default:
        errorResponse('Method not allowed', 405);
}

function getCategories(int $userId): void {
    $categories = dbFetchAll("
        SELECT c.*, (SELECT COUNT(*) FROM transactions WHERE category_id = c.id) as usage_count
        FROM categories c WHERE user_id = ? ORDER BY is_default DESC, name ASC
    ", [$userId]);
    successResponse(['categories' => $categories]);
}

function getCategory(int $userId, int $id): void {
    $cat = dbFetchOne("SELECT * FROM categories WHERE id = ? AND user_id = ?", [$id, $userId]);
    $cat ? successResponse(['category' => $cat]) : errorResponse('Not found', 404);
}

function createCategory(int $userId): void {
    $data = getJsonInput();
    $v = validate($data)->required('name')->minLength('name', 2)->maxLength('name', 50);
    if ($v->fails()) errorResponse($v->firstError(), 400, $v->errors());
    
    if (dbFetchOne("SELECT id FROM categories WHERE user_id = ? AND name = ?", [$userId, $data['name']])) {
        errorResponse('Category exists', 400);
    }
    
    $id = dbInsert("INSERT INTO categories (user_id, name, color, icon, type) VALUES (?, ?, ?, ?, ?)",
        [$userId, sanitizeString($data['name']), $data['color'] ?? '#6366f1', $data['icon'] ?? 'folder', $data['type'] ?? 'both']);
    getCategory($userId, $id);
}

function updateCategory(int $userId, int $id): void {
    if (!dbFetchOne("SELECT id FROM categories WHERE id = ? AND user_id = ?", [$id, $userId])) {
        errorResponse('Not found', 404);
    }
    $data = getJsonInput();
    dbUpdate("UPDATE categories SET name = ?, color = ?, icon = ?, type = ? WHERE id = ?",
        [sanitizeString($data['name']), $data['color'] ?? '#6366f1', $data['icon'] ?? 'folder', $data['type'] ?? 'both', $id]);
    getCategory($userId, $id);
}

function deleteCategory(int $userId, int $id): void {
    $cat = dbFetchOne("SELECT id, is_default FROM categories WHERE id = ? AND user_id = ?", [$id, $userId]);
    if (!$cat) errorResponse('Not found', 404);
    if ($cat['is_default']) errorResponse('Cannot delete default', 400);
    dbUpdate("UPDATE transactions SET category_id = NULL WHERE category_id = ?", [$id]);
    dbUpdate("DELETE FROM categories WHERE id = ?", [$id]);
    successResponse(null, 'Deleted');
}
