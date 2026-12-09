@extends('layouts.app')

@section('title', 'User administration')

@section('content')
    <div class="user-admin-page">
        <section class="page-heading">
            <div>
                <p class="eyebrow">ACCESS CONTROL</p>
                <h1>User administration</h1>
                <p>Create accounts, assign existing roles, and manage account access.</p>
            </div>
        </section>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice notice-error" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="inventory-stats user-admin-stats" aria-label="Account overview">
            <div><span>Active accounts</span><strong>{{ number_format($activeUserCount) }}</strong></div>
            <div><span>Active administrators</span><strong>{{ number_format($administratorCount) }}</strong></div>
            <div><span>Available roles</span><strong>{{ number_format($roles->count()) }}</strong></div>
        </section>

        <section class="panel user-create-panel">
            <div class="user-admin-list-heading">
                <div>
                    <span class="panel-kicker">NEW ACCOUNT</span>
                    <h2>Create account</h2>
                    <p>Passwords must be at least 12 characters and include letters and numbers.</p>
                </div>
            </div>
            <form class="user-create-form" method="POST" action="{{ route('admin.users.store') }}">
                @csrf
                <div class="form-grid">
                    <label>Name
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="255" autocomplete="name">
                    </label>
                    <label>Email
                        <input type="email" name="email" value="{{ old('email') }}" required maxlength="254" autocomplete="email">
                    </label>
                    <label>Password
                        <input type="password" name="password" required autocomplete="new-password">
                    </label>
                    <label>Confirm password
                        <input type="password" name="password_confirmation" required autocomplete="new-password">
                    </label>
                </div>
                <fieldset class="role-options">
                    <legend>Assign role(s)</legend>
                    @foreach ($roles as $role)
                        <label><input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked(in_array($role->id, old('role_ids', [])))> {{ $role->label }}</label>
                    @endforeach
                </fieldset>
                <button class="button button-primary" type="submit">Create account</button>
            </form>
        </section>

        <section class="panel user-admin-panel">
            <div class="user-admin-list-heading">
                <div>
                    <span class="panel-kicker">ACCOUNT DIRECTORY</span>
                    <h2>Manage accounts</h2>
                    <p>At least one active administrator must remain enabled.</p>
                </div>
                <span class="user-admin-count">{{ number_format($users->total()) }} accounts</span>
            </div>

            <form class="user-admin-search" method="GET" action="{{ route('admin.users.index') }}">
                <label class="search-control">
                    <span aria-hidden="true">⌕</span>
                    <input type="search" name="search" value="{{ $search }}" placeholder="Search name or email" aria-label="Search accounts">
                </label>
                <button class="button button-secondary" type="submit">Search</button>
                @if ($search !== '')
                    <a class="filter-reset" href="{{ route('admin.users.index') }}">Reset</a>
                @endif
            </form>

            <div class="user-account-list">
                @forelse ($users as $user)
                    <article class="user-account-card">
                        <form method="POST" action="{{ route('admin.users.update', $user) }}" class="user-account-form">
                            @csrf
                            @method('PUT')

                            <div class="user-account-card-heading">
                                <div>
                                    <h3>{{ $user->name }}</h3>
                                    <p>{{ $user->email }}</p>
                                </div>
                                <span class="status-badge {{ $user->is_active ? 'status-active' : 'status-inactive' }}">{{ $user->is_active ? 'Enabled' : 'Disabled' }}</span>
                            </div>

                            <div class="user-account-fields">
                                <label>Name
                                    <input type="text" name="name" value="{{ $user->name }}" required maxlength="255" autocomplete="name">
                                </label>
                                <label>Email
                                    <input type="email" name="email" value="{{ $user->email }}" required maxlength="254" autocomplete="email">
                                </label>
                            </div>

                            <div class="user-account-access">
                                <fieldset class="role-options">
                                    <legend>Assigned roles</legend>
                                    @foreach ($roles as $role)
                                        <label><input type="checkbox" name="role_ids[]" value="{{ $role->id }}" @checked($user->roles->contains('id', $role->id))> {{ $role->label }}</label>
                                    @endforeach
                                </fieldset>
                                <div class="user-account-enabled">
                                    <input type="hidden" name="is_active" value="0">
                                    <label><input type="checkbox" name="is_active" value="1" @checked($user->is_active)> Account enabled</label>
                                </div>
                            </div>

                            <details class="user-password-details">
                                <summary>Reset password <span>Optional</span></summary>
                                <p>Leave both fields empty to keep the current password.</p>
                                <div class="user-account-fields">
                                    <label>New password
                                        <input type="password" name="password" autocomplete="new-password">
                                    </label>
                                    <label>Confirm new password
                                        <input type="password" name="password_confirmation" autocomplete="new-password">
                                    </label>
                                </div>
                            </details>

                            <div class="user-account-card-footer">
                                <span>Last sign in: {{ $user->last_login_at?->format('M j, Y g:i A') ?? 'Never' }}</span>
                                <button class="button button-primary" type="submit">Save changes</button>
                            </div>
                        </form>
                    </article>
                @empty
                    <div class="empty-state compact">
                        <span aria-hidden="true">⌕</span>
                        <strong>No accounts found</strong>
                        <p>No user accounts match this search.</p>
                    </div>
                @endforelse
            </div>

            @if ($users->hasPages())
                <nav class="pagination-wrap" aria-label="User account pages">
                    @if ($users->onFirstPage())
                        <span class="page-button is-muted">Previous</span>
                    @else
                        <a class="page-button" href="{{ $users->previousPageUrl() }}">Previous</a>
                    @endif
                    <span class="page-count">Page {{ $users->currentPage() }} of {{ $users->lastPage() }}</span>
                    @if ($users->hasMorePages())
                        <a class="page-button" href="{{ $users->nextPageUrl() }}">Next</a>
                    @else
                        <span class="page-button is-muted">Next</span>
                    @endif
                </nav>
            @endif
        </section>
    </div>
@endsection
