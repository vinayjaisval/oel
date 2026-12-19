# Student Portal Tasks

- [x] Recover the December 1 brief, branch, and first signed-in comparison captures.
- [x] Implement the shared shell, profile navigation, and first-pass Overview, Personal, Applied Programs, and OEL 360 cards.
- [x] Implement the saved-data profile completion calculation and cover legacy aliases and zero scores with unit tests.
- [x] Implement the eleven-step OEL 360 timeline and verify student-scoped services, counsellor details, and visa rejection behavior in isolation.
- [x] Add shared navigation for Work and Background, score cards, grouped document files, submission locks, and leave-page prompts.
- [x] Batch Applied Programs data and verify another student's application status is excluded.
- [x] Verify existing portal service routes and isolated validation, ownership, and upload tests.
- [x] Verify browser interactions for all editor layouts, including cancel, upload, and save using an isolated account or test fixtures.
- [x] Compare responsive layouts and sampled typography against the demo at all seven widths.

## Verification

On December 19 the isolated SQLite StudentPortal rerun passed 16 tests with 166 assertions. The December 14 browser reports record 30 checks across six editors covering cancelled navigation, duplicate submission prevention during HTTP 503 and offline failures, successful retry, and persistence with correct completion after reload. Separate validation checks covered deleting and restoring a required document and an education certificate.

Reviewed saved comparison sheets for nine screens at 320, 375, 390, 768, 1024, 1366 and 1920 px. All 63 portal measurements fit the viewport and matched the sampled demo font family, size, and line height. The comparisons cover layout and visible styling. Different fixture names, completion states, extra upload controls and saved records change wrapping and card heights. The sheets show only the top of longer pages, so exact full-page parity remains unverified.

The previous checkpoint passed 13 isolated portal tests with 122 assertions. The earlier 1366 and 390 px comparison captures predate the mobile Overview correction and are baseline evidence.

The redesign suite passed 16 tests and 148 assertions on isolated SQLite. IELTS enquiry and shortlist regressions passed separately with 15 tests and 124 assertions. The full suite's auth/profile setup depends on a pre-existing legacy schema, including `universities`, which is absent from a fresh SQLite database. The portal was never tested against real student records for writes.
