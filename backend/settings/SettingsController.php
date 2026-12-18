<?php
declare(strict_types=1);

namespace Portal\Backend\Settings;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Upload;
use Portal\Core\Validator;
use Portal\Models\Setting;

final class SettingsController extends Controller
{
    public const DEFAULT_HOME_HERO_IMAGE = 'settings/e860a4d16fb91f790b96af810c0661f9.jpg';

    private const ALLOWED_KEYS = [
        'portal_name', 'institution_name', 'portal_description', 'address', 'phone', 'email',
        'office_hours', 'facebook_url', 'instagram_url', 'history', 'vision', 'mission',
    ];

    private Setting $settings;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->settings = new Setting($pdo);
    }

    public function index(?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        return $this->ok($this->settings->all());
    }

    public function publicSettings(): array
    {
        $settings = $this->settings->all();
        $publicKeys = [...self::ALLOWED_KEYS, 'portal_logo', 'profile_image', 'home_hero_image'];
        return $this->ok(array_intersect_key($settings, array_flip($publicKeys)));
    }

    public function update(
        array $input,
        ?array $logoFile,
        ?string $csrfToken,
        ?array $profileImageFile = null
    ): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $data = [];
        foreach (self::ALLOWED_KEYS as $key) {
            if (!array_key_exists($key, $input)) {
                continue;
            }
            if (!is_string($input[$key]) && !is_numeric($input[$key])) {
                throw new InvalidArgumentException("Setting {$key} must be a scalar string.");
            }
            $value = trim((string) $input[$key]);
            if (\Portal\Helpers\textLength($value) > 4000) {
                throw new InvalidArgumentException("Setting {$key} is too long.");
            }
            if ($key === 'portal_name' && $value === '') {
                throw new InvalidArgumentException('Portal name cannot be empty.');
            }
            if ($key === 'email' && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('Portal email is invalid.');
            }
            if (in_array($key, ['facebook_url', 'instagram_url'], true) && $value !== '') {
                $value = Validator::url([$key => $value], $key);
            }
            $data[$key] = $value;
        }
        $hasLogoUpload = $logoFile !== null && ($logoFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $hasProfileImageUpload = $profileImageFile !== null
            && ($profileImageFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        if ($data === [] && !$hasLogoUpload && !$hasProfileImageUpload) {
            throw new InvalidArgumentException('No setting values were supplied.');
        }

        $oldLogo = $this->settings->get('portal_logo');
        $newLogo = $oldLogo;
        $oldProfileImage = $this->settings->get('profile_image');
        $newProfileImage = $oldProfileImage;
        try {
            if ($hasLogoUpload) {
                $newLogo = Upload::store($logoFile, 'settings');
            }
            if ($hasProfileImageUpload) {
                $newProfileImage = Upload::store($profileImageFile, 'settings');
            }
            $this->pdo->beginTransaction();
            foreach ($data as $key => $value) {
                $this->settings->set($key, $value);
            }
            if ($newLogo !== $oldLogo && $newLogo !== null) {
                $this->settings->set('portal_logo', $newLogo);
            }
            if ($newProfileImage !== $oldProfileImage && $newProfileImage !== null) {
                $this->settings->set('profile_image', $newProfileImage);
            }
            $this->audit($user, 'update_settings', 'Portal settings updated.');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($newLogo !== $oldLogo && $newLogo !== null) {
                Upload::delete($newLogo);
            }
            if ($newProfileImage !== $oldProfileImage && $newProfileImage !== null) {
                Upload::delete($newProfileImage);
            }
            throw $exception;
        }
        if ($oldLogo !== $newLogo) {
            Upload::delete($oldLogo);
        }
        if ($oldProfileImage !== $newProfileImage) {
            Upload::delete($oldProfileImage);
        }
        return $this->ok($this->settings->all(), 'Settings updated.');
    }

    public function removeImage(string $key, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        if (!in_array($key, ['portal_logo', 'profile_image'], true)) {
            throw new InvalidArgumentException('Invalid image setting.');
        }

        $oldPath = $this->settings->get($key);
        $this->pdo->beginTransaction();
        try {
            $this->settings->set($key, '');
            $this->audit($user, 'remove_settings_image', $key);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        Upload::delete($oldPath);
        return $this->ok($this->settings->all(), 'Image removed.');
    }

    public function updateHomeHero(array $input, ?array $heroFile, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        if (
            $heroFile === null
            || ($heroFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE
        ) {
            throw new InvalidArgumentException('Pilih foto background beranda terlebih dahulu.');
        }

        $oldHero = $this->settings->get('home_hero_image');
        $newHero = Upload::store($heroFile, 'settings');

        $this->pdo->beginTransaction();
        try {
            $this->settings->set('home_hero_image', $newHero);
            $this->audit($user, 'update_home_hero', 'Foto background beranda diperbarui.');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            Upload::delete($newHero);
            throw $exception;
        }

        if ($oldHero !== null && $oldHero !== '' && $oldHero !== self::DEFAULT_HOME_HERO_IMAGE) {
            Upload::delete($oldHero);
        }
        return $this->ok($this->settings->all(), 'Foto background beranda berhasil disimpan.');
    }

    public function resetHomeHero(?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize(['admin']);
        $oldHero = $this->settings->get('home_hero_image');

        $this->pdo->beginTransaction();
        try {
            $this->settings->set('home_hero_image', self::DEFAULT_HOME_HERO_IMAGE);
            $this->audit($user, 'reset_home_hero', 'Foto background beranda dikembalikan ke foto default.');
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }

        if ($oldHero !== null && $oldHero !== '' && $oldHero !== self::DEFAULT_HOME_HERO_IMAGE) {
            Upload::delete($oldHero);
        }
        return $this->ok($this->settings->all(), 'Foto background beranda dikembalikan ke default.');
    }
}
