<?php
if (!function_exists('travel_csrf_token')) {
    require_once __DIR__ . '/_auth.php';
}
$chatbotContext = isset($chatbotContext) && is_array($chatbotContext) ? $chatbotContext : array();
?>
<div class="chatbot" data-chatbot>
  <button
    class="chatbot-toggle"
    type="button"
    data-chatbot-toggle
    aria-expanded="false"
    aria-controls="chatbot-panel"
  >
    <span class="chatbot-toggle-icon" aria-hidden="true">💬</span>
    <span class="visually-hidden">Open travel assistant</span>
  </button>

  <section
    class="chatbot-panel"
    id="chatbot-panel"
    data-chatbot-panel
    aria-label="Travel assistant chat"
    hidden
  >
    <header class="chatbot-header">
      <div class="chatbot-heading">
        <strong>Travel Assistant</strong>
        <span class="chatbot-status">Offline rules · no external AI</span>
      </div>
      <button
        class="chatbot-close"
        type="button"
        data-chatbot-close
        aria-label="Close travel assistant"
      >×</button>
    </header>

    <div
      class="chatbot-messages"
      data-chatbot-messages
      role="log"
      aria-live="polite"
      aria-relevant="additions"
    >
      <div class="chatbot-message is-bot">
        <p>Hi! Ask me about Pakistan destinations, indicative budgets, trip length, best seasons, or travel tips.</p>
      </div>
    </div>

    <div class="chatbot-suggestions" data-chatbot-suggestions aria-label="Suggested questions">
      <button type="button" class="chatbot-chip" data-chatbot-suggestion>Best time to visit Hunza</button>
      <button type="button" class="chatbot-chip" data-chatbot-suggestion>Budget for 3 days in Murree</button>
      <button type="button" class="chatbot-chip" data-chatbot-suggestion>Family-friendly destinations</button>
      <button type="button" class="chatbot-chip" data-chatbot-suggestion>Travel tips</button>
    </div>

    <form class="chatbot-form" data-chatbot-form>
      <label class="visually-hidden" for="chatbot-input">Your question</label>
      <input
        id="chatbot-input"
        type="text"
        name="message"
        maxlength="500"
        autocomplete="off"
        placeholder="Ask a travel question…"
        data-chatbot-input
      >
      <button class="btn chatbot-send" type="submit" data-chatbot-send>Send</button>
    </form>
    <p class="chatbot-note">Estimates only. No bookings or live prices.</p>
  </section>
</div>
<script
  type="application/json"
  data-chatbot-context
><?php echo json_encode($chatbotContext, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script
  type="application/json"
  data-chatbot-config
><?php echo json_encode(array('csrfToken' => travel_csrf_token()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?></script>
<script src="assets/chatbot.js" defer></script>
