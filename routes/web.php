<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Users\UserController;
use App\Http\Controllers\Profiles\ProfileController;
use App\Http\Controllers\Classes\MClassController;
use App\Http\Controllers\Classes\MClassHomeRoomController;
use App\Http\Controllers\Students\StudentController;
use App\Http\Controllers\Subjects\SubjectController;
use App\Http\Controllers\Semesters\SemesterController;
use App\Http\Controllers\StudentScores\StudentScoreController;
use App\Http\Controllers\TeachingAssignments\TeachingAssignmentController;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Mail;

Route::view('/', 'welcome')->name('home');

/*
|--------------------------------------------------------------------------
| Guest routes - chỉ dành cho người CHƯA đăng nhập
|--------------------------------------------------------------------------
| User đã đăng nhập mà vào /login sẽ bị chuyển về dashboard.
*/
Route::middleware('guest')->group(function () {
    // Tạm tắt chức năng đăng ký, bỏ comment 2 dòng dưới nếu cần mở lại
    // Route::get('register', [RegisterController::class, 'create'])->name('register');
    // Route::post('register', [RegisterController::class, 'store']);

    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store']); // trước khi submit login middleware check xem user đă đăng nhập chưa nếu chưa thì thực hiện function store (login), nếu đã đăng nhập rồi thì chuyển về dashboard.
});

/*
|--------------------------------------------------------------------------
| Authenticated routes - phải đăng nhập (Authentication)
|--------------------------------------------------------------------------
| Chưa đăng nhập sẽ bị redirect về /login (hoặc 401 nếu request JSON).
*/
Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::view('dashboard', 'dashboard')->name('dashboard'); // middleware auth check user chưa đăng nhập mà vào dashboard sẽ chuyển đến login

    // Profile của user đang đăng nhập (cả admin và user)
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile');
    Route::post('profile/update', [ProfileController::class, 'update'])->name('profile/update');

    /*
    | Admin routes - phải đăng nhập VÀ có role admin (Authorization)
    | Không đủ quyền sẽ nhận 403 Forbidden.
    */
    Route::middleware('role:admin')
        ->group(function () {
            Route::any('users', [UserController::class, 'index'])->name('users');
            Route::post('users/search', [UserController::class, 'search'])->name('users/search');
            Route::get('users/create', [UserController::class, 'create'])->name('users/create');
            Route::post('users/store', [UserController::class, 'store'])->name('users/store');
            // GET: quay lại màn hình edit khi update bị lỗi validate (redirect luôn là GET)
            Route::match(['get', 'post'], 'users/edit', [UserController::class, 'edit'])->name('users/edit');
            Route::post('users/update', [UserController::class, 'update'])->name('users/update');
            Route::post('users/inactive', [UserController::class, 'inactive'])->name('users/inactive');
            Route::any('classes', [MClassController::class, 'index'])->name('classes');
            Route::post('classes/search', [MClassController::class, 'search'])->name('classes/search');
            Route::get('classes/create', [MClassController::class, 'create'])->name('classes/create');
            Route::post('classes/store', [MClassController::class, 'store'])->name('classes/store');
            Route::match(['get', 'post'], 'classes/edit', [MClassController::class, 'edit'])->name('classes/edit');
            Route::post('classes/update', [MClassController::class, 'update'])->name('classes/update');
            Route::post('classes/delete', [MClassController::class, 'delete'])->name('classes/delete');
            Route::post('classes/teacher-options', [MClassController::class, 'teacherOptions'])->name('classes/teacher-options');
            Route::post('classes/teacher-list', [MClassController::class, 'teacherList'])->name('classes/teacher-list');
            Route::any('students', [StudentController::class, 'index'])->name('students');
            Route::post('students/search', [StudentController::class, 'search'])->name('students/search');
            Route::get('students/create', [StudentController::class, 'create'])->name('students/create');
            Route::post('students/store', [StudentController::class, 'store'])->name('students/store');
            Route::match(['get', 'post'], 'students/edit', [StudentController::class, 'edit'])->name('students/edit');
            Route::post('students/update', [StudentController::class, 'update'])->name('students/update');
            Route::post('students/delete', [StudentController::class, 'delete'])->name('students/delete');
            Route::post('students/restore', [StudentController::class, 'restore'])->name('students/restore');
            Route::post('students/class-options', [StudentController::class, 'classOptions'])->name('students/class-options');
            Route::any('subjects', [SubjectController::class, 'index'])->name('subjects');
            Route::post('subjects/search', [SubjectController::class, 'search'])->name('subjects/search');
            Route::get('subjects/create', [SubjectController::class, 'create'])->name('subjects/create');
            Route::post('subjects/store', [SubjectController::class, 'store'])->name('subjects/store');
            Route::match(['get', 'post'], 'subjects/edit', [SubjectController::class, 'edit'])->name('subjects/edit');
            Route::post('subjects/update', [SubjectController::class, 'update'])->name('subjects/update');
            Route::any('semesters', [SemesterController::class, 'index'])->name('semesters');
            Route::post('semesters/search', [SemesterController::class, 'search'])->name('semesters/search');
            Route::get('semesters/create', [SemesterController::class, 'create'])->name('semesters/create');
            Route::post('semesters/store', [SemesterController::class, 'store'])->name('semesters/store');
            Route::match(['get', 'post'], 'semesters/edit', [SemesterController::class, 'edit'])->name('semesters/edit');
            Route::post('semesters/update', [SemesterController::class, 'update'])->name('semesters/update');
            Route::post('semesters/inactive', [SemesterController::class, 'inactive'])->name('semesters/inactive');
            Route::any('teaching-assignments', [TeachingAssignmentController::class, 'index'])->name('teaching-assignments');
            Route::post('teaching-assignments/search', [TeachingAssignmentController::class, 'search'])->name('teaching-assignments/search');
            Route::get('teaching-assignments/create', [TeachingAssignmentController::class, 'create'])->name('teaching-assignments/create');
            Route::post('teaching-assignments/store', [TeachingAssignmentController::class, 'store'])->name('teaching-assignments/store');
            Route::match(['get', 'post'], 'teaching-assignments/edit', [TeachingAssignmentController::class, 'editByClass'])->name('teaching-assignments/edit');
            Route::post('teaching-assignments/store-by-class', [TeachingAssignmentController::class, 'storeByClass'])->name('teaching-assignments/store-by-class');
            Route::post('teaching-assignments/update-by-class', [TeachingAssignmentController::class, 'updateByClass'])->name('teaching-assignments/update-by-class');
            Route::post('teaching-assignments/teacher-options-by-subject', [TeachingAssignmentController::class, 'teacherOptionsBySubject'])->name('teaching-assignments/teacher-options-by-subject');
            Route::post('teaching-assignments/create-class-options', [TeachingAssignmentController::class, 'createClassOptions'])->name('teaching-assignments/create-class-options');
            Route::post('teaching-assignments/teacher-options', [TeachingAssignmentController::class, 'teacherOptions'])->name('teaching-assignments/teacher-options');
            Route::post('teaching-assignments/class-options', [TeachingAssignmentController::class, 'classOptions'])->name('teaching-assignments/class-options');
            Route::post('teaching-assignments/subject-options', [TeachingAssignmentController::class, 'subjectOptions'])->name('teaching-assignments/subject-options');
            Route::post('teaching-assignments/semester-options', [TeachingAssignmentController::class, 'semesterOptions'])->name('teaching-assignments/semester-options');
            Route::post('teaching-assignments/inactive-semester-options', [TeachingAssignmentController::class, 'inactiveSemesterOptions'])->name('teaching-assignments/inactive-semester-options');
            // POST từ nút Scores ở /classes, GET khi quay lại màn hình
            Route::match(['get', 'post'], 'student_scores', [StudentScoreController::class, 'index'])->name('student_scores');
            Route::post('student_scores/scores', [StudentScoreController::class, 'scores'])->name('student_scores/scores');
        });

    /*
    | User routes - phải đăng nhập VÀ có role user
    */
    Route::middleware('role:user')
        ->group(function () {
            // Lớp đang chủ nhiệm (menu Class của role user)
            Route::any('homeroom-class', [MClassHomeRoomController::class, 'index'])->name('homeroom-class');
            Route::post('homeroom-class/scores', [MClassHomeRoomController::class, 'scores'])->name('homeroom-class/scores');
            Route::post('homeroom-class/export', [MClassHomeRoomController::class, 'export'])->name('homeroom-class/export');
            Route::post('student_information', [MClassHomeRoomController::class, 'studentInformation'])->name('student_information');
            Route::any('teaching-assignments-user', [TeachingAssignmentController::class, 'indexUser'])->name('teaching-assignments-user');
            Route::post('teaching-assignments-user/search', [TeachingAssignmentController::class, 'searchUser'])->name('teaching-assignments-user/search');
            Route::match(['get', 'post'], 'teaching-assignments-user/classes/details', [TeachingAssignmentController::class, 'classDetailsUser'])->name('teaching-assignments-user/classes/details');
            Route::post('teaching-assignments-user/classes/details/scores', [TeachingAssignmentController::class, 'scoreDetailsUser'])->name('teaching-assignments-user/classes/details/scores');
            Route::post('teaching-assignments-user/classes/details/store', [TeachingAssignmentController::class, 'storeScoreDetailUser'])->name('teaching-assignments-user/classes/details/store');
            Route::post('student_score_details/delete', [StudentScoreController::class, 'delete'])->name('student_score_details/delete');
            Route::post('teaching-assignments-user/class-options', [TeachingAssignmentController::class, 'classOptions'])->name('teaching-assignments-user/class-options');
            Route::post('teaching-assignments-user/subject-options', [TeachingAssignmentController::class, 'subjectOptions'])->name('teaching-assignments-user/subject-options');
            Route::post('teaching-assignments-user/semester-options', [TeachingAssignmentController::class, 'semesterOptions'])->name('teaching-assignments-user/semester-options');
            Route::post('teaching-assignments-user/inactive-semester-options', [TeachingAssignmentController::class, 'inactiveSemesterOptions'])->name('teaching-assignments-user/inactive-semester-options');
        });
});


// Test Send Mail
Route::get('/test-mail', function () {
    Mail::raw('Hello! Test email from Laravel 13', function ($message) {
        $message->to('phuongthao250695@gmail.com')
                ->subject('Laravel 13 Test Email');
    });

    return 'Email sent successfully!';
});
