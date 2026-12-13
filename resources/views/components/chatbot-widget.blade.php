<script
    src="{{ asset('js/chatbot-widget.js') }}"
    data-endpoint="{{ route('chatbot.message', [], false) }}"
    data-csrf-token="{{ csrf_token() }}"
    defer
></script>
