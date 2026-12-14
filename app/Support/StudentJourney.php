<?php

namespace App\Support;

final class StudentJourney
{
    public static function paymentUrl(?string $value): ?string
    {
        $parts = parse_url($value ?? '');
        $base = parse_url(url('/pay-now'));
        $path = $parts['path'] ?? '';
        if (($parts['host'] ?? null) !== ($base['host'] ?? null)
            || !in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || ($path !== $base['path'] && !str_starts_with($path, $base['path'].'/'))
            || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return $value;
    }

    public static function timeline(object $record, ?string $course, ?string $university): array
    {
        $application = json_decode($record->application ?? '', true);
        $applicationStatus = $application[($record->cource_details ?? '').'_application_status'] ?? null;
        $visa = $record->visa_application ?? null;
        $visaApproved = in_array(strtolower((string) $visa), ['accepted', 'completed'], true);
        $visaRejected = strtolower((string) $visa) === 'rejected';
        $boarding = filled($record->hostel ?? null) || filled($record->personal ?? null);
        $flight = filled($record->flight_name ?? null) && filled($record->flight_no ?? null) && filled($record->flight_dep_date ?? null);
        $steps = [
            'Admission' => [
                ['Universities', $university, filled($record->college ?? null) || filled($university)],
                ['Courses', $course, filled($record->courses ?? null) || filled($course)],
                ['Application status', self::status($applicationStatus), strtolower((string) $applicationStatus) === 'accepted'],
                ['Offer details', self::details($record->offer_amount ?? null, $record->joining_date ?? null),
                    filled($record->offer_amount ?? null) && filled($record->joining_date ?? null)],
                ['Fees', self::details($record->fee_amount ?? null, $record->fees_details ?? null),
                    filled($record->fee_amount ?? null) && filled($record->fee_payment_mode ?? null) && filled($record->fee_payment_by ?? null)],
            ],
            'Visa' => [
                ['Visa application', $record->visa_apply_date ?? null, filled($record->visa_apply_date ?? null)],
                ['Visa status', self::status($visa), $visaApproved],
            ],
            'Travel' => [
                ['Flight details', self::details($record->flight_name ?? null, $record->flight_no ?? null, $record->flight_dep_date ?? null), $flight],
                ['Take off', $record->agent_name ?? null, filled($record->hand_holding ?? null) || filled($record->agent_name ?? null)],
                ['Boarding', $record->hostel ?? null, $boarding],
                ['Done', null, $boarding && $flight && $visaApproved],
            ],
        ];
        if ($visaRejected) {
            foreach ($steps['Travel'] as &$step) {
                $step[1] = null;
                $step[2] = false;
            }
            unset($step);
        }

        $current = $visaRejected ? 'Visa status' : null;
        $completed = 0;
        foreach ($steps as $group) {
            foreach ($group as [$title, , $done]) {
                if ($done) {
                    $completed++;
                } else {
                    $current ??= $title;
                }
            }
        }

        return compact('steps', 'current', 'completed', 'visaRejected');
    }

    private static function details(...$values): ?string
    {
        $details = implode(' · ', array_filter($values, fn ($value) => filled($value)));

        return $details === '' ? null : $details;
    }

    private static function status($value): ?string
    {
        return match (strtolower(trim((string) $value))) {
            'inprogress', 'in progress' => 'In progress',
            'accepted' => 'Accepted',
            'completed' => 'Completed',
            'rejected' => 'Rejected',
            'pending' => 'Pending',
            default => null,
        };
    }
}
