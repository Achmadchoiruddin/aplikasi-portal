<?php
declare(strict_types=1);

class Faq extends ContentModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'faqs', ['question', 'answer', 'sort_order', 'is_active']);
    }
}
