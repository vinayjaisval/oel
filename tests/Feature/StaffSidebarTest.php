<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\StaffSidebar;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Tests\TestCase;

class StaffSidebarTest extends TestCase
{
    public function test_student_navigation_uses_the_shared_menu_and_only_shows_revert_during_impersonation(): void
    {
        $user = $this->createPartialMock(User::class, ['hasRole', 'can']);
        $user->setRelation('roles', collect(['student']));
        $user->method('hasRole')->willReturnCallback(fn ($role) => $role === 'student');
        $user->method('can')->willReturn(true);
        $menu = json_decode(file_get_contents(resource_path('menu/verticalMenu.json')))->menu;

        $sections = StaffSidebar::sections($user, $menu);
        $this->assertSame(['My space', 'Tools'], array_keys($sections));
        $this->assertSame(['Dashboard', 'Applied Programs', 'My Profile', 'Edit Profile'],
            array_column($sections['My space'], 'label'));
        $this->assertSame(['Check My Eligibility', 'OEL 360'], array_column($sections['Tools'], 'label'));

        session()->put('admin_user', 1);
        $this->assertSame('Revert to Admin', StaffSidebar::sections($user, $menu)['Admin view']['revert']['label']);
    }

    private function staff(): User
    {
        $user = $this->createMock(User::class);
        $user->method('hasRole')->willReturn(false);
        $user->method('can')->willReturnCallback(fn ($permission) => $permission !== 'denied');

        return $user;
    }

    public function test_program_edit_highlights_only_the_visible_manage_link(): void
    {
        $request = Request::create('/admin/edit-program/42');
        $route = (new Route('GET', 'admin/edit-program/{id}', []))->name('edit-program');
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        $menu = (object) [
            'slug' => 'programs', 'name' => 'Programs', 'permission' => ['program.view'],
            'submenu' => [
                (object) ['name' => 'Levels', 'permission' => 'level.view', 'url' => 'admin/program-level'],
                (object) ['name' => 'Approval', 'permission' => 'denied', 'url' => 'admin/approve-program'],
                (object) ['name' => 'Manage', 'permission' => 'program.view', 'url' => 'admin/manage-program'],
            ],
        ];
        $user = $this->staff();
        $user->expects($this->once())->method('hasAnyPermission')->with(['program.view'])->willReturn(true);
        $programs = StaffSidebar::sections($user, [$menu])['Programs & universities']['programs'];

        $this->assertTrue($programs['active']);
        $this->assertSame(['Levels', 'Manage'], array_column(array_column($programs['children'], 'link'), 'name'));
        $this->assertSame([false, true], array_column($programs['children'], 'active'));
    }

    public function test_staff_cannot_see_student_links_denied_items_or_empty_groups(): void
    {
        $menu = [
            (object) ['slug' => 'my-profile', 'permission' => 'my_profile.view'],
            (object) ['slug' => 'dashboard', 'permission' => 'denied'],
            (object) ['slug' => 'admin', 'permission' => 'leads.view', 'submenu' => [
                (object) ['name' => 'Leads', 'permission' => 'denied', 'url' => 'admin/leads-lists'],
            ]],
        ];

        $this->assertSame([], StaffSidebar::sections($this->staff(), $menu));
    }
}
