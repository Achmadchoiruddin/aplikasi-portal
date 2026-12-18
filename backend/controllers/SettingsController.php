<?php
declare(strict_types=1);

class SettingsController
{
    public function all(PDO $pdo): array
    {
        return $pdo->query('SELECT setting_key, setting_value FROM settings ORDER BY setting_key')->fetchAll();
    }

    public function save(PDO $pdo, array $input): void
    {
        $allowed = [
            'portal_name', 'institution_name', 'portal_description', 'address', 'phone', 'email',
            'office_hours', 'facebook_url', 'instagram_url', 'history', 'vision', 'mission',
        ];
        $exists = $pdo->prepare('SELECT 1 FROM settings WHERE setting_key = ?');
        $insert = $pdo->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)');
        $update = $pdo->prepare('UPDATE settings SET setting_value = ? WHERE setting_key = ?');
        foreach ($allowed as $key) {
            if (array_key_exists($key, $input)) {
                $value = trim((string) $input[$key]);
                if (text_length($value) > 2000) {
                    throw new InvalidArgumentException('Nilai pengaturan terlalu panjang.');
                }
                $exists->execute([$key]);
                if ($exists->fetchColumn()) {
                    $update->execute([$value, $key]);
                } else {
                    $insert->execute([$key, $value]);
                }
            }
        }
        log_activity($pdo, (int) $_SESSION['admin']['id'], 'update_settings', 'Pengaturan portal diperbarui.');
        flash('success', 'Pengaturan berhasil disimpan.');
    }

    public function map(PDO $pdo): array
    {
        $settings = [];
        foreach ($this->all($pdo) as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $settings;
    }
}
