<div class="row g-3">
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Student Code:</span>
        <span class="text-break">{{ $student['student_code'] ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Full Name:</span>
        <span class="text-break">{{ $student['full_name'] ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Date of Birth:</span>
        <span class="text-break">{{ formatDate($student['date_of_birth']) }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Gender:</span>
        <span class="text-break">{{ \App\Enums\StudentGender::tryFrom((string) $student['gender'])?->label() ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Address:</span>
        <span class="text-break">{{ $student['address'] ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Parent Name:</span>
        <span class="text-break">{{ $student['parent_name'] ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Parent Phone:</span>
        <span class="text-break">{{ $student['parent_phone'] ?? '—' }}</span>
    </div>
    <div class="col-12 col-md-6">
        <span class="small fw-semibold text-body-secondary">Parent Email:</span>
        <span class="text-break">{{ $student['parent_email'] ?? '—' }}</span>
    </div>
</div>
