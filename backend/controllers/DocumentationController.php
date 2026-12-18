<?php
declare(strict_types=1);

class DocumentationController extends ContentController
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, new Documentation($pdo), 'documentation', [
            'title' => 'required', 'description' => 'text', 'event_date' => 'text',
            'category_id' => 'int', 'status' => 'text',
        ]);
    }

    public function photos(int $albumId): array
    {
        $statement = $this->pdo->prepare('SELECT * FROM documentation_photos WHERE album_id = ? ORDER BY sort_order ASC, id ASC');
        $statement->execute([$albumId]);
        return $statement->fetchAll();
    }

    public function delete(int $id): void
    {
        $photos = $this->photos($id);
        parent::delete($id);
        foreach ($photos as $photo) {
            \Portal\Core\Upload::delete((string) $photo['filename']);
        }
    }

    public function addPhoto(int $albumId, array $file, string $caption = ''): void
    {
        if (!$this->model->find($albumId)) {
            throw new RuntimeException('Album dokumentasi tidak ditemukan.');
        }
        $path = \Portal\Core\Upload::store($file, 'documentation');
        $photos = $this->photos($albumId);
        $nextOrder = $photos === []
            ? 0
            : max(array_map(static fn(array $photo): int => (int) $photo['sort_order'], $photos)) + 1;
        try {
            $statement = $this->pdo->prepare(
                'INSERT INTO documentation_photos (album_id, filename, caption, sort_order) VALUES (?, ?, ?, ?)'
            );
            $statement->execute([$albumId, $path, text_slice(trim($caption), 255), $nextOrder]);
        } catch (Throwable $exception) {
            \Portal\Core\Upload::delete($path);
            throw $exception;
        }
        log_activity($this->pdo, (int) $_SESSION['admin']['id'], 'add_documentation_photo', 'Album ' . $albumId);
    }

    public function deletePhoto(int $photoId): void
    {
        $statement = $this->pdo->prepare('SELECT * FROM documentation_photos WHERE id = ?');
        $statement->execute([$photoId]);
        $photo = $statement->fetch();
        if (!$photo) {
            throw new RuntimeException('Foto tidak ditemukan.');
        }
        $this->pdo->prepare('DELETE FROM documentation_photos WHERE id = ?')->execute([$photoId]);
        \Portal\Core\Upload::delete((string) $photo['filename']);
        log_activity($this->pdo, (int) $_SESSION['admin']['id'], 'delete_documentation_photo', 'Foto ' . $photoId);
    }

}
