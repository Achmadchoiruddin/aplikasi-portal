<?php
declare(strict_types=1);

class Service extends ContentModel
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, 'services', [
            'category_id', 'name', 'slug', 'logo', 'description', 'url', 'status', 'sort_order',
        ]);
    }
}
