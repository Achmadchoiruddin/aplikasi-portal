<?php
declare(strict_types=1);

namespace Portal\Backend\Staff;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\StaffPhotoStorage;
use Portal\Core\Validator;
use Portal\Models\StaffMember;

final class StaffController extends Controller
{
    private StaffMember $staff;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->staff = new StaffMember($pdo);
    }

    public function adminIndex(?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        return $this->ok($this->staff->list());
    }

    public function publicIndex(): array
    {
        return $this->ok($this->staff->publicList());
    }

    public function show(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        $record = $this->staff->find(Validator::positiveInt($id));
        if (!$record) {
            throw new InvalidArgumentException('Data petugas tidak ditemukan.');
        }
        return $this->ok($record);
    }

    public function create(array $input, ?array $photoFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $data = $this->validate($input);
        $photo = $this->storeOptionalPhoto($photoFile);
        $data['photo'] = $photo;

        $this->pdo->beginTransaction();
        try {
            $id = $this->staff->create($data);
            $this->audit($user, 'create_staff_member', 'Staff ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            StaffPhotoStorage::delete($photo);
            throw $exception;
        }
        return $this->ok($this->staff->find($id), 'Data petugas berhasil ditambahkan.');
    }

    public function update(int $id, array $input, ?array $photoFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $id = Validator::positiveInt($id);
        $old = $this->staff->find($id);
        if (!$old) {
            throw new InvalidArgumentException('Data petugas tidak ditemukan.');
        }

        $existing = $old;
        $existing['description'] ??= '';
        $data = $this->validate(array_merge($existing, $input));
        $newPhoto = $this->storeOptionalPhoto($photoFile);
        $data['photo'] = $newPhoto ?? $old['photo'];

        $this->pdo->beginTransaction();
        try {
            $this->staff->update($id, $data);
            $this->audit($user, 'update_staff_member', 'Staff ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            StaffPhotoStorage::delete($newPhoto);
            throw $exception;
        }
        if ($newPhoto !== null && $old['photo'] !== $newPhoto) {
            StaffPhotoStorage::delete($old['photo']);
        }
        return $this->ok($this->staff->find($id), 'Data petugas berhasil diperbarui.');
    }

    public function setStatus(int $id, string $status, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $id = Validator::positiveInt($id);
        $status = Validator::enum($status, ['active', 'inactive'], 'status');
        if (!$this->staff->find($id)) {
            throw new InvalidArgumentException('Data petugas tidak ditemukan.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->staff->update($id, ['status' => $status]);
            $this->audit($user, 'set_staff_member_status', "Staff ID {$id}: {$status}");
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(['id' => $id, 'status' => $status], 'Status petugas berhasil diperbarui.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $id = Validator::positiveInt($id);
        $record = $this->staff->find($id);
        if (!$record) {
            throw new InvalidArgumentException('Data petugas tidak ditemukan.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->staff->delete($id);
            $this->audit($user, 'delete_staff_member', 'Staff ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        StaffPhotoStorage::delete($record['photo']);
        return $this->ok(null, 'Data petugas berhasil dihapus.');
    }

    private function validate(array $input): array
    {
        return [
            'name' => Validator::requiredString($input, 'name', 150),
            'position' => Validator::requiredString($input, 'position', 150),
            'description' => Validator::optionalString($input, 'description', 1000),
            'status' => Validator::enum($input['status'] ?? null, ['active', 'inactive'], 'status'),
            'sort_order' => Validator::integer($input, 'sort_order'),
        ];
    }

    private function storeOptionalPhoto(?array $photoFile): ?string
    {
        if ($photoFile === null || ($photoFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return StaffPhotoStorage::store($photoFile);
    }
}
