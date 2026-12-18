<?php
declare(strict_types=1);

abstract class ContentController
{
    public function __construct(
        protected PDO $pdo,
        protected ContentModel $model,
        protected string $resource,
        public array $fields,
        public ?string $imageField = null,
        protected string $uploadFolder = ''
    ) {
    }

    public function all(): array
    {
        return $this->model->all();
    }

    public function find(int $id): ?array
    {
        return $this->model->find($id);
    }

    public function save(array $input, array $files = [], ?int $id = null): int
    {
        $data = [];
        foreach ($this->fields as $field => $type) {
            if ($type === 'checkbox') {
                $data[$field] = isset($input[$field]) ? 1 : 0;
            } elseif (array_key_exists($field, $input)) {
                $value = trim((string) $input[$field]);
                if ($type === 'required' && $value === '') {
                    throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $field)) . ' wajib diisi.');
                }
                if ($type === 'int' || $type === 'int_default') {
                    if ($value === '') {
                        $value = $type === 'int_default' ? 0 : null;
                    } else {
                        $value = filter_var($value, FILTER_VALIDATE_INT);
                    }
                    if ($value === false) {
                        throw new InvalidArgumentException('Nilai ' . $field . ' harus berupa bilangan bulat.');
                    }
                }
                if ($field === 'status') {
                    $allowedStatuses = $this->resource === 'services'
                        ? ['active', 'inactive']
                        : ['draft', 'published', 'archived'];
                    if (!in_array($value, $allowedStatuses, true)) {
                        throw new InvalidArgumentException('Status konten tidak valid.');
                    }
                }
                $data[$field] = $value === '' ? null : $value;
            } elseif ($type === 'required') {
                throw new InvalidArgumentException(ucfirst(str_replace('_', ' ', $field)) . ' wajib diisi.');
            }
        }

        $slugSource = $data['name'] ?? $data['title'] ?? null;
        if ($slugSource !== null) {
            $data['slug'] = $this->uniqueSlug((string) $slugSource, $id);
        }
        if (isset($data['status']) && $data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = date('Y-m-d H:i:s');
        }

        $old = $id ? $this->model->find($id) : null;
        $newImage = null;
        if (
            $this->imageField !== null
            && isset($files[$this->imageField])
            && ($files[$this->imageField]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE
        ) {
            $newImage = \Portal\Core\Upload::store($files[$this->imageField], $this->uploadFolder);
            $data[$this->imageField] = $newImage;
        } elseif ($old && $this->imageField !== null) {
            $data[$this->imageField] = $old[$this->imageField];
        }

        if ($this->resource === 'news') {
            $data['author_id'] = (int) ($_SESSION['admin']['id'] ?? 0);
        }
        try {
            $savedId = $this->model->save($data, $id);
        } catch (Throwable $exception) {
            \Portal\Core\Upload::delete($newImage);
            throw $exception;
        }
        if ($old && $this->imageField && isset($data[$this->imageField]) && $old[$this->imageField] !== $data[$this->imageField]) {
            \Portal\Core\Upload::delete((string) $old[$this->imageField]);
        }
        log_activity($this->pdo, (int) $_SESSION['admin']['id'], $id ? 'update_' . $this->resource : 'create_' . $this->resource, 'ID ' . $savedId);
        return $savedId;
    }

    public function delete(int $id): void
    {
        $record = $this->model->find($id);
        if (!$record) {
            throw new RuntimeException('Data tidak ditemukan.');
        }
        $this->model->delete($id);
        if ($this->imageField && !empty($record[$this->imageField])) {
            \Portal\Core\Upload::delete((string) $record[$this->imageField]);
        }
        log_activity($this->pdo, (int) $_SESSION['admin']['id'], 'delete_' . $this->resource, 'ID ' . $id);
    }

    private function uniqueSlug(string $value, ?int $exceptId): string
    {
        $base = slugify($value);
        $candidate = $base;
        $suffix = 2;
        while (true) {
            $statement = $this->pdo->prepare(
                'SELECT 1 FROM `' . $this->modelTable() . '` WHERE slug = ?'
                . ($exceptId === null ? '' : ' AND id <> ?') . ' LIMIT 1'
            );
            $parameters = [$candidate];
            if ($exceptId !== null) {
                $parameters[] = $exceptId;
            }
            $statement->execute($parameters);
            if (!$statement->fetchColumn()) {
                return $candidate;
            }
            $candidate = $base . '-' . $suffix++;
        }
    }

    private function modelTable(): string
    {
        return match ($this->resource) {
            'services' => 'services',
            'news' => 'news',
            'education' => 'education',
            'documentation' => 'documentation_albums',
            default => throw new InvalidArgumentException('This resource does not have slugs.'),
        };
    }
}
