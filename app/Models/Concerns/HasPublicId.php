<?php
namespace App\Models\Concerns;

use App\Support\PublicReference;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

trait HasPublicId
{
    public static function bootHasPublicId(): void
    {
        static::creating(function (Model $model): void {
            // Legacy unexpanded databases must not receive a new column on insert.
            if (!config('identifiers.schema_ready') && !Schema::hasColumn($model->getTable(),'public_id')) return;
            $model->setAttribute('public_id',PublicReference::uuid());
        });
        static::updating(function (Model $model): void {
            if ($model->isDirty('public_id')) throw new \LogicException('Public identifier is immutable');
        });
    }
    public function getRouteKey()
    {
        return PublicReference::enabled() ? PublicReference::value($this) : parent::getRouteKey();
    }
}
