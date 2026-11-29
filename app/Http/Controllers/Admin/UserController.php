<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const ONLINE_MINUTES = 5;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:user-list')->only('index');
        $this->middleware('permission:user-create')->only(['create', 'store']);
        $this->middleware('permission:user-edit')->only(['edit', 'update', 'updatePassword', 'toggleStatus']);
        $this->middleware('permission:user-delete')->only('destroy');
        $this->middleware('permission:user-show')->only('show');
    }

    public function index(Request $request): Response
    {
        $filters = $request->only('query', 'status', 'is_active');

        $users = User::query()
            ->with('roles:id,name')
            ->when($filters['query'] ?? null, fn ($q, $search) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(isset($filters['is_active']) && $filters['is_active'] !== '', fn ($q) => $q->where('is_active', $filters['is_active']))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Last activity only for the users on this page (was: every session row in the table).
        $lastActivity = DB::table('sessions')
            ->whereIn('user_id', $users->pluck('id'))
            ->selectRaw('user_id, MAX(last_activity) as last_activity')
            ->groupBy('user_id')
            ->pluck('last_activity', 'user_id');

        $onlineSince = now()->subMinutes(self::ONLINE_MINUTES)->timestamp;

        $users->through(fn (User $user) => [
            ...$this->present($user),
            'last_activity' => isset($lastActivity[$user->id])
                ? Carbon::createFromTimestamp($lastActivity[$user->id])->locale('ar')->diffForHumans()
                : null,
            'is_online' => ($lastActivity[$user->id] ?? 0) >= $onlineSince,
        ]);

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => $filters,
            'stats' => [
                'total' => User::count(),
                'active' => User::where('is_active', true)->count(),
                'online' => DB::table('sessions')->where('last_activity', '>=', $onlineSince)->whereNotNull('user_id')->distinct()->count('user_id'),
                'students' => User::whereHas('roles', fn ($q) => $q->where('name', 'student'))->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Users/Form', ['roles' => Role::orderBy('name')->pluck('name')]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'photo' => $this->storePhoto($request),
            'created_by' => auth()->id(),
        ]);
        $user->syncRoles($request->input('roles', []));

        return redirect()->route('admin.users.index')->with('success', 'تم إضافة مستخدم جديد بنجاح');
    }

    public function show(User $user): Response
    {
        $user->load('roles:id,name');

        return Inertia::render('Users/Show', [
            'user' => [
                ...$this->present($user),
                'username' => $user->username,
                'status' => $user->status,
                'created_at' => $user->created_at?->locale('ar')->translatedFormat('j F Y'),
                'last_login_at' => $user->last_login_at ? Carbon::parse($user->last_login_at)->locale('ar')->diffForHumans() : null,
                'last_login_ip' => $user->last_login_ip,
                'permissions' => $user->getAllPermissions()->pluck('name'),
            ],
        ]);
    }

    public function edit(User $user): Response
    {
        return Inertia::render('Users/Form', [
            'roles' => Role::orderBy('name')->pluck('name'),
            'user' => [
                ...$user->only('id', 'name', 'username', 'email', 'phone', 'status', 'is_active'),
                'photo_url' => $user->photo ? asset('storage/'.$user->photo) : null,
                'roles' => $user->getRoleNames(),
            ],
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $this->validated($request, $user);

        if (filled($data['password'] ?? null)) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        if ($request->hasFile('photo')) {
            if ($user->photo) {
                Storage::disk('public')->delete($user->photo);
            }
            $data['photo'] = $this->storePhoto($request);
        }

        $user->update($data);
        $user->syncRoles($request->input('roles', []));

        return redirect()->route('admin.users.index')->with('success', 'تم تحديث بيانات المستخدم بنجاح');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'لا يمكنك حذف حسابك من هنا');
        }

        $user->delete();

        return back()->with('success', 'تم حذف المستخدم بنجاح');
    }

    public function updatePassword(Request $request, User $user): RedirectResponse
    {
        $request->validate(['password' => 'required|string|min:8|confirmed'], $this->messages());

        $user->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'تم تحديث كلمة المرور بنجاح');
    }

    public function toggleStatus(User $user): RedirectResponse
    {
        if ($user->is(auth()->user())) {
            return back()->with('error', 'لا يمكنك إلغاء تفعيل حسابك');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'تم تحديث حالة المستخدم إلى: '.($user->is_active ? 'مفعل' : 'غير مفعل'));
    }

    /** Fields shared by the list, details and toggle dialog. */
    private function present(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'is_active' => (bool) $user->is_active,
            'photo_url' => $user->photo ? asset('storage/'.$user->photo) : null,
            'roles' => $user->roles->pluck('name'),
        ];
    }

    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'username' => ['nullable', 'string', 'max:255', Rule::unique('users')->ignore($user)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'status' => 'required|in:active,inactive,banned',
            'is_active' => 'boolean',
            'roles' => 'array',
            'roles.*' => 'exists:roles,name',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ], $this->messages());

        unset($data['roles'], $data['photo']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function storePhoto(Request $request): ?string
    {
        if (! $request->hasFile('photo')) {
            return null;
        }

        $photo = $request->file('photo');

        return $photo->storeAs('users/photos', time().'_'.$photo->getClientOriginalName(), 'public');
    }

    private function messages(): array
    {
        return [
            'name.required' => 'الاسم مطلوب',
            'email.required' => 'البريد الإلكتروني مطلوب',
            'email.email' => 'البريد الإلكتروني غير صحيح',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل',
            'username.unique' => 'اسم المستخدم مستخدم بالفعل',
            'phone.unique' => 'رقم الهاتف مستخدم بالفعل',
            'password.required' => 'كلمة المرور مطلوبة',
            'password.min' => 'كلمة المرور يجب أن تكون 8 أحرف على الأقل',
            'password.confirmed' => 'تأكيد كلمة المرور غير متطابق',
            'status.required' => 'حالة المستخدم مطلوبة',
            'photo.image' => 'يجب أن يكون الملف صورة',
            'photo.mimes' => 'نوع الصورة غير مدعوم',
            'photo.max' => 'حجم الصورة يجب أن يكون أقل من 2 ميجابايت',
        ];
    }
}
