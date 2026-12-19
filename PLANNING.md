# Student Portal Design Redesign

## Scope

Continue the December 1 redesign on `student-profile-redesign`. The December 1 session references `design/student-demo.html`. No separate `oel-student-profile-demo.html` was found in Git history, the workspace, or the local user folders checked. Use the recovered working prototype for this pass.

Preserve student routes, write endpoints, schema, legacy records, and staff impersonation and ownership boundaries. Preserve existing editor deep links for the four previously visible steps as Work and Background become directly reachable.

Match the demo's shared shell and profile states using real data. Cover Overview, Personal, Education, Work, English and test scores, Background, Documents, Applied Programs, and OEL 360.

## Acceptance

- Render completion and journey status from saved data and show clear missing or empty states.
- Exercise supported writes, cancel, retry, validation, document replacement and deduplication in isolation.
- Compare authenticated screens at 320, 375, 390, 768, 1024, 1366, and 1920 px. Capture final comparisons without retaining browser credentials.
- Run existing and new regression tests using an isolated database. Keep the leads redesign untouched and commits local.

## Dependencies

Signed-in visual verification needs a designated test student or isolated browser fixture. Diploma and PhD certificate uploads require their configured document types. Database schema changes are outside this redesign.

## Implementation decisions

- Use one saved-data calculation for the Overview and editor completion meters. Count legacy certificate aliases and recorded zero scores.
- Use OEL 360's existing milestone fields and keep travel upcoming after a rejected visa. Resolve payment status for the signed-in student's service links and display only the student's assigned active staff contact.
- Keep uploads and writes on their existing endpoints. Render score cards from the initial response, fetch documents when their step is opened, and batch applied-program status lookups outside Blade.
