<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Presentation queries only. Start/resume authorization remains in the existing domain services. */
final class ParticipantCatalog
{
    public static function access(Builder $query, ?array $scope, string $kind): array
    {
        $available = clone $query;
        $locked = clone $query;
        // Legacy schemas may not have entitlement columns. Preserve the original legacy access.
        if ($scope === null) return [$available, $locked->whereRaw('1 = 0')];
        $ids = array_values(array_filter($scope[$kind.'_ids'] ?? [], 'is_int'));
        $available->where(fn($q) => $q->whereRaw('HEX(entitlement_access) = ?', [strtoupper(bin2hex('general'))])
            ->orWhere(fn($p) => $p->whereRaw('HEX(entitlement_access) = ?', [strtoupper(bin2hex('package'))])->whereIn('id',$ids)));
        $locked->where(fn($q) => $q->whereNull('entitlement_access')
            ->orWhereRaw('HEX(entitlement_access) NOT IN (?, ?)', [strtoupper(bin2hex('general')),strtoupper(bin2hex('package'))])
            ->orWhere(fn($p) => $p->whereRaw('HEX(entitlement_access) = ?', [strtoupper(bin2hex('package'))])->whereNotIn('id',$ids)));
        return [$available,$locked];
    }

    public static function term(Request $request): string
    {
        $value = $request->query('q');
        return is_string($value) ? mb_substr(trim($value),0,100) : '';
    }

    public static function match(Builder $query, string $column, string $term): void
    {
        // Column is supplied by application code, never by the request.
        $query->whereRaw($column." LIKE ? ESCAPE '!'", ['%'.strtr($term,['!'=>'!!','%'=>'!%','_'=>'!_']).'%']);
    }

    public static function pages(Request $request, Builder $available, Builder $locked, callable $search): array
    {
        $totalAvailable = (clone $available)->count();
        $totalLocked = (clone $locked)->count();
        $catalogSearch = $totalAvailable+$totalLocked > 8;
        $catalogTabs = $catalogSearch || $totalLocked > 4;
        $catalogTerm = self::term($request);
        if ($catalogTerm !== '') { $search($available,$catalogTerm); $search($locked,$catalogTerm); }
        $catalogAccess = $catalogTabs && $request->query('access') === 'paket-lain' ? 'paket-lain' : 'tersedia';
        $catalogAvailable = $available->paginate(12,['*'],'available_page')->withQueryString();
        $catalogLocked = $locked->paginate(12,['*'],'locked_page')->withQueryString();
        return compact('catalogAvailable','catalogLocked','catalogAccess','catalogTabs','catalogSearch','catalogTerm');
    }

    public static function history(Request $request, Builder $query, array $options): string
    {
        $value = $request->query('status');
        if (!is_string($value) || !array_key_exists($value,$options)) return 'semua';
        $query->where('status',$options[$value]);
        return $value;
    }
}
