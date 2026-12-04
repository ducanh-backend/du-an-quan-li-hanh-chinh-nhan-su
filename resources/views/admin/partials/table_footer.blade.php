@php
    $actionUrl = $action ?? url()->current();
    $defaultPerPage = (int) ($defaultPerPage ?? 10);
@endphp

<div class="erp-table-footer">
    <div>
        <form action="{{ $actionUrl }}" method="GET" class="d-inline">
            @foreach(request()->except(['per_page', 'page']) as $key => $val)
                @if(!is_array($val))
                    <input type="hidden" name="{{ $key }}" value="{{ $val }}">
                @endif
            @endforeach
            <select name="per_page" class="erp-per-page-select" onchange="this.form.submit()">
                @foreach([10, 20, 50] as $size)
                    <option value="{{ $size }}" {{ (int) request('per_page', $defaultPerPage) === $size ? 'selected' : '' }}>
                        {{ $size }} / trang
                    </option>
                @endforeach
            </select>
        </form>
    </div>

    <div class="erp-pagination-wrap">
        <span>Tổng {{ $paginator->total() }} bản ghi</span>
        @if($paginator->hasPages())
            {{ $paginator->links() }}
        @else
            <div class="d-flex align-items-center gap-1">
                <span class="text-muted px-1">&lt;</span>
                <span class="erp-page-number">1</span>
                <span class="text-muted px-1">&gt;</span>
            </div>
        @endif
    </div>
</div>
