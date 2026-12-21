<?php

namespace App\Support;

use App\Models\User;

final class StaffSidebar
{
    private const SECTIONS = [
        'Overview' => ['dashboard' => 'dash'],
        'Students & leads' => [
            'admin' => 'leads', 'student' => 'student', 'application' => 'file',
            'message' => 'msg', 'check-eligibility' => 'check',
            'my-profile' => 'user', 'edit-profile' => 'edit', 'admin-apply-oel-360' => 'globe',
        ],
        'Programs & universities' => [
            'programs' => 'layers', 'universities' => 'uni', 'scholarship' => 'award',
            'apply-program' => 'file', 'applied-program' => 'file',
        ],
        'Partners' => ['franchise' => 'franchise', 'data-operator' => 'db'],
        'Learning' => ['learning' => 'book', 'training-request' => 'train'],
        'Finance' => ['accounting' => 'wallet'],
        'Website' => ['landing-page' => 'home', 'cms' => 'cms'],
        'Settings' => ['other-master-data' => 'sliders', 'admin-management' => 'shield'],
    ];

    private const STUDENT_SECTIONS = [
        'My space' => [
            'dashboard' => 'dash', 'applied-program' => 'file',
            'my-profile' => 'user', 'edit-profile' => 'edit',
        ],
        'Tools' => ['check-eligibility' => 'check', 'admin-apply-oel-360' => 'globe'],
    ];

    private const STUDENT_PERMISSIONS = [
        'my_profile.view', 'applied_program.view', 'oel_apply.view',
        'apply_program.view', 'my_profile.update', 'message_lead.view',
    ];

    private const RELATED = [
        'admin/leads-lists' => ['leads-filter', 'manage-lead', 'edit-lead', 'view-lead', 'lead-details', 'assigned-leads*', 'missed-leads'],
        'admin/oel-360' => ['oel_360', 'apply-360'],
        'admin/add-leads' => ['admin.create_new_lead'],
        'admin/pending-lead' => ['pending-leads*'],
        'admin/student-list' => ['student-list', 'create-student-profile', '*student-registration-fees*'],
        'admin/student-apply-question' => ['*student-question*'],
        'admin/learning-franchise' => ['learning-franchise.*', 'learning-franchise-legacy.*'],
        'admin/message-franchise' => ['message-frenchise'],
        'franchise/manage-oel-presentation' => ['manage-oel-pres'],
        'franchise/manage-oel-agreement-letter' => ['manage-oel-agreement'],
        'student/my-profile' => ['student-profile'],
        'student/edit-profile' => ['student-edit'],
        'admin/universities' => ['universities.*', 'manage-university', 'edit-university', 'add-university', 'filter-university', '*approved-university', 'university-document'],
        'admin/manage-program' => ['manage-program', 'program-filter', 'add-program', 'edit-program', 'edit-score-program', 'view-program'],
        'admin/approve-program' => ['approve-program*'],
        'admin/program-level' => ['program-level', 'edit-program_level', 'create-new-program_level', '*program-details', 'program-level-details'],
        'admin/exams' => ['exam', 'edit-exam', 'create-exam'],
        'admin/field-of-study-types' => ['*field-of-study'],
        'admin/specializations' => ['*specilization'],
        'admin/faqs' => ['*faq', 'faq-filter'],
        'admin/vas-services' => ['*vas-service', 'vas-service-filter'],
        'admin/master-service' => ['master_service', '*-master-service'],
        'admin/sub-service' => ['sub_service', '*-sub-service'],
        'admin/lead_quality' => ['lead_quality*'],
        'admin-management/users' => ['users.*'],
        'admin-management/roles-permissions' => ['roles-permissions.*'],
        'franchise/franchise-list' => ['frenchise.index', 'frenchise-*'],
        'data-operator/data-operator-list' => ['data-operator*'],
        'accounting/student-review' => ['student-review', 'view-student-*'],
        'landing-page/ads' => ['*.ads'],
        'landing-page/country-university' => ['*.country.university'],
        'landing-page/country-campaign' => ['*.country_campaign'],
        'landing-page/getSlider' => ['*.slider'],
        'apply-program' => ['check-eligible'],
        'accounting/dashboard' => ['accounting'],
    ];

    private static function active(string $url): bool
    {
        $path = trim($url, '/');
        $name = basename($path);
        $patterns = self::RELATED[$path] ?? [
            $name, "$name.*", "$name-filter", "edit-$name", "create-$name", "create-new-$name", "show-$name",
        ];
        // Some original links, including Leads Dashboard, have unnamed routes.
        return request()->routeIs(...$patterns) || request()->is($path);
    }

    public static function heading(array $sections): array
    {
        foreach ($sections as $section => $items) {
            foreach ($items as $item) {
                if (!$item['active']) continue;
                foreach ($item['children'] as $child) {
                    if ($child['active']) return [$section, trim($child['link']->name)];
                }
                return [$section, $item['label']];
            }
        }

        return match (request()->route()?->getName()) {
            'notification-center.index' => ['Overview', 'Notifications'],
            'online-meetings' => ['Overview', 'Online meetings'],
            'profile.edit' => ['Account', 'My profile'],
            default => ['Overview', \Illuminate\Support\Str::headline(request()->route()?->getName() ?: 'Dashboard')],
        };
    }

    public static function sections(User $user, array $menu): array
    {
        $student = $user->hasRole('student');
        $studentOnly = $student && $user->roles->count() === 1;
        $layout = $studentOnly ? self::STUDENT_SECTIONS : self::SECTIONS;
        $items = collect($menu)->keyBy(fn ($item) => trim($item->slug));
        $sections = [];
        foreach ($layout as $title => $icons) {
            foreach ($icons as $slug => $icon) {
                $item = $items->get($slug);
                if (!$item || (!$student && in_array($item->permission, self::STUDENT_PERMISSIONS, true))) {
                    continue;
                }
                $allowed = is_array($item->permission)
                    ? $user->hasAnyPermission($item->permission)
                    : $user->can($item->permission);
                if (!$allowed) continue;

                $children = [];
                foreach ($item->submenu ?? [] as $child) {
                    if (isset($child->name) && $user->can($child->permission)) {
                        $children[] = ['link' => $child, 'active' => self::active($child->url)];
                    }
                }
                if (!empty($item->submenu) && !$children) continue;

                $label = $slug === 'admin-management' && !$user->hasRole('Administrator')
                    ? 'User-Management' : trim($item->name);
                if ($slug === 'admin-apply-oel-360') $label = 'OEL 360';
                $active = $children ? in_array(true, array_column($children, 'active'), true) : self::active($item->url);
                $sections[$title][$slug] = compact('item', 'label', 'icon', 'children', 'active');
            }
        }
        if (session()->has('admin_user')) {
            $sections[$studentOnly ? 'Admin view' : 'Settings']['revert'] = [
                'item' => (object) ['url' => route('revert_to_admin')], 'label' => 'Revert to Admin',
                'icon' => 'revert', 'children' => [], 'active' => false,
            ];
        }

        return $sections;
    }
}
