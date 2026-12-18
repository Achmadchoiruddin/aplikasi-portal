<?php
declare(strict_types=1);

class ServiceController extends ContentController
{
    public function __construct(PDO $pdo)
    {
        parent::__construct($pdo, new Service($pdo), 'services', [
            'name' => 'required', 'description' => 'required', 'url' => 'required',
            'category_id' => 'int', 'status' => 'service_status', 'sort_order' => 'int_default',
        ], 'logo', 'services');
    }
}
