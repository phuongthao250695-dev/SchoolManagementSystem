<?php

namespace App\Http\Controllers\Profiles;

use App\Http\Controllers\Controller;
use App\Http\Requests\Profiles\UpdateProfileRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class ProfileController extends Controller
{
    protected $users;

    public function __construct()
    {
        $this->users = new User;
    }

    /**
     * Màn hình edit profile của user đang đăng nhập
     */
    public function edit(Request $request): View|RedirectResponse
    {
        $user = $this->users->getUserDetail((int) $request->user()->id);

        if (empty($user)) {
            return redirect()->route('dashboard')->with('error', 'User not found.');
        }

        return view('profiles.edit', $user);
    }

    /**
     * Cập nhật users (name, email, password) và teachers (date_of_birth, gender, phone, address)
     */
    public function update(UpdateProfileRequest $request): RedirectResponse
    {
        $id = (int) $request->user()->id;
        $params = $request->validated();

        DB::beginTransaction();

        try {
            $user = $this->users->updateProfile($id, $params);

            if ($user === false) {
                throw new InvalidArgumentException('Unable to update profile.');
            }

            // teachers.full_name = users.name. Chưa có teacher thì chỉ cập nhật bảng users
            $teacher = new Teacher;

            if ($teacher->getByUserId($user->id)) {
                $res = $teacher->updateProfileByUserId($user->id, $user->name, $params);

                if ($res === false) {
                    throw new InvalidArgumentException('Unable to update teacher.');
                }
            }

            DB::commit();

            return redirect()->route('profile')->with('status', 'Profile updated successfully.');

        } catch (InvalidArgumentException $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('profile')->withInput()->with('error', $e->getMessage());

        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return redirect()->route('profile')->withInput()->with('error', __('custom.error_processing'));
        }
    }
}
