<?php
declare(strict_types=1);

namespace Portal\Backend\Documentation;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Upload;
use Portal\Core\Validator;
use Portal\Models\Category;
use Portal\Models\Documentation;

final class DocumentationController extends Controller
{
    private Documentation $documentation;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->documentation = new Documentation($pdo);
    }

    public function createAlbum(array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $data = $this->validateAlbum($input);
        $this->assertCategoryType($data['category_id']);
        $this->pdo->beginTransaction();
        try {
            $id = $this->documentation->createAlbum($data);
            $this->audit($user, 'create_documentation_album', 'Album ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->documentation->findAlbum($id), 'Documentation album created.');
    }

    public function albums(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        return $this->albumResponse($this->documentation->listAlbums(
            $this->filters($query),
            \Portal\Helpers\pagination($query)
        ));
    }

    public function publicAlbums(array $query): array
    {
        return $this->albumResponse($this->documentation->listAlbums(
            $this->filters($query),
            \Portal\Helpers\pagination($query),
            true
        ));
    }

    public function album(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $album = $this->documentation->findAlbum(Validator::positiveInt($id));
        if (!$album) {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        $album['photos'] = $this->documentation->photos((int) $album['id']);
        return $this->ok($album);
    }

    public function publicAlbum(int $id): array
    {
        $album = $this->documentation->findAlbum(Validator::positiveInt($id));
        if (!$album || $album['status'] !== 'published') {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        $album['photos'] = $this->documentation->photos((int) $album['id']);
        return $this->ok($album);
    }

    public function updateAlbum(int $id, array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $album = $this->documentation->findAlbum($id);
        if (!$album) {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        $data = $this->validateAlbum(array_merge($album, $input), $id);
        $this->assertCategoryType($data['category_id']);
        $this->pdo->beginTransaction();
        try {
            $this->documentation->updateAlbum($id, $data);
            $this->audit($user, 'update_documentation_album', 'Album ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->documentation->findAlbum($id), 'Documentation album updated.');
    }

    public function deleteAlbum(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $album = $this->documentation->findAlbum($id);
        if (!$album) {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        $photos = $this->documentation->photos($id);
        $this->pdo->beginTransaction();
        try {
            $this->documentation->deleteAlbum($id);
            $this->audit($user, 'delete_documentation_album', 'Album ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        foreach ($photos as $photo) {
            Upload::delete($photo['filename']);
        }
        return $this->ok(null, 'Documentation album and associated photos deleted.');
    }

    public function uploadPhotos(int $albumId, array $files, array $captions, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $albumId = Validator::positiveInt($albumId, 'album_id');
        if (!$this->documentation->findAlbum($albumId)) {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        $stored = Upload::storeMany($files, 'documentation');
        $existing = $this->documentation->photos($albumId);
        $nextOrder = $existing === []
            ? 0
            : max(array_map(static fn(array $photo): int => (int) $photo['sort_order'], $existing)) + 1;
        $this->pdo->beginTransaction();
        try {
            foreach ($stored as $index => $filename) {
                $captionValue = $captions[$index] ?? '';
                if (!is_string($captionValue) && !is_numeric($captionValue)) {
                    throw new InvalidArgumentException('Photo caption is invalid.');
                }
                $caption = trim((string) $captionValue);
                if (\Portal\Helpers\textLength($caption) > 255) {
                    throw new InvalidArgumentException('Photo caption is too long.');
                }
                $this->documentation->addPhoto(
                    $albumId,
                    $filename,
                    $caption === '' ? null : $caption,
                    $nextOrder + $index
                );
            }
            $this->audit($user, 'upload_documentation_photos', count($stored) . ' photo(s) for album ' . $albumId);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            foreach ($stored as $filename) {
                Upload::delete($filename);
            }
            throw $exception;
        }
        return $this->ok($this->documentation->photos($albumId), 'Photos uploaded.');
    }

    public function deletePhoto(int $albumId, int $photoId, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $albumId = Validator::positiveInt($albumId, 'album_id');
        $photoId = Validator::positiveInt($photoId, 'photo_id');
        $album = $this->documentation->findAlbum($albumId);
        $photo = $this->documentation->findPhoto($photoId);
        if (!$album || !$photo || (int) $photo['album_id'] !== $albumId) {
            throw new InvalidArgumentException('Photo not found in the selected album.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->documentation->deletePhoto($photoId);
            $this->audit($user, 'delete_documentation_photo', 'Photo ID ' . $photoId);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        Upload::delete($photo['filename']);
        return $this->ok(null, 'Photo deleted.');
    }

    public function reorderPhotos(int $albumId, array $photoIds, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $albumId = Validator::positiveInt($albumId, 'album_id');
        if (!$this->documentation->findAlbum($albumId)) {
            throw new InvalidArgumentException('Documentation album not found.');
        }
        if (count($photoIds) > 500) {
            throw new InvalidArgumentException('Too many photos to reorder.');
        }
        $photoIds = array_map(static fn(mixed $id): int => Validator::positiveInt($id, 'photo_id'), $photoIds);
        if (count($photoIds) !== count(array_unique($photoIds))) {
            throw new InvalidArgumentException('Duplicate photo IDs are not allowed.');
        }
        $existingIds = array_map(
            static fn(array $photo): int => (int) $photo['id'],
            $this->documentation->photos($albumId)
        );
        $sortedRequestedIds = $photoIds;
        sort($sortedRequestedIds);
        sort($existingIds);
        if ($sortedRequestedIds !== $existingIds) {
            throw new InvalidArgumentException('Reordering requires the complete photo ID list for this album.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->documentation->reorderPhotos($albumId, $photoIds);
            $this->audit($user, 'reorder_documentation_photos', 'Album ID ' . $albumId);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->documentation->photos($albumId), 'Photo order updated.');
    }

    private function validateAlbum(array $input, ?int $exceptId = null): array
    {
        $title = Validator::requiredString($input, 'title', 180);
        return [
            'title' => $title,
            'slug' => $this->uniqueSlug('documentation_albums', $title, $exceptId),
            'description' => Validator::optionalString($input, 'description', 10000),
            'event_date' => Validator::date($input, 'event_date'),
            'category_id' => Validator::optionalPositiveInt($input['category_id'] ?? null, 'category_id'),
            'status' => Validator::enum($input['status'] ?? 'draft', ['draft', 'published', 'archived'], 'status'),
        ];
    }

    private function assertCategoryType(?int $categoryId): void
    {
        if ($categoryId !== null && !(new Category($this->pdo))->isType($categoryId, 'documentation')) {
            throw new InvalidArgumentException('Selected category is not a documentation category.');
        }
    }

    private function filters(array $query): array
    {
        return [
            'category_id' => Validator::optionalPositiveInt($query['category_id'] ?? null, 'category_id'),
            'search' => Validator::optionalString($query, 'search', 100),
        ];
    }

    private function albumResponse(array $result): array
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
