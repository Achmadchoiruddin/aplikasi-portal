<?php
declare(strict_types=1);

namespace Portal\Backend\Faqs;

use InvalidArgumentException;
use PDO;
use Portal\Core\Controller;
use Portal\Core\Csrf;
use Portal\Core\Validator;
use Portal\Models\Faq;

final class FaqController extends Controller
{
    private Faq $faqs;

    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo);
        $this->faqs = new Faq($pdo);
    }

    public function create(array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $data = $this->validate($input);
        $this->pdo->beginTransaction();
        try {
            $id = $this->faqs->create($data);
            $this->audit($user, 'create_faq', 'FAQ ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->faqs->find($id), 'FAQ created.');
    }

    public function index(array $query, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $result = $this->faqs->list(\Portal\Helpers\pagination($query));
        return $this->listResponse($result);
    }

    public function publicIndex(array $query = []): array
    {
        return $this->listResponse($this->faqs->list(\Portal\Helpers\pagination($query), true));
    }

    public function show(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $this->authorize();
        $record = $this->faqs->find(Validator::positiveInt($id));
        if (!$record) {
            throw new InvalidArgumentException('FAQ not found.');
        }
        return $this->ok($record);
    }

    public function publicShow(int $id): array
    {
        $record = $this->faqs->find(Validator::positiveInt($id));
        if (!$record || !(bool) $record['is_active']) {
            throw new InvalidArgumentException('FAQ not found.');
        }
        return $this->ok($record);
    }

    public function update(int $id, array $input, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        $old = $this->faqs->find($id);
        if (!$old) {
            throw new InvalidArgumentException('FAQ not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->faqs->update($id, $this->validate(array_merge($old, $input)));
            $this->audit($user, 'update_faq', 'FAQ ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok($this->faqs->find($id), 'FAQ updated.');
    }

    public function delete(int $id, ?string $csrfToken): array
    {
        Csrf::validate($csrfToken);
        $user = $this->authorize();
        $id = Validator::positiveInt($id);
        if (!$this->faqs->find($id)) {
            throw new InvalidArgumentException('FAQ not found.');
        }
        $this->pdo->beginTransaction();
        try {
            $this->faqs->delete($id);
            $this->audit($user, 'delete_faq', 'FAQ ID ' . $id);
            $this->pdo->commit();
        } catch (\Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
        return $this->ok(null, 'FAQ deleted.');
    }

    private function validate(array $input): array
    {
        return [
            'question' => Validator::requiredString($input, 'question', 255),
            'answer' => Validator::requiredString($input, 'answer', 10000),
            'sort_order' => Validator::integer($input, 'sort_order'),
            'is_active' => Validator::boolean($input, 'is_active', false) ? 1 : 0,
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
