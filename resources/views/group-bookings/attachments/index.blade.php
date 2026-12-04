@extends('layouts.app')

@section('title', 'Manage Attachment')
@section('page', 'group-bookings')

@section('content')
  <div class="page-header d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb mb-1">
          <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Home</a></li>
          <li class="breadcrumb-item"><a href="{{ route('group-bookings.index') }}">Confirm Group Bookings</a></li>
          <li class="breadcrumb-item active">Manage Attachment</li>
        </ol>
      </nav>
      <h1 class="page-title">Manage Attachment</h1>
      <p class="page-subtitle mb-0">
        {{ $enquiry->block_id ?: ($enquiry->client ?: 'Group booking') }}
        @if ($enquiry->hotel?->name)
          · {{ $enquiry->hotel->name }}
        @endif
      </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
      <a href="{{ route('group-bookings.attachments.create', $enquiry) }}" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg"></i> Add</a>
      <a href="{{ route('group-bookings.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Back</a>
    </div>
  </div>

  <div class="card">
    <div class="table-toolbar">
      <form method="GET" action="{{ route('group-bookings.attachments.index', $enquiry) }}" class="enquiry-filters">
        <div class="enquiry-filters-grid">
          <div class="enquiry-filter-field">
            <label for="attachment_q" class="enquiry-filter-label">Search</label>
            <div class="input-group input-group-sm search-input">
              <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
              <input
                type="search"
                name="q"
                id="attachment_q"
                class="form-control form-control-sm border-start-0"
                placeholder="Title, feedback, or file"
                value="{{ request('q') }}"
              >
            </div>
          </div>
          <div class="enquiry-filter-field">
            <label for="attachment_from" class="enquiry-filter-label">Start date</label>
            <div class="date-placeholder-wrap">
              <input type="date" name="date_from" id="attachment_from" class="form-control form-control-sm" value="{{ request('date_from') }}" title="Start date">
              <span class="date-placeholder" aria-hidden="true">DD/MM/YYYY</span>
            </div>
          </div>
          <div class="enquiry-filter-field">
            <label for="attachment_to" class="enquiry-filter-label">End date</label>
            <div class="date-placeholder-wrap">
              <input type="date" name="date_to" id="attachment_to" class="form-control form-control-sm" value="{{ request('date_to') }}" title="End date" @if (request('date_from')) min="{{ request('date_from') }}" @endif>
              <span class="date-placeholder" aria-hidden="true">DD/MM/YYYY</span>
            </div>
          </div>
          <div class="enquiry-filter-actions">
            <button type="submit" class="btn btn-outline-secondary btn-sm"><i class="bi bi-funnel"></i> Filter</button>
            @if (request()->hasAny(['q', 'date_from', 'date_to']))
              <a href="{{ route('group-bookings.attachments.index', $enquiry) }}" class="btn btn-outline-danger btn-sm">
                <i class="bi bi-x-circle"></i> Clear
              </a>
            @endif
          </div>
        </div>
      </form>
    </div>
    <div class="table-wrapper">
      <table class="table table-hover mb-0 align-middle">
        <thead>
          <tr>
            <th>Title</th>
            <th>Feedback</th>
            <th>Date</th>
            <th>Attachment</th>
            <th class="text-end">Actions</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($attachments as $attachment)
            <tr>
              <td class="fw-semibold">{{ filled($attachment->title) ? $attachment->title : '—' }}</td>
              <td style="max-width:320px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $attachment->feedback }}">{{ filled($attachment->feedback) ? $attachment->feedback : '—' }}</td>
              <td class="text-nowrap">{{ $attachment->attachment_date?->format('d M Y') ?? '—' }}</td>
              <td class="text-nowrap">
                @if ($attachment->hasFile())
                  <a href="{{ $attachment->fileUrl($enquiry) }}" target="_blank" rel="noopener">
                    <i class="bi bi-paperclip"></i> {{ $attachment->original_name ?: 'Attachment' }}
                  </a>
                @else
                  —
                @endif
              </td>
              <td class="text-end text-nowrap">
                <a href="{{ route('group-bookings.attachments.edit', [$enquiry, $attachment]) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                  <i class="bi bi-pencil"></i>
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="5" class="text-center text-secondary py-5">
                <div class="mb-2"><i class="bi bi-paperclip fs-3"></i></div>
                @if (request()->hasAny(['q', 'date_from', 'date_to']))
                  <div>No attachments match this filter.</div>
                @else
                  <div>No attachments yet.</div>
                  <a href="{{ route('group-bookings.attachments.create', $enquiry) }}" class="btn btn-accent btn-sm mt-2">
                    <i class="bi bi-plus-lg"></i> Add
                  </a>
                @endif
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination-footer', ['paginator' => $attachments])
  </div>
@endsection
