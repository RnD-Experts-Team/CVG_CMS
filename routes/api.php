<?php

use App\Http\Controllers\AdminCMS\AdminCMSController;
use App\Http\Controllers\AdminCMS\CategoryController;
use App\Http\Controllers\AdminCMS\ProjectController;
use App\Http\Controllers\AdminCMS\ServiceCategoryController;
use App\Http\Controllers\AdminCMS\ServiceController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PublicCMS\PublicCMSController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

Route::prefix('auth')->group(function () {
    // Public route for user login
    Route::post('/login', [AuthController::class, 'login']);

    // Protected route for user logout (requires authentication via Sanctum)
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
    Route::post('/updateUser', [AuthController::class, 'updateData'])->middleware('auth:sanctum');
});

// Public endpoints (no authentication required)
Route::controller(PublicCMSController::class)->group(function () {
    Route::get('/home', 'getHomeData');
    Route::get('/categories', 'getCategories');
    Route::get('/projects', 'getProjects');
    Route::get('/projects/category/{slug}', 'getProjectsByCategory');
    Route::get('/projects/{slug}', 'getProjectBySlug');
    Route::get('/services', 'getServices');
    Route::get('/service-categories', 'getServiceCategories');
    Route::post('/contact-submissions', 'submitContactForm');
});

Route::prefix('admin')->middleware('auth:sanctum')->group(function () {
    // Site Metadata
    Route::controller(AdminCMSController::class)->group(function () {
        Route::get('/site-metadata', 'getSiteMetadata');
        Route::post('/site-metadata', 'updateSiteMetadata');
    });

    // Footer
    Route::get('/footer', [AdminCMSController::class, 'getFooter']);
    Route::post('/footer', [AdminCMSController::class, 'updateFooter']);

    // Hero Section
    Route::get('/hero', [AdminCMSController::class, 'getHero']);
    Route::post('/hero', [AdminCMSController::class, 'updateHero']);

    // Projects Section
    Route::get('/projects-section', [AdminCMSController::class, 'getProjectsSection']);
    Route::post('/projects-section', [AdminCMSController::class, 'updateProjectsSection']);

    // Projects CRUD
    Route::get('/projects', [ProjectController::class, 'getProjects']);
    Route::post('/projects', [ProjectController::class, 'createProject']);
    Route::post('/projects/reorder', [ProjectController::class, 'reorderProjects']);
    Route::get('/projects/{id}', [ProjectController::class, 'getProjectById']);
    Route::post('/projects/{id}', [ProjectController::class, 'updateProject']);
    Route::delete('/projects/{id}', [ProjectController::class, 'deleteProject']);

    // Categories CRUD
    Route::get('/categories', [CategoryController::class, 'getAllCategories']);
    Route::post('/categories', [CategoryController::class, 'createCategory']);
    Route::post('/categories/{id}', [CategoryController::class, 'updateCategory']);
    Route::get('/categories/{id}', [CategoryController::class, 'getCategoryById']);
    Route::delete('/categories/{id}', [CategoryController::class, 'deleteCategory']);

    // Services Section
    Route::get('/services-section', [AdminCMSController::class, 'getServicesSection']);
    Route::post('/services-section', [AdminCMSController::class, 'updateServicesSection']);

    // Services CRUD
    Route::get('/services', [ServiceController::class, 'getAllServices']);
    Route::post('/services', [ServiceController::class, 'createService']);
    Route::post('/services/{id}', [ServiceController::class, 'updateService']);
    Route::get('/services/{id}', [ServiceController::class, 'getServiceById']);
    Route::delete('/services/{id}', [ServiceController::class, 'deleteService']);

    // Values Section
    Route::get('/values', [AdminCMSController::class, 'getValuesSection']);
    Route::post('/values', [AdminCMSController::class, 'updateValuesSection']);

    // Process Section
    Route::get('/process', [AdminCMSController::class, 'getProcessSection']);
    Route::post('/process', [AdminCMSController::class, 'updateProcessSection']);

    // About Section
    Route::get('/about', [AdminCMSController::class, 'getAboutSection']);
    Route::post('/about', [AdminCMSController::class, 'updateAboutSection']);

    // contact Section
    Route::get('/contact-section', [AdminCMSController::class, 'getContactSection']);
    Route::post('/contact-section', [AdminCMSController::class, 'updateContactSection']);

    // contact Submissions
    Route::get('/contact-submissions', [AdminCMSController::class, 'getAll']);
    Route::get('/contact-submissions/{id}', [AdminCMSController::class, 'getById']);

    // Service Categories (General / Design card content)
    Route::get('/service-categories', [ServiceCategoryController::class, 'getServiceCategories']);
    Route::get('/service-categories/{id}', [ServiceCategoryController::class, 'getServiceCategoryById']);
    Route::post('/service-categories/{id}', [ServiceCategoryController::class, 'updateServiceCategory']);
});
