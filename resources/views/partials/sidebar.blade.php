@php
$groups = [
    'Workspace' => [
        ['label' => 'Overview', 'url' => '/?area=Overview', 'icon' => 'Overview', 'active' => ($area ?? '') === 'Overview'],
    ],
    'Master data' => [
        ['label' => 'Customers', 'url' => '/?area=Customers', 'icon' => 'Customers', 'area' => 'Customers'],
        ['label' => 'Products', 'url' => '/?area=Products', 'icon' => 'Products', 'area' => 'Products'],
        ['label' => 'Suppliers', 'url' => '/?area=Suppliers', 'icon' => 'Suppliers', 'area' => 'Suppliers'],
        ['label' => 'Parts & Machines', 'url' => route('erp.masters.index'), 'icon' => 'Machining', 'route' => 'erp.masters.*', 'ops' => true],
        ['label' => 'Excel Import', 'url' => route('erp.import.index'), 'icon' => 'Receipts', 'route' => 'erp.import.*', 'ops' => true],
    ],
    'Commercial' => [
        ['label' => 'Orders', 'url' => '/?area=Orders', 'icon' => 'Orders', 'area' => 'Orders'],
        ['label' => 'Invoices', 'url' => '/?area=Invoices', 'icon' => 'Invoices', 'area' => 'Invoices'],
        ['label' => 'Purchases', 'url' => '/?area=Purchases', 'icon' => 'Purchases', 'area' => 'Purchases'],
        ['label' => 'Receipts', 'url' => '/?area=Receipts', 'icon' => 'Receipts', 'area' => 'Receipts'],
    ],
    'Inventory' => [
        ['label' => 'Stock In', 'url' => '/?area=Stock+In', 'icon' => 'Stock In', 'area' => 'Stock In'],
        ['label' => 'Stock Out', 'url' => '/?area=Stock+Out', 'icon' => 'Stock Out', 'area' => 'Stock Out'],
        ['label' => '3-Stage Stock', 'url' => route('erp.stock.index'), 'icon' => 'Stock In', 'route' => 'erp.stock.*', 'ops' => true],
    ],
    'Production & QC' => [
 ['label'=>'Production Plans','url'=>'/?area=Production+Plans','icon'=>'Foundry','area'=>'Production Plans'],
        ['label' => 'Foundry', 'url' => '/?area=Foundry', 'icon' => 'Foundry', 'area' => 'Foundry'],
        ['label' => 'Machining', 'url' => '/?area=Machining', 'icon' => 'Machining', 'area' => 'Machining'],
        ['label' => 'Heats & Job Cards', 'url' => route('erp.production.index'), 'icon' => 'Foundry', 'route' => 'erp.production.*', 'ops' => true],
        ['label' => 'Quality', 'url' => '/?area=Quality', 'icon' => 'Quality', 'area' => 'Quality'],
        ['label' => 'Rejections (QC 09)', 'url' => route('erp.quality.index'), 'icon' => 'Quality', 'route' => 'erp.quality.*', 'ops' => true],
        ['label' => 'Maintenance', 'url' => '/?area=Maintenance', 'icon' => 'Maintenance', 'area' => 'Maintenance'],
    ],
    'Fulfilment' => [
        ['label' => 'Dispatch', 'url' => '/?area=Dispatch', 'icon' => 'Dispatch', 'area' => 'Dispatch'],
        ['label' => 'Returns', 'url' => '/?area=Returns', 'icon' => 'Returns', 'area' => 'Returns'],
        ['label' => 'Complaints', 'url' => '/?area=Complaints', 'icon' => 'Complaints', 'area' => 'Complaints'],
    ],
    'HR & Accounts' => [
        ['label' => 'Leave', 'url' => '/?area=Leave', 'icon' => 'Leave', 'area' => 'Leave'],
        ['label' => 'Accounts', 'url' => '/?area=Accounts', 'icon' => 'Accounts', 'area' => 'Accounts'],
    ],
    'Administration' => [
        ['label' => 'Source reports', 'url' => route('sources.index'), 'icon' => 'Receipts', 'route' => 'sources.*', 'admin' => true],
        ['label' => 'Team', 'url' => '/?area=Team', 'icon' => 'Team', 'admin' => true, 'active' => ($area ?? '') === 'Team'],
        ['label' => 'Analytics', 'url' => route('erp.analytics.index'), 'icon' => 'Overview', 'route' => 'erp.analytics.*', 'ops' => true],
        ['label' => 'Export All (ZIP)', 'url' => '/export?area=Overview&format=zip', 'icon' => 'Receipts', 'ops' => true],
        ['label' => 'Plants & Depts', 'url' => route('erp.plants.index'), 'icon' => 'Foundry', 'route' => ['erp.plants.*', 'erp.departments.*'], 'admin' => true],
        ['label' => 'Roles & Settings', 'url' => route('erp.roles.index'), 'icon' => 'Maintenance', 'route' => ['erp.roles.*', 'erp.settings.*'], 'admin' => true],
        ['label' => 'Audit Logs', 'url' => route('erp.audit.index'), 'icon' => 'Quality', 'route' => 'erp.audit.*', 'admin' => true],
    ],
];
$isOps = in_array($u->role, ['Admin', 'Operations'], true);
@endphp
@foreach($groups as $group => $items)
@php
$visible = array_filter($items, function ($item) use ($u, $isOps) {
    if (! empty($item['admin'])) {
        return $u->role === 'Admin';
    }
    if (! empty($item['ops'])) {
        return $isOps;
    }
    if (! empty($item['area'])) {
        return $u->permits($item['area']);
    }
    return true;
});
@endphp
@if($visible)
@if($group !== 'Workspace')<h3>{{ $group }}</h3>@endif
@foreach($visible as $item)
@php
$isCurrent = $item['active']
    ?? (isset($item['area']) && ($area ?? '') === $item['area'])
    ?? false;
if (! $isCurrent && isset($item['route'])) {
    $isCurrent = request()->routeIs(...(array) $item['route']);
}
@endphp
<a title="{{ $item['label'] }}" aria-label="{{ $item['label'] }}" href="{{ $item['url'] }}" @if($isCurrent) aria-current="page" @endif>@include('plant-icon', ['icon' => $item['icon']]){{ $item['label'] }}</a>
@endforeach
@endif
@endforeach
