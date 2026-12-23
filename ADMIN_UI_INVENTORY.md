# Phase C1 · Admin list, form and GET delete inventory

**Snapshot** `admin-ui-kit` at `26ccbfc4` · 23 December 2026 · [Module inventory](#module-inventory) · [GET deletes](#get-deletes) · [Routing exceptions](#routing-exceptions)

The inventory covers 259 Blade files, including admin-layout pages outside the admin directory. The counts below are files. A list with an inline edit form counts once. Filter and pagination aliases share the same file. URLs are relative to `http://localhost:8888/overseas`. Placeholders and existing spellings are preserved.

| Module | Mapped pages | Embedded views | Unmapped or replaced | Related | GET anchors |
|---|---:|---:|---:|---:|---:|
| Accounting | 3 | 4 | 1 | 2 | 0 |
| Admin management | 6 | 0 | 0 | 2 | 1 |
| CMS | 18 | 0 | 0 | 0 | 6 |
| Dashboards | 1 | 0 | 0 | 3 | 0 |
| Data operator | 3 | 0 | 0 | 1 | 0 |
| Franchise | 5 | 0 | 0 | 1 | 3 |
| Landing-page admin | 16 | 0 | 4 | 7 | 7 |
| Leads | 9 | 0 | 1 | 4 | 0 |
| Learning | 9 | 0 | 0 | 0 | 3 |
| Messaging | 9 | 0 | 0 | 1 | 1 |
| OEL 360 | 2 | 0 | 0 | 0 | 0 |
| Profile | 1 | 3 | 0 | 0 | 0 |
| Programs | 43 | 1 | 0 | 0 | 13 |
| Scholarship | 3 | 0 | 0 | 0 | 1 |
| Settings and master data | 39 | 0 | 0 | 0 | 13 |
| Shared layout and mail | 0 | 0 | 0 | 9 | 0 |
| Specializations | 3 | 1 | 0 | 0 | 0 |
| Students | 17 | 0 | 1 | 0 | 6 |
| Training | 3 | 0 | 0 | 0 | 3 |
| Universities | 7 | 9 | 6 | 1 | 2 |
| **All** | 197 | 18 | 13 | 31 | 59 |

### How to read the inventory

- **Page** means a mapped page or directly rendered response. **Partial** means an included template or AJAX panel. A partial inherits its host URL where applicable. **Related** covers layout, mail, detail and supporting views excluded from the list/form counts.
- **Unmapped** means no matching active render path was established. **Replaced** marks the previous Universities views behind redirects. Keep these files until a separate usage review.
- **Kit** marks the new shared components or their hosts. **Custom redesign** identifies earlier Programs and Universities work. **Prior redesign** protects Leads, OEL 360 and student workspace areas identified in the brief. Their current markup differs from the workspace branches. It does not certify that those redesigns were merged here.
- A table may be a details layout, and a form may be a filter or modal. Inspect the actual UI before conversion.
- The final column records direct Blade pagination and DataTables calls where detected. A blank entry does not establish how the controller fetches rows.
- Method and route names come from the Laravel router loaded with isolated in-memory SQLite. Controller actions, named branch conditions, includes, university AJAX tabs and Blade markup were traced statically. Routes were not executed. Runtime visibility still depends on permissions and conditions.

## Routing exceptions

| Route or file | Finding |
|---|---|
| `assigned-leads` · `/admin/assigned-lead` and `assigned-leads-filter` · `/admin/assigned-leads-filter` | [LeadsManageCotroller.php](app/Http/Controllers/LeadsManageCotroller.php#L1029) references missing `resources/views/admin/leads/assigend-leads.blade.php`. |
| `missed-leads` · `/admin/missed-leads` | Target `missed_leads_data` was not found. The existing `missed_leads.blade.php` is listed as unmapped. |
| `lead_list_export` and `follow-up-list` | The named controller methods were not found. These are supporting endpoints. |
| `learning-franchise-legacy.index`, `.create`, `.edit` | The legacy URLs `/admin/learning-franchise`, `/admin/create-learning-franchise` and `/admin/edit-learning-franchise/{id?}` reach methods that branch on different route names. The matched `application-franchise` URLs appear in Learning. |
| `universities.panel` | [UniversityController](app/Http/Controllers/UniversityController.php#L1192) selects the panel by tab. Older university lists redirect to the new tabbed screen. |
| `student-review` and `view-student-reviews` | The old Statement and student detail pages now redirect to the Accounts invoices tab and individual invoice respectively. |
| `data-operator-delete` | The route targets `delete`. [DataOperatorController](app/Http/Controllers/DataOperatorController.php#L209) defines `destroy`. No active anchor was found. |
| `student-training.delete` | [LearningTrainingController](app/Http/Controllers/LearningTrainingController.php#L195) checks `learning-student.delete` when choosing the redirect after deletion. |
| `delete.testimonial` | [Landing-page testimonial template](resources/views/landingpage/admin/testimonial/index.blade.php#L67) has an anchor to an unregistered route name. The separate CMS route is `delete-testimonial`. |

## GET deletes

**59 anchor occurrences across 56 GET routes.** Of these, 57 occurrences are in mapped views and 2 in superseded university views. The unregistered testimonial reference is separate. Browser confirmations and conditional permissions do not change the HTTP method. These are CSRF review candidates. All names and URLs are plain text to avoid activating a delete.

The router contains **69 distinct GET delete candidates** after deduplication. 68 corresponding actions contain a deletion call. One has a missing controller method. The tables below include additional GET forms, redirects via JavaScript and AJAX calls. The same endpoint can occur in multiple tables.

### Direct links in Blade

| Module | Route name | GET URL | Blade source and line | Mapping |
|---|---|---|---|---|
| Admin management | `roles-permissions.delete` | `/admin-management/roles-permissions/delete/{id}` | [role/index.blade.php:66](resources/views/role/index.blade.php#L66) | Page |
| CMS | `delete-blogs` | `/admin/delete-blogs/{id?}` | [admin/cms/blogs/index.blade.php:95](resources/views/admin/cms/blogs/index.blade.php#L95) | Page |
| CMS | `service.delete` | `/admin/service/delete/{id?}` | [admin/cms/service/index.blade.php:90](resources/views/admin/cms/service/index.blade.php#L90) | Page |
| CMS | `instagram.delete` | `/admin/instagram/delete/{id?}` | [admin/cms/instagram/index.blade.php:69](resources/views/admin/cms/instagram/index.blade.php#L69) | Page |
| CMS | `subservice.delete` | `/admin/subservice/delete/{id?}` | [admin/cms/subservice/index.blade.php:86](resources/views/admin/cms/subservice/index.blade.php#L86) | Page |
| CMS | `delete-testimonial` | `/admin/delete-testimonial/{id?}` | [admin/cms/testimonial/index.blade.php:97](resources/views/admin/cms/testimonial/index.blade.php#L97) | Page |
| CMS | `delete-feedbackvideo` | `/admin/delete-feedbackvideo/{id?}` | [admin/cms/feedbackvideo/index.blade.php:118](resources/views/admin/cms/feedbackvideo/index.blade.php#L118) | Page |
| Franchise | `delete-manage-oel-presentation` | `/franchise/delete-manage-oel-presentation/{id?}` | [admin/frenchise/manage-oel-presentation.blade.php:196](resources/views/admin/frenchise/manage-oel-presentation.blade.php#L196) | Page |
| Franchise | `delete-manage-oel-presentation` | `/franchise/delete-manage-oel-presentation/{id?}` | [admin/frenchise/manage-oel-presentation.blade.php:221](resources/views/admin/frenchise/manage-oel-presentation.blade.php#L221) | Page |
| Franchise | `delete-manage-oel-presentation` | `/franchise/delete-manage-oel-presentation/{id?}` | [admin/frenchise/manage-oel-presentation.blade.php:246](resources/views/admin/frenchise/manage-oel-presentation.blade.php#L246) | Page |
| Landing-page admin | `delete.ads` | `/landing-page/delete/ads/{id}` | [landingpage/admin/ads/index.blade.php:75](resources/views/landingpage/admin/ads/index.blade.php#L75) | Page |
| Landing-page admin | `delete.country_campaign` | `/landing-page/delete/country_campaign/{id}` | [landingpage/admin/country-camp/index.blade.php:66](resources/views/landingpage/admin/country-camp/index.blade.php#L66) | Page |
| Landing-page admin | `delete.slider` | `/landing-page/delete/slider/{id}` | [landingpage/admin/slider/index.blade.php:103](resources/views/landingpage/admin/slider/index.blade.php#L103) | Page |
| Landing-page admin | `ielts-course.delete` | `/landing-page/ielts-course-delete/{id}` | [landingpage/admin/ielts-course/index.blade.php:66](resources/views/landingpage/admin/ielts-course/index.blade.php#L66) | Page |
| Landing-page admin | `emailDelete` | `/landing-page/email-delete/{id}` | [landingpage/admin/sendEmail/index.blade.php:62](resources/views/landingpage/admin/sendEmail/index.blade.php#L62) | Page |
| Landing-page admin | `contact-us-delete` | `/landing-page/contact-us-delete/{id}` | [landingpage/admin/contact-us/index.blade.php:61](resources/views/landingpage/admin/contact-us/index.blade.php#L61) | Page |
| Landing-page admin | `delete.country.university` | `/landing-page/delete/country-university/{id}` | [landingpage/admin/countryuniversity/index.blade.php:66](resources/views/landingpage/admin/countryuniversity/index.blade.php#L66) | Page |
| Learning | `learning-franchise.delete` | `/admin/delete-learning-franchise/{id?}` | [admin/learning/frenchise/index.blade.php:106](resources/views/admin/learning/frenchise/index.blade.php#L106) | Page |
| Learning | `learning-student.delete` | `/admin/delete-learning-student/{id?}` | [admin/learning/student/index.blade.php:105](resources/views/admin/learning/student/index.blade.php#L105) | Page |
| Learning | `learning-agent.delete` | `/admin/delete-learning-agent/{id?}` | [admin/learning/agent/index.blade.php:106](resources/views/admin/learning/agent/index.blade.php#L106) | Page |
| Messaging | `delete-sms-template` | `/admin/delete-sms-template/{id?}` | [admin/message/sms-template/index.blade.php:109](resources/views/admin/message/sms-template/index.blade.php#L109) | Page |
| Programs | `delete-score-program` | `/admin/delete-score-program/{id?}` | [admin/program/edit-score.blade.php:108](resources/views/admin/program/edit-score.blade.php#L108) | Page |
| Programs | `delete-program-details` | `/admin/delete-program-details/{id?}` | [admin/program/home-program-level.blade.php:79](resources/views/admin/program/home-program-level.blade.php#L79) | Page |
| Programs | `delete-program-sub-level` | `/admin/delete-program-sub-level/{id?}` | [admin/program/programsublevel/index.blade.php:92](resources/views/admin/program/programsublevel/index.blade.php#L92) | Page |
| Programs | `delete-education-level` | `/admin/delete-education-level/{id?}` | [admin/program/educationlevel/index.blade.php:90](resources/views/admin/program/educationlevel/index.blade.php#L90) | Page |
| Programs | `delete-program-level` | `/admin/delete-program-level/{id?}` | [admin/program/programlevel/index.blade.php:85](resources/views/admin/program/programlevel/index.blade.php#L85) | Page |
| Programs | `delete-documents` | `/admin/delete-documents/{id?}` | [admin/program/documents/index.blade.php:86](resources/views/admin/program/documents/index.blade.php#L86) | Page |
| Programs | `delete-program-discipline` | `/admin/delete-program-discipline/{id?}` | [admin/program/program_discipline/index.blade.php:92](resources/views/admin/program/program_discipline/index.blade.php#L92) | Page |
| Programs | `delete-program-subdiscipline` | `/admin/delete-program-subdiscipline/{id?}` | [admin/program/program_subdiscipline/index.blade.php:92](resources/views/admin/program/program_subdiscipline/index.blade.php#L92) | Page |
| Programs | `delete-grading-scheme` | `/admin/delete-grading-scheme/{id?}` | [admin/program/gradingscheme/index.blade.php:115](resources/views/admin/program/gradingscheme/index.blade.php#L115) | Page |
| Programs | `delete-exam` | `/admin/delete-exam/{id?}` | [admin/program/exam/index.blade.php:87](resources/views/admin/program/exam/index.blade.php#L87) | Page |
| Programs | `delete-eng-proficiency-level` | `/admin/delete-eng-proficiency-level/{id?}` | [admin/program/eng_proficiency_level/index.blade.php:85](resources/views/admin/program/eng_proficiency_level/index.blade.php#L85) | Page |
| Programs | `delete-field-of-study` | `/admin/delete-field-of-study/{id?}` | [admin/program/fieldofstudy/index.blade.php:94](resources/views/admin/program/fieldofstudy/index.blade.php#L94) | Page |
| Programs | `delete-subject` | `/admin/delete-subject/{id?}` | [admin/program/subjects/index.blade.php:94](resources/views/admin/program/subjects/index.blade.php#L94) | Page |
| Scholarship | `delete-scholarship` | `/admin/delete-scholarship/{id?}` | [admin/scholarship/index.blade.php:85](resources/views/admin/scholarship/index.blade.php#L85) | Page |
| Settings and master data | `delete-source` | `/admin/delete-source/{id?}` | [admin/othermaster/source/index.blade.php:89](resources/views/admin/othermaster/source/index.blade.php#L89) | Page |
| Settings and master data | `lead_quality_delete` | `/admin/lead_quality_delete/{id?}` | [admin/othermaster/lead-quality/index.blade.php:99](resources/views/admin/othermaster/lead-quality/index.blade.php#L99) | Page |
| Settings and master data | `delete-interested` | `/admin/delete-interested/{id?}` | [admin/othermaster/interested/index.blade.php:93](resources/views/admin/othermaster/interested/index.blade.php#L93) | Page |
| Settings and master data | `delete-country` | `/admin/delete-country/{id?}` | [admin/othermaster/country/index.blade.php:90](resources/views/admin/othermaster/country/index.blade.php#L90) | Page |
| Settings and master data | `delete-province` | `/admin/delete-province/{id?}` | [admin/othermaster/province/index.blade.php:99](resources/views/admin/othermaster/province/index.blade.php#L99) | Page |
| Settings and master data | `delete-visa-type` | `/admin/delete-visa-type/{id?}` | [admin/othermaster/visa-type/index.blade.php:88](resources/views/admin/othermaster/visa-type/index.blade.php#L88) | Page |
| Settings and master data | `delete-faq` | `/admin/delete-faq/{id?}` | [admin/othermaster/faq/index.blade.php:90](resources/views/admin/othermaster/faq/index.blade.php#L90) | Page |
| Settings and master data | `delete-vas-service` | `/admin/delete-vas-service/{id?}` | [admin/othermaster/vas-services/index.blade.php:93](resources/views/admin/othermaster/vas-services/index.blade.php#L93) | Page |
| Settings and master data | `delete-visa-document-type` | `/admin/delete-visa-document-type/{id?}` | [admin/othermaster/visa-document/index.blade.php:89](resources/views/admin/othermaster/visa-document/index.blade.php#L89) | Page |
| Settings and master data | `delete-visa-sub-document-type` | `/admin/delete-visa-sub-document-type/{id?}` | [admin/othermaster/visa-sub-document/index.blade.php:97](resources/views/admin/othermaster/visa-sub-document/index.blade.php#L97) | Page |
| Settings and master data | `delete-education-lane` | `/admin/delete-education-lane/{id?}` | [admin/othermaster/education-lane/index.blade.php:85](resources/views/admin/othermaster/education-lane/index.blade.php#L85) | Page |
| Settings and master data | `delete-master-service` | `/admin/delete-master-service/{id?}` | [admin/othermaster/master-service/index.blade.php:86](resources/views/admin/othermaster/master-service/index.blade.php#L86) | Page |
| Settings and master data | `delete-sub-service` | `/admin/delete-sub-service/{id?}` | [admin/othermaster/subservice/index.blade.php:86](resources/views/admin/othermaster/subservice/index.blade.php#L86) | Page |
| Students | `delete-student-registration-fees` | `/admin/delete-student-registration-fees/{id?}` | [admin/student/student-registraion-fees/index.blade.php:85](resources/views/admin/student/student-registraion-fees/index.blade.php#L85) | Page |
| Students | `delete-program` | `/admin/delete-program/{id}` | [admin/applied-program.blade.php:43](resources/views/admin/applied-program.blade.php#L43) | Page |
| Students | `delete-program` | `/admin/delete-program/{id}` | [admin/student/applied-program.blade.php:113](resources/views/admin/student/applied-program.blade.php#L113) | Page |
| Students | `delete-student-question` | `/admin/delete-student-question/{id?}` | [admin/student/student-apply-question/index.blade.php:86](resources/views/admin/student/student-apply-question/index.blade.php#L86) | Page |
| Students | `delete-student-assistance` | `/admin/delete-student-assistance/{id?}` | [admin/student/student-assistance/index.blade.php:82](resources/views/admin/student/student-assistance/index.blade.php#L82) | Page |
| Students | `delete-student-guide` | `/admin/delete-student-guide/{id?}` | [admin/student/student-guide/index.blade.php:82](resources/views/admin/student/student-guide/index.blade.php#L82) | Page |
| Training | `franchise-training.delete` | `/admin/franchise-training-delete/{id?}` | [admin/trainingrequest/frenchise/index.blade.php:52](resources/views/admin/trainingrequest/frenchise/index.blade.php#L52) | Page |
| Training | `agent-training.delete` | `/admin/agent-training-delete/{id?}` | [admin/trainingrequest/agent/index.blade.php:52](resources/views/admin/trainingrequest/agent/index.blade.php#L52) | Page |
| Training | `student-training.delete` | `/admin/student-training-delete/{id?}` | [admin/trainingrequest/student/index.blade.php:52](resources/views/admin/trainingrequest/student/index.blade.php#L52) | Page |
| Universities | `delete-review` | `/admin/delete-review/{id?}` | [admin/university/oel-review.blade.php:90](resources/views/admin/university/oel-review.blade.php#L90) | Replaced |
| Universities | `delete-type` | `/admin/delete-type/{id?}` | [admin/university/oel-type.blade.php:80](resources/views/admin/university/oel-type.blade.php#L80) | Replaced |

### Other GET delete controls

| Module | Control | Route name | GET URL | Blade source and line |
|---|---|---|---|---|
| Leads | JS navigation | `delete-user-follow-up` | `/admin/delete-user-follow-up/{id?}` | [admin/leads/manage-leads.blade.php:783](resources/views/admin/leads/manage-leads.blade.php#L783) |
| OEL 360 | JS request | `delete-payment-link` | `/delete-payment-link` | [admin/leads/oel-360.blade.php:838](resources/views/admin/leads/oel-360.blade.php#L838) |
| OEL 360 | JS request | `delete-lead-360-image` | `/admin/delete-lead-360-image` | [admin/leads/apply_oel_360.blade.php:1703](resources/views/admin/leads/apply_oel_360.blade.php#L1703) |
| OEL 360 | JS request | `delete-visa-document-three` | `/admin/delete-visa-document-three` | [admin/leads/apply_oel_360.blade.php:2019](resources/views/admin/leads/apply_oel_360.blade.php#L2019) |
| Programs | JS request | `delete-score-program` | `/admin/delete-score-program/{id?}` | [admin/program/program_month.blade.php:453](resources/views/admin/program/program_month.blade.php#L453) |
| Specializations | GET form | `delete-specilization` | `/admin/delete-specilization/{id?}` | [admin/othermaster/specializations/index.blade.php:37](resources/views/admin/othermaster/specializations/index.blade.php#L37) |
| Students | JS request | `delete-payment-link` | `/delete-payment-link` | [admin/student/index.blade.php:718](resources/views/admin/student/index.blade.php#L718) |
| Students | JS request | `delete-student-attendence` | `/student/delete-student-attendence/{id?}` | [admin/student/edit_student.blade.php:1961](resources/views/admin/student/edit_student.blade.php#L1961) |
| Students | JS request | `delete-student-test-score` | `/student/delete-student-test-score/{id?}` | [admin/student/edit_student.blade.php:1609](resources/views/admin/student/edit_student.blade.php#L1609) |
| Students | JS request | `delete-student-document` | `/student/delete-student-document/{id?}` | [admin/student/edit_student.blade.php:1775](resources/views/admin/student/edit_student.blade.php#L1775) |

### Registered GET delete candidates with no active control located

| Route name | GET URL | Controller action |
|---|---|---|
| `users.destroy` | `/admin-management/users/delete/{id}` | `UserController@destroy` |
| `unnamed` | `/admin/delete-uni-ranking/{id?}` | `UniversityController@delete_uni_ranking` |
| `unnamed` | `/admin/delete-uni-accerediation/{id?}` | `UniversityController@delete_uni_accerediation` |
| `delete-university` | `/admin/delete-university/{id?}` | `UniversityController@delete_university` |
| `data-operator-delete` | `/data-operator/data-operator-delete/{id}` | `DataOperatorController@delete` |

The user delete anchor and four historical university delete anchors are commented out. The route declarations remain. The Specializations confirmation dialog submits a GET form. POST and DELETE endpoints, filtered-out comments, logout, and UI-only remove buttons are excluded.

## Module inventory

Blade paths below are relative to `resources/views/`. Each file links to its source. Multiple names and URLs within a row correspond in order.

### Accounting

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/accounting/accounts.blade.php](resources/views/admin/accounting/accounts.blade.php) | Tab host | Page | `accounting` | `GET /accounting/dashboard` | Kit | — |
| [admin/accounting/index.blade.php](resources/views/admin/accounting/index.blade.php) | Table | Partial | `accounting` | `GET /accounting/dashboard` | Kit | — |
| [admin/accounting/invoice-body.blade.php](resources/views/admin/accounting/invoice-body.blade.php) | Related | Partial | `view-student-invoice`<br>`view-student-invoice` | `GET /accounting/student-invoice/{id}?pdf=1`<br>`GET /accounting/student-invoice/{id?}` | Kit | — |
| [admin/accounting/invoice-pdf.blade.php](resources/views/admin/accounting/invoice-pdf.blade.php) | Related | Page | `view-student-invoice` | `GET /accounting/student-invoice/{id?}?pdf=1` | Kit | — |
| [admin/accounting/pandingamount.blade.php](resources/views/admin/accounting/pandingamount.blade.php) | Table + Form | Page | `due_student_amount` | `GET /admin/due_student_amount` | — | Paginator |
| [admin/accounting/student-account.blade.php](resources/views/admin/accounting/student-account.blade.php) | Form | Partial | `view-student-invoice` | `GET /accounting/student-invoice/{id?}` | Kit | — |
| [admin/accounting/student-reviews.blade.php](resources/views/admin/accounting/student-reviews.blade.php) | Table | Partial | `accounting`<br>`accounting` | `GET /accounting/dashboard?tab=invoices`<br>`GET /accounting/dashboard?tab=invoices&status=due` | Kit | Paginator |
| [admin/accounting/student-view.blade.php](resources/views/admin/accounting/student-view.blade.php) | Card list | Unmapped | — | — | — | — |
| [admin/accounting/tabs.blade.php](resources/views/admin/accounting/tabs.blade.php) | Form | Partial | `accounting` | `GET /accounting/dashboard` | Kit | — |
| [admin/invoice.blade.php](resources/views/admin/invoice.blade.php) | Form | Page | `view-student-invoice` | `GET /accounting/student-invoice/{id?}` | Kit | — |

### Admin management

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [role/create.blade.php](resources/views/role/create.blade.php) | Table + Form | Page | `roles-permissions.create` | `GET /admin-management/roles-permissions/create` | — | — |
| [role/edit.blade.php](resources/views/role/edit.blade.php) | Table + Form | Page | `roles-permissions.edit` | `GET /admin-management/roles-permissions/edit/{id}` | — | — |
| [role/index.blade.php](resources/views/role/index.blade.php) | Card list | Page | `roles-permissions.index` | `GET /admin-management/roles-permissions` | — | — |
| [role/show.blade.php](resources/views/role/show.blade.php) | Related | Unmapped | — | — | — | — |
| [user/create.blade.php](resources/views/user/create.blade.php) | Form | Page | `users.create` | `GET /admin-management/create-user` | — | — |
| [user/edit.blade.php](resources/views/user/edit.blade.php) | Form | Page | `users.edit` | `GET /admin-management/users/edit/{id}` | — | — |
| [user/index.blade.php](resources/views/user/index.blade.php) | Table + Form | Page | `users.index` | `GET, POST /admin-management/users/{action?}` | — | Paginator |
| [user/show.blade.php](resources/views/user/show.blade.php) | Related | Unmapped | — | — | — | — |

### CMS

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/cms/blogs/create.blade.php](resources/views/admin/cms/blogs/create.blade.php) | Form | Page | `create-blogs` | `GET /admin/create-blogs` | — | — |
| [admin/cms/blogs/edit.blade.php](resources/views/admin/cms/blogs/edit.blade.php) | Form | Page | `edit-blogs` | `GET /admin/edit-blogs/{id?}` | — | — |
| [admin/cms/blogs/index.blade.php](resources/views/admin/cms/blogs/index.blade.php) | Table + Form | Page | `blogs`<br>`blogs-filter` | `GET /admin/blogs/{id?}`<br>`GET /admin/blogs-filter` | — | Paginator |
| [admin/cms/feedbackvideo/create.blade.php](resources/views/admin/cms/feedbackvideo/create.blade.php) | Form | Page | `create-feedbackvideo` | `GET /admin/create-feedbackvideo` | — | — |
| [admin/cms/feedbackvideo/edit.blade.php](resources/views/admin/cms/feedbackvideo/edit.blade.php) | Form | Page | `edit-feedbackvideo` | `GET /admin/edit-feedbackvideo/{id?}` | — | — |
| [admin/cms/feedbackvideo/index.blade.php](resources/views/admin/cms/feedbackvideo/index.blade.php) | Table + Form | Page | `feedbackvideo` | `GET /admin/feedbackvideo/{id?}` | — | Paginator |
| [admin/cms/instagram/create.blade.php](resources/views/admin/cms/instagram/create.blade.php) | Form | Page | `instagram.create` | `GET /admin/instagram/create` | — | — |
| [admin/cms/instagram/edit.blade.php](resources/views/admin/cms/instagram/edit.blade.php) | Form | Page | `instagram.edit` | `GET /admin/instagram/edit/{id?}` | — | — |
| [admin/cms/instagram/index.blade.php](resources/views/admin/cms/instagram/index.blade.php) | Table | Page | `instagram.index` | `GET /admin/instagram` | — | Paginator |
| [admin/cms/service/create.blade.php](resources/views/admin/cms/service/create.blade.php) | Form | Page | `service.create` | `GET /admin/service/create` | — | — |
| [admin/cms/service/edit.blade.php](resources/views/admin/cms/service/edit.blade.php) | Form | Page | `service.edit` | `GET /admin/service/edit/{id?}` | — | — |
| [admin/cms/service/index.blade.php](resources/views/admin/cms/service/index.blade.php) | Table + Form | Page | `service.index` | `GET /admin/service` | — | Paginator |
| [admin/cms/subservice/create.blade.php](resources/views/admin/cms/subservice/create.blade.php) | Form | Page | `subservice.create` | `GET /admin/subservice/create` | — | — |
| [admin/cms/subservice/edit.blade.php](resources/views/admin/cms/subservice/edit.blade.php) | Form | Page | `subservice.edit` | `GET /admin/subservice/edit/{id?}` | — | — |
| [admin/cms/subservice/index.blade.php](resources/views/admin/cms/subservice/index.blade.php) | Table + Form | Page | `subservice.index` | `GET /admin/subservice` | — | Paginator |
| [admin/cms/testimonial/create.blade.php](resources/views/admin/cms/testimonial/create.blade.php) | Form | Page | `create-testimonial` | `GET /admin/create-testimonial` | — | — |
| [admin/cms/testimonial/edit.blade.php](resources/views/admin/cms/testimonial/edit.blade.php) | Form | Page | `edit-testimonial` | `GET /admin/edit-testimonial/{id?}` | — | — |
| [admin/cms/testimonial/index.blade.php](resources/views/admin/cms/testimonial/index.blade.php) | Table + Form | Page | `testimonial`<br>`testimonial-filter` | `GET /admin/testimonial/{id?}`<br>`GET /admin/testimonial-filter` | — | Paginator |

### Dashboards

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin_dashboard.blade.php](resources/views/admin_dashboard.blade.php) | Related | Unmapped | — | — | — | — |
| [dashboard-data.blade.php](resources/views/dashboard-data.blade.php) | Table | Page | `dashboard-data` | `GET /dashborad-data/{key}` | — | Paginator |
| [dashboard.blade.php](resources/views/dashboard.blade.php) | Related | Page | `dashboard` | `GET /dashboard` | — | — |
| [index.blade.php](resources/views/index.blade.php) | Related | Unmapped | — | — | — | — |

### Data operator

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/dataoperator/create.blade.php](resources/views/admin/dataoperator/create.blade.php) | Form | Page | `data-operator-create` | `GET /data-operator/data-operator-create` | — | — |
| [admin/dataoperator/edit.blade.php](resources/views/admin/dataoperator/edit.blade.php) | Form | Page | `data-operator-edit` | `GET /data-operator/data-operator-edit/{id}` | — | — |
| [admin/dataoperator/index.blade.php](resources/views/admin/dataoperator/index.blade.php) | Table + Form | Page | `data-operator` | `GET /data-operator/data-operator-list` | — | Paginator |
| [admin/dataoperator/show.blade.php](resources/views/admin/dataoperator/show.blade.php) | Related | Unmapped | — | — | — | — |

### Franchise

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/frenchise/create.blade.php](resources/views/admin/frenchise/create.blade.php) | Form | Page | `frenchise-create` | `GET /franchise/create-franchise` | — | — |
| [admin/frenchise/edit.blade.php](resources/views/admin/frenchise/edit.blade.php) | Form | Page | `frenchise-edit` | `GET /franchise/edit-franchise/{id?}` | — | — |
| [admin/frenchise/index.blade.php](resources/views/admin/frenchise/index.blade.php) | Table + Form | Page | `frenchise.index`<br>`frenchise-filter` | `GET /franchise/franchise-list`<br>`GET, POST /franchise/frenchise-filter/{action?}` | — | Paginator |
| [admin/frenchise/manage-oel-agreement.blade.php](resources/views/admin/frenchise/manage-oel-agreement.blade.php) | Form | Page | `manage-oel-agreement` | `GET /franchise/manage-oel-agreement-letter` | — | — |
| [admin/frenchise/manage-oel-presentation.blade.php](resources/views/admin/frenchise/manage-oel-presentation.blade.php) | Table + Form | Page | `manage-oel-pres` | `GET /franchise/manage-oel-presentation` | — | — |
| [admin/frenchise/show.blade.php](resources/views/admin/frenchise/show.blade.php) | Related | Unmapped | — | — | — | — |

### Landing-page admin

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [landingpage/admin/ads/create.blade.php](resources/views/landingpage/admin/ads/create.blade.php) | Form | Page | `create.ads` | `GET /landing-page/create/ads` | — | — |
| [landingpage/admin/ads/edit.blade.php](resources/views/landingpage/admin/ads/edit.blade.php) | Form | Page | `edit.ads` | `GET /landing-page/edit/ads/{id}` | — | — |
| [landingpage/admin/ads/index.blade.php](resources/views/landingpage/admin/ads/index.blade.php) | Table | Page | `getAds` | `GET /landing-page/ads` | — | Paginator |
| [landingpage/admin/common/footer.blade.php](resources/views/landingpage/admin/common/footer.blade.php) | Related | Shared | — | — | — | — |
| [landingpage/admin/common/header.blade.php](resources/views/landingpage/admin/common/header.blade.php) | Related | Shared | — | — | — | — |
| [landingpage/admin/common/sidebar.blade.php](resources/views/landingpage/admin/common/sidebar.blade.php) | Related | Shared | — | — | — | — |
| [landingpage/admin/contact-us/index.blade.php](resources/views/landingpage/admin/contact-us/index.blade.php) | Table | Page | `contact-us` | `GET /landing-page/contact-us` | — | Paginator |
| [landingpage/admin/country-camp/create.blade.php](resources/views/landingpage/admin/country-camp/create.blade.php) | Form | Page | `create.country_campaign` | `GET /landing-page/create/country_campaign` | — | — |
| [landingpage/admin/country-camp/edit.blade.php](resources/views/landingpage/admin/country-camp/edit.blade.php) | Form | Page | `edit.country_campaign` | `GET /landing-page/edit/country_campaign/{id}` | — | — |
| [landingpage/admin/country-camp/index.blade.php](resources/views/landingpage/admin/country-camp/index.blade.php) | Table | Page | `country-campaign` | `GET /landing-page/country-campaign` | — | Paginator |
| [landingpage/admin/countryuniversity/create.blade.php](resources/views/landingpage/admin/countryuniversity/create.blade.php) | Form | Page | `create.country.university` | `GET /landing-page/create/country-university` | — | — |
| [landingpage/admin/countryuniversity/edit.blade.php](resources/views/landingpage/admin/countryuniversity/edit.blade.php) | Form | Page | `edit.country.university` | `GET /landing-page/edit/country-university/{id}` | — | — |
| [landingpage/admin/countryuniversity/index.blade.php](resources/views/landingpage/admin/countryuniversity/index.blade.php) | Table | Page | `country.university` | `GET /landing-page/country-university` | — | Paginator |
| [landingpage/admin/countryuniversity/show.blade.php](resources/views/landingpage/admin/countryuniversity/show.blade.php) | Related | Unmapped | — | — | — | — |
| [landingpage/admin/dashboard.blade.php](resources/views/landingpage/admin/dashboard.blade.php) | Related | Unmapped | — | — | — | — |
| [landingpage/admin/ielts-course/index.blade.php](resources/views/landingpage/admin/ielts-course/index.blade.php) | Table | Page | `ielts-course` | `GET /landing-page/ielts-course` | — | Paginator |
| [landingpage/admin/login.blade.php](resources/views/landingpage/admin/login.blade.php) | Form | Unmapped | — | — | — | — |
| [landingpage/admin/onlinemeeting/onlinemeeting.blade.php](resources/views/landingpage/admin/onlinemeeting/onlinemeeting.blade.php) | Table + Form | Page | `online-meetings` | `GET /landing-page/online-meeting` | — | Paginator |
| [landingpage/admin/sendEmail/index.blade.php](resources/views/landingpage/admin/sendEmail/index.blade.php) | Table | Page | `emailData` | `GET /landing-page/emailData` | — | Paginator |
| [landingpage/admin/slider/create.blade.php](resources/views/landingpage/admin/slider/create.blade.php) | Form | Page | `create.slider` | `GET /landing-page/create/slider` | — | — |
| [landingpage/admin/slider/edit.blade.php](resources/views/landingpage/admin/slider/edit.blade.php) | Form | Page | `edit.slider` | `GET /landing-page/edit/slider/{id}` | — | — |
| [landingpage/admin/slider/index.blade.php](resources/views/landingpage/admin/slider/index.blade.php) | Table | Page | `getSlider` | `GET /landing-page/getSlider` | — | Paginator |
| [landingpage/admin/slider/show.blade.php](resources/views/landingpage/admin/slider/show.blade.php) | Related | Page | `show.slider` | `GET /landing-page/show/slider/{id}` | — | — |
| [landingpage/admin/testimonial/create.blade.php](resources/views/landingpage/admin/testimonial/create.blade.php) | Form | Unmapped | — | — | — | — |
| [landingpage/admin/testimonial/edit.blade.php](resources/views/landingpage/admin/testimonial/edit.blade.php) | Form | Unmapped | — | — | — | — |
| [landingpage/admin/testimonial/index.blade.php](resources/views/landingpage/admin/testimonial/index.blade.php) | Table | Unmapped | — | — | — | — |
| [landingpage/admin/testimonial/show.blade.php](resources/views/landingpage/admin/testimonial/show.blade.php) | Related | Unmapped | — | — | — | — |

### Leads

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/leads/add_lead.blade.php](resources/views/admin/leads/add_lead.blade.php) | Form | Page | `admin.create_new_lead` | `GET /admin/add-leads` | Prior redesign | — |
| [admin/leads/dashboard.blade.php](resources/views/admin/leads/dashboard.blade.php) | Table | Page | `unnamed` | `GET /admin/leads-dashboard` | Prior redesign | Paginator |
| [admin/leads/edit_lead.blade.php](resources/views/admin/leads/edit_lead.blade.php) | Form | Page | `edit-lead` | `GET /admin/edit-lead/{id?}` | Prior redesign | — |
| [admin/leads/lead-list.blade.php](resources/views/admin/leads/lead-list.blade.php) | Table + Form | Page | `leads-filter` | `GET, POST /admin/leads-lists/{action?}` | Prior redesign | Paginator |
| [admin/leads/leads_Excel_sheet_import.blade.php](resources/views/admin/leads/leads_Excel_sheet_import.blade.php) | Form | Page | `bulk-upload` | `GET /admin/bulk-upload` | Prior redesign | — |
| [admin/leads/leads_quality.blade.php](resources/views/admin/leads/leads_quality.blade.php) | Form | Page | `lead-quality` | `GET /admin/lead-quality/{id?}` | Prior redesign | — |
| [admin/leads/leads-data.blade.php](resources/views/admin/leads/leads-data.blade.php) | Table | Page | `fetch-leads` | `GET /admin/leads/{key}` | Prior redesign | Paginator |
| [admin/leads/manage-leads.blade.php](resources/views/admin/leads/manage-leads.blade.php) | Table + Form | Page | `manage-lead` | `GET /admin/manage-lead/{id?}` | Prior redesign | — |
| [admin/leads/missed_leads.blade.php](resources/views/admin/leads/missed_leads.blade.php) | Table | Unmapped | — | — | Prior redesign | Paginator |
| [admin/leads/payment-failure.blade.php](resources/views/admin/leads/payment-failure.blade.php) | Related | Page | `razorpay.payment.failure.page` | `GET /payment/failure-page` | Prior redesign | — |
| [admin/leads/payment-success.blade.php](resources/views/admin/leads/payment-success.blade.php) | Related | Page | `razorpay.payment.success` | `GET /payment/success` | Prior redesign | — |
| [admin/leads/payment-view.blade.php](resources/views/admin/leads/payment-view.blade.php) | Related | Page | `unnamed` | `GET /pay-now/{token?}` | Prior redesign | — |
| [admin/leads/pending-leads.blade.php](resources/views/admin/leads/pending-leads.blade.php) | Table + Form | Page | `pending-leads`<br>`pending-leads-filter` | `GET /admin/pending-lead`<br>`GET /admin/pending-leads-filter` | Prior redesign | Paginator |
| [admin/leads/show_lead.blade.php](resources/views/admin/leads/show_lead.blade.php) | Related | Page | `view-lead` | `GET /admin/show-lead/{id?}` | Prior redesign | — |

### Learning

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/learning/agent/create.blade.php](resources/views/admin/learning/agent/create.blade.php) | Form | Page | `learning-agent.create` | `GET /admin/create-learning-agent` | — | — |
| [admin/learning/agent/edit.blade.php](resources/views/admin/learning/agent/edit.blade.php) | Form | Page | `learning-agent.edit` | `GET /admin/edit-learning-agent/{id?}` | — | — |
| [admin/learning/agent/index.blade.php](resources/views/admin/learning/agent/index.blade.php) | Table + Form | Page | `learning-agent.index` | `GET /admin/learning-agent` | — | Paginator |
| [admin/learning/frenchise/create.blade.php](resources/views/admin/learning/frenchise/create.blade.php) | Form | Page | `learning-franchise.create` | `GET /admin/create-application-franchise` | — | — |
| [admin/learning/frenchise/edit.blade.php](resources/views/admin/learning/frenchise/edit.blade.php) | Form | Page | `learning-franchise.edit` | `GET /admin/edit-application-franchise/{id?}` | — | — |
| [admin/learning/frenchise/index.blade.php](resources/views/admin/learning/frenchise/index.blade.php) | Table + Form | Page | `learning-franchise.index` | `GET /admin/application-franchise` | — | Paginator |
| [admin/learning/student/create.blade.php](resources/views/admin/learning/student/create.blade.php) | Form | Page | `learning-student.create` | `GET /admin/create-learning-student` | — | — |
| [admin/learning/student/edit.blade.php](resources/views/admin/learning/student/edit.blade.php) | Form | Page | `learning-student.edit` | `GET /admin/edit-learning-student/{id?}` | — | — |
| [admin/learning/student/index.blade.php](resources/views/admin/learning/student/index.blade.php) | Table + Form | Page | `learning-student.index` | `GET /admin/learning-student` | — | Paginator |

### Messaging

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/message/message-frenchise.blade.php](resources/views/admin/message/message-frenchise.blade.php) | Table + Form | Page | `message-frenchise` | `GET /admin/message-franchise` | — | Paginator |
| [admin/message/message-lead.blade.php](resources/views/admin/message/message-lead.blade.php) | Table + Form | Page | `message-lead` | `GET /admin/message-lead` | — | Paginator |
| [admin/message/message-student.blade.php](resources/views/admin/message/message-student.blade.php) | Table + Form | Page | `message-student` | `GET /admin/message-student` | — | Paginator |
| [admin/message/message-sub-agent.blade.php](resources/views/admin/message/message-sub-agent.blade.php) | Table + Form | Page | `message-sub-agent` | `GET /admin/message-sub-agent` | — | Paginator |
| [admin/message/outbox.blade.php](resources/views/admin/message/outbox.blade.php) | Table | Page | `outbox` | `GET /admin/outbox` | — | Paginator |
| [admin/message/sms-template.blade.php](resources/views/admin/message/sms-template.blade.php) | Related | Unmapped | — | — | — | — |
| [admin/message/sms-template/create.blade.php](resources/views/admin/message/sms-template/create.blade.php) | Form | Page | `create-sms-template` | `GET /admin/create-sms-template` | — | — |
| [admin/message/sms-template/edit.blade.php](resources/views/admin/message/sms-template/edit.blade.php) | Form | Page | `edit-sms-template` | `GET /admin/edit-sms-template/{id?}` | — | — |
| [admin/message/sms-template/index.blade.php](resources/views/admin/message/sms-template/index.blade.php) | Table + Form | Page | `sms-template`<br>`sms-template-filter` | `GET /admin/sms-template/{id?}`<br>`GET /admin/sms-template-filter` | — | Paginator |
| [admin/message/trash.blade.php](resources/views/admin/message/trash.blade.php) | Table | Page | `trash` | `GET /admin/trash` | — | Paginator |

### OEL 360

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/leads/apply_oel_360.blade.php](resources/views/admin/leads/apply_oel_360.blade.php) | Table + Form | Page | `apply-360`<br>`apply-oel-360` | `GET /admin/apply-360/{id?}`<br>`GET /admin/apply-oel-360` | Prior redesign | — |
| [admin/leads/oel-360.blade.php](resources/views/admin/leads/oel-360.blade.php) | Table + Form | Page | `oel_360` | `GET /admin/oel-360` | Prior redesign | Paginator |

### Profile

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [profile/edit.blade.php](resources/views/profile/edit.blade.php) | Form host | Page | `profile.edit` | `GET /profile` | — | — |
| [profile/partials/delete-user-form.blade.php](resources/views/profile/partials/delete-user-form.blade.php) | Form | Partial | `profile.edit` | `GET /profile` | — | — |
| [profile/partials/update-password-form.blade.php](resources/views/profile/partials/update-password-form.blade.php) | Form | Partial | `profile.edit` | `GET /profile` | — | — |
| [profile/partials/update-profile-information-form.blade.php](resources/views/profile/partials/update-profile-information-form.blade.php) | Form | Partial | `profile.edit` | `GET /profile` | — | — |

### Programs

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/program/add-home-program-details.blade.php](resources/views/admin/program/add-home-program-details.blade.php) | Form | Page | `create-new-program-details` | `GET /admin/create-new-program-details` | — | — |
| [admin/program/approve.blade.php](resources/views/admin/program/approve.blade.php) | Table + Form | Page | `approve-program`<br>`approve-program-filter` | `GET /admin/approve-program`<br>`GET /admin/approve-program-filter` | — | Paginator |
| [admin/program/create-program.blade.php](resources/views/admin/program/create-program.blade.php) | Form | Page | `add-program` | `GET /admin/add-program` | Custom redesign | — |
| [admin/program/documents/create.blade.php](resources/views/admin/program/documents/create.blade.php) | Form | Page | `create-documents` | `GET /admin/create-new-documents` | — | — |
| [admin/program/documents/edit.blade.php](resources/views/admin/program/documents/edit.blade.php) | Form | Page | `edit-documents` | `GET /admin/edit-documents/{id?}` | — | — |
| [admin/program/documents/index.blade.php](resources/views/admin/program/documents/index.blade.php) | Table + Form | Page | `documents` | `GET /admin/documents` | — | Paginator |
| [admin/program/edit-home-program-details.blade.php](resources/views/admin/program/edit-home-program-details.blade.php) | Form | Page | `edit-program-details` | `GET /admin/edit-program-details/{id?}` | — | — |
| [admin/program/edit-program.blade.php](resources/views/admin/program/edit-program.blade.php) | Form | Page | `edit-program` | `GET /admin/edit-program/{id}` | Custom redesign | — |
| [admin/program/edit-score.blade.php](resources/views/admin/program/edit-score.blade.php) | Table + Form | Page | `edit-score-program` | `GET /admin/edit-score-program/{id?}` | — | — |
| [admin/program/educationlevel/create.blade.php](resources/views/admin/program/educationlevel/create.blade.php) | Form | Page | `create-new-education-level` | `GET /admin/create-new-education-level` | — | — |
| [admin/program/educationlevel/edit.blade.php](resources/views/admin/program/educationlevel/edit.blade.php) | Form | Page | `edit-education-level` | `GET /admin/edit-education-level/{id?}` | — | — |
| [admin/program/educationlevel/index.blade.php](resources/views/admin/program/educationlevel/index.blade.php) | Table + Form | Page | `education-level` | `GET /admin/education-level` | — | Paginator |
| [admin/program/eng_proficiency_level/create.blade.php](resources/views/admin/program/eng_proficiency_level/create.blade.php) | Form | Page | `create-eng-proficiency-level` | `GET /admin/create-eng-proficiency-level` | — | — |
| [admin/program/eng_proficiency_level/edit.blade.php](resources/views/admin/program/eng_proficiency_level/edit.blade.php) | Form | Page | `edit-eng-proficiency-level` | `GET /admin/edit-eng-proficiency-level/{id?}` | — | — |
| [admin/program/eng_proficiency_level/index.blade.php](resources/views/admin/program/eng_proficiency_level/index.blade.php) | Table + Form | Page | `eng-proficiency-level` | `GET /admin/eng-proficiency-level` | — | Paginator |
| [admin/program/exam/create.blade.php](resources/views/admin/program/exam/create.blade.php) | Form | Page | `create-exam` | `GET /admin/create-new-exam` | — | — |
| [admin/program/exam/edit.blade.php](resources/views/admin/program/exam/edit.blade.php) | Form | Page | `edit-exam` | `GET /admin/edit-exam/{id?}` | — | — |
| [admin/program/exam/index.blade.php](resources/views/admin/program/exam/index.blade.php) | Table + Form | Page | `exam` | `GET /admin/exams` | — | Paginator |
| [admin/program/fieldofstudy/create.blade.php](resources/views/admin/program/fieldofstudy/create.blade.php) | Form | Page | `create-field-of-study` | `GET /admin/create-field-of-study` | — | — |
| [admin/program/fieldofstudy/edit.blade.php](resources/views/admin/program/fieldofstudy/edit.blade.php) | Form | Page | `edit-field-of-study` | `GET /admin/edit-field-of-study/{id?}` | — | — |
| [admin/program/fieldofstudy/index.blade.php](resources/views/admin/program/fieldofstudy/index.blade.php) | Table + Form | Page | `field-of-study` | `GET /admin/field-of-study-types` | — | Paginator |
| [admin/program/gradingscheme/create.blade.php](resources/views/admin/program/gradingscheme/create.blade.php) | Form | Page | `create-new-grading-scheme` | `GET /admin/create-new-grading-scheme` | — | — |
| [admin/program/gradingscheme/edit.blade.php](resources/views/admin/program/gradingscheme/edit.blade.php) | Form | Page | `edit-grading-scheme` | `GET /admin/edit-grading-scheme/{id?}` | — | — |
| [admin/program/gradingscheme/index.blade.php](resources/views/admin/program/gradingscheme/index.blade.php) | Table + Form | Page | `grading-scheme` | `GET /admin/grading-scheme` | — | Paginator |
| [admin/program/home-program-level.blade.php](resources/views/admin/program/home-program-level.blade.php) | Table + Form | Page | `program-level-details` | `GET /admin/program-level-details` | — | Paginator |
| [admin/program/manage-program.blade.php](resources/views/admin/program/manage-program.blade.php) | Table + Form | Page | `manage-program`<br>`program-filter` | `GET /admin/manage-program`<br>`GET /admin/program-filter` | Custom redesign | Paginator |
| [admin/program/partials/scholarship-fields.blade.php](resources/views/admin/program/partials/scholarship-fields.blade.php) | Form fields | Partial | `add-program`<br>`edit-program` | `GET /admin/add-program`<br>`GET /admin/edit-program/{id}` | Custom redesign | — |
| [admin/program/program_discipline/create.blade.php](resources/views/admin/program/program_discipline/create.blade.php) | Form | Page | `create-program-discipline` | `GET /admin/create-new-program-discipline` | — | — |
| [admin/program/program_discipline/edit.blade.php](resources/views/admin/program/program_discipline/edit.blade.php) | Form | Page | `edit-program-discipline` | `GET /admin/edit-program-discipline/{id?}` | — | — |
| [admin/program/program_discipline/index.blade.php](resources/views/admin/program/program_discipline/index.blade.php) | Table + Form | Page | `program-discipline` | `GET /admin/program-discipline` | — | Paginator |
| [admin/program/program_month.blade.php](resources/views/admin/program/program_month.blade.php) | Table + Form | Page | `updation-program` | `GET /admin/updation-program` | — | Paginator |
| [admin/program/program_subdiscipline/create.blade.php](resources/views/admin/program/program_subdiscipline/create.blade.php) | Form | Page | `create-program-subdiscipline` | `GET /admin/create-new-program-subdiscipline` | — | — |
| [admin/program/program_subdiscipline/edit.blade.php](resources/views/admin/program/program_subdiscipline/edit.blade.php) | Form | Page | `edit-program-subdiscipline` | `GET /admin/edit-program-subdiscipline/{id?}` | — | — |
| [admin/program/program_subdiscipline/index.blade.php](resources/views/admin/program/program_subdiscipline/index.blade.php) | Table + Form | Page | `program-subdiscipline` | `GET /admin/program-subdiscipline` | — | Paginator |
| [admin/program/program-details.blade.php](resources/views/admin/program/program-details.blade.php) | Table | Page | `view-program` | `GET /admin/view-program/{id?}` | — | — |
| [admin/program/programlevel/create.blade.php](resources/views/admin/program/programlevel/create.blade.php) | Form | Page | `create-new-program_level` | `GET /admin/create-new-program_level` | — | — |
| [admin/program/programlevel/edit.blade.php](resources/views/admin/program/programlevel/edit.blade.php) | Form | Page | `edit-program_level` | `GET /admin/edit-program_level/{id?}` | — | — |
| [admin/program/programlevel/index.blade.php](resources/views/admin/program/programlevel/index.blade.php) | Table + Form | Page | `program-level` | `GET /admin/program-level` | — | Paginator |
| [admin/program/programsublevel/create.blade.php](resources/views/admin/program/programsublevel/create.blade.php) | Form | Page | `create-new-program-sub-level` | `GET /admin/create-new-program-sub-level` | — | — |
| [admin/program/programsublevel/edit.blade.php](resources/views/admin/program/programsublevel/edit.blade.php) | Form | Page | `edit-program-sub-level` | `GET /admin/edit-program-sub-level/{id?}` | — | — |
| [admin/program/programsublevel/index.blade.php](resources/views/admin/program/programsublevel/index.blade.php) | Table + Form | Page | `program-sub-level` | `GET /admin/program-sub-level` | — | Paginator |
| [admin/program/subjects/create.blade.php](resources/views/admin/program/subjects/create.blade.php) | Form | Page | `create-subjects` | `GET /admin/create-subject` | — | — |
| [admin/program/subjects/edit.blade.php](resources/views/admin/program/subjects/edit.blade.php) | Form | Page | `edit-subject` | `GET /admin/edit-subject/{id?}` | — | — |
| [admin/program/subjects/index.blade.php](resources/views/admin/program/subjects/index.blade.php) | Table + Form | Page | `subject`<br>`subjects-filter` | `GET /admin/subjects`<br>`GET /admin/subject-filter` | — | Paginator |

### Scholarship

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/scholarship/create.blade.php](resources/views/admin/scholarship/create.blade.php) | Form | Page | `create-scholarship` | `GET /admin/create-scholorship` | — | — |
| [admin/scholarship/edit.blade.php](resources/views/admin/scholarship/edit.blade.php) | Form | Page | `edit-scholarship` | `GET /admin/edit-scholarship/{id?}` | — | — |
| [admin/scholarship/index.blade.php](resources/views/admin/scholarship/index.blade.php) | Table + Form | Page | `scholarship`<br>`scholarship-filter` | `GET /admin/scholarship/{id?}`<br>`GET /admin/scholarship-filter` | — | Paginator |

### Settings and master data

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/othermaster/country/create.blade.php](resources/views/admin/othermaster/country/create.blade.php) | Form | Page | `create-country` | `GET /admin/create-country` | — | — |
| [admin/othermaster/country/edit.blade.php](resources/views/admin/othermaster/country/edit.blade.php) | Form | Page | `edit-country` | `GET /admin/edit-country/{id?}` | — | — |
| [admin/othermaster/country/index.blade.php](resources/views/admin/othermaster/country/index.blade.php) | Table + Form | Page | `country`<br>`country-filter` | `GET /admin/country`<br>`GET /admin/country-filter` | — | Paginator |
| [admin/othermaster/education-lane/create.blade.php](resources/views/admin/othermaster/education-lane/create.blade.php) | Form | Page | `create-education-lane` | `GET /admin/create-education-lane` | — | — |
| [admin/othermaster/education-lane/edit.blade.php](resources/views/admin/othermaster/education-lane/edit.blade.php) | Form | Page | `edit-education-lane` | `GET /admin/edit-education-lane/{id?}` | — | — |
| [admin/othermaster/education-lane/index.blade.php](resources/views/admin/othermaster/education-lane/index.blade.php) | Table + Form | Page | `education-lane`<br>`education-lane-filter` | `GET /admin/education-lane`<br>`GET /admin/education-lane-filter` | — | Paginator |
| [admin/othermaster/faq/create.blade.php](resources/views/admin/othermaster/faq/create.blade.php) | Form | Page | `create-faq` | `GET /admin/create-faq` | — | — |
| [admin/othermaster/faq/edit.blade.php](resources/views/admin/othermaster/faq/edit.blade.php) | Form | Page | `edit-faq` | `GET /admin/edit-faq/{id?}` | — | — |
| [admin/othermaster/faq/index.blade.php](resources/views/admin/othermaster/faq/index.blade.php) | Table + Form | Page | `faq`<br>`faq-filter` | `GET /admin/faqs`<br>`GET /admin/faq-filter` | — | Paginator |
| [admin/othermaster/interested/create.blade.php](resources/views/admin/othermaster/interested/create.blade.php) | Form | Page | `create-interested` | `GET /admin/create-interested` | — | — |
| [admin/othermaster/interested/edit.blade.php](resources/views/admin/othermaster/interested/edit.blade.php) | Form | Page | `edit-interested` | `GET /admin/edit-interested/{id?}` | — | — |
| [admin/othermaster/interested/index.blade.php](resources/views/admin/othermaster/interested/index.blade.php) | Table + Form | Page | `interested`<br>`interested-filter` | `GET /admin/interested`<br>`GET /admin/interested-filter` | — | Paginator |
| [admin/othermaster/lead-quality/create.blade.php](resources/views/admin/othermaster/lead-quality/create.blade.php) | Form | Page | `lead_quality_create` | `GET /admin/lead_quality_create` | — | — |
| [admin/othermaster/lead-quality/edit.blade.php](resources/views/admin/othermaster/lead-quality/edit.blade.php) | Form | Page | `lead_quality_edit` | `GET /admin/lead_quality_edit/{id?}` | — | — |
| [admin/othermaster/lead-quality/index.blade.php](resources/views/admin/othermaster/lead-quality/index.blade.php) | Table + Form | Page | `lead_quality` | `GET /admin/lead_quality` | — | Paginator |
| [admin/othermaster/master-service/create.blade.php](resources/views/admin/othermaster/master-service/create.blade.php) | Form | Page | `create-master-service` | `GET /admin/create-master-service` | — | — |
| [admin/othermaster/master-service/edit.blade.php](resources/views/admin/othermaster/master-service/edit.blade.php) | Form | Page | `edit-master-service` | `GET /admin/edit-master-service/{id?}` | — | — |
| [admin/othermaster/master-service/index.blade.php](resources/views/admin/othermaster/master-service/index.blade.php) | Table + Form | Page | `master_service` | `GET /admin/master-service/{id?}` | — | Paginator |
| [admin/othermaster/province/create.blade.php](resources/views/admin/othermaster/province/create.blade.php) | Form | Page | `create-province` | `GET /admin/create-province` | — | — |
| [admin/othermaster/province/edit.blade.php](resources/views/admin/othermaster/province/edit.blade.php) | Form | Page | `edit-province` | `GET /admin/edit-province/{id?}` | — | — |
| [admin/othermaster/province/index.blade.php](resources/views/admin/othermaster/province/index.blade.php) | Table + Form | Page | `province`<br>`province-filter` | `GET /admin/province`<br>`GET /admin/province-filter` | — | Paginator |
| [admin/othermaster/source/create.blade.php](resources/views/admin/othermaster/source/create.blade.php) | Form | Page | `create-source` | `GET /admin/create-source` | — | — |
| [admin/othermaster/source/edit.blade.php](resources/views/admin/othermaster/source/edit.blade.php) | Form | Page | `edit-source` | `GET /admin/edit-source/{id?}` | — | — |
| [admin/othermaster/source/index.blade.php](resources/views/admin/othermaster/source/index.blade.php) | Table + Form | Page | `source`<br>`source-filter` | `GET /admin/source`<br>`GET /admin/source-filter` | — | Paginator |
| [admin/othermaster/subservice/create.blade.php](resources/views/admin/othermaster/subservice/create.blade.php) | Form | Page | `create-sub-service` | `GET /admin/create-sub-service` | — | — |
| [admin/othermaster/subservice/edit.blade.php](resources/views/admin/othermaster/subservice/edit.blade.php) | Form | Page | `edit-sub-service` | `GET /admin/edit-sub-service/{id?}` | — | — |
| [admin/othermaster/subservice/index.blade.php](resources/views/admin/othermaster/subservice/index.blade.php) | Table + Form | Page | `sub_service` | `GET /admin/sub-service/{id?}` | — | Paginator |
| [admin/othermaster/vas-services/create.blade.php](resources/views/admin/othermaster/vas-services/create.blade.php) | Form | Page | `create-vas-service` | `GET /admin/create-vas-service` | — | — |
| [admin/othermaster/vas-services/edit.blade.php](resources/views/admin/othermaster/vas-services/edit.blade.php) | Form | Page | `edit-vas-service` | `GET /admin/edit-vas-service/{id?}` | — | — |
| [admin/othermaster/vas-services/index.blade.php](resources/views/admin/othermaster/vas-services/index.blade.php) | Table + Form | Page | `vas-service`<br>`vas-service-filter` | `GET /admin/vas-services`<br>`GET /admin/vas-service-filter` | — | Paginator |
| [admin/othermaster/visa-document/create.blade.php](resources/views/admin/othermaster/visa-document/create.blade.php) | Form | Page | `create-visa-document-type` | `GET /admin/create-visa-document-type` | — | — |
| [admin/othermaster/visa-document/edit.blade.php](resources/views/admin/othermaster/visa-document/edit.blade.php) | Form | Page | `edit-visa-document-type` | `GET /admin/edit-visa-document-type/{id?}` | — | — |
| [admin/othermaster/visa-document/index.blade.php](resources/views/admin/othermaster/visa-document/index.blade.php) | Table + Form | Page | `visa-document-type`<br>`visa-document-type-filter` | `GET /admin/visa-document-type`<br>`GET /admin/visa-document-type-filter` | — | Paginator |
| [admin/othermaster/visa-sub-document/create.blade.php](resources/views/admin/othermaster/visa-sub-document/create.blade.php) | Form | Page | `create-visa-sub-document-type` | `GET /admin/create-visa-sub-document-type` | — | — |
| [admin/othermaster/visa-sub-document/edit.blade.php](resources/views/admin/othermaster/visa-sub-document/edit.blade.php) | Form | Page | `edit-visa-sub-document-type` | `GET /admin/edit-visa-sub-document-type/{id?}` | — | — |
| [admin/othermaster/visa-sub-document/index.blade.php](resources/views/admin/othermaster/visa-sub-document/index.blade.php) | Table + Form | Page | `visa-sub-document-type`<br>`visa-sub-document-type-filter` | `GET /admin/visa-sub-document-type`<br>`GET /admin/visa-sub-document-type-filter` | — | Paginator |
| [admin/othermaster/visa-type/create.blade.php](resources/views/admin/othermaster/visa-type/create.blade.php) | Form | Page | `create-visa-type` | `GET /admin/create-visa-type` | — | — |
| [admin/othermaster/visa-type/edit.blade.php](resources/views/admin/othermaster/visa-type/edit.blade.php) | Form | Page | `edit-visa-type` | `GET /admin/edit-visa-type/{id?}` | — | — |
| [admin/othermaster/visa-type/index.blade.php](resources/views/admin/othermaster/visa-type/index.blade.php) | Table + Form | Page | `visa-type`<br>`visa-type-filter` | `GET /admin/visa-type`<br>`GET /admin/visa-type-filter` | — | Paginator |

### Shared layout and mail

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/email/lead-user-email.blade.php](resources/views/admin/email/lead-user-email.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/app.blade.php](resources/views/admin/include/app.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/footer.blade.php](resources/views/admin/include/footer.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/header.blade.php](resources/views/admin/include/header.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/onclicksidebar.blade.php](resources/views/admin/include/onclicksidebar.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/pageheader.blade.php](resources/views/admin/include/pageheader.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/sidebar.blade.php](resources/views/admin/include/sidebar.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/student_sidebar.blade.php](resources/views/admin/include/student_sidebar.blade.php) | Related | Shared | — | — | — | — |
| [admin/include/submenu.blade.php](resources/views/admin/include/submenu.blade.php) | Related | Shared | — | — | — | — |

### Specializations

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/othermaster/specializations/create.blade.php](resources/views/admin/othermaster/specializations/create.blade.php) | Form host | Page | `create-specilization` | `GET /admin/create-specilization` | Kit | — |
| [admin/othermaster/specializations/edit.blade.php](resources/views/admin/othermaster/specializations/edit.blade.php) | Form host | Page | `edit-specilization` | `GET /admin/edit-specilization/{id?}` | Kit | — |
| [admin/othermaster/specializations/form.blade.php](resources/views/admin/othermaster/specializations/form.blade.php) | Form | Partial | `create-specilization`<br>`edit-specilization` | `GET /admin/create-specilization`<br>`GET /admin/edit-specilization/{id?}` | Kit | — |
| [admin/othermaster/specializations/index.blade.php](resources/views/admin/othermaster/specializations/index.blade.php) | Table | Page | `specilization`<br>`specilization-filter` | `GET /admin/specializations`<br>`GET /admin/specilization-filter` | Kit | Paginator |

### Students

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/applied-program.blade.php](resources/views/admin/applied-program.blade.php) | Table + Form | Page | `total-applied-program` | `GET /admin/total-applied-program` | Prior redesign | Paginator |
| [admin/student/applied-program.blade.php](resources/views/admin/student/applied-program.blade.php) | Table | Page | `applied-program` | `GET /student/applied-program` | Prior redesign | — |
| [admin/student/edit_student.blade.php](resources/views/admin/student/edit_student.blade.php) | Table + Form | Page | `student-edit` | `GET /student/edit-profile` | Prior redesign | — |
| [admin/student/index.blade.php](resources/views/admin/student/index.blade.php) | Table + Form | Page | `student-list` | `GET /admin/student-list` | Prior redesign | Paginator |
| [admin/student/myprofile.blade.php](resources/views/admin/student/myprofile.blade.php) | Table | Page | `student-profile` | `GET /student/my-profile` | Prior redesign | — |
| [admin/student/student-apply-question/create.blade.php](resources/views/admin/student/student-apply-question/create.blade.php) | Form | Page | `create-student-question` | `GET /admin/create-student-question` | — | — |
| [admin/student/student-apply-question/edit.blade.php](resources/views/admin/student/student-apply-question/edit.blade.php) | Form | Page | `edit-student-question` | `GET /admin/edit-student-question/{id?}` | — | — |
| [admin/student/student-apply-question/index.blade.php](resources/views/admin/student/student-apply-question/index.blade.php) | Table + Form | Page | `student-question`<br>`student-question-filter` | `GET /admin/student-apply-question`<br>`GET /admin/student-question-filter` | Prior redesign | Paginator |
| [admin/student/student-assistance/create.blade.php](resources/views/admin/student/student-assistance/create.blade.php) | Form | Page | `create-student-assistance` | `GET /admin/create-student-assistance` | — | — |
| [admin/student/student-assistance/edit.blade.php](resources/views/admin/student/student-assistance/edit.blade.php) | Form | Page | `edit-student-assistance` | `GET /admin/edit-student-assistance/{id?}` | — | — |
| [admin/student/student-assistance/index.blade.php](resources/views/admin/student/student-assistance/index.blade.php) | Table + Form | Page | `student-assistance`<br>`student-assistance-filter` | `GET /admin/student-assistance`<br>`GET /admin/student-assistance-filter` | Prior redesign | Paginator |
| [admin/student/student-guide/create.blade.php](resources/views/admin/student/student-guide/create.blade.php) | Form | Page | `create-student-guide` | `GET /admin/create-student-guide` | — | — |
| [admin/student/student-guide/edit.blade.php](resources/views/admin/student/student-guide/edit.blade.php) | Form | Page | `edit-student-guide` | `GET /admin/edit-student-guide/{id?}` | — | — |
| [admin/student/student-guide/index.blade.php](resources/views/admin/student/student-guide/index.blade.php) | Table + Form | Page | `student-guide`<br>`student-guide-filter` | `GET /admin/popular-student-guide`<br>`GET /admin/student-guide-filter` | Prior redesign | Paginator |
| [admin/student/student-registraion-fees/create.blade.php](resources/views/admin/student/student-registraion-fees/create.blade.php) | Form | Page | `create-student-registration-fees` | `GET /admin/create-student-registration-fees` | — | — |
| [admin/student/student-registraion-fees/edit.blade.php](resources/views/admin/student/student-registraion-fees/edit.blade.php) | Form | Page | `edit-student-registration-fees` | `GET /admin/edit-student-registration-fees/{id?}` | — | — |
| [admin/student/student-registraion-fees/index.blade.php](resources/views/admin/student/student-registraion-fees/index.blade.php) | Table + Form | Page | `student-registration-fees`<br>`student-registration-fees-filter` | `GET /admin/student-registration-fees`<br>`GET /admin/student-registration-fees-filter` | Prior redesign | Paginator |
| [admin/student/test-score.blade.php](resources/views/admin/student/test-score.blade.php) | Table | Unmapped | — | — | — | — |

### Training

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/trainingrequest/agent/index.blade.php](resources/views/admin/trainingrequest/agent/index.blade.php) | Table | Page | `agents-training.index` | `GET /admin/agents-training` | — | Paginator |
| [admin/trainingrequest/frenchise/index.blade.php](resources/views/admin/trainingrequest/frenchise/index.blade.php) | Table | Page | `franchise-training.index` | `GET /admin/franchise-training` | — | Paginator |
| [admin/trainingrequest/student/index.blade.php](resources/views/admin/trainingrequest/student/index.blade.php) | Table | Page | `student-training.index` | `GET /admin/student-training` | — | Paginator |

### Universities

| Blade file | Content | Mapping | Route name | Method and URL | Design | Paging cues |
|---|---|---|---|---|---|---|
| [admin/university/approved-university.blade.php](resources/views/admin/university/approved-university.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/create-review.blade.php](resources/views/admin/university/create-review.blade.php) | Form | Page | `add-review` | `GET /admin/add-review` | — | — |
| [admin/university/create-type.blade.php](resources/views/admin/university/create-type.blade.php) | Form | Page | `add-type` | `GET /admin/add-type` | — | — |
| [admin/university/create-university.blade.php](resources/views/admin/university/create-university.blade.php) | Form host | Page | `add-university` | `GET /admin/add-university` | Custom redesign | — |
| [admin/university/edit-review.blade.php](resources/views/admin/university/edit-review.blade.php) | Form | Page | `edit-review` | `GET /admin/edit-review/{id?}` | — | — |
| [admin/university/edit-type.blade.php](resources/views/admin/university/edit-type.blade.php) | Form | Page | `edit-type` | `GET /admin/edit-type/{id?}` | — | — |
| [admin/university/edit-university.blade.php](resources/views/admin/university/edit-university.blade.php) | Form host | Page | `edit-university` | `GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/manage-university.blade.php](resources/views/admin/university/manage-university.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/oel-review.blade.php](resources/views/admin/university/oel-review.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/oel-type.blade.php](resources/views/admin/university/oel-type.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/partials/panel-list.blade.php](resources/views/admin/university/partials/panel-list.blade.php) | Table + Form | Partial | `universities.panel`<br>`universities.panel`<br>`universities.panel` | `GET /admin/universities/panel/all`<br>`GET /admin/universities/panel/approved`<br>`GET /admin/universities/panel/unapproved` | Custom redesign | Paginator |
| [admin/university/partials/panel-needs-update.blade.php](resources/views/admin/university/partials/panel-needs-update.blade.php) | Table + Form | Partial | `universities.panel` | `GET /admin/universities/panel/needs-update` | Custom redesign | Paginator |
| [admin/university/partials/panel-reviews.blade.php](resources/views/admin/university/partials/panel-reviews.blade.php) | Table + Form | Partial | `universities.panel` | `GET /admin/universities/panel/reviews` | Custom redesign | Paginator |
| [admin/university/partials/panel-types.blade.php](resources/views/admin/university/partials/panel-types.blade.php) | Form | Partial | `universities.panel` | `GET /admin/universities/panel/types` | Custom redesign | — |
| [admin/university/unapproved-university.blade.php](resources/views/admin/university/unapproved-university.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/universities.blade.php](resources/views/admin/university/universities.blade.php) | Tab host | Page | `universities.index` | `GET /admin/universities` | Custom redesign | — |
| [admin/university/updation-university.blade.php](resources/views/admin/university/updation-university.blade.php) | Table + Form | Replaced | — | — | — | Paginator |
| [admin/university/wizard/_step1-location.blade.php](resources/views/admin/university/wizard/_step1-location.blade.php) | Form | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/wizard/_step2-basic-info.blade.php](resources/views/admin/university/wizard/_step2-basic-info.blade.php) | Form | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/wizard/_step3-ranking.blade.php](resources/views/admin/university/wizard/_step3-ranking.blade.php) | Table + Form | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/wizard/_step4-accreditation.blade.php](resources/views/admin/university/wizard/_step4-accreditation.blade.php) | Table + Form | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/wizard/_step5-documents.blade.php](resources/views/admin/university/wizard/_step5-documents.blade.php) | Form fields | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
| [admin/university/wizard/_stepper.blade.php](resources/views/admin/university/wizard/_stepper.blade.php) | Related | Partial | `add-university`<br>`edit-university` | `GET /admin/add-university`<br>`GET /admin/edit-university/{id?}` | Custom redesign | — |
