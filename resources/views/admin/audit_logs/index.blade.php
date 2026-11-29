@extends('layouts.admin')

@section('title', 'Audit Logs')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h4 mb-0">Audit Logs</h1>

        <form id="audit_log_filter_form" method="GET" action="{{ route('admin.audit_logs.index') }}"
              class="d-flex flex-wrap align-items-center gap-2 m-0"
              data-live-search data-live-target="#audit_log_results">
            <input type="search" name="q" value="{{ $filters['q'] }}" maxlength="100" autocomplete="off"
                   placeholder="Search..." aria-label="Search audit logs" class="form-control" style="width: 16rem;">

            <x-dropdown label="Filter" button-class="btn btn-outline-secondary dropdown-toggle"
                        menu-class="p-3" menu-width="16rem" auto-close="outside">
                <div class="mb-2">
                    <label for="filter_date_from" class="form-label small mb-1">Date from</label>
                    <input type="date" id="filter_date_from" name="date_from"
                           value="{{ $filters['date_from'] }}" class="form-control form-control-sm">
                </div>

                <div class="mb-2">
                    <label for="filter_date_to" class="form-label small mb-1">Date to</label>
                    <input type="date" id="filter_date_to" name="date_to"
                           value="{{ $filters['date_to'] }}" class="form-control form-control-sm">
                </div>

                <div class="mb-3">
                    <label for="filter_target_table" class="form-label small mb-1">Target table</label>
                    <select id="filter_target_table" name="target_table" class="form-select form-select-sm">
                        <option value="">All tables</option>
                        @foreach ($target_tables as $table)
                            <option value="{{ $table }}" @selected($filters['target_table'] === $table)>{{ $table }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="d-flex justify-content-between align-items-center">
                    {{-- Full reload ang reset para malinis din ang date inputs. --}}
                    <a href="{{ route('admin.audit_logs.index') }}" class="btn btn-sm btn-link p-0">Reset</a>
                    <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                </div>
            </x-dropdown>
        </form>
    </div>

    <div id="audit_log_results" aria-live="polite">
        @include('admin.audit_logs._results')
    </div>
@endsection