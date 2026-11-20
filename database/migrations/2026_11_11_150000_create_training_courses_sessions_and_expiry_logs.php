<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('training_courses')) {
            Schema::create('training_courses', function (Blueprint $table): void {
                $table->id();
                $table->string('code', 32)->nullable()->unique();
                $table->string('name')->unique();
                $table->string('category', 60)->default('Mandatory Training')->index();
                $table->boolean('is_mandatory')->default(false)->index();
                $table->boolean('is_recurrent')->default(false)->index();
                $table->unsignedSmallInteger('validity_months')->nullable();
                $table->unsignedTinyInteger('renewal_lead_months')->default(3);
                $table->unsignedTinyInteger('typical_duration_days')->default(2);
                $table->unsignedTinyInteger('typical_cadence_months')->nullable();
                $table->unsignedSmallInteger('default_batch_capacity')->default(20);
                $table->unsignedTinyInteger('max_concurrent_per_station')->default(2);
                $table->unsignedTinyInteger('min_station_active_pct')->default(75);
                $table->json('incompatible_course_codes')->nullable();
                $table->text('description')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('training_sessions')) {
            Schema::create('training_sessions', function (Blueprint $table): void {
                $table->id();
                $table->string('session_code', 40)->unique();
                $table->foreignId('training_course_id')->constrained('training_courses')->cascadeOnDelete();
                $table->string('title');
                $table->string('provider', 80)->nullable();
                $table->string('delivery_mode', 20)->default('classroom');
                $table->string('host_station', 12)->default('ALL')->index();
                $table->string('location', 120)->nullable();
                $table->date('start_date')->index();
                $table->date('end_date')->index();
                $table->unsignedSmallInteger('capacity')->default(20);
                $table->string('status', 20)->default('open')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['training_course_id', 'status', 'start_date'], 'ts_course_status_start_idx');
            });
        }

        if (! Schema::hasTable('expiry_notification_logs')) {
            Schema::create('expiry_notification_logs', function (Blueprint $table): void {
                $table->id();
                $table->string('subject_type', 30)->index();
                $table->string('subject_key', 120)->index();
                $table->date('due_date')->index();
                $table->integer('milestone_days');
                $table->timestamp('sent_at');

                $table->unique(['subject_type', 'subject_key', 'due_date', 'milestone_days'], 'enl_dedup_unique');
            });
        }

        Schema::table('employee_trainings', function (Blueprint $table): void {
            if (! Schema::hasColumn('employee_trainings', 'training_course_id')) {
                $table->foreignId('training_course_id')->nullable()->after('course_name')->constrained('training_courses')->nullOnDelete();
            }
            if (! Schema::hasColumn('employee_trainings', 'target_next_date')) {
                $table->date('target_next_date')->nullable()->after('expiry_date')->index();
            }
        });

        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('roster_schedule_requests', 'training_course_id')) {
                $table->foreignId('training_course_id')->nullable()->after('title')->constrained('training_courses')->nullOnDelete();
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'training_session_id')) {
                $table->foreignId('training_session_id')->nullable()->after('training_course_id')->constrained('training_sessions')->nullOnDelete();
            }
            if (! Schema::hasColumn('roster_schedule_requests', 'conflict_override_reason')) {
                $table->string('conflict_override_reason', 500)->nullable()->after('decision_notes');
            }
        });

        $this->seedCoursesFromExistingTrainings();
    }

    public function down(): void
    {
        Schema::table('roster_schedule_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('roster_schedule_requests', 'training_session_id')) {
                $table->dropConstrainedForeignId('training_session_id');
            }
            if (Schema::hasColumn('roster_schedule_requests', 'training_course_id')) {
                $table->dropConstrainedForeignId('training_course_id');
            }
            if (Schema::hasColumn('roster_schedule_requests', 'conflict_override_reason')) {
                $table->dropColumn('conflict_override_reason');
            }
        });

        Schema::table('employee_trainings', function (Blueprint $table): void {
            if (Schema::hasColumn('employee_trainings', 'training_course_id')) {
                $table->dropConstrainedForeignId('training_course_id');
            }
            if (Schema::hasColumn('employee_trainings', 'target_next_date')) {
                $table->dropColumn('target_next_date');
            }
        });

        Schema::dropIfExists('expiry_notification_logs');
        Schema::dropIfExists('training_sessions');
        Schema::dropIfExists('training_courses');
    }

    private function seedCoursesFromExistingTrainings(): void
    {
        $distinct = DB::table('employee_trainings')
            ->select(['course_name', DB::raw('MAX(category) as category')])
            ->groupBy('course_name')
            ->get();

        if ($distinct->isEmpty()) {
            return;
        }

        $usedCodes = DB::table('training_courses')->whereNotNull('code')->pluck('code')->all();
        $now = now();

        foreach ($distinct as $row) {
            $name = trim((string) $row->course_name);
            if ($name === '') {
                continue;
            }

            $existingId = DB::table('training_courses')->where('name', $name)->value('id');
            if ($existingId) {
                DB::table('employee_trainings')
                    ->where('course_name', $name)
                    ->whereNull('training_course_id')
                    ->update(['training_course_id' => $existingId]);

                continue;
            }

            $upper = strtoupper($name);
            $category = trim((string) ($row->category ?: 'Mandatory Training')) ?: 'Mandatory Training';

            $isRecurrent = str_contains($upper, 'SAFETY MANAGEMENT') || str_contains($upper, 'HUMAN FACTORS');
            $isSuggestedRecurrent = $isRecurrent
                || str_contains($upper, 'DANGEROUS GOODS')
                || str_contains($upper, 'RAMP')
                || str_contains($upper, 'SECURITY')
                || str_contains($upper, 'SCURITY')
                || str_contains($upper, 'DST')
                || str_contains($upper, 'FIRE SAFETY')
                || str_contains($upper, 'EWIS');

            $isMandatory = $isSuggestedRecurrent || str_contains(strtoupper($category), 'MANDATORY');

            $preferredCode = match (true) {
                str_contains($upper, 'SAFETY MANAGEMENT') => 'SMS',
                str_contains($upper, 'HUMAN FACTORS') => 'HF',
                str_contains($upper, 'DANGEROUS GOODS') => 'DG',
                str_contains($upper, 'RAMP') => 'RAMP',
                str_contains($upper, 'DST') || str_contains($upper, 'SCURITY') || str_contains($upper, 'SECURITY') => 'DST',
                str_contains($upper, 'FIRE SAFETY') => 'FIRE',
                str_contains($upper, 'EWIS') => 'EWIS',
                default => strtoupper(Str::limit(preg_replace('/[^A-Z0-9]+/', '-', $upper), 24, '')),
            };

            $preferredCode = trim($preferredCode, '-') ?: 'TRG';
            $code = $preferredCode;
            $seq = 2;
            while (in_array($code, $usedCodes, true)) {
                $code = Str::limit($preferredCode, 28, '').'-'.$seq;
                $seq++;
            }
            $usedCodes[] = $code;

            $courseId = DB::table('training_courses')->insertGetId([
                'code' => $code,
                'name' => $name,
                'category' => $category,
                'is_mandatory' => $isMandatory,
                'is_recurrent' => $isRecurrent,
                'validity_months' => $isSuggestedRecurrent ? 24 : null,
                'renewal_lead_months' => 3,
                'typical_duration_days' => $isSuggestedRecurrent ? 2 : 3,
                'typical_cadence_months' => $isRecurrent ? 3 : ($isSuggestedRecurrent ? 6 : null),
                'default_batch_capacity' => 20,
                'max_concurrent_per_station' => 2,
                'min_station_active_pct' => 75,
                'incompatible_course_codes' => null,
                'description' => $isRecurrent
                    ? 'Pelatihan wajib berulang setiap 24 bulan dengan notifikasi pengingat mulai 3 bulan sebelum kedaluwarsa.'
                    : null,
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('employee_trainings')
                ->where('course_name', $name)
                ->update(['training_course_id' => $courseId]);
        }

        // Backfill target_next_date and 3-month (90-day) status alignment where expiry_date is present
        $todayStr = today()->toDateString();
        $soonStr = today()->addMonthsNoOverflow(3)->toDateString();

        DB::table('employee_trainings')
            ->whereNotNull('expiry_date')
            ->select(['id', 'expiry_date', 'status'])
            ->orderBy('id')
            ->chunkById(500, function ($rows) use ($todayStr, $soonStr): void {
                foreach ($rows as $r) {
                    $exp = Carbon::parse($r->expiry_date);
                    $target = $exp->copy()->subMonthsNoOverflow(3)->toDateString();
                    $update = ['target_next_date' => $target];

                    if (in_array($r->status, ['valid', 'expiring_soon', 'expired'], true)) {
                        $expStr = $exp->toDateString();
                        $newStatus = match (true) {
                            $expStr < $todayStr => 'expired',
                            $expStr <= $soonStr => 'expiring_soon',
                            default => 'valid',
                        };
                        if ($newStatus !== $r->status) {
                            $update['status'] = $newStatus;
                        }
                    }

                    DB::table('employee_trainings')->where('id', $r->id)->update($update);
                }
            });
    }
};
