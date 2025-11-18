@php
    $cid = fn($c) => "company-{$c}";
    $bid = fn($c,$b) => "branch-{$c}-{$b}";
    $gid = fn($c,$b,$g) => "device-group-{$c}-{$b}-" . ($g ?? 'ungrouped');

    $companyItems = ($companies instanceof \Illuminate\Pagination\AbstractPaginator)
        ? $companies->items()
        : ($companies ?? []);
    
    // Check if first item is ungrouped entry
    $firstItem = !empty($companyItems) ? reset($companyItems) : null;
    $isUngroupedFirst = $firstItem && isset($firstItem['id']) && $firstItem['id'] === 'ungrouped';
@endphp

{{-- RTL/LTR-aware indentation only (no visual changes otherwise) --}}
<style>
    .indent-lvl1 { margin-inline-start: 0; }
    .indent-lvl2 { margin-inline-start: .75rem; }  /* ≈ m-2 */
    .indent-lvl3 { margin-inline-start: 1.25rem; }
    .indent-lvl4 { margin-inline-start: 1.75rem; }
</style>

{{-- UNGROUPED ENTRY (top-level, before companies) --}}
@if ($isUngroupedFirst)
    @php
        $ungroupedId = $firstItem['id'] ?? 'ungrouped';
        $ungroupedTitle = $firstItem['title'] ?? trans('front.ungrouped');
        $ungroupedOpen = (bool)($firstItem['open'] ?? false);
        $ungroupedCount = (int)($firstItem['count'] ?? 0);
        $ungroupedAct = (bool)($firstItem['active'] ?? false);
        $ungroupedItems = $firstItem['items'] ?? null;
    @endphp
    
    <div class="group indent-lvl1" data-toggle="multiCheckbox">
        <div class="group-heading">
            <div class="checkbox">
                {!! Form::checkbox(null, $ungroupedId, $ungroupedAct, ['data-toggle' => 'checkbox']) !!}
                <label></label>
            </div>

            <div class="group-title {{ $ungroupedOpen ? '' : 'collapsed' }}"
                 data-toggle="collapse"
                 data-target="#{{ $cid($ungroupedId) }}"
                 data-parent="#objects_tab"
                 aria-expanded="{{ $ungroupedOpen ? 'true' : 'false' }}"
                 aria-controls="{{ $cid($ungroupedId) }}">
                {{ $ungroupedTitle }} <span class="count">{{ $ungroupedCount }}</span>
            </div>

            <div class="btn-group"></div>
        </div>

        <div id="{{ $cid($ungroupedId) }}"
             class="group-collapse collapse {{ $ungroupedOpen ? 'in' : '' }}"
             data-id="{{ $ungroupedId }}"
             role="tabpanel"
             aria-expanded="{{ $ungroupedOpen ? 'true' : 'false' }}">
            <div class="group-body">
                @if ($ungroupedOpen && $ungroupedItems)
                    {{-- ITEMS (direct display, no branches/groups) --}}
                    <div class="indent-lvl2">
                        @include('front::Objects.items', ['items' => $ungroupedItems])
                    </div>
                @endif
            </div>
        </div>
    </div>
@endif

@forelse ($companyItems as $company)
    @php
        $companyId    = $company['id']    ?? null;
        $companyTitle = $company['title'] ?? '';
        $companyOpen  = (bool)($company['open'] ?? false);
        $companyCount = (int) ($company['count'] ?? 0);
        $companyAct   = (bool)($company['active'] ?? false);
        $branches     = $company['branches'] ?? [];
    @endphp
    {{-- Skip ungrouped entry as it's already displayed above --}}
    @if ($companyId === 'ungrouped')
        @continue
    @endif
    @continue(!$companyId)

    {{-- COMPANY --}}
    <div class="group indent-lvl1" data-toggle="multiCheckbox">
        <div class="group-heading">
            <div class="checkbox">
                {!! Form::checkbox(null, $companyId, $companyAct, ['data-toggle' => 'checkbox']) !!}
                <label></label>
            </div>

            <div class="group-title {{ $companyOpen ? '' : 'collapsed' }}"
                 data-toggle="collapse"
                 data-target="#{{ $cid($companyId) }}"
                 data-parent="#objects_tab"
                 aria-expanded="{{ $companyOpen ? 'true' : 'false' }}"
                 aria-controls="{{ $cid($companyId) }}">
                {{ $companyTitle }} <span class="count">{{ $companyCount }}</span>
            </div>

            <div class="btn-group"></div>
        </div>

        <div id="{{ $cid($companyId) }}"
             class="group-collapse collapse {{ $companyOpen ? 'in' : '' }}"
             data-id="{{ $companyId }}"
             role="tabpanel"
             aria-expanded="{{ $companyOpen ? 'true' : 'false' }}">
            <div class="group-body">

                @if ($companyOpen)
                    @forelse ($branches as $branch)
                        @php
                            $branchId    = $branch['id']    ?? null;
                            $branchTitle = $branch['title'] ?? '';
                            $branchOpen  = (bool)($branch['open'] ?? false);
                            $branchCount = (int) ($branch['count'] ?? 0);
                            $branchAct   = (bool)($branch['active'] ?? false);
                            $groups      = $branch['groups'] ?? [];
                        @endphp
                        @continue(!$branchId)

                        {{-- BRANCH (shift right) --}}
                        <div class="group indent-lvl2" data-toggle="multiCheckbox">
                            <div class="group-heading">
                                <div class="checkbox">
                                    {!! Form::checkbox(null, $branchId, $branchAct, ['data-toggle' => 'checkbox']) !!}
                                    <label></label>
                                </div>

                                <div class="group-title {{ $branchOpen ? '' : 'collapsed' }}"
                                     data-toggle="collapse"
                                     data-target="#{{ $bid($companyId,$branchId) }}"
                                     data-parent="#objects_tab"
                                     aria-expanded="{{ $branchOpen ? 'true' : 'false' }}"
                                     aria-controls="{{ $bid($companyId,$branchId) }}">
                                    {{ $branchTitle }} <span class="count">{{ $branchCount }}</span>
                                </div>

                                <div class="btn-group"></div>
                            </div>

                            <div id="{{ $bid($companyId,$branchId) }}"
                                 class="group-collapse collapse {{ $branchOpen ? 'in' : '' }}"
                                 data-id="{{ $branchId }}"
                                 role="tabpanel"
                                 aria-expanded="{{ $branchOpen ? 'true' : 'false' }}">
                                <div class="group-body">

                                    @if ($branchOpen)
                                        @forelse ($groups as $group)
                                            @php
                                                $groupId    = $group['id']    ?? null;
                                                $groupTitle = $group['title'] ?? '';
                                                $groupOpen  = (bool)($group['open'] ?? false);
                                                $groupCount = (int) ($group['count'] ?? 0);
                                                $groupAct   = (bool)($group['active'] ?? false);
                                                $groupNext  = $group['next'] ?? null;
                                                $groupItems = $group['items'] ?? null;
                                                $isUngrouped = ($groupId === null);
                                            @endphp
                                            {{-- Allow null group_id for ungrouped vehicles --}}
                                            @if (!$isUngrouped && !$groupId)
                                                @continue
                                            @endif

                                            {{-- GROUP (shift further right) --}}
                                            <div class="group indent-lvl3" data-toggle="multiCheckbox">
                                                <div class="group-heading">
                                                    <div class="checkbox">
                                                        {!! Form::checkbox(null, $groupId, $groupAct, ['data-toggle' => 'checkbox']) !!}
                                                        <label></label>
                                                    </div>

                                                    <div class="group-title {{ $groupOpen ? '' : 'collapsed' }}"
                                                         data-toggle="collapse"
                                                         data-target="#{{ $gid($companyId,$branchId,$groupId ?? 'ungrouped') }}"
                                                         data-parent="#objects_tab"
                                                         aria-expanded="{{ $groupOpen ? 'true' : 'false' }}"
                                                         aria-controls="{{ $gid($companyId,$branchId,$groupId ?? 'ungrouped') }}">
                                                        {{ $groupTitle }} <span class="count">{{ $groupCount }}</span>
                                                    </div>

                                                    <div class="btn-group">
                                                        @if ($isUngrouped)
                                                            {{-- No options for ungrouped vehicles --}}
                                                        @elseif ($groupId)
                                                            <i class="btn icon options"
                                                               data-url="{{ route('devices_groups.edit', $groupId) }}"
                                                               data-modal="devices_groups_edit"></i>
                                                        @else
                                                            <i class="btn icon options"
                                                               data-url="{{ route('devices_groups.create') }}"
                                                               data-modal="devices_groups_create"></i>
                                                        @endif
                                                    </div>
                                                </div>

                                                <div id="{{ $gid($companyId,$branchId,$groupId ?? 'ungrouped') }}"
                                                     class="group-collapse collapse {{ $groupOpen ? 'in' : '' }}"
                                                     data-id="{{ $groupId ?? 'ungrouped' }}"
                                                     role="tabpanel"
                                                     aria-expanded="{{ $groupOpen ? 'true' : 'false' }}">
                                                    <div class="group-body">
                                                        @if ($groupOpen)
                                                            {{-- ITEMS (deepest shift) --}}
                                                            <div class="indent-lvl4">
                                                                @include('front::Objects.items', ['items' => $groupItems])
                                                            </div>
                                                        @else
                                                            @if (!empty($groupNext))
                                                                <div data-toggle="scroll"
                                                                     data-parent=".tab-pane-body"
                                                                     data-url="{{ $groupNext }}"></div>
                                                            @endif
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        @empty
                                            <p class="no-results">{!! trans('front.no_devices') !!}</p>
                                        @endforelse
                                    @endif

                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="no-results">{!! trans('front.no_devices') !!}</p>
                    @endforelse
                @endif

            </div>
        </div>
    </div>
@empty
    <p class="no-results">{!! trans('front.no_devices') !!}</p>
@endforelse

@if ($companies instanceof \Illuminate\Pagination\AbstractPaginator && $companies->nextPageUrl())
    <div data-toggle="scroll" data-parent=".tab-pane-body" data-url="{{ $companies->nextPageUrl() }}"></div>
@endif
