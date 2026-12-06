<?php

declare(strict_types=1);

namespace app\controllers\admin;

use core\Application;

class CategoryController extends AdminController
{
    public function index(): void
    {
        $this->requirePermission(\app\services\PermissionService::TAXONOMY_MANAGE);

        $rows = Application::$app->db->pdo->query(
            "SELECT sc.id, sc.uuid, sc.name, sc.slug, sc.description, sc.sort_order, sc.is_active,
                    (SELECT COUNT(*) FROM stories s WHERE s.category_id = sc.id) AS primary_count,
                    (SELECT COUNT(*) FROM story_genre_map gm WHERE gm.category_id = sc.id) AS genre_count
             FROM story_categories sc
             ORDER BY sc.sort_order ASC, sc.name ASC"
        )->fetchAll();

        $this->view('admin/categories', ['categories' => $rows]);
    }

    public function store($request): void
    {
        $body = $request->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '') {
            $this->redirectWith('/admin/categories', 'error', 'A category name is required.');
        }

        $pdo = Application::$app->db->pdo;
        $slug = $this->uniqueSlug($pdo, $this->slugify($name));
        $now = date('Y-m-d H:i:s');

        $order = (int) $pdo->query('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM story_categories')->fetchColumn();

        $pdo->prepare(
            "INSERT INTO story_categories (uuid, parent_id, name, slug, description, icon, sort_order, is_active, created_at, updated_at)
             VALUES (:uuid, NULL, :name, :slug, :desc, NULL, :ord, 1, :created_at, :updated_at)"
        )->execute([
            ':uuid' => $this->uuid4(),
            ':name' => $name,
            ':slug' => $slug,
            ':desc' => trim((string) ($body['description'] ?? '')) ?: null,
            ':ord' => $order,
            ':created_at' => $now,
            ':updated_at' => $now,
        ]);

        $this->audit('category.create', 'story_category');
        $this->redirectWith('/admin/categories', 'success', 'Category added.');
    }

    public function update($request, string $uuid): void
    {
        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id FROM story_categories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $id = (int) $stmt->fetchColumn();

        if (!$id) {
            $this->redirectWith('/admin/categories', 'error', 'Category not found.');
        }

        $body = $request->getBody();
        $name = trim((string) ($body['name'] ?? ''));
        if ($name === '') {
            $this->redirectWith('/admin/categories', 'error', 'A category name is required.');
        }

        $pdo->prepare(
            'UPDATE story_categories SET name = :name, description = :desc, sort_order = :ord,
                    is_active = :active, updated_at = :now WHERE id = :id'
        )->execute([
            ':name' => $name,
            ':desc' => trim((string) ($body['description'] ?? '')) ?: null,
            ':ord' => (int) ($body['sort_order'] ?? 0),
            ':active' => isset($body['is_active']) ? 1 : 0,
            ':now' => date('Y-m-d H:i:s'),
            ':id' => $id,
        ]);

        $this->audit('category.update', 'story_category', $id);
        $this->redirectWith('/admin/categories', 'success', 'Category updated.');
    }

    public function toggle($request, string $uuid): void
    {
        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id, is_active FROM story_categories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->redirectWith('/admin/categories', 'error', 'Category not found.');
        }

        $next = (int) $row['is_active'] === 1 ? 0 : 1;
        $pdo->prepare('UPDATE story_categories SET is_active = :a, updated_at = :now WHERE id = :id')
            ->execute([':a' => $next, ':now' => date('Y-m-d H:i:s'), ':id' => $row['id']]);

        $this->audit($next ? 'category.enable' : 'category.disable', 'story_category', (int) $row['id']);
        $this->redirectWith('/admin/categories', 'success', $next ? 'Category enabled.' : 'Category disabled.');
    }

    public function reorder($request): void
    {
        $body = $request->getBody();
        $direction = (string) ($body['direction'] ?? '');
        $uuid = (string) ($body['uuid'] ?? '');

        if (!in_array($direction, ['up', 'down'], true) || $uuid === '') {
            $this->redirectWith('/admin/categories', 'error', 'Invalid reorder request.');
        }

        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id, sort_order FROM story_categories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $row = $stmt->fetch();

        if (!$row) {
            $this->redirectWith('/admin/categories', 'error', 'Category not found.');
        }

        $neighbourSql = $direction === 'up'
            ? 'SELECT id, sort_order FROM story_categories WHERE sort_order < :o ORDER BY sort_order DESC LIMIT 1'
            : 'SELECT id, sort_order FROM story_categories WHERE sort_order > :o ORDER BY sort_order ASC LIMIT 1';

        $nb = $pdo->prepare($neighbourSql);
        $nb->execute([':o' => $row['sort_order']]);
        $neighbour = $nb->fetch();

        if ($neighbour) {
            $now = date('Y-m-d H:i:s');
            $set = $pdo->prepare('UPDATE story_categories SET sort_order = :o, updated_at = :now WHERE id = :id');
            $set->execute([':o' => $neighbour['sort_order'], ':now' => $now, ':id' => $row['id']]);
            $set->execute([':o' => $row['sort_order'], ':now' => $now, ':id' => $neighbour['id']]);
        }

        $this->redirectWith('/admin/categories', 'success', 'Category reordered.');
    }

    public function destroy($request, string $uuid): void
    {
        $pdo = Application::$app->db->pdo;
        $stmt = $pdo->prepare('SELECT id FROM story_categories WHERE uuid = :u LIMIT 1');
        $stmt->execute([':u' => $uuid]);
        $id = (int) $stmt->fetchColumn();

        if (!$id) {
            $this->redirectWith('/admin/categories', 'error', 'Category not found.');
        }

        $used = $pdo->prepare('SELECT COUNT(*) FROM stories WHERE category_id = :id');
        $used->execute([':id' => $id]);
        $count = (int) $used->fetchColumn();

        if ($count > 0) {
            $this->redirectWith(
                '/admin/categories',
                'error',
                'This category is used by ' . $count . ' stories. Disable it instead.',
            );
        }

        $pdo->prepare('DELETE FROM story_genre_map WHERE category_id = :id')->execute([':id' => $id]);
        $pdo->prepare('DELETE FROM story_categories WHERE id = :id')->execute([':id' => $id]);

        $this->audit('category.delete', 'story_category', $id);
        $this->redirectWith('/admin/categories', 'success', 'Category removed.');
    }

    private function slugify(string $name): string
    {
        $slug = strtolower(trim($name));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        return trim($slug, '-') ?: 'category';
    }

    private function uniqueSlug(\PDO $pdo, string $slug): string
    {
        $candidate = $slug;
        $i = 2;

        while (true) {
            $stmt = $pdo->prepare('SELECT id FROM story_categories WHERE slug = :s LIMIT 1');
            $stmt->execute([':s' => $candidate]);
            if (!$stmt->fetchColumn()) {
                return $candidate;
            }
            $candidate = $slug . '-' . $i++;
        }
    }
}

