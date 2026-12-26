@if (auth()->user() && (auth()->user()->hasRole('Administrator') || \App\Support\HotelAccess::hasCurrentHotel()))
  <aside
    class="offcanvas offcanvas-end chat-panel"
    id="chatPanel"
    tabindex="-1"
    aria-labelledby="chatTitle"
    data-index-url="{{ route('chat.index') }}"
    data-messages-url="{{ route('chat.messages') }}"
  >
    <div class="chat-head">
      <button type="button" class="chat-icon-btn" id="chatBack" aria-label="Back to conversations" hidden><i class="bi bi-arrow-left"></i></button>
      <div class="chat-head-text">
        <h2 class="chat-title" id="chatTitle">Team chat</h2>
        <div class="chat-sub" id="chatSub" hidden></div>
      </div>
      <button type="button" class="chat-icon-btn" data-bs-dismiss="offcanvas" aria-label="Close chat"><i class="bi bi-x-lg"></i></button>
    </div>
    <div class="chat-error" id="chatError" role="alert" hidden></div>

    <div class="chat-list-view" id="chatListView">
      <div class="chat-search">
        <input type="search" class="form-control" id="chatSearch" placeholder="Find a hotel or colleague" aria-label="Find a hotel or colleague" autocomplete="off">
      </div>
      <div class="chat-list" id="chatList"></div>
    </div>

    <div class="chat-thread-view" id="chatThreadView" hidden>
      <div class="chat-messages" id="chatMessages" role="log" aria-live="polite" tabindex="0" aria-label="Messages"></div>
      <div class="chat-compose">
        <textarea class="form-control" id="chatInput" rows="1" maxlength="2000" placeholder="Write a message" aria-label="Write a message"></textarea>
        <button type="button" class="btn btn-accent" id="chatSend" aria-label="Send message"><i class="bi bi-send"></i></button>
      </div>
    </div>
  </aside>
  <script src="{{ asset('assets/js/chat.js') }}?v={{ @filemtime(public_path('assets/js/chat.js')) }}" defer></script>
@endif
