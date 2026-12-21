<table class="table">
    <thead><tr><th>Customer</th><th>Category</th><th>Account</th><th>Public page</th><th></th></tr></thead>
    <tbody>
    @forelse($customers as $customer)
        @php($page = $customer->pages->firstWhere('category', $customer->category))
        <tr>
            <td><a href="{{ route('admin.customers.show', $customer) }}">{{ $customer->name }}</a><br><span class="muted">{{ $customer->email }}</span></td>
            <td><span class="badge">{{ $customer->category === 'cafe' ? 'Café' : 'Personal' }}</span></td>
            <td>{{ ucfirst($customer->status) }}<br>@include('admin.customers.verification')</td>
            <td>
                @if($customer->isActive() && $page?->published)
                    <a href="{{ $page->publicUrl() }}" target="_blank" rel="noopener">{{ $page->display_name }} ↗</a>
                @else
                    <span class="muted">{{ !$customer->isActive() ? 'Offline' : ($page ? 'Private' : 'Not set up') }}</span>
                @endif
            </td>
            <td><a href="{{ route('admin.customers.show', $customer) }}">Details →</a></td>
        </tr>
    @empty
        <tr><td colspan="5" class="muted">No customers found.</td></tr>
    @endforelse
    </tbody>
</table>
