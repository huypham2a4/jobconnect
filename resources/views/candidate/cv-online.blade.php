@php
  use App\Http\Requests\Candidate\SaveOnlineCvRequest;

  $accent = (SaveOnlineCvRequest::THEMES[$content['theme'] ?? ''] ?? SaveOnlineCvRequest::THEMES['blue'])[1];
  $text = fn (?string $value): string => nl2br(e(trim((string) $value)));
  $skillList = collect(preg_split('/[,\n;]+/', (string) ($content['skills'] ?? '')))->map(fn ($skill) => trim($skill))->filter()->values();
  $birthday = filled($content['birthday'] ?? null) ? \Illuminate\Support\Carbon::parse($content['birthday'])->format('d/m/Y') : null;
  $contacts = array_filter([
      ['fa-envelope', $content['email'] ?? null],
      ['fa-phone', $content['phone'] ?? null],
      ['fa-cake-candles', $birthday],
      ['fa-location-dot', $content['address'] ?? null],
      ['fa-link', $content['website'] ?? null],
  ], fn (array $contact): bool => filled($contact[1]));
  $listSections = [
      'experiences' => ['Kinh nghiệm làm việc', 'organization'],
      'educations' => ['Học vấn', 'organization'],
      'projects' => ['Dự án', 'name'],
  ];
@endphp
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow">
  <title>{{ $content['full_name'] ?? $cv->title }} - CV</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
  <style>
    :root { --accent: {{ $accent }}; }
    * { box-sizing: border-box; }
    body { margin: 0; background: #e8ecf2; font-family: 'Be Vietnam Pro', 'Segoe UI', sans-serif; color: #1f2937; font-size: 13.5px; line-height: 1.55; }
    .toolbar { max-width: 210mm; margin: 20px auto 12px; display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap; padding: 0 8px; }
    .toolbar .note { color: #475569; font-size: 13px; }
    .toolbar .actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .toolbar a, .toolbar button { display: inline-flex; align-items: center; gap: 6px; border-radius: 8px; padding: 8px 14px; font: 600 13px inherit; font-family: inherit; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #1e293b; }
    .toolbar .primary { background: var(--accent); border-color: var(--accent); color: #fff; }
    .page { width: 210mm; min-height: 297mm; margin: 0 auto 32px; background: #fff; display: grid; grid-template-columns: 68mm 1fr; box-shadow: 0 10px 30px rgba(15, 23, 42, .12); }
    .side { background: var(--accent); color: #fff; padding: 30px 22px; }
    .avatar { width: 92px; height: 92px; border-radius: 50%; background: rgba(255,255,255,.18); border: 3px solid rgba(255,255,255,.55); display: flex; align-items: center; justify-content: center; font-size: 38px; font-weight: 800; margin: 0 auto 18px; }
    .avatar.photo { width: 132px; height: 132px; object-fit: cover; display: block; background: #fff; }
    .side h2 { font-size: 13px; letter-spacing: .08em; text-transform: uppercase; margin: 24px 0 10px; padding-bottom: 6px; border-bottom: 1px solid rgba(255,255,255,.35); }
    .contact { list-style: none; padding: 0; margin: 0; }
    .contact li { display: flex; gap: 10px; margin-bottom: 9px; word-break: break-word; font-size: 12.5px; }
    .contact i { width: 14px; margin-top: 3px; opacity: .85; }
    .chips { display: flex; flex-wrap: wrap; gap: 6px; }
    .chips span { background: rgba(255,255,255,.16); border: 1px solid rgba(255,255,255,.35); border-radius: 999px; padding: 3px 10px; font-size: 12px; }
    .side .plain { font-size: 12.5px; }
    .main { padding: 34px 32px; }
    .main h1 { font-size: 28px; line-height: 1.2; margin: 0; color: #0f172a; }
    .headline { color: var(--accent); font-weight: 700; font-size: 15px; margin-top: 6px; }
    .main h2 { font-size: 14px; letter-spacing: .06em; text-transform: uppercase; color: var(--accent); margin: 26px 0 12px; display: flex; align-items: center; gap: 10px; }
    .main h2::after { content: ""; flex: 1; height: 2px; background: var(--accent); opacity: .25; }
    .entry { margin-bottom: 14px; break-inside: avoid; }
    .entry-head { display: flex; justify-content: space-between; gap: 12px; align-items: baseline; }
    .entry-title { font-weight: 700; color: #0f172a; font-size: 14px; }
    .entry-period { color: #64748b; font-size: 12px; white-space: nowrap; }
    .entry-role { color: #334155; font-weight: 600; font-size: 13px; }
    .entry-desc { color: #374151; margin-top: 4px; }
    .muted { color: #94a3b8; font-style: italic; }
    @media (max-width: 820px) {
      .page { width: 100%; grid-template-columns: 1fr; min-height: auto; }
      .main { padding: 24px 18px; }
    }
    @page { size: A4; margin: 0; }
    @media print {
      body { background: #fff; }
      .toolbar { display: none; }
      .page { margin: 0; box-shadow: none; width: 210mm; min-height: 297mm; grid-template-columns: 68mm 1fr; }
      .side { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
  </style>
</head>
<body>
  <div class="toolbar">
    <span class="note"><i class="fa-solid fa-file-lines"></i> CV online tạo trên JobConnect · Cập nhật {{ $cv->updated_at?->format('d/m/Y') }}</span>
    <div class="actions">
      @if($isOwner)
        <a href="{{ route('candidate.cvs.builder.edit', $cv->id) }}"><i class="fa-solid fa-pen-to-square"></i> Sửa nội dung</a>
      @endif
      <button type="button" class="primary" onclick="window.print()"><i class="fa-solid fa-print"></i> In / Lưu PDF</button>
    </div>
  </div>

  <article class="page">
    <aside class="side">
      @if($photoUrl)
        <img class="avatar photo" src="{{ $photoUrl }}" alt="Ảnh của {{ $content['full_name'] ?? 'ứng viên' }}">
      @else
        <div class="avatar">{{ mb_strtoupper(mb_substr(trim($content['full_name'] ?? 'C'), 0, 1)) }}</div>
      @endif

      @if($contacts !== [])
        <h2>Liên hệ</h2>
        <ul class="contact">
          @foreach($contacts as [$icon, $contactValue])
            <li><i class="fa-solid {{ $icon }}"></i><span>{{ $contactValue }}</span></li>
          @endforeach
        </ul>
      @endif

      @if($skillList->isNotEmpty())
        <h2>Kỹ năng</h2>
        <div class="chips">
          @foreach($skillList as $skill)
            <span>{{ $skill }}</span>
          @endforeach
        </div>
      @endif

      @if(filled($content['certificates'] ?? null))
        <h2>Chứng chỉ</h2>
        <div class="plain">{!! $text($content['certificates']) !!}</div>
      @endif
    </aside>

    <main class="main">
      <h1>{{ $content['full_name'] ?? '' }}</h1>
      @if(filled($content['headline'] ?? null))
        <div class="headline">{{ $content['headline'] }}</div>
      @endif

      @if(filled($content['objective'] ?? null))
        <h2>Mục tiêu nghề nghiệp</h2>
        <div>{!! $text($content['objective']) !!}</div>
      @endif

      @foreach($listSections as $section => [$heading, $mainField])
        @if(! empty($content[$section]))
          <h2>{{ $heading }}</h2>
          @foreach($content[$section] as $entry)
            <div class="entry">
              <div class="entry-head">
                <span class="entry-title">{{ $entry[$mainField] ?? '' }}</span>
                @if(filled($entry['period'] ?? null))
                  <span class="entry-period">{{ $entry['period'] }}</span>
                @endif
              </div>
              @if(filled($entry['role'] ?? null))
                <div class="entry-role">{{ $entry['role'] }}</div>
              @endif
              @if(filled($entry['description'] ?? null))
                <div class="entry-desc">{!! $text($entry['description']) !!}</div>
              @endif
            </div>
          @endforeach
        @endif
      @endforeach

      @if(filled($content['activities'] ?? null))
        <h2>Hoạt động &amp; sở thích</h2>
        <div>{!! $text($content['activities']) !!}</div>
      @endif
    </main>
  </article>
</body>
</html>
