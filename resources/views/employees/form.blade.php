@extends('layouts.app')

@section('title', $employee ? 'Edit employee' : 'Add employee')

@section('content')
    <section class="page-heading">
        <div>
            <p class="eyebrow">PEOPLE &amp; ORGANIZATION</p>
            <h1>{{ $employee ? 'Employee profile' : 'Add employee' }}</h1>
            <p>{{ $employee ? $employee->employee_number.' · Update staff details.' : 'The employee ID is assigned when the profile is saved.' }}</p>
        </div>
        <a class="button button-secondary" href="{{ route('employees.index') }}">← Employees</a>
    </section>

    @if (session('status'))
        <div class="notice notice-success" role="status">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            <span class="notice-title">Please review the employee details.</span>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <section class="panel form-panel employee-form-panel">
        <div class="panel-heading">
            <div><span class="panel-kicker">PROFILE DETAILS</span><h2>Employee information</h2></div>
        </div>
        <form method="POST" action="{{ $employee ? route('employees.update', $employee) : route('employees.store') }}" class="product-form">
            @csrf
            @if ($employee)
                @method('PUT')
            @endif
            <div class="form-grid">
                <label><span>First name</span><input name="first_name" value="{{ old('first_name', $employee?->first_name) }}" maxlength="100" required></label>
                <label><span>Middle name <small class="optional">(optional)</small></span><input name="middle_name" value="{{ old('middle_name', $employee?->middle_name) }}" maxlength="100"></label>
                <label><span>Last name</span><input name="last_name" value="{{ old('last_name', $employee?->last_name) }}" maxlength="100" required></label>
                <label><span>Email</span><input name="email" type="email" value="{{ old('email', $employee?->email) }}" maxlength="254"></label>
                <label>Linked user account
                    <select name="user_id">
                        <option value="">No account linked</option>
                        @foreach ($userAccounts as $userAccount)
                            <option value="{{ $userAccount->id }}" @selected((string) old('user_id', $employee?->user_id) === (string) $userAccount->id)>{{ $userAccount->name }} · {{ $userAccount->email }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Leave approver
                    <select name="manager_user_id">
                        <option value="">Not assigned</option>
                        @foreach ($managerUsers as $managerUser)
                            <option value="{{ $managerUser->id }}" @selected((string) old('manager_user_id', $employee?->manager_user_id) === (string) $managerUser->id)>{{ $managerUser->name }} · {{ $managerUser->email }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Phone<input name="phone" type="tel" value="{{ old('phone', $employee?->phone) }}" maxlength="40"></label>
                <label>Date hired<input name="hired_at" type="date" value="{{ old('hired_at', $employee?->hired_at?->format('Y-m-d')) }}"></label>
                <label>Department
                    <select name="department_id">
                        <option value="">Unassigned</option>
                        @foreach ($departments as $department)
                            <option value="{{ $department->id }}" @selected((string) old('department_id', $employee?->department_id) === (string) $department->id)>{{ $department->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Position
                    <select name="position_id">
                        <option value="">Unassigned</option>
                        @foreach ($positions as $position)
                            <option value="{{ $position->id }}" @selected((string) old('position_id', $employee?->position_id) === (string) $position->id)>{{ $position->title }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Employment type
                    <select name="employment_type" required>
                        @foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'contract' => 'Contract', 'temporary' => 'Temporary'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('employment_type', $employee?->employment_type ?? 'full_time') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Employment status
                    <select name="status" required>
                        @foreach (['active' => 'Active', 'on_leave' => 'On leave', 'terminated' => 'Terminated'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $employee?->status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                @if ($canManageSalary)
                    <label>Basic salary (₱ / month)<input name="basic_salary" type="number" step="0.01" min="0" value="{{ old('basic_salary', $employee?->basic_salary ?? '0.00') }}" required></label>
                    <label>Service fee per completed repair (₱, optional)<input name="service_fee_per_completed_repair" type="number" step="0.01" min="0" value="{{ old('service_fee_per_completed_repair', $employee?->service_fee_per_completed_repair) }}"></label>
                @endif
            </div>
            <label class="full-field">Home address<textarea name="address" rows="2" maxlength="2000">{{ old('address', $employee?->address) }}</textarea></label>
            <div class="form-grid">
                <label>Emergency contact name<input name="emergency_contact_name" value="{{ old('emergency_contact_name', $employee?->emergency_contact_name) }}" maxlength="255"></label>
                <label>Emergency contact phone<input name="emergency_contact_phone" type="tel" value="{{ old('emergency_contact_phone', $employee?->emergency_contact_phone) }}" maxlength="40"></label>
            </div>
            <div class="full-field">
                <strong>Weekly work schedule</strong>
                <p class="panel-footnote">Leave requests count only scheduled days, excluding dates in the configured company holiday calendar.</p>
                <div class="table-scroll">
                    <table class="data-table employee-schedule-table">
                        <thead><tr><th>Workday</th><th>Start</th><th>End</th><th>Break (minutes)</th></tr></thead>
                        <tbody>
                            @foreach ([1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'] as $weekday => $dayLabel)
                                @php($schedule = $workSchedulesByWeekday->get($weekday))
                                <tr>
                                    <td>
                                        <input type="hidden" name="work_schedules[{{ $weekday }}][weekday]" value="{{ $weekday }}">
                                        <label class="checkbox-row"><input type="checkbox" name="work_schedules[{{ $weekday }}][enabled]" value="1" @checked(old("work_schedules.$weekday.enabled", $schedule !== null))>{{ $dayLabel }}</label>
                                    </td>
                                    <td><input type="time" name="work_schedules[{{ $weekday }}][starts_at]" value="{{ old("work_schedules.$weekday.starts_at", $schedule?->starts_at ? substr($schedule->starts_at, 0, 5) : '09:00') }}" aria-label="{{ $dayLabel }} start time"></td>
                                    <td><input type="time" name="work_schedules[{{ $weekday }}][ends_at]" value="{{ old("work_schedules.$weekday.ends_at", $schedule?->ends_at ? substr($schedule->ends_at, 0, 5) : '17:00') }}" aria-label="{{ $dayLabel }} end time"></td>
                                    <td><input type="number" name="work_schedules[{{ $weekday }}][break_minutes]" value="{{ old("work_schedules.$weekday.break_minutes", $schedule?->break_minutes ?? 60) }}" min="0" max="1440" aria-label="{{ $dayLabel }} break minutes"></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <button class="button button-primary" type="submit">{{ $employee ? 'Save profile' : 'Create employee profile' }}</button>
        </form>
    </section>
@endsection
