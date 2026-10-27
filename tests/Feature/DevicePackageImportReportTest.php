<?php

use App\Models\User;
use Modules\Trade\Models\DevicePackageImportBatch;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->user = User::factory()->create();
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:Device', 'web'));
    $this->key = hash('sha256', 'report-test');
    $this->result = [
        'processed' => 1, 'moved' => 1, 'attached' => 0, 'failed' => 0, 'skipped' => 0,
        'issues' => [[
            'row' => 2, 'status' => 'moved', 'device' => '021260000001',
            'old_box' => 'C-OLD', 'new_box' => 'C-NEW',
            'message' => 'Устройство 021260000001: коробка C-OLD заменена на C-NEW.',
        ]],
    ];
    DevicePackageImportBatch::factory()->create([
        'user_id' => $this->user->id,
        'import_key' => $this->key,
        'result' => $this->result,
    ]);
});

it('streams a UTF-8 CSV report with errors and box movements across batches', function (): void {
    $result = $this->result;
    $result['issues'] = [[
        'row' => 501, 'status' => 'error', 'device' => 'UNKNOWN', 'old_box' => null,
        'new_box' => 'C-FAIL', 'message' => 'Не удалось определить товар.',
    ]];
    DevicePackageImportBatch::factory()->create([
        'user_id' => $this->user->id, 'import_key' => $this->key, 'batch_number' => 2, 'result' => $result,
    ]);
    $response = $this->actingAs($this->user)->get(route('device-imports.report', ['importKey' => $this->key]));

    $response->assertSuccessful()->assertDownload('device-import-'.$this->key.'.csv');
    $content = $response->streamedContent();
    expect($content)->toStartWith("\xEF\xBB\xBF")
        ->toContain('021260000001', 'C-OLD', 'C-NEW', '501', 'C-FAIL', 'Не удалось определить товар.');
});

it('does not expose another users import report', function (): void {
    $other = User::factory()->create();
    $other->givePermissionTo(Permission::findOrCreate('ViewAny:Device', 'web'));

    $this->actingAs($other)->get(route('device-imports.report', ['importKey' => $this->key]))->assertNotFound();
});

it('requires authentication to download a report', function (): void {
    $this->get(route('device-imports.report', ['importKey' => $this->key]))->assertRedirect(route('login'));
});

it('requires device access even for the report owner', function (): void {
    $this->user->revokePermissionTo('ViewAny:Device');

    $this->actingAs($this->user)->get(route('device-imports.report', ['importKey' => $this->key]))->assertForbidden();
});

it('returns not found for nonexistent imports', function (): void {
    $this->actingAs($this->user)->get(route('device-imports.report', ['importKey' => str_repeat('a', 64)]))->assertNotFound();
});

it('escapes spreadsheet formula cells in the report', function (): void {
    $result = $this->result;
    $result['issues'][0]['new_box'] = '=1+1';
    $result['issues'][0]['device'] = '  +CMD';
    DevicePackageImportBatch::query()->where('import_key', $this->key)->update(['result' => json_encode($result)]);

    $response = $this->actingAs($this->user)->get(route('device-imports.report', ['importKey' => $this->key]));

    $response->assertSuccessful();
    expect($response->streamedContent())->toContain("'=1+1", "'  +CMD");
});
