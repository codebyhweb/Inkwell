<?php

/** @var \core\Router $router */

$router->get('/', [\app\controllers\site\PageController::class, 'home']);

$router->get('/features', [\app\controllers\site\PageController::class, 'features']);
$router->get('/for-readers', [\app\controllers\site\PageController::class, 'readers']);
$router->get('/for-writers', [\app\controllers\site\PageController::class, 'writers']);
$router->get('/genres', [\app\controllers\site\PageController::class, 'genres']);
$router->get('/community', [\app\controllers\site\PageController::class, 'community']);
$router->get('/mobile', [\app\controllers\site\PageController::class, 'mobile']);
$router->get('/premium', [\app\controllers\site\PageController::class, 'premium']);
$router->get('/about', [\app\controllers\site\PageController::class, 'about']);
$router->get('/careers', [\app\controllers\site\PageController::class, 'careers']);
$router->get('/press', [\app\controllers\site\PageController::class, 'press']);
$router->get('/blog', [\app\controllers\site\PageController::class, 'blog']);
$router->get('/help', [\app\controllers\site\PageController::class, 'help']);
$router->get('/contact', [\app\controllers\site\PageController::class, 'contact']);
$router->get('/accessibility', [\app\controllers\site\PageController::class, 'accessibility']);

$router->get('/privacy', [\app\controllers\site\LegalController::class, 'privacy']);
$router->get('/terms', [\app\controllers\site\LegalController::class, 'terms']);
$router->get('/cookies', [\app\controllers\site\LegalController::class, 'cookies']);
$router->get('/guidelines', [\app\controllers\site\LegalController::class, 'guidelines']);
$router->get('/copyright', [\app\controllers\site\LegalController::class, 'copyright']);
$router->get('/content-policy', [\app\controllers\site\LegalController::class, 'contentPolicy']);
$router->get('/acceptable-use', [\app\controllers\site\LegalController::class, 'acceptableUse']);
$router->get('/refunds', [\app\controllers\site\LegalController::class, 'refunds']);
$router->get('/data-deletion', [\app\controllers\site\LegalController::class, 'dataDeletion']);
$router->get('/child-safety', [\app\controllers\site\LegalController::class, 'childSafety']);

// Public shareable pages (social previews)
$router->get('/story/{uuid}', [\app\controllers\ShareController::class, 'story']);
$router->get('/story/{uuid}/chapter/{number}', [\app\controllers\ShareController::class, 'chapter']);
$router->get('/author/{uuid}', [\app\controllers\ShareController::class, 'author']);
$router->get('/list/{uuid}', [\app\controllers\ShareController::class, 'readerList']);
$router->get('/social-cover', [\app\controllers\SocialImageController::class, 'cover']);

// ============================================================
// Writer Studio (session-authenticated web interface)
// ============================================================
$router->get('/studio/login', [\app\controllers\studio\AuthStudioController::class, 'showLogin']);
$router->post('/studio/login', [\app\controllers\studio\AuthStudioController::class, 'login']);
$router->get('/studio/logout', [\app\controllers\studio\AuthStudioController::class, 'logout']);

$router->group([
    'prefix' => 'studio',
    'middleware' => [new \app\middlewares\WriterGuardMiddleware()],
], function ($router) {
    $router->get('/', [\app\controllers\studio\StudioController::class, 'dashboard']);
    $router->get('/analytics', [\app\controllers\studio\AnalyticsStudioController::class, 'index']);
    $router->get('/profile', [\app\controllers\studio\StudioController::class, 'profile']);
    $router->post('/profile', [\app\controllers\studio\StudioController::class, 'saveProfile']);

    $router->get('/stories', [\app\controllers\studio\StoryStudioController::class, 'index']);
    $router->post('/stories', [\app\controllers\studio\StoryStudioController::class, 'store']);
    $router->get('/stories/new', [\app\controllers\studio\StoryStudioController::class, 'create']);
    $router->get('/stories/{uuid}', [\app\controllers\studio\StoryStudioController::class, 'show']);
    $router->get('/stories/{uuid}/preview', [\app\controllers\studio\StoryStudioController::class, 'preview']);
    $router->get('/stories/{uuid}/edit', [\app\controllers\studio\StoryStudioController::class, 'edit']);
    $router->post('/stories/{uuid}', [\app\controllers\studio\StoryStudioController::class, 'update']);
    $router->post('/stories/{uuid}/publish', [\app\controllers\studio\StoryStudioController::class, 'publish']);
    $router->post('/stories/{uuid}/unpublish', [\app\controllers\studio\StoryStudioController::class, 'unpublish']);
    $router->post('/stories/{uuid}/archive', [\app\controllers\studio\StoryStudioController::class, 'archive']);
    $router->post('/stories/{uuid}/restore', [\app\controllers\studio\StoryStudioController::class, 'restore']);
    $router->post('/stories/{uuid}/delete', [\app\controllers\studio\StoryStudioController::class, 'destroy']);

    $router->get('/chapters', [\app\controllers\studio\ChapterStudioController::class, 'index']);
    $router->get('/stories/{uuid}/chapters/new', [\app\controllers\studio\ChapterStudioController::class, 'create']);
    $router->post('/stories/{uuid}/chapters', [\app\controllers\studio\ChapterStudioController::class, 'store']);
    $router->post('/stories/{uuid}/chapters/autosave', [\app\controllers\studio\ChapterStudioController::class, 'autosave']);
    $router->post('/stories/{uuid}/chapters/reorder', [\app\controllers\studio\ChapterStudioController::class, 'reorder']);
    $router->get('/stories/{uuid}/chapters/{number}/edit', [\app\controllers\studio\ChapterStudioController::class, 'edit']);
    $router->post('/stories/{uuid}/chapters/{number}', [\app\controllers\studio\ChapterStudioController::class, 'update']);
    $router->post('/stories/{uuid}/chapters/{number}/publish', [\app\controllers\studio\ChapterStudioController::class, 'publish']);
    $router->post('/stories/{uuid}/chapters/{number}/unpublish', [\app\controllers\studio\ChapterStudioController::class, 'unpublish']);
    $router->post('/stories/{uuid}/chapters/{number}/delete', [\app\controllers\studio\ChapterStudioController::class, 'destroy']);
    $router->get('/stories/{uuid}/chapters/{number}/preview', [\app\controllers\studio\ChapterStudioController::class, 'preview']);
});

// ============================================================
// Admin Portal (session-authenticated web interface)
// ============================================================
$router->get('/admin/login', [\app\controllers\admin\AuthController::class, 'showLogin']);
$router->post('/admin/login', [\app\controllers\admin\AuthController::class, 'login']);
$router->get('/admin/logout', [\app\controllers\admin\AuthController::class, 'logout']);

$router->group([
    'prefix' => 'admin',
    'middleware' => [new \app\middlewares\AdminGuardMiddleware()],
], function ($router) {
    $router->get('/', [\app\controllers\admin\DashboardController::class, 'index']);

    $router->get('/users', [\app\controllers\admin\UserController::class, 'index']);
    $router->post('/users/admin/create', [\app\controllers\admin\UserController::class, 'create']);
    $router->get('/users/{kind}/{uuid}', [\app\controllers\admin\UserController::class, 'show']);
    $router->post('/users/{uuid}/status', [\app\controllers\admin\UserController::class, 'setStatus']);
    $router->post('/users/{uuid}/role', [\app\controllers\admin\UserController::class, 'setRole']);
    $router->get('/audit', [\app\controllers\admin\AuditController::class, 'index']);

    $router->get('/content', [\app\controllers\admin\ContentController::class, 'index']);
    $router->get('/content/{uuid}', [\app\controllers\admin\ContentController::class, 'show']);
    $router->post('/content/{uuid}/feature', [\app\controllers\admin\ContentController::class, 'feature']);
    $router->post('/content/{uuid}/status', [\app\controllers\admin\ContentController::class, 'setStatus']);
    $router->post('/content/{uuid}/moderate', [\app\controllers\admin\ContentController::class, 'moderate']);
    $router->post('/content/{uuid}/remove', [\app\controllers\admin\ContentController::class, 'remove']);
    $router->post('/content/{uuid}/restore', [\app\controllers\admin\ContentController::class, 'restore']);
    $router->post('/content/{uuid}/chapters/{chapterUuid}/remove', [\app\controllers\admin\ContentController::class, 'removeChapter']);
    $router->post('/content/authors/{uuid}/feature', [\app\controllers\admin\ContentController::class, 'featureAuthor']);
    $router->post('/content/collections/{uuid}/feature', [\app\controllers\admin\ContentController::class, 'featureCollection']);

    $router->get('/categories', [\app\controllers\admin\CategoryController::class, 'index']);
    $router->post('/categories', [\app\controllers\admin\CategoryController::class, 'store']);
    $router->post('/categories/{uuid}', [\app\controllers\admin\CategoryController::class, 'update']);
    $router->post('/categories/{uuid}/toggle', [\app\controllers\admin\CategoryController::class, 'toggle']);
    $router->post('/categories/{uuid}/reorder', [\app\controllers\admin\CategoryController::class, 'reorder']);
    $router->post('/categories/{uuid}/delete', [\app\controllers\admin\CategoryController::class, 'destroy']);

    $router->get('/reports', [\app\controllers\admin\ReportController::class, 'index']);
    $router->post('/reports/{uuid}/status', [\app\controllers\admin\ReportController::class, 'setStatus']);
    $router->post('/reports/{uuid}/decide', [\app\controllers\admin\ReportController::class, 'decide']);
    $router->post('/reports/{uuid}/act', [\app\controllers\admin\ReportController::class, 'act']);

    $router->get('/settings', [\app\controllers\admin\SettingsController::class, 'index']);
    $router->post('/settings', [\app\controllers\admin\SettingsController::class, 'save']);
});

// ============================================================
// JSON API Routes (consumed by the React Native / Expo app)
// ============================================================
$router->group([
    'prefix' => 'api',
    'middleware' => [new \app\middlewares\CorsMiddleware()],
], function ($router) {
    // System
    $router->get('/', [\app\controllers\api\InfoController::class, 'index']);
    $router->get('/health', [\app\controllers\api\HealthController::class, 'index']);

    // Auth (token-based)
    $router->post('/register', [\app\controllers\api\AuthController::class, 'register']);
    $router->post('/login', [\app\controllers\api\AuthController::class, 'login']);
    $router->post('/logout', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AuthController::class, 'logout']);
    $router->get('/me', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AuthController::class, 'me']);

    // Account lifecycle (email verification + password reset)
    $router->post('/account/verify-email', [\app\controllers\api\AccountController::class, 'verifyEmail']);
    $router->post('/account/forgot-password', [\app\controllers\api\AccountController::class, 'forgotPassword']);
    $router->post('/account/reset-password', [\app\controllers\api\AccountController::class, 'resetPassword']);

    // Discovery
    $router->get('/home', [\app\controllers\api\HomeController::class, 'home']);
    $router->get('/stories', [\app\controllers\api\StoryController::class, 'index']);
    $router->get('/stories/{uuid}', [\app\controllers\api\StoryController::class, 'show']);
    $router->get('/stories/{uuid}/chapter/{number}', [\app\controllers\api\StoryController::class, 'chapter']);
    $router->get('/stories/{uuid}/comments', [\app\controllers\api\StoryController::class, 'comments']);
    $router->post('/stories/{uuid}/comments', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\StoryController::class, 'comment']);
    $router->get('/stories/{uuid}/threads', [\app\controllers\api\InteractionController::class, 'threads']);
    $router->post('/stories/{uuid}/comments/{commentUuid}/reply', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InteractionController::class, 'reply']);
    $router->post('/stories/{uuid}/comments/{commentUuid}/react', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InteractionController::class, 'react']);
    $router->post('/stories/{uuid}/comments/edit', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InteractionController::class, 'editComment']);
    $router->post('/stories/{uuid}/comments/delete', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InteractionController::class, 'deleteComment']);
    $router->get('/stories/{uuid}/eligibility', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InteractionController::class, 'eligibility']);
    $router->get('/categories', [\app\controllers\api\DiscoverController::class, 'categories']);
    $router->get('/tags', [\app\controllers\api\DiscoverController::class, 'tags']);
    $router->get('/languages', [\app\controllers\api\DiscoverController::class, 'languages']);
    $router->get('/languages', [\app\controllers\api\DiscoverController::class, 'languages']);
    $router->get('/writers/{uuid}', [\app\controllers\api\PublicProfileController::class, 'writer']);
    $router->get('/readers/{uuid}', [\app\controllers\api\PublicProfileController::class, 'reader']);
    $router->get('/public-settings', [\app\controllers\api\PublicProfileController::class, 'publicSettings']);
    $router->post('/stories/{uuid}/report', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\StoryController::class, 'report']);
    $router->post('/writers/{uuid}/follow', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\WriterController::class, 'follow']);

    // Reader library + actions (auth required)
    $router->get('/library', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'index']);
    $router->post('/stories/{uuid}/progress', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'progress']);
    $router->post('/stories/{uuid}/bookmark', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'bookmark']);
    $router->post('/stories/{uuid}/review', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\StoryController::class, 'review']);
    $router->post('/stories/{uuid}/favorite', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'favorite']);
    $router->post('/stories/{uuid}/chapters/{number}/bookmark', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'bookmarkChapter']);

    // Custom reading lists (auth required)
    $router->get('/library/lists', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'lists']);
    $router->post('/library/lists', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'createList']);
    $router->get('/library/lists/{uuid}', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'listDetail']);
    $router->post('/library/lists/{uuid}/update', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'updateList']);
    $router->post('/library/lists/{uuid}/delete', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'deleteList']);
    $router->post('/library/lists/{uuid}/items', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'addToList']);
    $router->post('/library/lists/{uuid}/items/{storyUuid}/remove', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'removeFromList']);

    // Reader interests + recommendations (auth required)
    $router->get('/interests', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InterestsController::class, 'index']);
    $router->post('/interests', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InterestsController::class, 'save']);
    $router->get('/recommendations', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\InterestsController::class, 'recommendations']);

    // Reader profile (auth required)
    $router->get('/profile/stats', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'stats']);    $router->get('/profile/badges', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'badges']);
    $router->post('/profile/update', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'update']);
    $router->post('/profile/avatar', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'avatar']);

    // Account settings, security and blocking (auth required)
    $router->get('/account/settings', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'settings']);
    $router->post('/account/settings', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'saveSettings']);
    $router->post('/account/password', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'changePassword']);
    $router->post('/account/resend-verification', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'resendVerification']);
    $router->post('/account/deactivate', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'deactivate']);
    $router->post('/account/request-deletion', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'requestDeletion']);
    $router->get('/account/blocked', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'blocked']);
    $router->post('/account/block', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'block']);
    $router->post('/account/unblock', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'unblock']);
    $router->get('/account/reader-prefs', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'readerPrefs']);
    $router->post('/account/reader-prefs', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\AccountController::class, 'saveReaderPrefs']);

    // Reader history + notifications (auth required)
    $router->get('/history', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\LibraryController::class, 'history']);
    $router->get('/notifications', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'notifications']);
    $router->post('/notifications/read', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ProfileController::class, 'readNotifications']);

    // Reading goals + gamification (auth reader)
    $router->get('/gamification', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'summary']);
    $router->get('/gamification/goal', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'goal']);
    $router->post('/gamification/goal', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'saveGoal']);
    $router->get('/gamification/today', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'today']);
    $router->get('/gamification/streak', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'streak']);
    $router->post('/gamification/check-in', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'checkIn']);
    $router->get('/gamification/milestones', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'milestones']);
    $router->get('/stories/{uuid}/celebration', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\GamificationController::class, 'celebration']);

    // Reading challenges (auth required)
    $router->get('/challenges', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ChallengeController::class, 'index']);
    $router->post('/challenges/{uuid}/join', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ChallengeController::class, 'join']);

    // Book clubs (auth required)
    $router->get('/clubs', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ClubController::class, 'index']);
    $router->get('/clubs/{uuid}', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ClubController::class, 'show']);
    $router->post('/clubs/{uuid}/join', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ClubController::class, 'join']);
    $router->post('/clubs/{uuid}/posts', new \app\middlewares\AuthMiddleware(), [\app\controllers\api\ClubController::class, 'post']);
});

// Authentication Routes (example)
// $router->get('/login', [\app\controllers\AuthController::class, 'login']);
// $router->post('/login', [\app\controllers\AuthController::class, 'login']);
// $router->get('/register', [\app\controllers\AuthController::class, 'register']);
// $router->post('/register', [\app\controllers\AuthController::class, 'register']);
// $router->get('/logout', [\app\controllers\AuthController::class, 'logout']);
