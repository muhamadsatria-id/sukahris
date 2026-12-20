<?php

namespace App\Filament\Resources\FeatureRules\Pages;

use App\Filament\Resources\FeatureRules\FeatureRuleResource;
use Filament\Resources\Pages\CreateRecord;
use App\Models\FeatureRule;
use App\Support\FeatureResolver;
use Illuminate\Database\Eloquent\Model;

class CreateFeatureRule extends CreateRecord
{
    protected static string $resource = FeatureRuleResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Data berhasil ditambahkan';
    }


    /** Menerapkan pilihan fitur ke semua target terpilih. */
    protected function handleRecordCreation(array $data): Model
    {
        $last = null;

        foreach ($data['target_ids'] ?? [] as $targetId) {
            foreach (array_keys(FeatureResolver::features()) as $feature) {
                $choice = $data['f_'.$feature] ?? 'inherit';
                $key = ['scope_type' => $data['scope_type'], 'scope_id' => $targetId, 'feature' => $feature];

                if ($choice === 'inherit') {
                    FeatureRule::query()->where($key)->delete();

                    continue;
                }

                $last = FeatureRule::query()->updateOrCreate($key, ['is_enabled' => $choice === 'on']);
            }
        }

        return $last ?? new FeatureRule();
    }
}
