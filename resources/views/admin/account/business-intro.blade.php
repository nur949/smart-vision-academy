@php
    $item->loadMissing('user:id,name,email,phone,role');
    $applicant = $item->user;
@endphp
<div class="card mb-3">
    <div class="card-header">
        <h3 class="card-title">{{ $item->business_name }}</h3>
        <div class="card-actions"><span class="badge {{ status_badge($item->status) }}">{{ \App\Models\BusinessApplication::STATUSES[$item->status] ?? $item->status }}</span></div>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Wants</dt>
            <dd class="col-sm-9">{{ \App\Models\BusinessApplication::TYPES[$item->type] ?? $item->type }}</dd>
            <dt class="col-sm-3">Contact phone</dt>
            <dd class="col-sm-9"><a href="tel:{{ $item->phone }}">{{ $item->phone }}</a></dd>
            <dt class="col-sm-3">Student</dt>
            <dd class="col-sm-9 text-break">
                @if ($applicant)
                    @if ($applicant->role === 'student')<a href="{{ route('admin.students.show', $applicant->id) }}">{{ $applicant->name }}</a>@else{{ $applicant->name }}@endif
                    <span class="text-secondary">{{ $applicant->phone }}{{ $applicant->email ? ', '.$applicant->email : '' }}</span>
                @else
                    <span class="text-secondary">Account removed</span>
                @endif
            </dd>
            <dt class="col-sm-3">About the business</dt>
            <dd class="col-sm-9 text-break" style="white-space:pre-line">{{ $item->details }}</dd>
            <dt class="col-sm-3">Received</dt>
            <dd class="col-sm-9">{{ dhaka_time($item->created_at) }}</dd>
        </dl>
    </div>
    <div class="card-footer">
        <div class="text-secondary small mb-2">
            @if ($item->isEmployer())
                Employer accounts are separate logins with their own mobile number. Ask the applicant to register on the employer portal with a number that is not their student login, then verify the organisation under Employers.
            @else
                Teacher accounts are separate logins. Invite the teacher with an email and mobile number that are not already in use; they set their own password from the emailed link.
            @endif
        </div>
        <div class="btn-list">
            @if ($item->isEmployer())
                <a href="{{ route('admin.resource.index', ['employers', 'q' => $item->business_name]) }}" class="btn btn-outline-secondary">{!! icon('building') !!} Find in employers</a>
                <a href="{{ route('employer.register') }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">{!! icon('external') !!} Employer registration page</a>
            @else
                <a href="{{ route('admin.teachers.create') }}" class="btn btn-outline-secondary">{!! icon('plus') !!} Invite a teacher</a>
                <a href="{{ route('admin.teachers.index') }}" class="btn btn-outline-secondary">{!! icon('users') !!} Teachers</a>
            @endif
        </div>
    </div>
</div>
