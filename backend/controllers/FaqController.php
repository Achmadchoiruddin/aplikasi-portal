<?php
declare(strict_types=1);

class FaqController extends ContentController
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, new Faq($pdo), 'faqs', [
            'question' => 'required', 'answer' => 'required',
            'sort_order' => 'int_default', 'is_active' => 'checkbox',
        ]);
    }
}
