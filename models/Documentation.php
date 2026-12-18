<?php
declare(strict_types=1);

namespace Portal\Models;

use PDO;

final class Documentation extends BaseModel
{
    private const FIELDS = [
        'title', 'slug', 'description', 'event_date', 'category_id', 'status',
    ];

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
    }

    public function createAlbum(array $data): int
    {
        return $this->insert('documentation_albums', self::FIELDS, $data);
    }

    public function findAlbum(int $id): ?array
    {
        return $this->getById('documentation_albums', $id);
    }

    public function updateAlbum(int $id, array $data): bool
    {
        return $this->updateById('documentation_albums', self::FIELDS, $id, $data);
    }

    public function listAlbums(array $filters, array $pagination, bool $publicOnly = false): array
    {
        $where = $publicOnly ? "status = 'published'" : '1 = 1';
        $params = [];
        if (!empty($filters['category_id'])) {
            $where .= ' AND category_id = ?';
            $params[] = $filters['category_id'];
        }
        if (!empty($filters['search'])) {
            $where .= ' AND (title LIKE ? OR description LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
        }
        return $this->paginate(
            'documentation_albums',
            $where,
            $params,
            'event_date DESC, id DESC',
            $pagination
        );
    }

    public function photos(int $albumId): array
    {
        $statement = $this->pdo->prepare(
            'SELECT id, album_id, filename, caption, sort_order, created_at '
            . 'FROM documentation_photos WHERE album_id = ? ORDER BY sort_order ASC, id ASC'
        );
        $statement->execute([$albumId]);
        return $statement->fetchAll();
    }

    public function addPhoto(int $albumId, string $filename, ?string $caption, int $sortOrder): int
    {
        return $this->insert('documentation_photos', ['album_id', 'filename', 'caption', 'sort_order'], [
            'album_id' => $albumId,
            'filename' => $filename,
            'caption' => $caption,
            'sort_order' => $sortOrder,
        ]);
    }

    public function findPhoto(int $photoId): ?array
    {
        return $this->getById('documentation_photos', $photoId);
    }

    public function deletePhoto(int $photoId): bool
    {
        return $this->deleteById('documentation_photos', $photoId);
    }

    public function reorderPhotos(int $albumId, array $ids): void
    {
        $ownsTransaction = !$this->pdo->inTransaction();
        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }
        try {
            $statement = $this->pdo->prepare(
                'UPDATE documentation_photos SET sort_order = ? WHERE id = ? AND album_id = ?'
            );
            foreach ($ids as $position => $id) {
                $statement->execute([$position, $id, $albumId]);
                if ($statement->rowCount() === 0 && !$this->photoExists($albumId, $id)) {
                    throw new \InvalidArgumentException('A photo does not belong to this album.');
                }
            }
            if ($ownsTransaction) {
                $this->pdo->commit();
            }
        } catch (\Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteAlbum(int $id): bool
    {
        return $this->deleteById('documentation_albums', $id);
    }

    private function photoExists(int $albumId, int $photoId): bool
    {
        $statement = $this->pdo->prepare(
            'SELECT 1 FROM documentation_photos WHERE album_id = ? AND id = ?'
        );
        $statement->execute([$albumId, $photoId]);
        return (bool) $statement->fetchColumn();
    }
}
