/**
 * Team chat panel. Polls for new messages; pauses while the tab is hidden.
 */
(function () {
  'use strict';

  var panel = document.getElementById('chatPanel');
  if (!panel) return;

  var LIST_EVERY = 30000;
  var THREAD_EVERY = 4000;

  var $ = function (id) { return document.getElementById(id); };
  var badge = $('chatBadge');
  var title = $('chatTitle');
  var sub = $('chatSub');
  var back = $('chatBack');
  var errorBox = $('chatError');
  var listView = $('chatListView');
  var list = $('chatList');
  var search = $('chatSearch');
  var threadView = $('chatThreadView');
  var log = $('chatMessages');
  var input = $('chatInput');
  var send = $('chatSend');

  var conversations = null;
  var current = null;   // open conversation
  var lastId = 0;
  var firstId = 0;
  var drafts = {};
  var isOpen = false;
  var stopped = false;  // signed out or not installed: do not keep asking
  var threadBusy = false;

  function el(tag, className, text) {
    var node = document.createElement(tag);
    if (className) node.className = className;
    if (text !== undefined) node.textContent = text;
    return node;
  }

  function showError(message) {
    errorBox.textContent = message || '';
    errorBox.hidden = !message;
  }

  function request(url, options) {
    options = options || {};
    var headers = { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' };
    if (options.body) {
      headers['Content-Type'] = 'application/json';
      headers['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
    }
    return fetch(url, { method: options.method || 'GET', credentials: 'same-origin', headers: headers, body: options.body })
      .then(function (res) {
        var isJson = (res.headers.get('content-type') || '').indexOf('json') !== -1;
        if (res.status === 401 || res.status === 419 || res.redirected || !isJson) {
          stopped = true;
          throw new Error('Your session has ended. Reload the page to continue.');
        }
        return res.json().then(function (data) {
          if (res.ok) return data;
          if (res.status === 503) {
            stopped = true;
            throw new Error('Chat is not set up on this server yet. An administrator needs to run the chat database update.');
          }
          if (res.status === 429) throw new Error('You are sending messages too quickly. Wait a moment and try again.');
          throw new Error(data.message || 'Something went wrong. Try again.');
        });
      }, function () {
        throw new Error('Could not reach the server. Check your connection and try again.');
      });
  }

  function clock(date) {
    return date.toLocaleTimeString('en-GB', { hour: '2-digit', minute: '2-digit' });
  }

  function dayName(date) {
    var today = new Date();
    var yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);
    if (date.toDateString() === today.toDateString()) return 'Today';
    if (date.toDateString() === yesterday.toDateString()) return 'Yesterday';
    return date.toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: date.getFullYear() === today.getFullYear() ? undefined : 'numeric' });
  }

  function emptyState(icon, text) {
    var box = el('div', 'chat-empty');
    box.appendChild(el('i', 'bi ' + icon));
    box.appendChild(document.createTextNode(text));
    return box;
  }

  /* ---- Conversation list ---- */
  function setBadge(count) {
    if (!badge) return;
    badge.hidden = !count;
    badge.textContent = count > 99 ? '99+' : String(count);
    badge.parentElement.setAttribute('aria-label', 'Open team chat' + (count ? ', ' + count + ' unread' : ''));
  }

  function conversationButton(item) {
    var button = el('button', 'chat-item');
    button.type = 'button';
    button.dataset.key = item.key;

    var avatar = el('span', 'chat-avatar' + (item.type === 'room' ? ' is-room' : ''), item.initials);
    avatar.setAttribute('aria-hidden', 'true');
    if (item.type === 'room') avatar.appendChild(el('i', 'bi bi-building'));
    button.appendChild(avatar);

    var main = el('span', 'chat-item-main');
    main.appendChild(el('span', 'chat-item-name', item.name));
    main.appendChild(el('span', 'chat-item-last', item.last ? (item.last.mine ? 'You: ' : '') + item.last.body : item.detail));
    button.appendChild(main);

    var side = el('span', 'chat-item-side');
    if (item.last && item.last.at) {
      var at = new Date(item.last.at);
      var day = dayName(at);
      side.appendChild(el('span', '', day === 'Today' ? clock(at) : day));
    }
    if (item.unread) {
      var count = el('span', 'chat-count', item.unread > 99 ? '99+' : item.unread);
      count.setAttribute('aria-label', item.unread + ' unread');
      side.appendChild(count);
    }
    button.appendChild(side);
    button.addEventListener('click', function () { openThread(item); });
    return button;
  }

  function renderList() {
    if (!conversations) return;
    var focused = document.activeElement && document.activeElement.dataset ? document.activeElement.dataset.key : null;
    var scroll = list.scrollTop;
    var term = search.value.trim().toLowerCase();
    var matches = conversations.filter(function (item) {
      return !term || (item.name + ' ' + item.detail).toLowerCase().indexOf(term) !== -1;
    });
    var recentFirst = function (a, b) { return (b.last ? b.last.id : 0) - (a.last ? a.last.id : 0); };

    list.textContent = '';
    [['room', 'Hotels'], ['person', 'Colleagues']].forEach(function (group) {
      var items = matches.filter(function (item) { return item.type === group[0]; }).sort(recentFirst);
      if (!items.length) return;
      list.appendChild(el('h3', 'chat-group', group[1]));
      items.forEach(function (item) { list.appendChild(conversationButton(item)); });
    });

    if (!matches.length) {
      list.appendChild(term
        ? emptyState('bi-search', 'No hotel or colleague matches “' + search.value.trim() + '”.')
        : emptyState('bi-people', 'There is nobody to message yet. Colleagues appear here once they share a hotel with you.'));
    }
    list.scrollTop = scroll;
    if (focused) {
      var again = Array.from(list.querySelectorAll('.chat-item')).find(function (b) { return b.dataset.key === focused; });
      if (again) again.focus();
    }
  }

  function loadList() {
    if (stopped) return Promise.resolve();
    return request(panel.dataset.indexUrl).then(function (data) {
      conversations = data.conversations;
      setBadge(data.unread);
      if (!current) { showError(''); renderList(); }
    }).catch(function (error) {
      if (isOpen) showError(error.message);
      if (!conversations) list.textContent = '';
    });
  }

  /* ---- Thread ---- */
  function messageNode(message, previous) {
    var at = new Date(message.at);
    var fragment = document.createDocumentFragment();
    var newDay = !previous || new Date(previous.at).toDateString() !== at.toDateString();
    if (newDay) fragment.appendChild(el('div', 'chat-day', dayName(at)));

    var joined = !newDay && previous.mine === message.mine && previous.author === message.author && at - new Date(previous.at) < 5 * 60000;
    var node = el('div', 'chat-msg' + (message.mine ? ' is-mine' : '') + (joined ? ' is-joined' : ''));
    node.appendChild(el('div', 'chat-msg-meta', (message.mine ? '' : message.author + ', ') + clock(at)));
    var bubble = el('div', 'chat-bubble', message.body);
    bubble.title = clock(at);
    node.appendChild(bubble);
    fragment.appendChild(node);
    return fragment;
  }

  var shown = [];

  function renderThread(hasOlder) {
    log.textContent = '';
    if (hasOlder) {
      var older = el('button', 'btn btn-outline-secondary btn-sm chat-older', 'Show earlier messages');
      older.type = 'button';
      older.addEventListener('click', loadOlder);
      log.appendChild(older);
    }
    if (!shown.length) {
      log.appendChild(emptyState('bi-chat-dots', 'No messages yet. Write the first one below.'));
      return;
    }
    shown.forEach(function (message, i) { log.appendChild(messageNode(message, shown[i - 1])); });
  }

  function addMessages(messages) {
    var fresh = messages.filter(function (m) { return m.id > lastId; });
    if (!fresh.length) return;
    var atBottom = log.scrollHeight - log.scrollTop - log.clientHeight < 80;
    if (!shown.length) log.textContent = '';
    fresh.forEach(function (message) {
      log.appendChild(messageNode(message, shown[shown.length - 1]));
      shown.push(message);
    });
    lastId = shown[shown.length - 1].id;
    if (!firstId) firstId = shown[0].id;
    if (atBottom || fresh[fresh.length - 1].mine) log.scrollTop = log.scrollHeight;
  }

  function threadUrl(params) {
    return panel.dataset.messagesUrl + '?' + new URLSearchParams(Object.assign({ with: current.key }, params));
  }

  function openThread(item) {
    current = item;
    shown = [];
    lastId = firstId = 0;
    title.textContent = item.name;
    sub.textContent = item.detail;
    sub.hidden = back.hidden = false;
    listView.hidden = true;
    threadView.hidden = false;
    showError('');
    log.textContent = '';
    input.value = drafts[item.key] || '';
    fitInput();
    input.focus();

    request(threadUrl({})).then(function (data) {
      if (current !== item) return;
      shown = data.messages;
      if (shown.length) { firstId = shown[0].id; lastId = shown[shown.length - 1].id; }
      renderThread(data.has_older);
      log.scrollTop = log.scrollHeight;
      loadList();
    }).catch(function (error) { if (current === item) showError(error.message); });
  }

  function loadOlder() {
    var item = current;
    request(threadUrl({ before: firstId })).then(function (data) {
      if (current !== item || !data.messages.length) return;
      var fromBottom = log.scrollHeight - log.scrollTop;
      shown = data.messages.concat(shown);
      firstId = shown[0].id;
      renderThread(data.has_older);
      log.scrollTop = log.scrollHeight - fromBottom;
    }).catch(function (error) { showError(error.message); });
  }

  function pollThread() {
    if (stopped || threadBusy || !current || !isOpen || document.hidden) return;
    var item = current;
    // Until the first page has arrived there is nothing to compare against.
    if (!lastId && !log.childNodes.length) return;
    threadBusy = true;
    request(threadUrl(lastId ? { after: lastId } : {})).then(function (data) {
      if (current === item) { showError(''); addMessages(data.messages); }
    }).catch(function (error) {
      if (current === item) showError(error.message);
    }).finally(function () { threadBusy = false; });
  }

  function closeThread() {
    if (current) drafts[current.key] = input.value;
    current = null;
    title.textContent = 'Team chat';
    sub.hidden = back.hidden = true;
    threadView.hidden = true;
    listView.hidden = false;
    showError('');
    renderList();
    loadList();
    search.focus();
  }

  function sendMessage() {
    var body = input.value.trim();
    if (!body || send.disabled || !current) return;
    var item = current;
    send.disabled = true;
    request(panel.dataset.messagesUrl, { method: 'POST', body: JSON.stringify({ with: item.key, body: body }) }).then(function (data) {
      delete drafts[item.key];
      if (current !== item) return;
      showError('');
      if (input.value.trim() === body) input.value = '';
      fitInput();
      // Fetch rather than append, so a colleague's message sent just before keeps its place.
      return request(threadUrl(lastId ? { after: lastId } : {})).then(function (page) {
        if (current === item) addMessages(page.messages);
      }, function () {
        if (current === item) addMessages([data.message]);
      });
    }).catch(function (error) {
      if (current === item) showError(error.message);
    }).finally(function () {
      send.disabled = false;
      input.focus();
    });
  }

  function fitInput() {
    input.style.height = 'auto';
    input.style.height = Math.min(input.scrollHeight + 2, 140) + 'px';
  }

  /* ---- Wiring ---- */
  search.addEventListener('input', renderList);
  back.addEventListener('click', closeThread);
  send.addEventListener('click', sendMessage);
  input.addEventListener('input', fitInput);
  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
      e.preventDefault();
      sendMessage();
    }
  });

  panel.addEventListener('show.bs.offcanvas', function () {
    isOpen = true;
    if (!conversations && !stopped) list.textContent = 'Loading…';
    loadList();
    pollThread();
  });
  panel.addEventListener('hidden.bs.offcanvas', function () { isOpen = false; });

  setInterval(pollThread, THREAD_EVERY);
  setInterval(function () { if (!document.hidden) loadList(); }, LIST_EVERY);
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden) { loadList(); pollThread(); }
  });
  loadList();
})();
