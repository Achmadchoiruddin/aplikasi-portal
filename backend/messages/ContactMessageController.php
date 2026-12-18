<?php
declare(strict_types=1);

namespace Portal\Backend\Messages;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Validator;
use Portal\Models\ContactMessage;

final class ContactMessageController extends Controller
{
    private ContactMessage $messages;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->messages = new ContactMessage($pdo);
    }

    public function submit(array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        if (trim((string) ($input['website'] ?? '')) !== '') {
            throw new InvalidArgumentException('Pengiriman tidak valid.');
        }

        $name = Validator::requiredString($input, 'name', 120);
        $subject = Validator::requiredString($input, 'subject', 180);
        $message = Validator::requiredString($input, 'message', 5000);
        $email = null;
        $phone = null;

        if (trim((string) ($input['email'] ?? '')) !== '') {
            $email = Validator::email($input, 'email');
        }
        if (trim((string) ($input['phone'] ?? '')) !== '') {
            $phone = Validator::optionalString($input, 'phone', 30);
            if ($phone !== null && !preg_match('/^[0-9+(). -]{6,30}$/', $phone)) {
                throw new InvalidArgumentException('Nomor telepon tidak valid.');
            }
        }

        $ipAddress = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $now = $this->pdo->query('SELECT CURRENT_TIMESTAMP')->fetchColumn();
        $cutoff = (new \DateTimeImmutable((string) $now))->modify('-15 minutes')->format('Y-m-d H:i:s');
        if ($this->messages->countByIpSince($ipAddress, $cutoff) >= 5) {
            throw new InvalidArgumentException('Terlalu banyak pesan dikirim. Coba kembali dalam 15 menit.');
        }

        $id = $this->messages->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'subject' => $subject,
            'message' => $message,
            'ip_address' => $ipAddress,
            'status' => 'new',
        ]);
        return $this->ok(['id' => $id], 'Pesan Anda berhasil dikirim.');
    }

    public function inbox(array $query): array
    {
        $this->authorize(['admin']);
        $pagination = \Portal\Helpers\pagination($query);
        $status = (string) ($query['status'] ?? '');
        $result = $this->messages->list($pagination['page'], $pagination['limit'], $status);
        return $this->ok($result['items'], null, [
            'pagination' => [
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total' => $result['total'],
                'pages' => $result['pages'],
            ],
            'new_count' => $this->messages->countStatus('new'),
        ]);
    }

    public function markRead(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        if (!$this->messages->markRead($id)) {
            throw new InvalidArgumentException('Pesan tidak ditemukan.');
        }
        return $this->ok(null, 'Pesan ditandai sudah dibaca.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize(['admin']);
        if (!$this->messages->delete($id)) {
            throw new InvalidArgumentException('Pesan tidak ditemukan.');
        }
        return $this->ok(null, 'Pesan berhasil dihapus.');
    }
}
