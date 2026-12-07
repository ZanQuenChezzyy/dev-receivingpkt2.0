<?php

use App\Livewire\Frontend\DepartmentClarificationPortal;
use App\Models\PlanningClarification;
use App\Models\PlanningClarificationLetter;
use App\Models\PlanningPurchaseRequisition;
use App\Models\RequestingUnit;
use App\Models\User;
use App\Services\PlanningClarificationService;
use App\Services\ZimbraMailService;
use Database\Seeders\PlanningRolePermissionSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function (): void {
    Storage::fake('local');

    if (! Schema::hasTable('requesting_units')) {
        Schema::create('requesting_units', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('pic_email')->nullable();
            $table->string('avp_email')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('users')) {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('npk')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('requesting_unit_id')->nullable();
            $table->timestamps();
        });
    }

    if (! Schema::hasTable('permissions')) {
        (include database_path('migrations/2026_05_15_101350_create_permission_tables.php'))->up();
    }

    if (! Schema::hasTable('notifications')) {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    foreach ([
        '2026_12_08_000300_create_planning_purchase_requisitions_tables.php',
        '2026_12_08_000500_create_planning_clarifications_tables.php',
    ] as $migrationFile) {
        $path = database_path('migrations/'.$migrationFile);
        if (is_file($path)) {
            (include $path)->up();
        }
    }

    $this->seed(PlanningRolePermissionSeeder::class);
});

test('9-step Clarification workflow enforces role permissions, unit isolation in external portal, conditional SAP check, AVP sign/paraf PDF, and Zimbra dispatch', function (): void {
    $unitRendalhar = RequestingUnit::query()->create(['name' => 'RENDALHAR P1A', 'pic_email' => 'rendalhar@pkt.test', 'is_active' => true]);
    $unitMekanik = RequestingUnit::query()->create(['name' => 'MEKANIK', 'pic_email' => 'mekanik@pkt.test', 'is_active' => true]);

    $adminSurat = User::query()->create(['name' => 'Dwi Admin Surat', 'npk' => '2100501', 'email' => 'dwi@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $adminSurat->assignRole('Admin Surat Perencanaan');

    $avp = User::query()->create(['name' => 'Qurotul Uyun', 'npk' => '2100502', 'email' => 'avp_cl@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $avp->assignRole('AVP Perencanaan Non-SP & Jasa');

    $reviewer = User::query()->create(['name' => 'Meitha', 'npk' => '2100503', 'email' => 'meitha_cl@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $reviewer->assignRole('Reviewer Non-SP & Jasa');

    $drafter = User::query()->create(['name' => 'Idris', 'npk' => '2100504', 'email' => 'idris_cl@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $userRendalhar = User::query()->create([
        'name' => 'Budi Rendalhar',
        'npk' => '2100505',
        'email' => 'budi.rendalhar@pkt.test',
        'password' => bcrypt('x'),
        'is_active' => true,
        'requesting_unit_id' => $unitRendalhar->id,
    ]);
    $userRendalhar->assignRole('User Departemen');

    $userMekanik = User::query()->create([
        'name' => 'Andi Mekanik',
        'npk' => '2100506',
        'email' => 'andi.mekanik@pkt.test',
        'password' => bcrypt('x'),
        'is_active' => true,
        'requesting_unit_id' => $unitMekanik->id,
    ]);
    $userMekanik->assignRole('User Departemen');

    $pr = PlanningPurchaseRequisition::query()->create([
        'pr_number' => '2400077001',
        'title' => 'Pengadaan Katup Dosing Kimia',
        'current_stage' => 7,
        'status' => 'Rilis / Pengadaan',
        'pic_user_id' => $drafter->id,
    ]);

    // Mock ZimbraMailService so we assert actual outgoing email calls at Step 3 & Step 9
    $zimbraMock = Mockery::mock(ZimbraMailService::class);
    $zimbraMock->shouldReceive('isConfigured')->andReturn(true);
    $zimbraMock->shouldReceive('testOverrideTo')->andReturn(null);
    $zimbraMock->shouldReceive('sendMessage')
        ->twice()
        ->andReturn(['message_id' => 'ZIMBRA-MSG-900', 'attachment_ids' => ['AID-1']]);
    app()->instance(ZimbraMailService::class, $zimbraMock);

    $service = app(PlanningClarificationService::class);

    // Step 1: Admin Surat receives clarification email from Pengadaan & picks RENDALHAR P1A user
    $clarification = $service->receiveAndAssignTargets($adminSurat, [
        'planning_purchase_requisition_id' => $pr->id,
        'pr_number' => '2400077001',
        'mr_sr_number' => 'MR-2026-501',
        'subject' => 'Klarifikasi Spesifikasi Material Katup Dosing',
        'question_notes' => 'Mohon konfirmasi material seat PTFE atau Viton.',
        'procurement_sender_email' => 'pengadaan@pkt.test',
        'requesting_unit_id' => $unitRendalhar->id,
        'target_user_id_1' => $userRendalhar->id,
        'is_eta_only_change' => false,
        'due_date' => Carbon::now()->subDays(3)->toDateString(),
    ]);

    expect($clarification->current_step)->toBe(2)
        ->and($pr->fresh()->current_stage)->toBe(6)
        ->and($clarification->overdueDays())->toBe(3);

    // Step 2: AVP signs outgoing clarification
    $service->signOutgoingByAvp($clarification, $avp);
    expect($clarification->fresh()->current_step)->toBe(3)
        ->and($clarification->fresh()->avp_signed_by)->toBe($avp->id);

    // Step 3: Admin Surat sends email via Zimbra to User Departemen -> Step 4
    $service->dispatchEmailToDepartmentUsers($clarification->fresh(), $adminSurat);
    expect($clarification->fresh()->current_step)->toBe(4);

    // Lapisan 5 Unit Isolation: MEKANIK user CANNOT see or answer RENDALHAR P1A clarification!
    expect(PlanningClarification::query()->visibleToDepartmentUser($userMekanik)->count())->toBe(0)
        ->and(PlanningClarification::query()->visibleToDepartmentUser($userRendalhar)->count())->toBe(1);

    $this->actingAs($userMekanik);
    expect(fn () => Livewire::test(DepartmentClarificationPortal::class)
        ->set('responseText', 'Percobaan akses lintas unit')
        ->call('submitResponse', $clarification->id))
        ->toThrow(ModelNotFoundException::class);

    // Step 4: RENDALHAR P1A user answers clarification via external portal -> advances to Step 5!
    $this->actingAs($userRendalhar);
    Livewire::test(DepartmentClarificationPortal::class)
        ->set('responseText', 'Gunakan seat PTFE sesuai standar korosi asam.')
        ->call('submitResponse', $clarification->id)
        ->assertHasNoErrors();

    $clarification->refresh();
    expect($clarification->current_step)->toBe(5)
        ->and($clarification->user_response)->toContain('seat PTFE');

    // Step 5: Reviewer writes conclusion & marks Spek changed -> Step 6
    $service->recordReviewerConclusion($clarification, $reviewer, 'Ubah teks spek PR SAP ke seat PTFE.', hasSapChange: true);
    expect($clarification->fresh()->current_step)->toBe(6);

    // Step 6: Drafter updates SAP with hasSapChange=true -> goes to Step 7 (Reviewer SAP check)
    $service->processSapByDrafter($clarification->fresh(), $drafter, 'Teks PR SAP 2400077001 telah diperbarui ke PTFE.', hasSapChange: true);
    expect($clarification->fresh()->current_step)->toBe(7);

    // Step 7: Reviewer checks SAP PR changes -> Step 8
    $service->verifySapChangesByReviewer($clarification->fresh(), $reviewer, 'Perubahan teks SAP sudah sesuai.');
    expect($clarification->fresh()->current_step)->toBe(8);

    // Step 8: AVP initials (paraf) -> Step 9
    $service->initialFinalByAvp($clarification->fresh(), $avp);
    expect($clarification->fresh()->current_step)->toBe(9)
        ->and($clarification->fresh()->avp_initialed_by)->toBe($avp->id);

    // Step 9: Admin Surat generates final signed/initialed PDF & replies to Pengadaan via Zimbra
    $service->finalizePdfAndReplyToProcurement($clarification->fresh(), $adminSurat);
    $clarification->refresh();

    expect($clarification->status)->toBe('Selesai')
        ->and($clarification->signed_pdf_path)->not->toBeNull()
        ->and($pr->fresh()->current_stage)->toBe(7);

    Storage::disk('local')->assertExists($clarification->signed_pdf_path);
});

test('ETA-only clarification fast-tracks Step 1 -> Step 6, unchanged SAP skips Step 7 -> Step 8, and multi-round 8.1-8.9 letters track SLA', function (): void {
    $adminSurat = User::query()->create(['name' => 'Darmaji', 'npk' => '2100601', 'email' => 'darmaji@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $adminSurat->assignRole('Admin Surat Perencanaan');

    $drafter = User::query()->create(['name' => 'Hanifa', 'npk' => '2100602', 'email' => 'hanifa_cl@pkt.test', 'password' => bcrypt('x'), 'is_active' => true]);
    $drafter->assignRole('Drafter Non-SP & Jasa');

    $service = app(PlanningClarificationService::class);

    $etaClarif = $service->receiveAndAssignTargets($adminSurat, [
        'pr_number' => '2400077009',
        'subject' => 'Penyesuaian Jadwal ETA Pengiriman',
        'question_notes' => 'Perubahan tanggal pengiriman saja di SAP.',
        'procurement_sender_email' => 'pengadaan@pkt.test',
        'is_eta_only_change' => true,
    ]);

    // Fast-track directly to Step 6 (Drafter SAP)!
    expect($etaClarif->current_step)->toBe(6);

    // When hasSapChange is false, Step 6 jumps directly to Step 8 (Paraf AVP), skipping Step 7!
    $service->processSapByDrafter($etaClarif, $drafter, 'Tidak ada perubahan nilai/spek PR SAP.', hasSapChange: false);
    expect($etaClarif->fresh()->current_step)->toBe(8);

    // Multi-round formal clarification letter (8.1..8.9) tracks overdue days
    $letter = PlanningClarificationLetter::query()->create([
        'planning_clarification_id' => $etaClarif->id,
        'stage_code' => '8.2',
        'letter_number' => '142/PPP/XII/2026',
        'pr_number' => '2400077009',
        'sender' => 'VP PP&P',
        'recipient' => 'VP PPE',
        'subject' => 'Konfirmasi Jadwal Kedatangan Katalis Putaran Ke-2',
        'letter_date' => Carbon::now()->subDays(10)->toDateString(),
        'due_date' => Carbon::now()->subDays(4)->toDateString(),
    ]);

    expect($letter->overdueDays())->toBe(4);
});
