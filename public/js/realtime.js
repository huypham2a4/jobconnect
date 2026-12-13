/*
 * Thông báo realtime qua Laravel Reverb (WebSocket).
 * Máy chủ phát sự kiện "notification.created" lên kênh riêng tư App.Models.User.{id};
 * trang này cập nhật số trên chuông, thêm thông báo vào danh sách và hiện hộp nhắc góc màn hình.
 * Nếu Reverb chưa chạy, trang vẫn hoạt động bình thường (thông báo hiện khi tải lại trang).
 */
(function () {
  'use strict';

  var config = window.JobConnectRealtime;
  if (!config || !window.Pusher || !window.Echo) {
    return;
  }

  var EchoClass = window.Echo.default || window.Echo;
  var csrfMeta = document.querySelector('meta[name="csrf-token"]');
  var csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
  var bell = document.querySelector('.notif-bell');
  var echo;

  try {
    echo = new EchoClass({
      broadcaster: 'reverb',
      key: config.key,
      wsHost: config.host,
      wsPort: config.port,
      wssPort: config.port,
      forceTLS: config.scheme === 'https',
      enabledTransports: ['ws', 'wss'],
      authEndpoint: config.authEndpoint,
      auth: { headers: { 'X-CSRF-TOKEN': csrfToken } }
    });
  } catch (error) {
    return;
  }

  window.jobconnectEcho = echo;

  // Chấm xanh trên chuông: đang kết nối realtime.
  try {
    echo.connector.pusher.connection.bind('state_change', function (states) {
      if (!bell) {
        return;
      }
      var live = states.current === 'connected';
      bell.classList.toggle('is-live', live);
      bell.setAttribute('title', live ? 'Thông báo (đang nhận trực tiếp)' : 'Thông báo');
    });
  } catch (error) { /* bỏ qua */ }

  echo.private('App.Models.User.' + config.userId).listen('.notification.created', function (data) {
    updateBadge(data.unread_count);
    prependToDropdown(data);
    showToast(data);
  });

  function updateBadge(count) {
    if (!bell) {
      return;
    }
    var badge = bell.querySelector('.notif-badge');
    if (!count) {
      if (badge) {
        badge.remove();
      }
      return;
    }
    if (!badge) {
      badge = document.createElement('span');
      badge.className = 'notif-badge';
      bell.appendChild(badge);
    }
    badge.textContent = count > 9 ? '9+' : String(count);
    bell.classList.remove('notif-ring');
    void bell.offsetWidth;
    bell.classList.add('notif-ring');
  }

  function buildReadForm(data, className) {
    var form = document.createElement('form');
    form.method = 'POST';
    form.action = data.read_url;

    var token = document.createElement('input');
    token.type = 'hidden';
    token.name = '_token';
    token.value = csrfToken;

    var go = document.createElement('input');
    go.type = 'hidden';
    go.name = 'go';
    go.value = data.has_link ? '1' : '0';

    var button = document.createElement('button');
    button.type = 'submit';
    button.className = className;

    var icon = document.createElement('i');
    icon.className = 'fa-solid ' + (data.icon || 'fa-bell');

    var text = document.createElement('span');
    var title = document.createElement('strong');
    title.textContent = data.title;
    var message = document.createElement('small');
    message.textContent = data.message;
    text.appendChild(title);
    text.appendChild(message);

    button.appendChild(icon);
    button.appendChild(text);
    form.appendChild(token);
    form.appendChild(go);
    form.appendChild(button);

    return form;
  }

  function prependToDropdown(data) {
    var dropdown = document.querySelector('.notif-dropdown');
    if (!dropdown) {
      return;
    }
    var list = dropdown.querySelector('.notif-dropdown-list');
    if (!list) {
      var empty = dropdown.querySelector('.notif-empty');
      list = document.createElement('div');
      list.className = 'notif-dropdown-list';
      if (empty) {
        empty.replaceWith(list);
      } else {
        dropdown.appendChild(list);
      }
    }
    list.insertBefore(buildReadForm(data, 'notif-dropdown-item is-unread'), list.firstChild);
    while (list.children.length > 5) {
      list.removeChild(list.lastChild);
    }
  }

  function showToast(data) {
    var stack = document.querySelector('.realtime-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'realtime-toast-stack';
      stack.setAttribute('aria-live', 'polite');
      document.body.appendChild(stack);
    }

    var toast = document.createElement('div');
    toast.className = 'realtime-toast';
    toast.appendChild(buildReadForm(data, 'realtime-toast-body'));

    var close = document.createElement('button');
    close.type = 'button';
    close.className = 'realtime-toast-close';
    close.setAttribute('aria-label', 'Đóng');
    close.innerHTML = '&times;';
    close.addEventListener('click', function () {
      toast.remove();
    });
    toast.appendChild(close);

    stack.appendChild(toast);
    setTimeout(function () {
      toast.classList.add('is-leaving');
      setTimeout(function () { toast.remove(); }, 400);
    }, 8000);
  }
})();
