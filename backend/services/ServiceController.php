<?php
declare(strict_types=1);

namespace Portal\Backend\Services;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Upload;
use Portal\Core\Validator;
use Portal\Models\Category;
use Portal\Models\Service;

final class ServiceController extends Controller
{
    private Service $services;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->services = new Service($pdo);
    }

    public function create(array $input, ?array $logoFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $data = $this->validate($input);
        $newCategoryName = $this->newCategoryName($input);
        if ($newCategoryName === null && $data['category_id'] !== null && !(new Category($this->pdo))->isType($data['category_id'], 'service')) {
            throw new InvalidArgumentException('Selected category is not a service category.');
        }

        $logo = $logoFile && ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ? Upload::store($logoFile, 'services')
            : null;
        $data['logo'] = $logo;
        $this->pdo->beginTransaction();
        try {
            if ($newCategoryName !== null) {
                $data['category_id'] = $this->findOrCreateServiceCategory($newCategoryName);
            }
            $id = $this->services->create($data);
            $this->audit($user, 'create_service', 'Service ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Upload::delete($logo);
            throw $exception;
        }
        return $this->ok($this->services->find($id), 'Service created.');
    }

    public function index(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $pagination = \Portal\Helpers\pagination($query);
        $filters = $this->filters($query);
        $result = $this->services->list($filters, $pagination);
        return $this->listResponse($result);
    }

    public function publicIndex(array $query): array
    {
        $pagination = \Portal\Helpers\pagination($query);
        $result = $this->services->list($this->filters($query), $pagination, true);
        return $this->listResponse($result);
    }

    public function show(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $record = $this->services->find(Validator::positiveInt($id));
        if (!$record) {
            throw new InvalidArgumentException('Service not found.');
        }
        return $this->ok($record);
    }

    public function publicShow(int $id): array
    {
        $record = $this->services->find(Validator::positiveInt($id));
        if (!$record || $record['status'] !== 'active') {
            throw new InvalidArgumentException('Service not found.');
        }
        return $this->ok($record);
    }

    public function update(int $id, array $input, ?array $logoFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $old = $this->services->find($id);
        if (!$old) {
            throw new InvalidArgumentException('Service not found.');
        }
        $data = $this->validate(array_merge($old, $input), $id);
        $newCategoryName = $this->newCategoryName(array_merge($old, $input));
        if ($newCategoryName === null && $data['category_id'] !== null && !(new Category($this->pdo))->isType($data['category_id'], 'service')) {
            throw new InvalidArgumentException('Selected category is not a service category.');
        }

        $newLogo = $logoFile && ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
            ? Upload::store($logoFile, 'services')
            : $old['logo'];
        $data['logo'] = $newLogo;
        $this->pdo->beginTransaction();
        try {
            if ($newCategoryName !== null) {
                $data['category_id'] = $this->findOrCreateServiceCategory($newCategoryName);
            }
            $this->services->update($id, $data);
            $this->audit($user, 'update_service', 'Service ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($newLogo !== $old['logo']) {
                Upload::delete($newLogo);
            }
            throw $exception;
        }
        if ($old['logo'] !== $newLogo) {
            Upload::delete($old['logo']);
        }
        return $this->ok($this->services->find($id), 'Service updated.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $record = $this->services->find($id);
        if (!$record) {
            throw new InvalidArgumentException('Service not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->services->delete($id);
            $this->audit($user, 'delete_service', 'Service ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        Upload::delete($record['logo']);
        return $this->ok(null, 'Service deleted.');
    }

    public function setStatus(int $id, string $status, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $status = Validator::enum($status, ['active', 'inactive'], 'status');
        if (!$this->services->find(Validator::positiveInt($id))) {
            throw new InvalidArgumentException('Service not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->services->setStatus($id, $status);
            $this->audit($user, 'set_service_status', "Service ID {$id}: {$status}");
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(['id' => $id, 'status' => $status], 'Service status updated.');
    }

    public function reorder(array $ids, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        if (count($ids) > 500) {
            throw new InvalidArgumentException('Too many services to reorder at once.');
        }
        $orderedIds = array_map(static fn(mixed $id): int => Validator::positiveInt($id), $ids);
        if (count($orderedIds) !== count(array_unique($orderedIds))) {
            throw new InvalidArgumentException('Duplicate service IDs are not allowed.');
        }
        $allIds = $this->services->allIds();
        $sortedIds = $orderedIds;
        sort($sortedIds);
        sort($allIds);
        if ($sortedIds !== $allIds) {
            throw new InvalidArgumentException('Reordering requires the complete service ID list.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->services->reorder($orderedIds);
            $this->audit($user, 'reorder_services', count($orderedIds) . ' service(s)');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(null, 'Service order updated.');
    }

    private function validate(array $input, ?int $exceptId = null): array
    {
        $name = Validator::requiredString($input, 'name', 180);
        $description = Validator::requiredString($input, 'description', 5000);
        $url = Validator::url($input, 'url');
        $categorySelection = $input['category_id'] ?? null;
        return [
            'category_id' => $categorySelection === 'other'
                ? null
                : Validator::optionalPositiveInt($categorySelection, 'category_id'),
            'name' => $name,
            'slug' => $this->uniqueSlug('services', $name, $exceptId),
            'description' => $description,
            'url' => $url,
            'status' => Validator::enum($input['status'] ?? 'active', ['active', 'inactive'], 'status'),
            'sort_order' => Validator::integer($input, 'sort_order'),
        ];
    }

    private function newCategoryName(array $input): ?string
    {
        return ($input['category_id'] ?? null) === 'other'
            ? Validator::requiredString($input, 'new_category_name', 120)
            : null;
    }

    private function findOrCreateServiceCategory(string $name): int
    {
        $statement = $this->pdo->prepare(
            'SELECT id FROM categories WHERE type = ? AND LOWER(name) = LOWER(?) LIMIT 1'
        );
        $statement->execute(['service', $name]);
        $existingId = $statement->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        return (new Category($this->pdo))->create([
            'name' => $name,
            'slug' => $this->uniqueSlug('categories', $name),
            'type' => 'service',
            'description' => null,
        ]);
    }

    private function filters(array $query): array
    {
        return [
            'category_id' => Validator::optionalPositiveInt($query['category_id'] ?? null, 'category_id'),
            'search' => Validator::optionalString($query, 'search', 100),
        ];
    }

    private function listResponse(array $result): array
    {
        return $this->ok($result['items'], null, [
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
        ]);
    }
}
