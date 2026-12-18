<?php
declare(strict_types=1);

namespace Portal\Backend\Categories;

use InvalidArgumentException;
use PDO;
use PDOException;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Validator;
use Portal\Models\Category;

final class CategoryController extends Controller
{
    private Category $categories;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->categories = new Category($pdo);
    }

    public function create(array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $data = $this->validate($input);
        $this->pdo->beginTransaction();
        try {
            $id = $this->categories->create($data);
            $this->audit($user, 'create_category', 'Category ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->categories->find($id), 'Category created.');
    }

    public function index(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $type = Validator::enum(
            (string) ($query['type'] ?? ''),
            ['service', 'news', 'education', 'documentation'],
            'category type'
        );
        $pagination = \Portal\Helpers\pagination($query);
        $search = Validator::optionalString($query, 'search', 100) ?? '';
        $result = $this->categories->list($type, $search, $pagination);
        return $this->ok($result['items'], null, [
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
        ]);
    }

    public function show(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $record = $this->categories->find(Validator::positiveInt($id));
        if (!$record) {
            throw new InvalidArgumentException('Category not found.');
        }
        return $this->ok($record);
    }

    public function update(int $id, array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $id = Validator::positiveInt($id);
        $old = $this->categories->find($id);
        if (!$old) {
            throw new InvalidArgumentException('Category not found.');
        }
        $data = $this->validate(array_merge($old, $input), $id);
        $this->pdo->beginTransaction();
        try {
            if ($old['type'] !== $data['type'] && $this->categories->usageCount($id) > 0) {
                throw new InvalidArgumentException('A category in use cannot change type.');
            }
            $this->categories->update($id, $data);
            $this->audit($user, 'update_category', 'Category ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->categories->find($id), 'Category updated.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $id = Validator::positiveInt($id);
        if (!$this->categories->find($id)) {
            throw new InvalidArgumentException('Category not found.');
        }
        $this->pdo->beginTransaction();
        try {
            if ($this->categories->usageCount($id) > 0) {
                throw new InvalidArgumentException('Category is still in use and cannot be deleted.');
            }
            $this->categories->delete($id);
            $this->audit($user, 'delete_category', 'Category ID ' . $id);
            $this->pdo->commit();
        } catch (PDOException $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($exception->getCode() === '23000') {
                throw new InvalidArgumentException('Category is still in use and cannot be deleted.');
            }
            throw $exception;
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(null, 'Category deleted.');
    }

    private function validate(array $input, ?int $exceptId = null): array
    {
        $name = Validator::requiredString($input, 'name', 120);
        return [
            'name' => $name,
            'slug' => $this->uniqueSlug('categories', $name, $exceptId),
            'type' => Validator::enum(
                $input['type'] ?? null,
                ['service', 'news', 'education', 'documentation'],
                'category type'
            ),
            'description' => Validator::optionalString($input, 'description', 2000),
        ];
    }
}
