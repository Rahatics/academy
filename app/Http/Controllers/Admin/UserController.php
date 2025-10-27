<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // Get users query
        $usersQuery = User::query();
        
        // Get admins query
        $adminsQuery = Admin::query();
        
        // Apply search filter to both users and admins
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $usersQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
            
            $adminsQuery->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }
        
        // Apply status filter
        if ($request->has('status') && $request->status) {
            if ($request->status === 'verified') {
                $usersQuery->whereNotNull('email_verified_at');
                $adminsQuery->whereNotNull('email_verified_at');
            } elseif ($request->status === 'pending') {
                $usersQuery->whereNull('email_verified_at');
                $adminsQuery->whereNull('email_verified_at');
            }
        }
        
        // Get paginated results for users
        $users = $usersQuery->latest()->paginate(10);
        
        // Get all admins (without pagination)
        $admins = $adminsQuery->get();
        
        // Convert admins to array and add user_type
        $adminsWithType = [];
        foreach ($admins as $admin) {
            $adminData = $admin->toArray();
            $adminData['user_type'] = 'admin';
            $adminsWithType[] = $adminData;
        }
        
        // Convert users to array and add user_type
        $usersWithType = [];
        foreach ($users as $user) {
            $userData = $user->toArray();
            $userData['user_type'] = 'user';
            $usersWithType[] = $userData;
        }
        
        // Combine users and admins
        $allUsersData = array_merge($adminsWithType, $usersWithType);
        
        // Sort by created_at descending
        usort($allUsersData, function($a, $b) {
            return strtotime($b['created_at']) <=> strtotime($a['created_at']);
        });
        
        // Manually paginate the combined collection
        $currentPage = $request->get('page', 1);
        $perPage = 10;
        $currentPageItems = array_slice($allUsersData, ($currentPage - 1) * $perPage, $perPage);
        
        // Create a paginator manually
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator(
            $currentPageItems,
            count($allUsersData),
            $perPage,
            $currentPage,
            [
                'path' => $request->url(),
                'pageName' => 'page',
            ]
        );
        
        // Pass the paginator to the view
        $users = $paginator;
        
        return view('admin.users.index', compact('users'));
    }

    /**
     * Show the form for creating a new user.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
        ]);

        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User created successfully.');
    }

    /**
     * Display the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified user in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, User $user)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
        ]);

        return redirect()->route('admin.users.index')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     *
     * @param  \App\Models\User  $user
     * @return \Illuminate\Http\Response
     */
    public function destroy(User $user)
    {
        $user->delete();

        return redirect()->route('admin.users.index')->with('success', 'User deleted successfully.');
    }
    
    /**
     * Remove multiple users from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function bulkDestroy(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:users,id'
        ]);
        
        User::whereIn('id', $request->ids)->delete();
        
        return redirect()->route('admin.users.index')->with('success', 'Selected users deleted successfully.');
    }
}