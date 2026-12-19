<?php

namespace App\Filament\Resources\ApprovalRules\Pages;

use App\Filament\Resources\ApprovalRules\ApprovalRuleResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\ApprovalRule;
use Illuminate\Database\Eloquent\Model;

class CreateApprovalRule extends CreateRecord
{
    protected static string $resource = ApprovalRuleResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan';
    }


    /** Membuat banyak level approver sekaligus; urutan di daftar = level 1, 2, dst. */
    protected function handleRecordCreation(array $data): Model
    {
        $module = $data['module_type'] instanceof \BackedEnum ? $data['module_type']->value : $data['module_type'];
        $last = null;
        $level = 1;

        foreach ($data['approvers'] ?? [] as $item) {
            $last = ApprovalRule::query()->updateOrCreate(
                ['target_type' => $data['target_type'], 'target_id' => $data['target_id'], 'module_type' => $module, 'approver_id' => $item['approver_id']],
                ['approval_level' => $level++, 'is_mandatory' => (bool) ($item['is_mandatory'] ?? true)],
            );
        }

        return $last ?? new ApprovalRule();
    }
}
