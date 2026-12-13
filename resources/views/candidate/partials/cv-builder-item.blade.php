{{-- Một dòng trong mục kinh nghiệm / học vấn / dự án của trình tạo CV. Dòng để trống hoàn toàn sẽ được bỏ qua khi lưu. --}}
<div class="cvb-item">
  <button type="button" class="cvb-remove" title="Xóa dòng này"><i class="fa-solid fa-xmark"></i> Xóa</button>
  <div class="cvb-grid">
    @foreach($config['fields'] as $field => $label)
      <div class="cvb-field">
        <label for="{{ $section }}_{{ $index }}_{{ $field }}">{{ $label }}</label>
        <input type="text" id="{{ $section }}_{{ $index }}_{{ $field }}" name="{{ $section }}[{{ $index }}][{{ $field }}]" maxlength="{{ $field === 'period' ? 60 : 150 }}" value="{{ $item[$field] ?? '' }}">
      </div>
    @endforeach
  </div>
  <div class="cvb-field">
    <label for="{{ $section }}_{{ $index }}_description">{{ $config['description'] }}</label>
    <textarea id="{{ $section }}_{{ $index }}_description" name="{{ $section }}[{{ $index }}][description]" maxlength="2000" rows="3">{{ $item['description'] ?? '' }}</textarea>
  </div>
</div>
