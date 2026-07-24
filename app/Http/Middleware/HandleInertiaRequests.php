<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    // public function share(Request $request): array
    // {
    //     return [
    //         ...parent::share($request),
    //         'auth' => [
    //             'user' => $request->user(),
    //             'roles' => $request->user()?->getRoleNames(),
    //             'permissions' => $request->user()?->getAllPermissions()->pluck('name'),
    //         ],
    //     ];
    // }
//to show the success message
    public function share(Request $request): array
{
    return array_merge(parent::share($request), [
        'appName' => config('app.name'),
        'school' => [
            'name' => config('app.name'),
            'address' => env('SCHOOL_ADDRESS', 'Kathmandu, Nepal'),
            'ward_no' => env('SCHOOL_WARD_NO', ''),
            'phone' => env('SCHOOL_PHONE', '01-4XXXXXX'),
            'email' => env('SCHOOL_EMAIL', 'info@school.edu.np'),
            'logo' => env('SCHOOL_LOGO', null),
        ],
        'flash' => [
            'success' => fn () => $request->session()->get('success'),
            'error' => fn () => $request->session()->get('error'),
            'warning' => fn () => $request->session()->get('warning'),
        ],
    ]);
}
}
