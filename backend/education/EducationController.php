<?php
declare(strict_types=1);

namespace Portal\Backend\Education;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Upload;
use Portal\Core\Validator;
use Portal\Models\Category;
use Portal\Models\Education;

final class EducationController extends Controller
{
    private Education $education;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->education = new Education($pdo);
    }

    public function create(array $input, ?array $thumbnailFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $data = $this->validate($input, (int) $user['id']);
        $this->assertCategoryType($data['category_id']);
        $thumbnail = $this->storeOptionalThumbnail($thumbnailFile);
        $data['thumbnail'] = $thumbnail;
        $this->pdo->beginTransaction();
        try {
            $id = $this->education->create($data);
            $this->audit($user, 'create_education', 'Education ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Upload::delete($thumbnail);
            throw $exception;
        }
        return $this->ok($this->education->find($id), 'Education material created.');
    }

    public function index(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        return $this->listResponse($this->education->list($this->filters($query), \Portal\Helpers\pagination($query)));
    }

    public function publicIndex(array $query): array
    {
        return $this->listResponse($this->education->list($this->filters($query), \Portal\Helpers\pagination($query), true));
    }

    public function show(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $record = $this->education->find(Validator::positiveInt($id));
        if (!$record) {
            throw new InvalidArgumentException('Education material not found.');
        }
        return $this->ok($record);
    }

    public function publicShow(int $id): array
    {
        $record = $this->education->find(Validator::positiveInt($id));
        if (!$record || !$this->isPublic($record)) {
            throw new InvalidArgumentException('Education material not found.');
        }
        return $this->ok($record);
    }

    public function update(int $id, array $input, ?array $thumbnailFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $old = $this->education->find($id);
        if (!$old) {
            throw new InvalidArgumentException('Education material not found.');
        }
        $data = $this->validate(array_merge($old, $input), (int) ($old['author_id'] ?? $user['id']), $id);
        $this->assertCategoryType($data['category_id']);
        $thumbnail = $this->storeOptionalThumbnail($thumbnailFile) ?? $old['thumbnail'];
        $data['thumbnail'] = $thumbnail;
        $this->pdo->beginTransaction();
        try {
            $this->education->update($id, $data);
            $this->audit($user, 'update_education', 'Education ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($thumbnail !== $old['thumbnail']) {
                Upload::delete($thumbnail);
            }
            throw $exception;
        }
        if ($old['thumbnail'] !== $thumbnail) {
            Upload::delete($old['thumbnail']);
        }
        return $this->ok($this->education->find($id), 'Education material updated.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $record = $this->education->find($id);
        if (!$record) {
            throw new InvalidArgumentException('Education material not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->education->delete($id);
            $this->audit($user, 'delete_education', 'Education ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        Upload::delete($record['thumbnail']);
        return $this->ok(null, 'Education material deleted.');
    }

    private function validate(array $input, int $authorId, ?int $exceptId = null): array
    {
        $title = Validator::requiredString($input, 'title', 180);
        $status = Validator::enum($input['status'] ?? 'draft', ['draft', 'published', 'archived'], 'status');
        $publishedAt = Validator::dateTime($input, 'published_at');
        if ($status === 'published' && $publishedAt === null) {
            $publishedAt = date('Y-m-d H:i:s');
        }
        return [
            'category_id' => Validator::optionalPositiveInt($input['category_id'] ?? null, 'category_id'),
            'title' => $title,
            'slug' => $this->uniqueSlug('education', $title, $exceptId),
            'summary' => Validator::optionalString($input, 'summary', 5000),
            'content' => Validator::requiredString($input, 'content', 1000000),
            'source_reference' => Validator::optionalString($input, 'source_reference', 1000),
            'author_id' => $authorId,
            'status' => $status,
            'published_at' => $publishedAt,
        ];
    }

    private function filters(array $query): array
    {
        $filters = [
            'category_id' => Validator::optionalPositiveInt($query['category_id'] ?? null, 'category_id'),
            'search' => Validator::optionalString($query, 'search', 100),
        ];
        if (!empty($query['status'])) {
            $filters['status'] = Validator::enum($query['status'], ['draft', 'published', 'archived'], 'status');
        }
        return $filters;
    }

    private function assertCategoryType(?int $categoryId): void
    {
        if ($categoryId !== null && !(new Category($this->pdo))->isType($categoryId, 'education')) {
            throw new InvalidArgumentException('Selected category is not an education category.');
        }
    }

    private function storeOptionalThumbnail(?array $file): ?string
    {
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return Upload::store($file, 'education');
    }

    private function isPublic(array $record): bool
    {
        return $record['status'] === 'published'
            && $record['published_at'] !== null
            && strtotime($record['published_at']) <= time();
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
