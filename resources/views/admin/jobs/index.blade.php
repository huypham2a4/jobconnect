@extends('layouts.app')

@section('title', 'Quản Lý Tất Cả Tin Tuyển Dụng - Admin')

@section('content')
<section class="section">
  <div class="container">
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; flex-wrap: wrap; gap: 16px;">
      <div>
        <h2 style="font-family: var(--font-heading); font-size: 1.6rem; font-weight: 700; color: var(--text-main); margin-bottom: 4px;">
          Quản Lý Toàn Bộ Tin Tuyển Dụng
        </h2>
        <p style="color: var(--text-muted); font-size: 0.95rem; margin: 0;">
          Kiểm duyệt, theo dõi trạng thái và xử lý các tin đăng vi phạm chính sách
        </p>
      </div>

      <!-- Filters -->
      <form action="{{ route('admin.jobs.index') }}" method="GET" style="display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
        <input type="text" name="q" value="{{ request('q') }}" placeholder="Tìm theo tiêu đề hoặc công ty..."
               style="padding: 8px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.88rem; outline: none; width: 220px;">

        <select name="status" onchange="this.form.submit()" style="padding: 8px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-sm); font-size: 0.88rem; background: var(--bg-card); outline: none;">
          <option value="">Tất cả trạng thái</option>
          <option value="pending" {{ request('status') === 'pending' ? 'selected' : '' }}>Chờ duyệt</option>
          <option value="approved" {{ request('status') === 'approved' ? 'selected' : '' }}>Đã duyệt</option>
          <option value="rejected" {{ request('status') === 'rejected' ? 'selected' : '' }}>Đã từ chối</option>
          <option value="closed" {{ request('status') === 'closed' ? 'selected' : '' }}>Đã đóng</option>
        </select>

        <button type="submit" class="btn-search" style="padding: 8px 14px; font-size: 0.85rem;">Tìm kiếm</button>
        @if(request()->filled('q') || request()->filled('status'))
          <a href="{{ route('admin.jobs.index') }}" class="btn-login" style="padding: 8px 12px; font-size: 0.82rem; border: 1px solid var(--border-color);">Xóa lọc</a>
        @endif
      </form>
    </div>

    <div style="background: var(--bg-card); border: 1px solid var(--border-color); border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-sm);">
      <div style="overflow-x: auto;">
        <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 0.92rem;">
          <thead>
            <tr style="background: #f8fafc; border-bottom: 1px solid var(--border-color); color: var(--text-muted); font-weight: 600;">
              <th style="padding: 14px 20px;">Tin tuyển dụng</th>
              <th style="padding: 14px 16px;">Doanh nghiệp</th>
              <th style="padding: 14px 16px;">Ngành nghề</th>
              <th style="padding: 14px 16px;">Lương & Hạn nộp</th>
              <th style="padding: 14px 16px; text-align: center;">Trạng thái</th>
              <th style="padding: 14px 20px; text-align: right;">Kiểm duyệt</th>
            </tr>
          </thead>
          <tbody>
            @foreach($jobs as $job)
              <tr style="border-bottom: 1px solid var(--border-color); transition: var(--transition);" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                <td style="padding: 16px 20px;">
                  <a href="{{ route('jobs.show', $job->id) }}" target="_blank" style="font-weight: 700; color: var(--text-main); text-decoration: none; font-size: 0.98rem; display: block; margin-bottom: 2px;">
                    {{ $job->title }} <i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 0.78rem; color: var(--text-light);"></i>
                  </a>
                  <span style="font-size: 0.8rem; color: var(--text-muted);">
                    Đăng ngày {{ $job->created_at ? $job->created_at->format('d/m/Y') : '' }} • {{ $job->applications_count }} ứng viên
                  </span>
                  @if($job->status === 'rejected' && $job->rejection_note)
                    <div style="font-size: 0.78rem; color: #b91c1c; margin-top: 4px;">Lý do: {{ $job->rejection_note }}</div>
                  @endif
                </td>

                <td style="padding: 16px; font-weight: 600; color: var(--text-main);">
                  {{ $job->company ? $job->company->name : 'N/A' }}
                  @if($job->company && ! $job->company->is_verified)
                    <div style="font-size: 0.75rem; font-weight: 600; color: #b45309;"><i class="fa-solid fa-triangle-exclamation"></i> DN chưa xác thực</div>
                  @elseif($job->company && ! $job->company->user?->is_active)
                    <div style="font-size: 0.75rem; font-weight: 600; color: #b91c1c;"><i class="fa-solid fa-lock"></i> Tài khoản NTD bị khóa</div>
                  @endif
                </td>

                <td style="padding: 16px; color: var(--text-muted);">
                  {{ $job->category ? $job->category->name : 'N/A' }}
                </td>

                <td style="padding: 16px;">
                  <strong style="color: #059669; font-size: 0.88rem; display: block;">{{ $job->salary_text }}</strong>
                  <span style="font-size: 0.8rem; color: var(--text-muted);">Hạn: {{ $job->deadline ? $job->deadline->format('d/m/Y') : '' }}</span>
                </td>

                <td style="padding: 16px; text-align: center;">
                  @if($job->status === 'approved' && $job->is_expired)
                    <span style="background: #fff1f2; color: #e11d48; border: 1px solid #fecaca; padding: 4px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700;">
                      Đã duyệt · Quá hạn
                    </span>
                  @elseif($job->status === 'approved')
                    <span style="background: #ecfdf5; color: #059669; border: 1px solid #a7f3d0; padding: 4px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700;">
                      Đã duyệt
                    </span>
                  @elseif($job->status === 'pending')
                    <span style="background: #fffbeb; color: #d97706; border: 1px solid #fde68a; padding: 4px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700;">
                      Chờ duyệt
                    </span>
                  @elseif($job->status === 'rejected')
                    <span style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 4px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700;">
                      Từ chối
                    </span>
                  @else
                    <span style="background: #f1f5f9; color: #64748b; border: 1px solid #e2e8f0; padding: 4px 10px; border-radius: var(--radius-full); font-size: 0.78rem; font-weight: 700;">
                      Đã đóng
                    </span>
                  @endif
                </td>

                <td style="padding: 16px 20px; text-align: right;">
                  <div style="display: inline-flex; align-items: center; gap: 6px;">
                    @if(in_array($job->status, ['pending', 'rejected'], true))
                      <form action="{{ route('admin.jobs.approve', $job->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-login" style="padding: 4px 10px; font-size: 0.8rem; background: #ecfdf5; border: 1px solid #a7f3d0; color: #047857;" title="Phê duyệt tin">
                          <i class="fa-solid fa-check"></i> Duyệt
                        </button>
                      </form>
                    @endif

                    @if($job->status === 'approved' || $job->is_featured)
                      <form action="{{ route('admin.jobs.feature', $job->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn-login" style="padding: 4px 10px; font-size: 0.8rem; background: {{ $job->is_featured ? '#fffbeb' : '#f8fafc' }}; border: 1px solid {{ $job->is_featured ? '#fde68a' : 'var(--border-color)' }}; color: #b45309;" title="{{ $job->is_featured ? 'Bỏ gắn nổi bật' : 'Gắn nổi bật (ưu tiên trên trang chủ và danh sách việc làm)' }}">
                          <i class="fa-{{ $job->is_featured ? 'solid' : 'regular' }} fa-star"></i> {{ $job->is_featured ? 'Bỏ nổi bật' : 'Nổi bật' }}
                        </button>
                      </form>
                    @endif

                    @if(in_array($job->status, ['pending', 'approved'], true))
                      <button type="button" onclick="openRejectModal('{{ $job->id }}', '{{ addslashes($job->title) }}')" class="btn-login" style="padding: 4px 10px; font-size: 0.8rem; background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c;" title="Từ chối tin">
                        <i class="fa-solid fa-xmark"></i> Từ chối
                      </button>
                    @endif
                  </div>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>

      <div style="padding: 20px; display: flex; justify-content: center;">
        {{ $jobs->links() }}
      </div>
    </div>

  </div>
</section>

<div id="reject-job-modal" style="display: none; position: fixed; inset: 0; background: rgba(15, 23, 42, 0.6); z-index: 9999; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
  <div style="background: var(--bg-card); border-radius: var(--radius-lg); width: 100%; max-width: 480px; margin: 20px; box-shadow: var(--shadow-lg); border: 1px solid var(--border-color); overflow: hidden;">
    <div style="padding: 18px 24px; border-bottom: 1px solid var(--border-color); display: flex; justify-content: space-between; align-items: center;">
      <div>
        <h3 style="font-size: 1.1rem; font-weight: 700; color: var(--text-main); margin: 0;">Từ Chối Tin Tuyển Dụng</h3>
        <p id="reject-job-title" style="font-size: 0.84rem; color: var(--text-muted); margin: 2px 0 0;"></p>
      </div>
      <button type="button" onclick="closeRejectModal()" style="background: none; border: none; font-size: 1.2rem; cursor: pointer; color: var(--text-muted);">&times;</button>
    </div>
    <form id="reject-job-form" method="POST" style="padding: 24px;">
      @csrf
      <div style="margin-bottom: 18px;">
        <label for="rejection_note" style="display: block; font-weight: 600; font-size: 0.88rem; color: var(--text-main); margin-bottom: 8px;">Lý do từ chối (gửi thông báo cho nhà tuyển dụng)</label>
        <textarea name="rejection_note" id="rejection_note" rows="3" maxlength="500" placeholder="Ví dụ: Vui lòng bổ sung mô tả yêu cầu công việc rõ ràng hơn..."
                  style="width: 100%; padding: 10px 14px; border: 1px solid var(--border-color); border-radius: var(--radius-md); font-size: 0.9rem; outline: none;"></textarea>
      </div>
      <div style="display: flex; justify-content: flex-end; gap: 10px;">
        <button type="button" onclick="closeRejectModal()" class="btn-login" style="padding: 8px 16px; border: 1px solid var(--border-color);">Hủy</button>
        <button type="submit" class="btn-login" style="padding: 8px 18px; background: #dc2626; color: #ffffff; border: none; font-weight: 600;">Xác nhận từ chối</button>
      </div>
    </form>
  </div>
</div>

<script>
function openRejectModal(jobId, jobTitle) {
  const form = document.getElementById('reject-job-form');
  form.action = "{{ url('/admin/jobs') }}/" + jobId + "/reject";
  document.getElementById('reject-job-title').innerText = jobTitle;
  document.getElementById('rejection_note').value = '';
  document.getElementById('reject-job-modal').style.display = 'flex';
}
function closeRejectModal() {
  document.getElementById('reject-job-modal').style.display = 'none';
}
</script>
@endsection
