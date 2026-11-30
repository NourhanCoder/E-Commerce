<?php

namespace App\Http\Controllers\Admin;


use App\Models\User;
use App\Models\Product;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserRequest;
use App\Services\ImageStorage;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller
{
    private const IMAGE_FOLDER = 'users';

    public function __construct(private ImageStorage $images)
    {
        //
    }

    /**
     * Display a listing of the resource.
     */

    // Dashboard: the users and the low-stock alert
    public function index()
    {
        $lowStockProducts = Product::lowStock()->get();
        
        $users = User::orderBy('id', 'DESC')->paginate(5);

        return view('admin.dashboard', compact('users', 'lowStockProducts'));
    }

    public function toggle(User $user)
    {
        if ($user->is(Auth::user())) {
            return $this->refuseOwnAccount('deactivate');
        }

        // Flip the "active" value (1 becomes 0 and 0 becomes 1)
        $user->active = !$user->active;
        $user->save();

        return redirect()->route('admin.panel')->with('success', 'User status updated successfully.');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('admin.users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserRequest $request)
    {
        // The password is hashed by the cast on the User model
        $data = $request->safe()->except('image');
        $data['active'] = $request->has('active'); // checkbox

        if ($request->hasFile('image')) {
            $data['image'] = $this->images->store($request->file('image'), self::IMAGE_FOLDER);
        }

        User::create($data);

        return redirect()->route('admin.panel')->with('success', 'User created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return view('admin.users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return view('admin.users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserRequest $request, User $user)
    {
        $data = $request->safe()->except('image');
        $oldImage = $user->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->images->store($request->file('image'), self::IMAGE_FOLDER);
        }

        $user->update($data);

        //Remove the old image only after the user was saved with the new one
        if ($request->hasFile('image')) {
            $this->images->delete($oldImage, self::IMAGE_FOLDER);
        }

        return redirect()->route('admin.panel')->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->is(Auth::user())) {
            return $this->refuseOwnAccount('delete');
        }
        
        // The database would delete the user's orders and payments along with the user
        if ($user->orders()->exists()) {
            return redirect()->route('admin.panel')->withErrors([
                'error' => 'This user has orders and cannot be deleted. Deactivate the account instead.',
            ]);
        }

        $user->delete();

        // Remove the image only after the user was deleted
        $this->images->delete($user->image, self::IMAGE_FOLDER);

        return redirect()->route('admin.panel')->with('success', 'User deleted successfully.');
    }

    private function refuseOwnAccount(string $action)
    {
        return redirect()->route('admin.panel')->withErrors([
            'error' => "You cannot {$action} your own account.",
        ]);
    }
}
