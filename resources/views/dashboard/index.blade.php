@extends('layouts.app')

@section('title', 'Dashboard')
@section('page', 'dashboard')

@section('content')
  <div class="dash-hero">
    <div>
      <h1 class="page-title">Welcome back, {{ auth()->user()->name }}</h1>
      <p class="page-subtitle">
        @if (! empty($currentHotel))
          Working in <strong>{{ $currentHotel->name }}</strong>.
        @else
          Viewing <strong>all hotels</strong>.
        @endif
      </p>
    </div>
    <div class="dash-today">
      <a href="{{ route('arrivals.index') }}" class="dash-today-item">
        <span class="dash-today-value">{{ number_format($stats['arrivalsToday']) }}</span>
        <span class="dash-today-label">Arrivals today <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i></span>
      </a>
      <a href="{{ route('departures.index') }}" class="dash-today-item">
        <span class="dash-today-value">{{ number_format($stats['departuresToday']) }}</span>
        <span class="dash-today-label">Departures today <i class="bi bi-box-arrow-right" aria-hidden="true"></i></span>
      </a>
    </div>
    {{--
    <div class="d-flex gap-2 flex-wrap">
      @if (! empty($currentHotel))
        <form method="POST" action="{{ route('hotel-context.clear') }}" class="m-0">
          @csrf
          <button type="submit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-building"></i> All hotels
          </button>
        </form>
      @elseif (! empty($allocatedHotels) && $allocatedHotels->isNotEmpty())
        <div class="dropdown">
          <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-building"></i> Filter by hotel
          </button>
          <ul class="dropdown-menu">
            @foreach ($allocatedHotels as $hotel)
              <li>
                <form method="POST" action="{{ route('hotel-context.switch') }}">
                  @csrf
                  <input type="hidden" name="hotel_id" value="{{ $hotel->id }}">
                  <button type="submit" class="dropdown-item">{{ $hotel->name }}</button>
                </form>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
      <a href="{{ route('arrivals.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-box-arrow-in-right"></i> Arrivals</a>
      <a href="{{ route('group-bookings.create') }}" class="btn btn-accent btn-sm"><i class="bi bi-plus-lg"></i> New booking</a>
    </div>
    --}}
  </div>

  <div class="dash-stats">
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-cash-stack" aria-hidden="true"></i> Revenue YTD</div>
      <div class="stat-card-value">£{{ number_format($stats['revenueYtd'], 0) }}</div>
      <div class="stat-card-meta"><a href="{{ route('revenue.index') }}">Revenue report</a></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-calendar-check" aria-hidden="true"></i> Confirmed groups</div>
      <div class="stat-card-value">{{ number_format($stats['activeGroups']) }}</div>
      <div class="stat-card-meta"><a href="{{ route('group-bookings.index', ['date_from' => '', 'date_to' => '']) }}">View bookings</a></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-chat-square-text" aria-hidden="true"></i> Open enquiries</div>
      <div class="stat-card-value">{{ number_format($stats['openEnquiries']) }}</div>
      <div class="stat-card-meta"><a href="{{ route('enquiries.index') }}">View enquiries</a></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-building" aria-hidden="true"></i> Hotels</div>
      <div class="stat-card-value">{{ number_format($stats['hotels']) }}</div>
      <div class="stat-card-meta"><a href="{{ route('hotels.index') }}">View hotels</a></div>
    </div>
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-briefcase" aria-hidden="true"></i> Companies</div>
      <div class="stat-card-value">{{ number_format($stats['companies']) }}</div>
      <div class="stat-card-meta"><a href="{{ route('companies.index') }}">View companies</a></div>
    </div>
    @if (auth()->user()?->hasRole('Administrator'))
    <div class="stat-card">
      <div class="stat-card-label"><i class="bi bi-people" aria-hidden="true"></i> Users</div>
      <div class="stat-card-value">{{ number_format($stats['users']) }}</div>
      <div class="stat-card-meta">
        @can('viewAny', App\Models\User::class)
          <a href="{{ route('users.index') }}">View users</a>
        @else
          Users
        @endcan
      </div>
    </div>
    @endif
  </div>

  @include('dashboard.partials.charts')

  <div class="card mb-4">
    <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
      <h2 class="h5 fw-semibold mb-0">Upcoming arrivals</h2>
      <!-- <a href="{{ route('calendar.index') }}" class="btn btn-sm btn-outline-secondary">Calendar</a> -->
    </div>
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Ref</th>
            <th>Group</th>
            <th>Hotel</th>
            <th>Travel agency</th>
            <th>Arrival</th>
            <th class="text-center">Rooms</th>
            <th class="text-center">Pax</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($upcomingArrivals as $booking)
            <tr>
              <td><code>{{ $booking->ref ?: '—' }}</code></td>
              <td class="fw-semibold">{{ $booking->group_name }}</td>
              <td>{{ $booking->hotel?->name ?? '—' }}</td>
              <td>{{ $booking->travelAgency?->name ?? '—' }}</td>
              <td>{{ $booking->check_in?->format('d M Y') ?? '—' }}</td>
              <td class="text-center">{{ $booking->rooms_per_night ?? '—' }}</td>
              <td class="text-center">{{ $booking->total_pax ?? '—' }}</td>
              <td class="text-end">
                @can('view', $booking)
                  <a href="{{ route('enquiries.show', $booking) }}" class="btn btn-sm btn-outline-secondary" title="View">
                    <i class="bi bi-eye"></i>
                  </a>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-secondary py-4">No upcoming arrivals.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>

  <div class="card">
    <div class="card-header bg-transparent border-bottom d-flex justify-content-between align-items-center py-3 px-4">
      <h2 class="h5 fw-semibold mb-0">Upcoming departures</h2>
      <!-- <a href="{{ route('departures.index') }}" class="btn btn-sm btn-outline-secondary">Departures</a> -->
    </div>
    <div class="table-wrapper">
      <table class="table table-hover mb-0">
        <thead>
          <tr>
            <th>Ref</th>
            <th>Group</th>
            <th>Hotel</th>
            <th>Travel agency</th>
            <th>Departure</th>
            <th class="text-center">Rooms</th>
            <th class="text-center">Pax</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($upcomingDepartures as $booking)
            <tr>
              <td><code>{{ $booking->ref ?: '—' }}</code></td>
              <td class="fw-semibold">{{ $booking->group_name }}</td>
              <td>{{ $booking->hotel?->name ?? '—' }}</td>
              <td>{{ $booking->travelAgency?->name ?? '—' }}</td>
              <td>{{ $booking->check_out?->format('d M Y') ?? '—' }}</td>
              <td class="text-center">{{ $booking->rooms_per_night ?? '—' }}</td>
              <td class="text-center">{{ $booking->total_pax ?? '—' }}</td>
              <td class="text-end">
                @can('view', $booking)
                  <a href="{{ route('enquiries.show', $booking) }}" class="btn btn-sm btn-outline-secondary" title="View">
                    <i class="bi bi-eye"></i>
                  </a>
                @endcan
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" class="text-center text-secondary py-4">No upcoming departures.</td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
