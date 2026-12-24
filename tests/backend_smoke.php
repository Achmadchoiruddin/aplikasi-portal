<?php
declare(strict_types=1);

require dirname(__DIR__) . '/bootstrap.php';

function assertTest(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function assertThrows(callable $operation, string $exceptionClass, string $message): void
{
    try {
        $operation();
    } catch (Throwable $exception) {
        if ($exception instanceof $exceptionClass) {
            return;
        }
        throw new RuntimeException($message . ': got ' . get_class($exception), 0, $exception);
    }
    throw new RuntimeException($message . ': no exception was thrown');
}

function renderAdminPage(string $path): string
{
    ob_start();
    require $path;
    return (string) ob_get_clean();
}

function renderPublicPage(string $path): string
{
    global $portalBaseUrl, $portalPdo, $portalDatabaseAvailable, $portalSettings;
    ob_start();
    require $path;
    return (string) ob_get_clean();
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$pdo->exec('PRAGMA foreign_keys = ON');
foreach ([
    'CREATE TABLE users (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, username TEXT UNIQUE NOT NULL, email TEXT UNIQUE NOT NULL, password TEXT NOT NULL, role TEXT NOT NULL, is_active INTEGER NOT NULL, last_login TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE categories (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, slug TEXT UNIQUE NOT NULL, type TEXT NOT NULL, description TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE services (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NULL REFERENCES categories(id) ON DELETE RESTRICT, name TEXT, slug TEXT UNIQUE, logo TEXT NULL, description TEXT, url TEXT, status TEXT, sort_order INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE news (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NULL REFERENCES categories(id) ON DELETE SET NULL, title TEXT, slug TEXT UNIQUE, thumbnail TEXT NULL, summary TEXT NULL, content TEXT, author_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL, status TEXT, published_at TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE education (id INTEGER PRIMARY KEY AUTOINCREMENT, category_id INTEGER NULL REFERENCES categories(id) ON DELETE SET NULL, title TEXT, slug TEXT UNIQUE, thumbnail TEXT NULL, summary TEXT NULL, content TEXT, source_reference TEXT NULL, author_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL, status TEXT, published_at TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE documentation_albums (id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, slug TEXT UNIQUE, description TEXT NULL, event_date TEXT NULL, category_id INTEGER NULL REFERENCES categories(id) ON DELETE SET NULL, status TEXT, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE documentation_photos (id INTEGER PRIMARY KEY AUTOINCREMENT, album_id INTEGER REFERENCES documentation_albums(id) ON DELETE CASCADE, filename TEXT UNIQUE, caption TEXT NULL, sort_order INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE faqs (id INTEGER PRIMARY KEY AUTOINCREMENT, question TEXT, answer TEXT, sort_order INTEGER, is_active INTEGER, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE staff_members (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, position TEXT NOT NULL, description TEXT NULL, photo TEXT NULL UNIQUE, status TEXT NOT NULL DEFAULT "active", sort_order INTEGER NOT NULL DEFAULT 0, created_at TEXT DEFAULT CURRENT_TIMESTAMP, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE settings (id INTEGER PRIMARY KEY AUTOINCREMENT, setting_key TEXT UNIQUE, setting_value TEXT, updated_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE activity_logs (id INTEGER PRIMARY KEY AUTOINCREMENT, user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL, activity TEXT, description TEXT NULL, ip_address TEXT NULL, created_at TEXT DEFAULT CURRENT_TIMESTAMP)',
    'CREATE TABLE contact_messages (id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, email TEXT NULL, phone TEXT NULL, subject TEXT NOT NULL, message TEXT NOT NULL, ip_address TEXT NULL, status TEXT NOT NULL DEFAULT "new", created_at TEXT DEFAULT CURRENT_TIMESTAMP, read_at TEXT NULL)',
] as $statement) {
    $pdo->exec($statement);
}
\Portal\Core\Database::useConnection($pdo);

$userModel = new \Portal\Models\User($pdo);
$adminId = $userModel->create([
    'name' => 'Smoke Admin',
    'username' => 'smoke-admin',
    'email' => 'smoke@example.test',
    'password' => 'InitialPassword12A',
    'role' => 'admin',
    'is_active' => 1,
]);
$editorId = $userModel->create([
    'name' => 'Smoke Editor',
    'username' => 'smoke-editor',
    'email' => 'editor@example.test',
    'password' => 'InitialPassword12A',
    'role' => 'editor',
    'is_active' => 1,
]);
\Portal\Core\Session::setUser([
    'id' => $adminId,
    'name' => 'Smoke Admin',
    'username' => 'smoke-admin',
    'email' => 'smoke@example.test',
    'role' => 'admin',
]);
$csrf = \Portal\Core\Csrf::token();

assertTest(\Portal\Core\Upload::isSupportedImage('image/jpeg', 'jpg'), 'JPG uploads were rejected.');
assertTest(\Portal\Core\Upload::isSupportedImage('image/jpeg', 'jpeg'), 'JPEG extension uploads were rejected.');
assertTest(!\Portal\Core\Upload::isSupportedImage('image/png', 'jpg'), 'Mismatched image MIME and extension were accepted.');
assertTest(!\Portal\Core\Upload::isSupportedImage('image/svg+xml', 'svg'), 'Unsupported SVG uploads were accepted.');

$categories = new \Portal\Backend\Categories\CategoryController($pdo);
$serviceCategory = $categories->create(['name' => 'Service smoke', 'type' => 'service'], $csrf)['data']['id'];
$newsCategory = $categories->create(['name' => 'News smoke', 'type' => 'news'], $csrf)['data']['id'];
$educationCategory = $categories->create(['name' => 'Education smoke', 'type' => 'education'], $csrf)['data']['id'];
$documentationCategory = $categories->create(['name' => 'Documentation smoke', 'type' => 'documentation'], $csrf)['data']['id'];
$categories->update($newsCategory, ['name' => 'Updated news smoke'], $csrf);

$services = new \Portal\Backend\Services\ServiceController($pdo);
$serviceId = $services->create([
    'name' => 'Service smoke test',
    'description' => 'Test service',
    'url' => 'https://example.test/service',
    'category_id' => $serviceCategory,
], null, $csrf)['data']['id'];
$secondServiceId = $services->create([
    'name' => 'Second service smoke test',
    'description' => 'Second service',
    'url' => 'https://example.test/second',
    'category_id' => $serviceCategory,
], null, $csrf)['data']['id'];
$customServiceId = $services->create([
    'name' => 'Custom category service',
    'description' => 'A service with a new category',
    'url' => 'https://example.test/custom-category',
    'category_id' => 'other',
    'new_category_name' => 'Layanan Khusus',
], null, $csrf)['data']['id'];
$customCategoryId = (int) $services->show($customServiceId, $csrf)['data']['category_id'];
$reusedCategoryServiceId = $services->create([
    'name' => 'Reused category service',
    'description' => 'Reuses the matching category',
    'url' => 'https://example.test/reused-category',
    'category_id' => 'other',
    'new_category_name' => 'layanan khusus',
], null, $csrf)['data']['id'];
assertTest(
    (int) $services->show($reusedCategoryServiceId, $csrf)['data']['category_id'] === $customCategoryId,
    'A matching custom service category was duplicated.'
);
assertThrows(
    fn() => $services->create([
        'name' => 'Missing custom category name',
        'description' => 'Invalid custom category',
        'url' => 'https://example.test/missing-category-name',
        'category_id' => 'other',
    ], null, $csrf),
    InvalidArgumentException::class,
    'A custom category was accepted without a name.'
);
$services->update($secondServiceId, ['description' => 'Updated second service'], null, $csrf);
assertTest(
    $services->show($secondServiceId, $csrf)['data']['description'] === 'Updated second service',
    'Service update failed.'
);
assertTest($services->publicShow($serviceId)['data']['id'] === $serviceId, 'Active service was not public.');
$services->reorder([$secondServiceId, $serviceId, $customServiceId, $reusedCategoryServiceId], $csrf);
$services->setStatus($serviceId, 'inactive', $csrf);
assertThrows(fn() => $services->publicShow($serviceId), InvalidArgumentException::class, 'Inactive service was exposed.');
assertThrows(
    fn() => $services->create(['name' => 'Unsafe URL', 'description' => 'x', 'url' => 'javascript:alert(1)'], null, $csrf),
    InvalidArgumentException::class,
    'Unsafe service URL was accepted.'
);
assertThrows(
    fn() => $categories->delete($serviceCategory, $csrf),
    InvalidArgumentException::class,
    'A category in use was deleted.'
);
$services->delete($serviceId, $csrf);
$services->delete($secondServiceId, $csrf);
$services->delete($customServiceId, $csrf);
$services->delete($reusedCategoryServiceId, $csrf);
$categories->delete($customCategoryId, $csrf);
$categories->delete($serviceCategory, $csrf);

$news = new \Portal\Backend\News\NewsController($pdo);
$news->create(['title' => 'Draft smoke', 'content' => 'Draft', 'category_id' => $newsCategory], null, $csrf);
assertTest($news->publicIndex(['page' => 1])['data'] === [], 'Draft news was exposed publicly.');
$newsId = $news->create([
    'title' => 'Published smoke',
    'content' => 'Published',
    'category_id' => $newsCategory,
    'status' => 'published',
    'published_at' => gmdate('Y-m-d H:i:s', time() - 3600),
], null, $csrf)['data']['id'];
$news->update($newsId, ['summary' => 'Updated summary'], null, $csrf);
assertTest($news->publicShow($newsId)['data']['summary'] === 'Updated summary', 'News update failed.');
assertTest($news->publicShow($newsId)['data']['id'] === $newsId, 'Published news was not readable.');
$news->delete($newsId, $csrf);
assertThrows(fn() => $news->show($newsId, $csrf), InvalidArgumentException::class, 'News deletion failed.');

$education = new \Portal\Backend\Education\EducationController($pdo);
$educationId = $education->create([
    'title' => 'Education smoke',
    'content' => 'Material',
    'category_id' => $educationCategory,
    'status' => 'published',
    'published_at' => gmdate('Y-m-d H:i:s', time() - 3600),
], null, $csrf)['data']['id'];
$education->update($educationId, ['summary' => 'Updated material summary'], null, $csrf);
assertTest($education->publicShow($educationId)['data']['summary'] === 'Updated material summary', 'Education update failed.');
assertTest($education->publicShow($educationId)['data']['id'] === $educationId, 'Published education was not readable.');
$education->delete($educationId, $csrf);
assertThrows(fn() => $education->show($educationId, $csrf), InvalidArgumentException::class, 'Education deletion failed.');

$documentation = new \Portal\Backend\Documentation\DocumentationController($pdo);
$albumId = $documentation->createAlbum([
    'title' => 'Album smoke',
    'category_id' => $documentationCategory,
    'event_date' => date('Y-m-d'),
    'status' => 'published',
], $csrf)['data']['id'];
$documentation->updateAlbum($albumId, ['description' => 'Updated album'], $csrf);
assertTest($documentation->album($albumId, $csrf)['data']['description'] === 'Updated album', 'Album update failed.');
$photoInsert = $pdo->prepare(
    'INSERT INTO documentation_photos (album_id, filename, caption, sort_order) VALUES (?, ?, ?, ?)'
);
$photoInsert->execute([$albumId, 'documentation/smoke-a.jpg', 'A', 0]);
$photoInsert->execute([$albumId, 'documentation/smoke-b.jpg', 'B', 1]);
$documentation->reorderPhotos($albumId, [2, 1], $csrf);
assertTest((int) $documentation->publicAlbum($albumId)['data']['photos'][0]['id'] === 2, 'Photo order was not updated.');
$fileToClean = PORTAL_ROOT . '/uploads/documentation/smoke-a.jpg';
file_put_contents($fileToClean, 'test');
try {
    $documentation->deleteAlbum($albumId, $csrf);
    assertTest(!file_exists($fileToClean), 'Album deletion did not remove the photo file.');
} finally {
    if (file_exists($fileToClean)) {
        unlink($fileToClean);
    }
}

$faqs = new \Portal\Backend\Faqs\FaqController($pdo);
$faqId = $faqs->create(['question' => 'FAQ smoke', 'answer' => 'Answer', 'is_active' => true], $csrf)['data']['id'];
$faqs->update($faqId, ['answer' => 'Updated answer'], $csrf);
assertTest($faqs->publicShow($faqId)['data']['answer'] === 'Updated answer', 'FAQ update failed.');
assertTest($faqs->publicShow($faqId)['data']['id'] === $faqId, 'Active FAQ was not readable.');
$faqs->delete($faqId, $csrf);
assertThrows(fn() => $faqs->show($faqId, $csrf), InvalidArgumentException::class, 'FAQ deletion failed.');

$settings = new \Portal\Backend\Settings\SettingsController($pdo);
$settings->update([
    'portal_name' => 'Smoke Portal',
    'institution_name' => 'Smoke Office',
    'email' => 'portal@example.test',
], null, $csrf);
$settingModel = new \Portal\Models\Setting($pdo);
$settingModel->set(
    'address',
    'CM8W+CV2, Jl. Nasional III, Cigeulis, Kec. Cigeulis, Kabupaten Pandeglang, Banten 42282'
);
$settingModel->set('portal_logo', 'settings/' . str_repeat('c', 32) . '.jpg');
$settingModel->set('profile_image', 'settings/' . str_repeat('a', 32) . '.jpg');
$settingModel->set('home_hero_image', 'settings/' . str_repeat('b', 32) . '.jpg');
$settings->update(['portal_description' => 'Updated portal description'], null, $csrf);
assertTest($settings->publicSettings()['data']['portal_name'] === 'Smoke Portal', 'Settings update failed.');
assertTest(
    $settings->publicSettings()['data']['institution_name'] === 'Smoke Office',
    'Institution name setting update failed.'
);
assertTest(
    $settings->publicSettings()['data']['profile_image'] === 'settings/' . str_repeat('a', 32) . '.jpg',
    'Profile image was not exposed to the public frontend or was cleared by a text-only settings update.'
);
assertTest(
    $settings->publicSettings()['data']['home_hero_image'] === 'settings/' . str_repeat('b', 32) . '.jpg',
    'Home hero image was not exposed to the public frontend or was cleared by a text-only settings update.'
);
$resetCsrf = \Portal\Core\Csrf::token();
$settings->resetHomeHero($resetCsrf);
assertTest(
    $settings->publicSettings()['data']['home_hero_image'] === \Portal\Backend\Settings\SettingsController::DEFAULT_HOME_HERO_IMAGE,
    'Home hero default reset failed.'
);
$contactController = new \Portal\Backend\Messages\ContactMessageController($pdo);
$contactSubmitCsrf = \Portal\Core\Csrf::token();
$contactResult = $contactController->submit([
    'name' => 'Pengunjung Smoke',
    'email' => 'pengunjung@example.test',
    'phone' => '+628123456789',
    'subject' => 'Pertanyaan layanan nikah',
    'message' => 'Mohon informasi persyaratan layanan nikah.',
], $contactSubmitCsrf);
$contactId = (int) $contactResult['data']['id'];
$inbox = $contactController->inbox(['page' => 1, 'limit' => 20]);
assertTest($inbox['meta']['new_count'] === 1, 'Submitted contact message was not counted as new.');
assertTest($inbox['data'][0]['id'] === $contactId, 'Submitted contact message was not listed in admin inbox.');
$contactController->markRead($contactId, \Portal\Core\Csrf::token());
assertTest($contactController->inbox(['page' => 1, 'limit' => 20])['meta']['new_count'] === 0, 'Read contact message remained new.');
$contactController->delete($contactId, \Portal\Core\Csrf::token());
assertTest($contactController->inbox(['page' => 1, 'limit' => 20])['data'] === [], 'Deleted contact message remained in inbox.');
assertThrows(
    fn() => \Portal\Core\Validator::url(['url' => 'javascript:alert(1)'], 'url'),
    InvalidArgumentException::class,
    'Unsafe URL validation did not reject javascript.'
);
assertThrows(
    fn() => \Portal\Core\Csrf::validate('invalid-token'),
    \Portal\Core\HttpException::class,
    'CSRF validation did not reject an invalid token.'
);

$auth = new \Portal\Backend\Auth\AuthController($pdo);
$auth->login('smoke-admin', 'InitialPassword12A', \Portal\Core\Csrf::token());
$userList = $auth->users(['page' => 1, 'limit' => 10], \Portal\Core\Csrf::token());
assertTest(!array_key_exists('password', $userList['data'][0]), 'Password hash leaked in user listing.');
$auth->changePassword([
    'current_password' => 'InitialPassword12A',
    'new_password' => 'ChangedPassword23A',
    'confirm_password' => 'ChangedPassword23A',
], \Portal\Core\Csrf::token());
assertTest(password_verify('ChangedPassword23A', $userModel->findById($adminId)['password']), 'Password change failed.');
$editor = $userModel->findById($editorId);
\Portal\Core\Session::setUser([
    'id' => $editorId,
    'name' => $editor['name'],
    'username' => $editor['username'],
    'email' => $editor['email'],
    'role' => $editor['role'],
]);
assertTest(
    \Portal\Backend\Auth\AuthMiddleware::requireRole($pdo, ['editor'])['id'] === $editorId,
    'Editor role authorization failed.'
);
assertThrows(
    fn() => \Portal\Backend\Auth\AuthMiddleware::requireRole($pdo, ['admin']),
    \Portal\Core\HttpException::class,
    'Editor was allowed to use an admin-only role.'
);
\Portal\Core\Session::setUser([
    'id' => $adminId,
    'name' => 'Smoke Admin',
    'username' => 'smoke-admin',
    'email' => 'smoke@example.test',
    'role' => 'admin',
]);
$auth->setAccountStatus($editorId, false, \Portal\Core\Csrf::token());
assertTest((int) $userModel->findById($editorId)['is_active'] === 0, 'Account deactivation failed.');
assertThrows(
    fn() => \Portal\Backend\Auth\AuthMiddleware::requireRole($pdo, ['editor']),
    \Portal\Core\HttpException::class,
    'Deactivated editor session remained authorized.'
);
$auth->login('smoke-admin', 'ChangedPassword23A', \Portal\Core\Csrf::token());
$auth->logout(\Portal\Core\Csrf::token());
assertTest(\Portal\Core\Session::user() === null, 'Logout did not clear the session.');

$_SERVER['REQUEST_METHOD'] = 'GET';
$_POST = [];
$loginHtml = renderAdminPage(dirname(__DIR__) . '/admin/login.php');
assertTest(str_contains($loginHtml, 'Username atau email'), 'Admin login page did not render.');
$loginCsrf = $_SESSION['portal_csrf'] ?? null;
assertTest(is_string($loginCsrf), 'Admin login page did not issue a CSRF token.');
for ($attempt = 0; $attempt < 5; $attempt++) {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['_csrf' => $loginCsrf, 'login' => 'missing-admin', 'password' => 'WrongPassword1'];
    $loginHtml = renderAdminPage(dirname(__DIR__) . '/admin/login.php');
    assertTest(str_contains($loginHtml, 'tidak sesuai'), 'Failed admin login was not rejected.');
}
$_POST = ['_csrf' => $loginCsrf, 'login' => 'missing-admin', 'password' => 'WrongPassword1'];
$loginHtml = renderAdminPage(dirname(__DIR__) . '/admin/login.php');
assertTest(str_contains($loginHtml, 'Terlalu banyak percobaan masuk'), 'Admin login rate limit was not enforced.');

$admin = $userModel->findById($adminId);
\Portal\Core\Session::setUser([
    'id' => $adminId,
    'name' => $admin['name'],
    'username' => $admin['username'],
    'email' => $admin['email'],
    'role' => $admin['role'],
]);
$_SERVER['REQUEST_METHOD'] = 'GET';
$_GET = [];
foreach ([
    'admin/dashboard.php' => 'Selamat datang',
    'admin/services/index.php' => 'Layanan digital',
    'admin/news/index.php' => 'Berita',
    'admin/education/index.php' => 'Edukasi',
    'admin/documentation/index.php' => 'Dokumentasi',
    'admin/faqs/index.php' => 'FAQ',
    'admin/categories/index.php' => 'Manajemen kategori',
    'admin/home-appearance/index.php' => 'Pengaturan Tampilan Beranda',
    'admin/settings/index.php' => 'Pengaturan portal',
    'admin/users/index.php' => 'Manajemen administrator',
    'admin/activity/index.php' => 'Log aktivitas',
] as $page => $expectedText) {
    $html = renderAdminPage(dirname(__DIR__) . '/' . $page);
    assertTest(str_contains($html, $expectedText), 'Admin page did not render expected content: ' . $page);
}
$_GET = ['action' => 'create'];
$serviceCreateHtml = renderAdminPage(dirname(__DIR__) . '/admin/services/index.php');
assertTest(
    str_contains($serviceCreateHtml, 'Lainnya (ketik nama kategori)')
        && str_contains($serviceCreateHtml, 'name="new_category_name"'),
    'Service category form did not render the custom category option and field.'
);
$_GET = [];
$_GET = ['action' => 'photos', 'id' => (string) $documentation->createAlbum([
    'title' => 'Admin photo page smoke',
    'category_id' => $documentationCategory,
    'status' => 'draft',
], \Portal\Core\Csrf::token())['data']['id']];
$pdo->prepare(
    'INSERT INTO documentation_photos (album_id, filename, caption, sort_order) VALUES (?, ?, ?, ?)'
)->execute([(int) $_GET['id'], 'documentation/' . str_repeat('a', 32) . '.jpg', 'Photo smoke', 0]);
$photoPage = renderAdminPage(dirname(__DIR__) . '/admin/documentation/index.php');
assertTest(str_contains($photoPage, 'Foto album') && str_contains($photoPage, 'Simpan keterangan/urutan'), 'Admin album photo management page did not render.');
$settingsPage = renderAdminPage(dirname(__DIR__) . '/admin/settings/index.php');
assertTest(
    str_contains($settingsPage, 'name="profile_image"')
        && str_contains($settingsPage, 'Foto gedung/kantor KUA')
        && str_contains($settingsPage, 'Hapus logo portal')
        && str_contains($settingsPage, 'Hapus foto gedung/kantor KUA')
        && !str_contains($settingsPage, 'name="home_hero_image"')
        && !str_contains($settingsPage, 'Foto KUA untuk Beranda'),
    'Admin settings page did not render image removal controls.'
);
$homePage = renderPublicPage(dirname(__DIR__) . '/frontend/pages/beranda.php');
assertTest(
    str_contains($homePage, 'hero-section-photo')
        && str_contains($homePage, '--hero-background-image')
        && str_contains($homePage, '/uploads/settings/e860a4d16fb91f790b96af810c0661f9.jpg')
        && str_contains($homePage, 'Portal Gateway')
        && str_contains($homePage, 'KUA Cigeulis')
        && !str_contains($homePage, 'hero-art')
        && !str_contains($homePage, 'hero-office-image'),
    'Public homepage did not render the KUA hero photo with the requested gateway title.'
);
$profilePage = renderPublicPage(dirname(__DIR__) . '/frontend/pages/profil.php');
assertTest(
    str_contains($profilePage, 'Foto gedung/kantor KUA Cigeulis')
        && str_contains($profilePage, '/uploads/settings/' . str_repeat('a', 32) . '.jpg')
        && !str_contains($profilePage, 'Lihat lokasi di Google Maps')
        && !str_contains($profilePage, 'google.com/maps/search')
        && str_contains($profilePage, 'Kantor Urusan Agama (KUA) Cigeulis'),
    'Public KUA profile page did not render the configured office photo.'
);
$staffController = new \Portal\Backend\Staff\StaffController($pdo);
$staffCsrf = \Portal\Core\Csrf::token();
$firstStaff = $staffController->create([
    'name' => 'Petugas Smoke 01',
    'position' => 'Penghulu',
    'description' => 'Data uji petugas.',
    'status' => 'active',
    'sort_order' => 1,
], null, $staffCsrf)['data'];
assertTest($firstStaff['photo'] === null, 'Creating a staff record without a photo should leave photo empty.');
$staffController->update((int) $firstStaff['id'], [
    'name' => 'Petugas Smoke Updated',
    'position' => 'Penghulu Senior',
    'description' => 'Deskripsi diperbarui.',
    'status' => 'active',
    'sort_order' => 2,
], null, $staffCsrf);
assertTest(
    $staffController->show((int) $firstStaff['id'], $staffCsrf)['data']['name'] === 'Petugas Smoke Updated',
    'Staff update did not persist.'
);
$staffController->setStatus((int) $firstStaff['id'], 'inactive', $staffCsrf);
assertTest($staffController->publicIndex()['data'] === [], 'Inactive staff appeared in the public list.');
$staffController->setStatus((int) $firstStaff['id'], 'active', $staffCsrf);
$additionalStaffIds = [];
for ($index = 2; $index <= 14; $index++) {
    $created = $staffController->create([
        'name' => 'Petugas Smoke ' . sprintf('%02d', $index),
        'position' => 'Petugas',
        'description' => '',
        'status' => 'active',
        'sort_order' => $index,
    ], null, $staffCsrf)['data'];
    $additionalStaffIds[] = (int) $created['id'];
}
assertTest(count($staffController->publicIndex()['data']) === 12, 'Public staff list did not enforce the 12-person limit.');
$staffController->setStatus($additionalStaffIds[0], 'inactive', $staffCsrf);
assertTest(
    count(array_filter($staffController->publicIndex()['data'], static fn(array $staff): bool => $staff['status'] !== 'active')) === 0,
    'Inactive staff remained visible after status change.'
);
$staffController->delete((int) $firstStaff['id'], $staffCsrf);
assertThrows(
    fn() => $staffController->show((int) $firstStaff['id'], $staffCsrf),
    InvalidArgumentException::class,
    'Deleted staff record was still available.'
);
assertThrows(
    fn() => \Portal\Core\StaffPhotoStorage::store([
        'name' => 'not-an-upload.php',
        'tmp_name' => __FILE__,
        'size' => filesize(__FILE__),
        'error' => UPLOAD_ERR_OK,
    ]),
    InvalidArgumentException::class,
    'Staff photo storage accepted a local non-upload file.'
);
$staffController->delete($additionalStaffIds[0], $staffCsrf);
assertTest(count($staffController->publicIndex()['data']) === 12, 'Deleting a staff record did not persist.');
\Portal\Core\Session::setUser([
    'id' => $editorId,
    'name' => 'Smoke Editor',
    'username' => 'smoke-editor',
    'email' => 'editor@example.test',
    'role' => 'editor',
]);
assertThrows(
    fn() => $staffController->adminIndex($staffCsrf),
    \Portal\Core\HttpException::class,
    'Editor should not have access to staff management.'
);
\Portal\Core\Session::setUser([
    'id' => $adminId,
    'name' => 'Smoke Admin',
    'username' => 'smoke-admin',
    'email' => 'smoke@example.test',
    'role' => 'admin',
]);
$staffCsrf = \Portal\Core\Csrf::token();
assertThrows(
    fn() => $staffController->adminIndex('invalid-csrf-token'),
    \Portal\Core\HttpException::class,
    'Staff management accepted an invalid CSRF token.'
);
$_GET = ['action' => 'create'];
$_SERVER['REQUEST_METHOD'] = 'GET';
$adminStaffPage = renderAdminPage(dirname(__DIR__) . '/admin/staff/index.php');
assertTest(
    str_contains($adminStaffPage, 'Daftar petugas')
        && str_contains($adminStaffPage, 'Petugas Smoke 03')
        && str_contains($adminStaffPage, 'name="photo"')
        && str_contains($adminStaffPage, 'Nonaktifkan'),
    'Admin staff management page did not render its listing and controls.'
);
$_GET = [];
$staffPage = renderPublicPage(dirname(__DIR__) . '/frontend/pages/petugas.php');
assertTest(
    substr_count($staffPage, 'class="staff-card"') === 12
        && substr_count($staffPage, 'class="staff-photo-frame staff-photo-placeholder"') === 12
        && str_contains($staffPage, 'Petugas Smoke 03')
        && !str_contains($staffPage, 'Petugas Fiktif'),
    'Public staff page did not render active database staff with placeholders.'
);
$staffPhotoFilename = 'petugas-b5a019f9faea801aa83e74f6b54a0983.jpg';
$pdo->prepare('UPDATE staff_members SET photo = ? WHERE name = ?')->execute([$staffPhotoFilename, 'Petugas Smoke 03']);
$staffPhotoPage = renderPublicPage(dirname(__DIR__) . '/frontend/pages/petugas.php');
assertTest(
    str_contains($staffPhotoPage, 'petugas-b5a019f9faea801aa83e74f6b54a0983-transparent.png')
        && !str_contains($staffPhotoPage, 'petugas-b5a019f9faea801aa83e74f6b54a0983.jpg'),
    'Public staff page did not prefer the transparent PNG copy when it exists.'
);
$pdo->prepare('UPDATE staff_members SET photo = NULL WHERE name = ?')->execute(['Petugas Smoke 03']);
$officerInclude = file_get_contents(dirname(__DIR__) . '/frontend/includes/whatsapp-officers.php');
assertTest(is_string($officerInclude), 'WhatsApp officer include could not be read.');
$expectedWhatsAppNumbers = [
    '6281910884539',
    '6285959638663',
    '6285216583322',
];
foreach ($expectedWhatsAppNumbers as $phone) {
    assertTest(str_contains((string) $officerInclude, 'https://wa.me/' . $phone), 'WhatsApp number missing: ' . $phone);
}
assertTest(
    str_contains((string) $officerInclude, 'target="_blank"')
        && str_contains((string) $officerInclude, 'rel="noopener noreferrer"'),
    'WhatsApp buttons did not use safe new-tab attributes.'
);
$removeCsrf = \Portal\Core\Csrf::token();
$settings->removeImage('portal_logo', $removeCsrf);
$settings->removeImage('profile_image', $removeCsrf);
assertTest($settings->publicSettings()['data']['portal_logo'] === '', 'Portal logo removal failed.');
assertTest($settings->publicSettings()['data']['profile_image'] === '', 'Office profile image removal failed.');

require_once dirname(__DIR__) . '/backend/bootstrap.php';
$_SESSION['admin'] = ['id' => $adminId, 'name' => 'Smoke Admin', 'role' => 'admin'];
$legacyUser = (new User($pdo))->findByLogin('smoke-admin');
assertTest((int) $legacyUser['id'] === $adminId, 'Legacy model did not find a user by username.');
$legacyService = new Service($pdo);
$legacyServiceId = $legacyService->save([
    'name' => 'Legacy schema service',
    'slug' => 'legacy-schema-service',
    'description' => 'Schema compatibility',
    'url' => 'https://example.test/legacy-service',
    'status' => 'active',
    'sort_order' => 0,
]);
assertTest($legacyService->find($legacyServiceId)['name'] === 'Legacy schema service', 'Legacy service model uses incompatible columns.');
$legacyServiceController = new ServiceController($pdo);
$legacyServicePageId = $legacyServiceController->save([
    'name' => 'Legacy controller service',
    'description' => 'Controller schema compatibility',
    'url' => 'https://example.test/legacy-controller-service',
    'status' => 'active',
    'sort_order' => '1',
]);
assertTest($legacyServiceController->find($legacyServicePageId)['status'] === 'active', 'Legacy service controller uses incompatible columns.');
$legacyNewsController = new NewsController($pdo);
$legacyNewsId = $legacyNewsController->save([
    'title' => 'Legacy controller news',
    'content' => 'Published content',
    'status' => 'published',
], [], null);
assertTest((int) $legacyNewsController->find($legacyNewsId)['author_id'] === $adminId, 'Legacy news controller did not use author_id.');
$legacyEducationController = new EducationController($pdo);
$legacyEducationId = $legacyEducationController->save([
    'title' => 'Legacy controller education',
    'content' => 'Education content',
    'status' => 'draft',
], [], null);
assertTest($legacyEducationController->find($legacyEducationId)['status'] === 'draft', 'Legacy education controller uses incompatible columns.');
$legacyDocumentationController = new DocumentationController($pdo);
$legacyAlbumId = $legacyDocumentationController->save([
    'title' => 'Legacy controller album',
    'description' => 'Album schema compatibility',
    'status' => 'draft',
], [], null);
assertTest($legacyDocumentationController->find($legacyAlbumId)['status'] === 'draft', 'Legacy documentation controller uses incompatible columns.');
$legacyFaq = new Faq($pdo);
$legacyFaqId = $legacyFaq->save(['question' => 'Legacy schema FAQ', 'answer' => 'Answer', 'sort_order' => 0, 'is_active' => 1]);
assertTest((int) $legacyFaq->find($legacyFaqId)['is_active'] === 1, 'Legacy FAQ model uses incompatible columns.');
$legacyFaqController = new FaqController($pdo);
$legacyFaqControllerId = $legacyFaqController->save(['question' => 'Legacy controller FAQ', 'answer' => 'Answer', 'sort_order' => '1', 'is_active' => '1']);
assertTest((int) $legacyFaqController->find($legacyFaqControllerId)['is_active'] === 1, 'Legacy FAQ controller uses incompatible columns.');
log_activity($pdo, $adminId, 'legacy_smoke', 'Schema compatibility');
$legacyDashboard = (new DashboardController())->summary($pdo);
assertTest(isset($legacyDashboard['recent_activity'][0]['activity']), 'Legacy dashboard queried the wrong activity column.');

fwrite(STDOUT, "SQLite backend smoke tests passed.\n");
