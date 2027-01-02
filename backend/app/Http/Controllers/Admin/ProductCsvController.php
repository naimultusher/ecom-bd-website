<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ProductCsvService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductCsvController extends Controller
{
    protected function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless(
            $user && ($user->hasRole('Super Admin') || $user->can('manage_products') || $user->can('manage_inventory')),
            403,
            'You do not have permission to import or export products.'
        );
    }

    public function export(Request $request, ProductCsvService $service): StreamedResponse
    {
        $this->authorizeAccess();

        $scope = (string) $request->query('scope', 'all');
        if (! in_array($scope, ['all', 'active', 'emi', 'selected'], true)) {
            $scope = 'all';
        }

        $ids = [];
        if ($scope === 'selected') {
            $raw = (string) $request->query('ids', '');
            $ids = array_values(array_filter(array_map('intval', explode(',', $raw))));
        }

        return $service->streamExport($scope, $ids);
    }

    public function template(ProductCsvService $service): StreamedResponse
    {
        $this->authorizeAccess();

        return $service->streamTemplate();
    }
}
