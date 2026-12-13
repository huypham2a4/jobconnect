@props(['job', 'saved' => false])
@php($isOpen = $job->isPubliclyVisible())
<article class="job-card" data-category="{{ $job->category?->slug }}">
  <div class="job-card-top">
    <div class="company-logo">{{ mb_strtoupper(mb_substr($job->company?->name ?? 'JC', 0, 2)) }}</div>
    <div class="job-title-group">
      <h3 class="job-title"><a href="{{ route('jobs.show', $job->id) }}">{{ $job->title }}</a></h3>
      <p class="company-name">
        @if($job->company?->slug)
          <a href="{{ route('companies.show', $job->company->slug) }}" class="company-inline-link">{{ $job->company->name }}</a>
        @else
          {{ $job->company?->name }}
        @endif
        @if($job->company?->is_verified)
          <i class="fa-solid fa-circle-check verified-badge" title="Doanh nghiệp đã xác thực"></i>
        @endif
      </p>
    </div>
    <x-save-job :job-id="$job->id" :saved="$saved" />
  </div>
  <div class="salary-badge"><i class="fa-solid fa-wallet"></i> {{ $job->salary_text }}</div>
  <div class="job-meta-row">
    <span class="meta-item"><i class="fa-solid fa-location-dot"></i>{{ $job->location?->name ?? 'Toàn quốc' }}</span>
    <span class="meta-item"><i class="fa-solid fa-briefcase"></i>{{ $job->type_label }}</span>
    <span class="meta-item"><i class="fa-solid fa-house-laptop"></i>{{ $job->work_mode_label }}</span>
    @if($job->is_featured && $isOpen)<span class="meta-item featured-pill" style="color:#b45309; font-weight:600;"><i class="fa-solid fa-fire"></i>Nổi bật</span>@endif
  </div>
  <div class="job-tags">@foreach($job->skills->take(3) as $skill)<span class="job-tag">{{ $skill->name }}</span>@endforeach</div>
  <div class="job-card-bottom">
    <span class="deadline-pill"><i class="fa-regular fa-clock"></i>{{ $isOpen ? $job->days_left_text : 'Tin đã ngừng tuyển' }}</span>
    @if($isOpen)<a href="{{ route('jobs.show', $job->id) }}" class="btn-apply-sm">Chi tiết <i class="fa-solid fa-arrow-right"></i></a>@endif
  </div>
</article>
