<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers/functions.php';
require_once dirname(__DIR__) . '/bootstrap.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/models/ContentModel.php';
require_once __DIR__ . '/models/User.php';
require_once __DIR__ . '/models/Service.php';
require_once __DIR__ . '/models/News.php';
require_once __DIR__ . '/models/Education.php';
require_once __DIR__ . '/models/Documentation.php';
require_once __DIR__ . '/models/Faq.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/DashboardController.php';
require_once __DIR__ . '/controllers/ContentController.php';
require_once __DIR__ . '/controllers/ServiceController.php';
require_once __DIR__ . '/controllers/NewsController.php';
require_once __DIR__ . '/controllers/EducationController.php';
require_once __DIR__ . '/controllers/DocumentationController.php';
require_once __DIR__ . '/controllers/FaqController.php';
require_once __DIR__ . '/controllers/SettingsController.php';
