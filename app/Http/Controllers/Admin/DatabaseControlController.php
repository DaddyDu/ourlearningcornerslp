<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseControlController extends Controller
{
    /**
     * @return array<string, array{label: string, description: string}>
     */
    public static function manageableTables(): array
    {
        return [
            'enrollments' => ['label' => 'Enrollments', 'description' => 'Parent workshop enrollments and onboarding stages'],
            'orders' => ['label' => 'Orders', 'description' => 'Checkout orders and payment transaction references'],
            'screening_responses' => ['label' => 'Screening Responses', 'description' => 'Submitted parent screening answers and clinical notes'],
            'screening_questions' => ['label' => 'Screening Questions', 'description' => 'Stage 1 intake questions per workshop'],
            'workshop_sessions' => ['label' => 'Workshop Sessions', 'description' => 'Scheduled live Zoom sessions and replay links'],
            'workshop_groups' => ['label' => 'Workshop Groups', 'description' => 'Cohort groups and slot capacities'],
            'workshop_variants' => ['label' => 'Workshop Variants', 'description' => 'Workshop pricing tiers and access durations'],
            'workshops' => ['label' => 'Workshops', 'description' => 'Workshop catalog programs and pricing'],
            'parent_users' => ['label' => 'Users (Non-Admin / Parents)', 'description' => 'Parent/customer accounts only — admin and co-admin accounts are preserved'],
            'learning_materials' => ['label' => 'Learning Materials', 'description' => 'Handouts, resource links, and recordings'],
            'free_resources' => ['label' => 'Free Resources', 'description' => 'Public free seminars, printables, and professional support links'],
            'saved_resources' => ['label' => 'Saved Resources', 'description' => 'Parent bookmarked materials'],
            'faqs' => ['label' => 'FAQs', 'description' => 'Published frequently asked questions'],
            'testimonials' => ['label' => 'Testimonials', 'description' => 'Published family testimonials'],
            'social_links' => ['label' => 'Social Media Links', 'description' => 'Public social media links shown in the Contact section'],
            'activity_logs' => ['label' => 'Activity Logs', 'description' => 'Audit trail of user and admin actions'],
            'jobs' => ['label' => 'Queued Jobs', 'description' => 'Pending background notification/queue jobs'],
            'failed_jobs' => ['label' => 'Failed Jobs', 'description' => 'Failed background queue jobs'],
            'cache' => ['label' => 'Database Cache', 'description' => 'Cached key-value entries'],
        ];
    }

    /**
     * @return list<array{name: string, label: string, description: string, rows: int}>
     */
    public static function tableSummaries(): array
    {
        $summaries = [];

        foreach (self::manageableTables() as $table => $meta) {
            if ($table === 'parent_users') {
                $summaries[] = [
                    'name' => $table,
                    'label' => $meta['label'],
                    'description' => $meta['description'],
                    'rows' => DB::table('users')->where('role', '!=', 'admin')->count(),
                ];

                continue;
            }

            if (! Schema::hasTable($table)) {
                continue;
            }

            $summaries[] = [
                'name' => $table,
                'label' => $meta['label'],
                'description' => $meta['description'],
                'rows' => DB::table($table)->count(),
            ];
        }

        return $summaries;
    }

    public function truncate(Request $request): RedirectResponse
    {
        $allowed = array_keys(self::manageableTables());

        $validated = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*' => ['required', 'string', Rule::in($allowed)],
        ]);

        /** @var list<string> $tables */
        $tables = array_values(array_unique($validated['tables']));
        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        } elseif ($driver === 'sqlite') {
            DB::statement('PRAGMA foreign_keys = OFF');
        }

        try {
            foreach ($tables as $table) {
                if ($table === 'parent_users') {
                    DB::table('users')->where('role', '!=', 'admin')->delete();

                    continue;
                }

                if (Schema::hasTable($table)) {
                    DB::table($table)->truncate();
                }
            }
        } finally {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            } elseif ($driver === 'sqlite') {
                DB::statement('PRAGMA foreign_keys = ON');
            }
        }

        $tableList = implode(', ', $tables);

        if (! in_array('activity_logs', $tables, true)) {
            ActivityLogger::log(
                module: 'database',
                action: 'truncated',
                description: "Truncated tables: {$tableList}",
                properties: ['tables' => $tables],
            );
        }

        return back()->with('status', 'Truncated '.count($tables).' table(s): '.$tableList);
    }

    public function dump(Request $request): StreamedResponse
    {
        $allowed = array_keys(self::manageableTables());

        $validated = $request->validate([
            'tables' => ['required', 'array', 'min:1'],
            'tables.*' => ['required', 'string', Rule::in($allowed)],
        ]);

        /** @var list<string> $tables */
        $tables = array_values(array_unique($validated['tables']));
        $tableList = implode(', ', $tables);

        ActivityLogger::log(
            module: 'database',
            action: 'dumped',
            description: "Exported database dump for tables: {$tableList}",
            properties: ['tables' => $tables],
        );

        $filename = 'db-dump-'.now()->format('Y-m-d-His').'.json';

        return response()->streamDownload(function () use ($tables): void {
            $payload = [
                'exported_at' => now()->toIso8601String(),
                'connection' => DB::getDefaultConnection(),
                'tables' => [],
            ];

            foreach ($tables as $table) {
                if ($table === 'parent_users') {
                    $payload['tables']['users_non_admin'] = DB::table('users')
                        ->where('role', '!=', 'admin')
                        ->get()
                        ->all();

                    continue;
                }

                if (Schema::hasTable($table)) {
                    $payload['tables'][$table] = DB::table($table)->get()->all();
                }
            }

            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        }, $filename, [
            'Content-Type' => 'application/json',
        ]);
    }
}
