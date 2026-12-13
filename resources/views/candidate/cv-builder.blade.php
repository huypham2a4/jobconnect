@extends('layouts.app')

@php
  use App\Http\Requests\Candidate\SaveOnlineCvRequest;

  $isEditing = $cv !== null && ! $isLocked;
  $formAction = $isEditing ? route('candidate.cvs.builder.update', $cv->id) : route('candidate.cvs.builder.store');
  $listSections = [
      'experiences' => [
          'heading' => 'Kinh nghiệm làm việc', 'icon' => 'fa-briefcase', 'add' => 'Thêm kinh nghiệm',
          'fields' => ['organization' => 'Tên công ty *', 'role' => 'Vị trí / chức danh', 'period' => 'Thời gian (VD: 06/2024 - nay)'],
          'description' => 'Mô tả công việc, thành tích nổi bật',
      ],
      'educations' => [
          'heading' => 'Học vấn', 'icon' => 'fa-graduation-cap', 'add' => 'Thêm học vấn',
          'fields' => ['organization' => 'Tên trường *', 'role' => 'Chuyên ngành', 'period' => 'Thời gian (VD: 2022 - 2026)'],
          'description' => 'Xếp loại, GPA, thành tích (không bắt buộc)',
      ],
      'projects' => [
          'heading' => 'Dự án', 'icon' => 'fa-diagram-project', 'add' => 'Thêm dự án',
          'fields' => ['name' => 'Tên dự án *', 'role' => 'Vai trò', 'period' => 'Thời gian'],
          'description' => 'Mô tả dự án, công nghệ sử dụng, kết quả',
      ],
  ];
  $value = fn (string $field) => old($field, $content[$field] ?? '');
@endphp

@section('title', ($isEditing ? 'Sửa CV online' : 'Tạo CV online').' - JobConnect')

@section('content')
<style>
  .cvb-card { background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); padding: 28px 28px 24px; box-shadow: var(--shadow-sm); margin-bottom: 20px; }
  .cvb-card h3 { font-family: var(--font-heading); font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0 0 18px; }
  .cvb-card h3 i { color: var(--primary); margin-right: 8px; }
  .cvb-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; }
  .cvb-field label { display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 6px; }
  .cvb-field input:not([type=radio]):not([type=checkbox]), .cvb-field textarea { width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.93rem; font-family: inherit; background: var(--bg-card); color: var(--text-main); outline: none; }
  .cvb-field textarea { resize: vertical; min-height: 90px; }
  .cvb-field input:focus, .cvb-field textarea:focus { border-color: var(--primary); }
  .cvb-hint { font-size: 0.8rem; color: var(--text-muted); margin-top: 4px; }
  .cvb-item { border: 1px dashed var(--border-color); border-radius: var(--radius-md); padding: 16px; margin-bottom: 12px; position: relative; }
  .cvb-item .cvb-field + .cvb-field { margin-top: 12px; }
  .cvb-remove { position: absolute; top: 10px; right: 10px; background: none; border: 1px solid #fecaca; color: #ef4444; border-radius: var(--radius-sm); padding: 2px 10px; font-size: 0.78rem; cursor: pointer; }
  .cvb-item .cvb-grid { padding-right: 70px; }
  .cvb-add { background: var(--primary-light, #eff6ff); color: var(--primary); border: 1px dashed var(--primary); border-radius: var(--radius-md); padding: 8px 14px; font-weight: 600; font-size: 0.85rem; cursor: pointer; }
  .cvb-themes { display: flex; gap: 10px; flex-wrap: wrap; }
  .cvb-field .cvb-theme { display: flex; margin: 0; font-weight: 500; align-items: center; gap: 8px; border: 1px solid var(--border-color); border-radius: var(--radius-full, 999px); padding: 6px 14px 6px 8px; cursor: pointer; font-size: 0.88rem; color: var(--text-main); }
  .cvb-theme input { margin: 0; accent-color: var(--primary); }
  .cvb-theme span.swatch { width: 18px; height: 18px; border-radius: 50%; display: inline-block; }
  .cvb-photo { display: flex; gap: 20px; align-items: center; flex-wrap: wrap; margin-bottom: 18px; padding-bottom: 18px; border-bottom: 1px solid var(--border-color); }
  .cvb-photo-preview { width: 96px; height: 96px; border-radius: 50%; overflow: hidden; background: var(--primary-light, #eff6ff); color: var(--primary); display: flex; align-items: center; justify-content: center; font-size: 2.2rem; font-weight: 800; flex-shrink: 0; border: 3px solid var(--border-color); }
  .cvb-photo-preview img { width: 100%; height: 100%; object-fit: cover; }
  .cvb-field .cvb-check { display: flex; align-items: center; gap: 8px; font-weight: 500; margin: 8px 0 0; cursor: pointer; }
  .cvb-field .cvb-check input { width: auto; margin: 0; }
  @media (max-width: 640px) { .cvb-card { padding: 20px 16px; } .cvb-item .cvb-grid { padding-right: 0; padding-top: 24px; } }
</style>

<section class="section">
  <div class="container" style="max-width: 900px;">

    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
      <div>
        <h2 style="font-family: var(--font-heading); font-size: 1.6rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">
          {{ $isEditing ? 'Chỉnh Sửa CV Online' : 'Tạo CV Online' }}
        </h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;">
          Điền thông tin theo từng mục, JobConnect sẽ trình bày thành CV hoàn chỉnh để bạn ứng tuyển hoặc in ra PDF.
        </p>
      </div>
      <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        @if($cv)
          <a href="{{ route('cvs.download', $cv->id) }}" target="_blank" class="btn-login" style="padding: 8px 16px; background: #f8fafc; border: 1px solid var(--border-color); color: var(--primary);">
            <i class="fa-solid fa-eye"></i> Xem CV
          </a>
        @endif
        <a href="{{ route('candidate.cvs') }}" class="btn-login" style="padding: 8px 16px; background: #f8fafc; border: 1px solid var(--border-color);">
          <i class="fa-solid fa-arrow-left"></i> Quay lại
        </a>
      </div>
    </div>

    @if($isLocked)
      <div class="notice" role="status" style="background: #fffbeb; border: 1px solid #fde68a; color: #92400e; border-radius: var(--radius-md); padding: 14px 18px; margin-bottom: 20px; font-size: 0.9rem;">
        <i class="fa-solid fa-lock" style="margin-right: 6px;"></i>
        CV này đã dùng để ứng tuyển nên nhà tuyển dụng đang xem đúng bản hiện tại. Thay đổi của bạn sẽ được <strong>lưu thành một CV mới</strong>, CV cũ giữ nguyên.
      </div>
    @endif

    <form action="{{ $formAction }}" method="POST" id="cv-builder-form" enctype="multipart/form-data">
      @csrf
      @if($sourceCv)
        <input type="hidden" name="source_cv_id" value="{{ $sourceCv->id }}">
      @endif
      @if($isEditing)
        @method('PUT')
      @endif

      <div class="cvb-card">
        <h3><i class="fa-solid fa-sliders"></i>Thiết lập CV</h3>
        <div class="cvb-grid">
          <div class="cvb-field">
            <label for="title">Tên hồ sơ CV <span style="color: #ef4444;">*</span></label>
            <input type="text" name="title" id="title" required maxlength="255" value="{{ old('title', $isLocked ? 'Bản mới - '.$title : $title) }}">
            <div class="cvb-hint">Chỉ bạn nhìn thấy tên này, dùng để phân biệt các CV.</div>
          </div>
          <div class="cvb-field">
            <label>Màu chủ đạo</label>
            <div class="cvb-themes">
              @foreach(SaveOnlineCvRequest::THEMES as $themeKey => [$themeLabel, $themeColor])
                <label class="cvb-theme">
                  <input type="radio" name="theme" value="{{ $themeKey }}" aria-label="{{ $themeLabel }}" @checked(old('theme', $content['theme'] ?? 'blue') === $themeKey)>
                  <span class="swatch" style="background: {{ $themeColor }};"></span> {{ $themeLabel }}
                </label>
              @endforeach
            </div>
          </div>
        </div>
      </div>

      <div class="cvb-card">
        <h3><i class="fa-solid fa-id-card"></i>Thông tin cá nhân</h3>
        <div class="cvb-photo">
          <div class="cvb-photo-preview" id="cv-photo-preview" data-initial="{{ mb_strtoupper(mb_substr(trim($content['full_name'] ?? 'C'), 0, 1)) }}">
            @if($photoUrl)
              <img src="{{ $photoUrl }}" alt="Ảnh đại diện trên CV">
            @else
              <span>{{ mb_strtoupper(mb_substr(trim($content['full_name'] ?? 'C'), 0, 1)) }}</span>
            @endif
          </div>
          <div class="cvb-field" style="flex: 1; min-width: 220px;">
            <label for="photo">Ảnh đại diện</label>
            <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp">
            <div class="cvb-hint">JPG, PNG hoặc WEBP, tối đa 3MB. Ảnh được cắt vuông ở giữa; nên dùng ảnh chân dung rõ mặt, nền sáng.</div>
            @if($photoUrl)
              <label class="cvb-check"><input type="checkbox" name="remove_photo" value="1" id="remove_photo" @checked(old('remove_photo'))> Bỏ ảnh khỏi CV</label>
            @endif
          </div>
        </div>
        <div class="cvb-grid">
          <div class="cvb-field">
            <label for="full_name">Họ và tên <span style="color: #ef4444;">*</span></label>
            <input type="text" name="full_name" id="full_name" required maxlength="120" value="{{ $value('full_name') }}">
          </div>
          <div class="cvb-field">
            <label for="headline">Vị trí mong muốn</label>
            <input type="text" name="headline" id="headline" maxlength="150" placeholder="VD: Lập trình viên Backend Laravel" value="{{ $value('headline') }}">
          </div>
          <div class="cvb-field">
            <label for="email">Email</label>
            <input type="email" name="email" id="email" maxlength="150" value="{{ $value('email') }}">
          </div>
          <div class="cvb-field">
            <label for="phone">Số điện thoại</label>
            <input type="text" name="phone" id="phone" maxlength="30" value="{{ $value('phone') }}">
          </div>
          <div class="cvb-field">
            <label for="birthday">Ngày sinh</label>
            <input type="date" name="birthday" id="birthday" value="{{ $value('birthday') }}">
          </div>
          <div class="cvb-field">
            <label for="address">Địa chỉ</label>
            <input type="text" name="address" id="address" maxlength="255" placeholder="VD: TP. Hồ Chí Minh" value="{{ $value('address') }}">
          </div>
          <div class="cvb-field">
            <label for="website">Liên kết cá nhân</label>
            <input type="url" name="website" id="website" maxlength="255" placeholder="https://github.com/ten-cua-ban" value="{{ $value('website') }}">
          </div>
        </div>
        <div class="cvb-field" style="margin-top: 16px;">
          <label for="objective">Mục tiêu nghề nghiệp</label>
          <textarea name="objective" id="objective" maxlength="2000" placeholder="Mục tiêu ngắn hạn, dài hạn và điều bạn muốn đóng góp cho công ty">{{ $value('objective') }}</textarea>
        </div>
      </div>

      <div class="cvb-card">
        <h3><i class="fa-solid fa-code"></i>Kỹ năng</h3>
        <div class="cvb-field">
          <label for="skills">Danh sách kỹ năng</label>
          <textarea name="skills" id="skills" maxlength="2000" placeholder="VD: PHP, Laravel, MySQL, Git, Tiếng Anh giao tiếp">{{ $value('skills') }}</textarea>
          <div class="cvb-hint">Phân cách bằng dấu phẩy hoặc xuống dòng. Hệ thống đọc các kỹ năng này để gợi ý việc làm phù hợp.</div>
        </div>
      </div>

      @foreach($listSections as $section => $config)
        @php($items = old($section, $content[$section] ?? []))
        @php($items = $items === [] ? [[]] : array_values($items))
        <div class="cvb-card">
          <h3><i class="fa-solid {{ $config['icon'] }}"></i>{{ $config['heading'] }}</h3>
          <div class="cvb-list" data-section="{{ $section }}" data-next-index="{{ count($items) }}">
            @foreach($items as $index => $item)
              @include('candidate.partials.cv-builder-item', ['section' => $section, 'config' => $config, 'index' => $index, 'item' => $item])
            @endforeach
          </div>
          <template data-template-for="{{ $section }}">
            @include('candidate.partials.cv-builder-item', ['section' => $section, 'config' => $config, 'index' => '__INDEX__', 'item' => []])
          </template>
          <button type="button" class="cvb-add" data-add-section="{{ $section }}">
            <i class="fa-solid fa-plus"></i> {{ $config['add'] }}
          </button>
        </div>
      @endforeach

      <div class="cvb-card">
        <h3><i class="fa-solid fa-award"></i>Thông tin thêm</h3>
        <div class="cvb-grid">
          <div class="cvb-field">
            <label for="certificates">Chứng chỉ, giải thưởng</label>
            <textarea name="certificates" id="certificates" maxlength="2000" placeholder="Mỗi dòng một chứng chỉ, VD: TOEIC 750 (2025)">{{ $value('certificates') }}</textarea>
          </div>
          <div class="cvb-field">
            <label for="activities">Hoạt động, sở thích</label>
            <textarea name="activities" id="activities" maxlength="2000" placeholder="Hoạt động tình nguyện, câu lạc bộ, sở thích">{{ $value('activities') }}</textarea>
          </div>
        </div>
      </div>

      <div style="display: flex; justify-content: flex-end; gap: 12px; flex-wrap: wrap;">
        <a href="{{ route('candidate.cvs') }}" class="btn-login" style="padding: 12px 22px; background: #f8fafc; border: 1px solid var(--border-color);">Hủy</a>
        <button type="submit" class="btn-search" style="padding: 12px 28px; font-size: 0.95rem;">
          <i class="fa-solid fa-floppy-disk" style="margin-right: 6px;"></i>
          {{ $isEditing ? 'Lưu thay đổi' : ($isLocked ? 'Lưu thành CV mới' : 'Tạo CV') }}
        </button>
      </div>
    </form>

  </div>
</section>

<script>
// Xem trước ảnh đại diện ngay khi chọn tệp; bỏ chọn "Bỏ ảnh" nếu người dùng chọn ảnh mới.
const photoInput = document.getElementById('photo');
const photoPreview = document.getElementById('cv-photo-preview');
photoInput?.addEventListener('change', () => {
  const file = photoInput.files[0];
  if (!file) return;
  if (file.size > {{ SaveOnlineCvRequest::MAX_PHOTO_KB }} * 1024) {
    alert('Ảnh đại diện không được vượt quá 3MB.');
    photoInput.value = '';
    return;
  }
  const image = document.createElement('img');
  image.alt = 'Ảnh đại diện trên CV';
  image.src = URL.createObjectURL(file);
  photoPreview.replaceChildren(image);
  const removeCheckbox = document.getElementById('remove_photo');
  if (removeCheckbox) removeCheckbox.checked = false;
});
document.getElementById('remove_photo')?.addEventListener('change', event => {
  if (event.target.checked) {
    photoInput.value = '';
    const initial = document.createElement('span');
    initial.textContent = photoPreview.dataset.initial;
    photoPreview.replaceChildren(initial);
  }
});

// Thêm/xóa dòng trong các mục kinh nghiệm, học vấn, dự án. Chỉ số dòng luôn tăng để tên trường không bị trùng.
document.querySelectorAll('[data-add-section]').forEach(button => button.addEventListener('click', () => {
  const section = button.dataset.addSection;
  const list = document.querySelector(`.cvb-list[data-section="${section}"]`);
  const template = document.querySelector(`template[data-template-for="${section}"]`);
  if (list.children.length >= {{ SaveOnlineCvRequest::MAX_LIST_ITEMS }}) {
    alert('Mỗi mục chỉ được tối đa {{ SaveOnlineCvRequest::MAX_LIST_ITEMS }} dòng.');
    return;
  }
  const index = Number(list.dataset.nextIndex);
  list.dataset.nextIndex = index + 1;
  list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', index));
  list.lastElementChild.querySelector('input')?.focus();
}));
document.getElementById('cv-builder-form').addEventListener('click', event => {
  const removeButton = event.target.closest('.cvb-remove');
  if (!removeButton) return;
  const item = removeButton.closest('.cvb-item');
  const list = item.parentElement;
  if (list.children.length > 1) {
    item.remove();
  } else {
    item.querySelectorAll('input, textarea').forEach(field => { field.value = ''; });
  }
});
</script>
@endsection
