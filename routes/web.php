<?php

use App\Http\Controllers\Admin\MemberAdminController;
use App\Http\Controllers\Admin\ModerationController;
use App\Http\Controllers\Admin\VerificationController;
use App\Http\Controllers\AdviceController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\DirectoryController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\JobController;
use App\Http\Controllers\ListingController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MyProfileController;
use App\Http\Controllers\NetworkController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PendingController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\PostShowController;
use App\Http\Controllers\ProfileViewController;
use App\Http\Controllers\PushDeviceController;
use App\Http\Controllers\ReplacementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavedController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SuggestController;
use App\Support\Morocco;
use Illuminate\Support\Facades\Route;

// The only public page. Everything else requires a verified professional account.
Route::get('/', fn () => auth()->check() ? redirect()->route('feed') : inertia('Welcome'))->name('home');

// Public: the registration form needs the list of cities.
Route::get('reference/cities', fn () => response()->json(Morocco::regions())->header('Cache-Control', 'public, max-age=3600'))
    ->name('reference.cities');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::post('push/devices', [PushDeviceController::class, 'store'])->name('push.devices.store');
    Route::get('pending', [PendingController::class, 'show'])->name('pending');
    Route::patch('pending', [PendingController::class, 'update'])->name('pending.update');
});

Route::middleware(['auth', 'verified', 'approved'])->group(function () {
    Route::get('feed', [FeedController::class, 'index'])->name('feed');

    Route::middleware('throttle:60,1')->group(function () {
        Route::post('posts', [PostController::class, 'store'])->name('posts.store');
        Route::post('posts/{post}/like', [PostController::class, 'like'])->name('posts.like');
        Route::post('posts/{post}/share', [PostController::class, 'share'])->name('posts.share');
        Route::post('posts/{post}/comments', [PostController::class, 'comment'])->name('posts.comment');
        Route::post('connections/{user}', [NetworkController::class, 'store'])->name('connections.store');
        Route::post('messages/{conversation}', [MessageController::class, 'store'])->name('messages.store');
        Route::post('jobs/{job}/apply', [JobController::class, 'apply'])->name('jobs.apply');
        Route::post('reports', [ReportController::class, 'store'])->name('reports.store');
    });

    Route::get('posts/{post}', PostShowController::class)->whereNumber('post')->name('posts.show');
    Route::patch('posts/{post}', [PostController::class, 'update'])->name('posts.update');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->name('posts.destroy');
    Route::delete('comments/{comment}', [PostController::class, 'destroyComment'])->name('comments.destroy');
    Route::post('comments/{comment}/like', [PostController::class, 'likeComment'])->name('comments.like');

    Route::get('members/{user}', [MemberController::class, 'show'])->name('members.show');

    Route::get('me', [MyProfileController::class, 'edit'])->name('me.edit');
    Route::post('me', [MyProfileController::class, 'update'])->name('me.update');
    Route::post('me/experiences', [MyProfileController::class, 'storeExperience'])->name('experiences.store');
    Route::put('me/experiences/{experience}', [MyProfileController::class, 'updateExperience'])->name('experiences.update');
    Route::delete('me/experiences/{experience}', [MyProfileController::class, 'destroyExperience'])->name('experiences.destroy');
    Route::post('me/educations', [MyProfileController::class, 'storeEducation'])->name('educations.store');
    Route::put('me/educations/{education}', [MyProfileController::class, 'updateEducation'])->name('educations.update');
    Route::delete('me/educations/{education}', [MyProfileController::class, 'destroyEducation'])->name('educations.destroy');

    Route::get('me/views', ProfileViewController::class)->name('me.views');
    Route::post('skills/{skill}/endorse', [MyProfileController::class, 'endorse'])->name('skills.endorse');
    Route::get('saved', [SavedController::class, 'index'])->name('saved.index');
    Route::post('saved', [SavedController::class, 'toggle'])->name('saved.toggle');
    Route::post('me/skills', [MyProfileController::class, 'storeSkill'])->name('skills.store');
    Route::delete('me/skills/{skill}', [MyProfileController::class, 'destroySkill'])->name('skills.destroy');

    Route::get('network', [NetworkController::class, 'index'])->name('network.index');
    Route::patch('connections/{connection}/accept', [NetworkController::class, 'accept'])->name('connections.accept');
    Route::delete('connections/{connection}', [NetworkController::class, 'destroy'])->name('connections.destroy');

    Route::get('organizations', [OrganizationController::class, 'index'])->name('organizations.index');
    Route::get('organizations/create', [OrganizationController::class, 'create'])->name('organizations.create');
    Route::post('organizations', [OrganizationController::class, 'store'])->name('organizations.store');
    Route::get('organizations/{organization}', [OrganizationController::class, 'show'])->name('organizations.show');
    Route::get('organizations/{organization}/edit', [OrganizationController::class, 'edit'])->name('organizations.edit');
    Route::post('organizations/{organization}', [OrganizationController::class, 'update'])->name('organizations.update');
    Route::post('organizations/{organization}/follow', [OrganizationController::class, 'follow'])->name('organizations.follow');

    Route::post('organizations/{organization}/admins', [OrganizationController::class, 'addAdmin'])->name('organizations.admins.store');
    Route::delete('organizations/{organization}/admins/{user}', [OrganizationController::class, 'removeAdmin'])->name('organizations.admins.destroy');

    Route::get('jobs', [JobController::class, 'index'])->name('jobs.index');
    Route::get('jobs/mine', [JobController::class, 'mine'])->name('jobs.mine');
    Route::get('jobs/create', [JobController::class, 'create'])->name('jobs.create');
    Route::post('jobs', [JobController::class, 'store'])->name('jobs.store');
    Route::get('jobs/{job}', [JobController::class, 'show'])->name('jobs.show');
    Route::get('jobs/{job}/edit', [JobController::class, 'edit'])->name('jobs.edit');
    Route::put('jobs/{job}', [JobController::class, 'update'])->name('jobs.update');
    Route::patch('jobs/{job}/close', [JobController::class, 'close'])->name('jobs.close');
    Route::patch('jobs/{job}/reopen', [JobController::class, 'reopen'])->name('jobs.reopen');
    Route::delete('jobs/{job}/application', [JobController::class, 'withdraw'])->name('jobs.withdraw');

    Route::get('groups', [GroupController::class, 'index'])->name('groups.index');
    Route::get('groups/create', [GroupController::class, 'create'])->name('groups.create');
    Route::post('groups', [GroupController::class, 'store'])->name('groups.store');
    Route::get('groups/{group}', [GroupController::class, 'show'])->name('groups.show');
    Route::get('groups/{group}/edit', [GroupController::class, 'edit'])->name('groups.edit');
    Route::put('groups/{group}', [GroupController::class, 'update'])->name('groups.update');
    Route::delete('groups/{group}', [GroupController::class, 'destroy'])->name('groups.destroy');
    Route::post('groups/{group}/join', [GroupController::class, 'join'])->name('groups.join');
    Route::delete('groups/{group}/membership', [GroupController::class, 'leave'])->name('groups.leave');
    Route::patch('groups/{group}/members/{user}/approve', [GroupController::class, 'approve'])->name('groups.members.approve');
    Route::patch('groups/{group}/members/{user}/role', [GroupController::class, 'role'])->name('groups.members.role');
    Route::delete('groups/{group}/members/{user}', [GroupController::class, 'remove'])->name('groups.members.destroy');

    Route::get('events', [EventController::class, 'index'])->name('events.index');
    Route::get('events/create', [EventController::class, 'create'])->name('events.create');
    Route::post('events', [EventController::class, 'store'])->name('events.store');
    Route::get('events/{event}', [EventController::class, 'show'])->whereNumber('event')->name('events.show');
    Route::get('events/{event}/edit', [EventController::class, 'edit'])->name('events.edit');
    Route::put('events/{event}', [EventController::class, 'update'])->name('events.update');
    Route::patch('events/{event}/cancel', [EventController::class, 'cancel'])->name('events.cancel');
    Route::post('events/{event}/attend', [EventController::class, 'attend'])->whereNumber('event')->name('events.attend');

    Route::get('messages', [MessageController::class, 'index'])->name('messages.index');
    Route::get('messages/dock', [MessageController::class, 'dock'])->name('messages.dock');
    Route::get('messages/{conversation}/thread', [MessageController::class, 'thread'])->name('messages.thread');
    Route::get('messages/{conversation}', [MessageController::class, 'show'])->name('messages.show');
    Route::post('messages/with/{user}', [MessageController::class, 'start'])->name('messages.start');

    Route::get('advice', [AdviceController::class, 'index'])->name('advice.index');
    Route::get('advice/create', [AdviceController::class, 'create'])->name('advice.create');
    Route::post('advice', [AdviceController::class, 'store'])->middleware('throttle:20,1')->name('advice.store');
    Route::get('advice/{advice}', [AdviceController::class, 'show'])->whereNumber('advice')->name('advice.show');
    Route::post('advice/{advice}/replies', [AdviceController::class, 'reply'])->middleware('throttle:60,1')->name('advice.reply');
    Route::patch('advice/{advice}/close', [AdviceController::class, 'close'])->name('advice.close');
    Route::delete('advice/{advice}', [AdviceController::class, 'destroy'])->name('advice.destroy');

    Route::get('replacements', [ReplacementController::class, 'index'])->name('replacements.index');
    Route::get('replacements/create', [ReplacementController::class, 'create'])->name('replacements.create');
    Route::post('replacements', [ReplacementController::class, 'store'])->middleware('throttle:20,1')->name('replacements.store');
    Route::get('replacements/{replacement}', [ReplacementController::class, 'show'])->whereNumber('replacement')->name('replacements.show');
    Route::post('replacements/{replacement}/apply', [ReplacementController::class, 'apply'])->name('replacements.apply');
    Route::patch('replacements/{replacement}/fill', [ReplacementController::class, 'fill'])->name('replacements.fill');
    Route::delete('replacements/{replacement}', [ReplacementController::class, 'destroy'])->name('replacements.destroy');

    Route::get('listings', [ListingController::class, 'index'])->name('listings.index');
    Route::get('listings/create', [ListingController::class, 'create'])->name('listings.create');
    Route::post('listings', [ListingController::class, 'store'])->middleware('throttle:20,1')->name('listings.store');
    Route::get('listings/{listing}', [ListingController::class, 'show'])->whereNumber('listing')->name('listings.show');
    Route::get('listings/{listing}/edit', [ListingController::class, 'edit'])->name('listings.edit');
    Route::post('listings/{listing}', [ListingController::class, 'update'])->whereNumber('listing')->name('listings.update');
    Route::patch('listings/{listing}/close', [ListingController::class, 'close'])->name('listings.close');
    Route::delete('listings/{listing}', [ListingController::class, 'destroy'])->name('listings.destroy');

    Route::get('directory', DirectoryController::class)->name('directory');
    Route::inertia('me/card', 'members/Card')->name('me.card');
    Route::patch('events/{event}/attendance/{user}', [EventController::class, 'attendance'])->name('events.attendance');
    Route::get('events/{event}/certificate', [EventController::class, 'certificate'])->name('events.certificate');

    Route::get('blocks', [BlockController::class, 'index'])->name('blocks.index');
    Route::post('blocks/{user}', [BlockController::class, 'store'])->name('blocks.store');
    Route::delete('blocks/{user}', [BlockController::class, 'destroy'])->name('blocks.destroy');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read', [NotificationController::class, 'read'])->name('notifications.read');

    Route::get('search', [SearchController::class, 'index'])->name('search.index');
    Route::get('suggest/members', [SuggestController::class, 'members'])->name('suggest.members');
    Route::get('suggest/tags', [SuggestController::class, 'tags'])->name('suggest.tags');
    Route::post('tags/{tag}/follow', [SuggestController::class, 'followTag'])->name('tags.follow');
    Route::post('polls/{poll}/vote', [PostController::class, 'vote'])->name('polls.vote');

    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('verifications', [VerificationController::class, 'index'])->name('verifications.index');
        Route::get('members/{user}/proof', [VerificationController::class, 'proof'])->name('members.proof');
        Route::patch('members/{user}/approve', [VerificationController::class, 'approveMember'])->name('members.approve');
        Route::patch('members/{user}/reject', [VerificationController::class, 'rejectMember'])->name('members.reject');
        Route::patch('organizations/{organization}/approve', [VerificationController::class, 'approveOrganization'])->name('organizations.approve');
        Route::patch('organizations/{organization}/reject', [VerificationController::class, 'rejectOrganization'])->name('organizations.reject');
        Route::get('members', [MemberAdminController::class, 'index'])->name('members.index');
        Route::patch('members/{user}/suspend', [MemberAdminController::class, 'suspend'])->name('members.suspend');
        Route::patch('members/{user}/reinstate', [MemberAdminController::class, 'reinstate'])->name('members.reinstate');
        Route::get('reports', [ModerationController::class, 'index'])->name('reports.index');
        Route::patch('reports/{report}', [ModerationController::class, 'resolve'])->name('reports.resolve');
    });
});

require __DIR__.'/settings.php';
