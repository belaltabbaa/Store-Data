<?php

namespace App\Http\Controllers;

use App\Http\Requests\EmployeeRequest;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EmployeeController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $employees = User::withCount('details')->when(! empty($filters['q']), function ($query) use ($filters) {
            $query->where(fn ($query) => $query->where('name', 'like', '%'.$filters['q'].'%')->orWhere('username', 'like', '%'.$filters['q'].'%'));
        })->orderBy('name')->paginate(20)->withQueryString();

        return view('employees.index', compact('employees'));
    }

    public function create()
    {
        return view('employees.form');
    }

    public function store(EmployeeRequest $request)
    {
        DB::transaction(function () use ($request) {
            $employee = User::create($request->validated());
            Activity::create(['user_id' => $request->user()->id, 'action' => 'employee_created', 'description' => 'إضافة حساب الموظف: '.$employee->name]);
        });

        return redirect()->route('employees.index')->with('success', 'تم إنشاء حساب الموظف. زوّده باسم المستخدم وكلمة المرور اللذين أدخلتهما.');
    }

    public function edit(User $employee)
    {
        return view('employees.form', compact('employee'));
    }

    public function update(EmployeeRequest $request, User $employee)
    {
        DB::transaction(function () use ($request, $employee) {
            $data = $request->validated();
            // Lock active administrators before changing their availability.
            $admins = User::where('role', 'admin')->where('is_active', true)->lockForUpdate()->get();
            $employee->refresh();
            $removesAdmin = $data['role'] !== 'admin' || ! $data['is_active'];
            if ($employee->id === $request->user()->id && $removesAdmin) {
                throw ValidationException::withMessages(['role' => 'لا يمكنك إيقاف حسابك أو إزالة صلاحية المدير عن نفسك.']);
            }
            if ($employee->role === 'admin' && $employee->is_active && $removesAdmin && $admins->count() <= 1) {
                throw ValidationException::withMessages(['role' => 'يجب أن يبقى مدير واحد فعّال على الأقل.']);
            }
            $resetPassword = ! empty($data['password']);
            if (! $resetPassword) {
                unset($data['password']);
            }
            $revoke = $resetPassword || ! $data['is_active'] || $employee->role !== $data['role'];
            if ($revoke) {
                $data['remember_token'] = Str::random(60);
            }
            $employee->forceFill($data)->save();
            if ($revoke) {
                $employee->tokens()->delete();
                if (config('session.driver') === 'database') {
                    DB::table('sessions')->where('user_id', $employee->id)->delete();
                }
            }
            Activity::create(['user_id' => $request->user()->id, 'action' => 'employee_updated', 'description' => 'تعديل حساب الموظف: '.$employee->name.($resetPassword ? ' (مع إعادة تعيين كلمة المرور)' : '')]);
        });

        return redirect()->route('employees.index')->with('success', 'تم تحديث حساب الموظف. بقيت عائدياته محفوظة باسمه.');
    }
}
