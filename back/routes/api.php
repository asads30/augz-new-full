<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\NewsController;
use App\Http\Controllers\Api\VideoController;
use App\Http\Controllers\Api\LeaderController;
use App\Http\Controllers\Api\Admin\NewsController as AdminNewsController;
use App\Http\Controllers\Api\Admin\PageController as AdminPageController;
use App\Http\Controllers\Api\Admin\ServiceController as AdminServiceController;
use App\Http\Controllers\Api\Admin\LeaderController as AdminLeaderController;
use App\Http\Controllers\Api\Admin\MembershipApplicationController as AdminMembershipApplicationController;
use App\Http\Controllers\Api\Admin\MembershipPlanController as AdminMembershipPlanController;
use App\Http\Controllers\Api\Admin\TestimonialController as AdminTestimonialController;
use App\Http\Controllers\Api\Admin\UploadController;
use App\Http\Controllers\Api\Admin\VideoController as AdminVideoController;
use App\Http\Controllers\Api\MembershipApplicationController;
use App\Http\Controllers\Api\MembershipPlanController;
use App\Http\Controllers\Api\PageController;
use App\Http\Controllers\Api\QuestionController;
use App\Http\Controllers\Api\LeadController;
use App\Http\Controllers\Api\TestimonialController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\Admin\QuestionController as AdminQuestionController;
use App\Http\Controllers\Api\Admin\LeadController as AdminLeadController;
use App\Http\Controllers\Api\Admin\TradingPlatformController as AdminTradingPlatformController;
use App\Http\Controllers\Api\TradingPlatformController;
use App\Http\Controllers\Api\ComplaintController;
use App\Http\Controllers\Api\Admin\ComplaintController as AdminComplaintController;
use App\Http\Controllers\Api\RegulatoryDocumentController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\Admin\EventController as AdminEventController;
use App\Http\Controllers\Api\Admin\RegulatoryDocumentController as AdminRegulatoryDocumentController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\Admin\SettingsController as AdminSettingsController;
use App\Http\Controllers\Api\FooterController;
use App\Http\Controllers\Api\NavbarController;
use App\Http\Controllers\Api\Admin\FooterController as AdminFooterController;
use App\Http\Controllers\Api\Admin\NavbarController as AdminNavbarController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Auth Routes
|--------------------------------------------------------------------------
*/

Route::post('/auth/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
});

/*
|--------------------------------------------------------------------------
| Public API Routes
|--------------------------------------------------------------------------
*/

Route::prefix('news')->group(function () {
    Route::get('/', [NewsController::class, 'index']);
    Route::get('/featured', [NewsController::class, 'featured']);
    Route::get('/tags', [NewsController::class, 'tags']);
    Route::get('/category-counts', [NewsController::class, 'categoryCounts']);
    Route::get('/{newsArticle}', [NewsController::class, 'show']);
});

Route::get('/videos', [VideoController::class, 'index']);
Route::get('/leaders', [LeaderController::class, 'index']);
Route::get('/membership-plans', [MembershipPlanController::class, 'index']);
Route::post('/membership-applications', [MembershipApplicationController::class, 'store']);
Route::post('/questions', [QuestionController::class, 'store']);
Route::post('/leads', [LeadController::class, 'store']);
Route::get('/testimonials', [TestimonialController::class, 'index']);

Route::get('/page/{slug}', [PageController::class, 'show']);
Route::get('/services', [ServiceController::class, 'index']);
Route::get('/trading-platforms', [TradingPlatformController::class, 'index']);
Route::get('/settings', [SettingsController::class, 'show']);
// ключ IndexNow — открытый по протоколу; front отдаёт его как https://dxu.uz/indexnow-key.txt
Route::get('/seo/indexnow-key', fn () => response(\App\Services\Seo\IndexNow::key(), 200, ['Content-Type' => 'text/plain']));
Route::get('/footer', [FooterController::class, 'index']);
Route::get('/navbar', [NavbarController::class, 'index']);
Route::get('/regulatory-documents', [RegulatoryDocumentController::class, 'index']);

// Мероприятия и вебинары
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{slug}', [EventController::class, 'show']);
Route::get('/events/{slug}/ics', [EventController::class, 'ics']);
Route::post('/events/{slug}/register', [EventController::class, 'register'])->middleware('throttle:10,1');
Route::post('/complaints', [ComplaintController::class, 'store']);
Route::get('/complaints/stats', [ComplaintController::class, 'stats']);
Route::get('/complaints/track/{code}', [ComplaintController::class, 'track']);

/*
|--------------------------------------------------------------------------
| Admin API Routes (protected by Sanctum)
|--------------------------------------------------------------------------
*/

// роль registry (администратор реестра) сюда не пускаем — у неё только раздел «Реестр»
Route::middleware(['auth:sanctum', 'role:admin,manager'])->prefix('admin')->group(function () {
    Route::post('/upload/image', [UploadController::class, 'image']);

    Route::get('/navbar', [AdminNavbarController::class, 'index']);
    Route::post('/navbar', [AdminNavbarController::class, 'store']);
    Route::put('/navbar/{navbarLink}', [AdminNavbarController::class, 'update']);
    Route::delete('/navbar/{navbarLink}', [AdminNavbarController::class, 'destroy']);

    Route::get('/page/{slug}', [AdminPageController::class, 'show']);
    Route::put('/page/{slug}', [AdminPageController::class, 'update']);

    Route::get('/services', [AdminServiceController::class, 'index']);
    Route::post('/services', [AdminServiceController::class, 'store']);
    Route::put('/services/{service}', [AdminServiceController::class, 'update']);
    Route::delete('/services/{service}', [AdminServiceController::class, 'destroy']);

    Route::get('/news', [AdminNewsController::class, 'index'])->name('admin.news.index');
    Route::post('/news', [AdminNewsController::class, 'store'])->name('admin.news.store');
    Route::put('/news/{newsArticle}', [AdminNewsController::class, 'update'])->name('admin.news.update');
    Route::delete('/news/{newsArticle}', [AdminNewsController::class, 'destroy'])->name('admin.news.destroy');

    Route::get('/videos', [AdminVideoController::class, 'index']);
    Route::post('/videos', [AdminVideoController::class, 'store']);
    Route::post('/videos/{video}/sync-title', [AdminVideoController::class, 'syncTitle']);
    Route::put('/videos/{video}', [AdminVideoController::class, 'update']);
    Route::delete('/videos/{video}', [AdminVideoController::class, 'destroy']);

    Route::get('/leaders', [AdminLeaderController::class, 'index']);
    Route::post('/leaders', [AdminLeaderController::class, 'store']);
    Route::put('/leaders/{leader}', [AdminLeaderController::class, 'update']);
    Route::delete('/leaders/{leader}', [AdminLeaderController::class, 'destroy']);

    Route::get('/membership-applications', [AdminMembershipApplicationController::class, 'index']);
    Route::get('/membership-applications/{membershipApplication}', [AdminMembershipApplicationController::class, 'show']);
    Route::put('/membership-applications/{membershipApplication}', [AdminMembershipApplicationController::class, 'update']);
    Route::delete('/membership-applications/{membershipApplication}', [AdminMembershipApplicationController::class, 'destroy']);

    Route::get('/testimonials', [AdminTestimonialController::class, 'index']);
    Route::post('/testimonials', [AdminTestimonialController::class, 'store']);
    Route::put('/testimonials/{testimonial}', [AdminTestimonialController::class, 'update']);
    Route::delete('/testimonials/{testimonial}', [AdminTestimonialController::class, 'destroy']);

    Route::get('/membership-plans', [AdminMembershipPlanController::class, 'index']);
    Route::get('/membership-plans/{membershipPlan}', [AdminMembershipPlanController::class, 'show']);
    Route::put('/membership-plans/{membershipPlan}', [AdminMembershipPlanController::class, 'update']);

    Route::get('/leads', [AdminLeadController::class, 'index']);
    Route::put('/leads/{lead}', [AdminLeadController::class, 'update']);
    Route::delete('/leads/{lead}', [AdminLeadController::class, 'destroy']);

    Route::get('/questions', [AdminQuestionController::class, 'index']);
    Route::get('/questions/{question}', [AdminQuestionController::class, 'show']);
    Route::put('/questions/{question}', [AdminQuestionController::class, 'update']);
    Route::delete('/questions/{question}', [AdminQuestionController::class, 'destroy']);

    Route::get('/settings', [AdminSettingsController::class, 'show']);
    Route::put('/settings', [AdminSettingsController::class, 'update']);

    Route::get('/footer/columns', [AdminFooterController::class, 'indexColumns']);
    Route::post('/footer/columns', [AdminFooterController::class, 'storeColumn']);
    Route::put('/footer/columns/{footerColumn}', [AdminFooterController::class, 'updateColumn']);
    Route::delete('/footer/columns/{footerColumn}', [AdminFooterController::class, 'destroyColumn']);

    Route::post('/footer/columns/{footerColumn}/links', [AdminFooterController::class, 'storeLink']);
    Route::put('/footer/columns/{footerColumn}/links/{link}', [AdminFooterController::class, 'updateLink']);
    Route::delete('/footer/columns/{footerColumn}/links/{link}', [AdminFooterController::class, 'destroyLink']);

    Route::get('/trading-platforms', [AdminTradingPlatformController::class, 'index']);
    Route::post('/trading-platforms', [AdminTradingPlatformController::class, 'store']);
    Route::put('/trading-platforms/{tradingPlatform}', [AdminTradingPlatformController::class, 'update']);
    Route::delete('/trading-platforms/{tradingPlatform}', [AdminTradingPlatformController::class, 'destroy']);

    Route::get('/regulatory-documents', [AdminRegulatoryDocumentController::class, 'index']);
    Route::post('/regulatory-documents', [AdminRegulatoryDocumentController::class, 'store']);
    Route::put('/regulatory-documents/{regulatoryDocument}', [AdminRegulatoryDocumentController::class, 'update']);
    Route::delete('/regulatory-documents/{regulatoryDocument}', [AdminRegulatoryDocumentController::class, 'destroy']);

    Route::get('/events', [AdminEventController::class, 'index']);
    Route::post('/events', [AdminEventController::class, 'store']);
    Route::get('/events/{event}', [AdminEventController::class, 'show']);
    Route::put('/events/{event}', [AdminEventController::class, 'update']);
    Route::delete('/events/{event}', [AdminEventController::class, 'destroy']);
    Route::get('/events/{event}/registrations', [AdminEventController::class, 'registrations']);
    Route::get('/events/{event}/registrations.csv', [AdminEventController::class, 'export']);
    Route::patch('/event-registrations/{registration}', [AdminEventController::class, 'updateRegistration']);
    Route::delete('/event-registrations/{registration}', [AdminEventController::class, 'destroyRegistration']);

    Route::get('/complaints', [AdminComplaintController::class, 'index']);
    Route::get('/complaints/{complaint}', [AdminComplaintController::class, 'show']);
    Route::put('/complaints/{complaint}', [AdminComplaintController::class, 'update']);
    Route::delete('/complaints/{complaint}', [AdminComplaintController::class, 'destroy']);
    Route::delete('/complaints/{complaint}/files', [AdminComplaintController::class, 'deleteResponseFile']);
});

/*
|--------------------------------------------------------------------------
| Магазин /shop
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Shop\ShopController;
use App\Http\Controllers\Api\Shop\WebhookController;
use App\Http\Controllers\Api\Admin\Shop\ProductController as ShopProductController;
use App\Http\Controllers\Api\Admin\Shop\OrderController as ShopOrderController;
use App\Http\Controllers\Api\Admin\Shop\MiscController as ShopMiscController;

Route::prefix('shop')->group(function () {
    Route::get('/products', [ShopController::class, 'products']);
    Route::get('/settings', [ShopController::class, 'settings']);
    Route::post('/quote', [ShopController::class, 'quote'])->middleware('throttle:120,1');
    Route::post('/orders', [ShopController::class, 'store'])->middleware('throttle:20,1');
    Route::get('/orders/{token}', [ShopController::class, 'show']);
    Route::get('/orders/{token}/status', [ShopController::class, 'status']);
    Route::get('/orders/{token}/qr/{provider}', [ShopController::class, 'qr']);
    Route::post('/orders/{token}/refresh', [ShopController::class, 'refresh']);
    Route::post('/orders/{token}/fake-pay', [ShopController::class, 'fakePay']);
    Route::post('/callback', [ShopController::class, 'callback'])->middleware('throttle:10,1');
    Route::get('/d/{token}', [ShopController::class, 'download']);

    // серверные уведомления платёжных систем и Telegram
    Route::post('/pay/click/prepare', [WebhookController::class, 'clickPrepare']);
    Route::post('/pay/click/complete', [WebhookController::class, 'clickComplete']);
    Route::post('/pay/payme', [WebhookController::class, 'payme']);
    Route::post('/tg/webhook', [WebhookController::class, 'telegram']);
});

Route::middleware('auth:sanctum')->get('/admin/shop/me', [ShopMiscController::class, 'me']);

Route::middleware(['auth:sanctum', 'role:admin,manager'])->prefix('admin/shop')->group(function () {

    Route::get('/products', [ShopProductController::class, 'index']);
    Route::post('/products', [ShopProductController::class, 'store']);
    Route::post('/products/reorder', [ShopProductController::class, 'reorder']);
    Route::get('/products/{product}', [ShopProductController::class, 'show']);
    Route::put('/products/{product}', [ShopProductController::class, 'update']);
    Route::delete('/products/{product}', [ShopProductController::class, 'destroy']);
    Route::post('/upload/image', [ShopProductController::class, 'uploadImage']);
    Route::post('/upload/pdf', [ShopProductController::class, 'uploadPdf']);

    Route::get('/orders', [ShopOrderController::class, 'index']);
    Route::post('/orders', [ShopOrderController::class, 'store']);
    Route::get('/orders/export', [ShopOrderController::class, 'export']);
    Route::get('/orders/{order}', [ShopOrderController::class, 'show']);
    Route::patch('/orders/{order}', [ShopOrderController::class, 'update']);
    Route::post('/orders/{order}/status', [ShopOrderController::class, 'setStatus']);
    Route::post('/orders/{order}/refund', [ShopOrderController::class, 'refund']);
    Route::post('/orders/{order}/paid', [ShopOrderController::class, 'markPaid']);
    Route::post('/orders/{order}/comment', [ShopOrderController::class, 'comment']);
    Route::post('/orders/{order}/downloads', [ShopOrderController::class, 'reissueDownloads']);

    Route::get('/callbacks', [ShopMiscController::class, 'callbacks']);
    Route::post('/callbacks/{callback}/handled', [ShopMiscController::class, 'callbackHandled']);
    Route::get('/settings', [ShopMiscController::class, 'settings']);
    Route::put('/settings', [ShopMiscController::class, 'saveSettings']);
    Route::get('/users', [ShopMiscController::class, 'users']);
    Route::post('/users', [ShopMiscController::class, 'saveUser']);
});

/*
|--------------------------------------------------------------------------
| Реестр членов ассоциации и партнёров
|--------------------------------------------------------------------------
*/

use App\Http\Controllers\Api\Registry\RegistryController;
use App\Http\Controllers\Api\Admin\Registry\MemberController as RegistryMemberController;
use App\Http\Controllers\Api\Admin\Registry\PartnerController as RegistryPartnerController;
use App\Http\Controllers\Api\Admin\Registry\MiscController as RegistryMiscController;

Route::prefix('registry')->group(function () {
    Route::get('/meta', [RegistryController::class, 'meta']);
    Route::get('/sitemap', [RegistryController::class, 'sitemap']);
    Route::get('/companies', [RegistryController::class, 'companies'])->middleware('throttle:registry-list');
    Route::get('/companies/{slug}', [RegistryController::class, 'company']);
    Route::get('/people', [RegistryController::class, 'people'])->middleware('throttle:registry-list');
    Route::get('/people/{slug}', [RegistryController::class, 'person']);
    // проверка по ИНН / номеру — точное совпадение, 30 запросов в минуту с IP (защита от перебора)
    Route::get('/check', [RegistryController::class, 'check'])->middleware('throttle:registry-check');
    Route::get('/verify/{number}', [RegistryController::class, 'verify'])->middleware('throttle:registry-check');
    Route::get('/qr/{number}', [RegistryController::class, 'qr']);
    Route::get('/partners', [RegistryController::class, 'partners']);
    Route::get('/partners-home', [RegistryController::class, 'partnersHome']);
    Route::get('/partners/{slug}', [RegistryController::class, 'partner']);
    Route::get('/partner-documents/{document}/scan', [RegistryController::class, 'documentScan']);
    Route::post('/reports', [RegistryController::class, 'report'])->middleware('throttle:registry-report');
});

// открытый JSON-API реестра (выключен, пока REGISTRY_OPEN_API не включён; ключи — REGISTRY_OPEN_API_KEYS)
Route::middleware([\App\Http\Middleware\RegistryOpenApi::class, 'throttle:registry-open'])->prefix('registry/open/v1')->group(function () {
    Route::get('/members', [\App\Http\Controllers\Api\Registry\OpenApiController::class, 'members']);
    Route::get('/members/{number}', [\App\Http\Controllers\Api\Registry\OpenApiController::class, 'member']);
    Route::get('/check', [\App\Http\Controllers\Api\Registry\OpenApiController::class, 'check']);
});

Route::middleware(['auth:sanctum', 'role:admin,registry', \App\Http\Middleware\RussianValidation::class])->prefix('admin/registry')->group(function () {
    Route::get('/members', [RegistryMemberController::class, 'index']);
    Route::post('/members', [RegistryMemberController::class, 'store']);
    Route::get('/members/lookup-companies', [RegistryMemberController::class, 'lookupCompanies']);
    Route::get('/import/template', [\App\Http\Controllers\Api\Admin\Registry\ImportController::class, 'template']);
    Route::post('/import', [\App\Http\Controllers\Api\Admin\Registry\ImportController::class, 'import']);
    Route::get('/export', [\App\Http\Controllers\Api\Admin\Registry\ImportController::class, 'export']);
    Route::get('/reports/export', [\App\Http\Controllers\Api\Admin\Registry\ImportController::class, 'reports']);
    Route::get('/members/{member}', [RegistryMemberController::class, 'show']);
    Route::put('/members/{member}', [RegistryMemberController::class, 'update']);
    Route::delete('/members/{member}', [RegistryMemberController::class, 'destroy']);
    Route::post('/members/{member}/status', [RegistryMemberController::class, 'setStatus']);
    Route::get('/members/{member}/history', [RegistryMemberController::class, 'history']);
    Route::get('/members/{member}/consent', [RegistryMemberController::class, 'consent']);
    Route::post('/upload/image', [RegistryMemberController::class, 'uploadImage']);
    Route::post('/upload/consent', [RegistryMemberController::class, 'uploadConsent']);

    Route::get('/requests', [RegistryMiscController::class, 'requests']);
    Route::put('/requests/{changeRequest}', [RegistryMiscController::class, 'updateRequest']);
    Route::get('/reports', [RegistryMiscController::class, 'reports']);
    Route::get('/dictionaries', [RegistryMiscController::class, 'dictionaries']);
});

// партнёры и справочники — только администратор (ТЗ, раздел 7)
Route::middleware(['auth:sanctum', 'role:admin', \App\Http\Middleware\RussianValidation::class])->prefix('admin/registry')->group(function () {
    Route::get('/partners', [RegistryPartnerController::class, 'index']);
    Route::post('/partners', [RegistryPartnerController::class, 'store']);
    Route::post('/partners/reorder', [RegistryPartnerController::class, 'reorder']);
    Route::get('/partners/{partner}', [RegistryPartnerController::class, 'show']);
    Route::put('/partners/{partner}', [RegistryPartnerController::class, 'update']);
    Route::delete('/partners/{partner}', [RegistryPartnerController::class, 'destroy']);
    Route::get('/partners/{partner}/history', [RegistryPartnerController::class, 'history']);
    Route::post('/upload/partner-logo', [RegistryPartnerController::class, 'uploadLogo']);
    Route::post('/upload/scan', [RegistryPartnerController::class, 'uploadScan']);
    Route::get('/documents/{document}/scan', [RegistryPartnerController::class, 'scan']);

    Route::post('/dictionaries', [RegistryMiscController::class, 'storeDictionary']);
    Route::put('/dictionaries/{dictionary}', [RegistryMiscController::class, 'updateDictionary']);
    Route::delete('/dictionaries/{dictionary}', [RegistryMiscController::class, 'destroyDictionary']);
});
