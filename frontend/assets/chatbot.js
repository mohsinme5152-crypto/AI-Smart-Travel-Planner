(function () {
  'use strict';

  var root = document.querySelector('[data-chatbot]');
  if (!root) {
    return;
  }

  var panel = root.querySelector('[data-chatbot-panel]');
  var toggle = root.querySelector('[data-chatbot-toggle]');
  var closeButton = root.querySelector('[data-chatbot-close]');
  var messages = root.querySelector('[data-chatbot-messages]');
  var suggestions = root.querySelector('[data-chatbot-suggestions]');
  var form = root.querySelector('[data-chatbot-form]');
  var input = root.querySelector('[data-chatbot-input]');
  var sendButton = root.querySelector('[data-chatbot-send]');
  var busy = false;

  function readJson(selector) {
    var element = document.querySelector(selector);
    if (!element) {
      return {};
    }
    try {
      return JSON.parse(element.textContent || '{}');
    } catch (error) {
      return {};
    }
  }

  var config = readJson('[data-chatbot-config]');
  var context = readJson('[data-chatbot-context]');

  function setOpen(isOpen) {
    panel.hidden = !isOpen;
    toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    if (isOpen) {
      window.setTimeout(function () {
        input.focus();
        messages.scrollTop = messages.scrollHeight;
      }, 0);
    } else {
      toggle.focus();
    }
  }

  function addMessage(text, kind) {
    var message = document.createElement('div');
    message.className = 'chatbot-message is-' + kind;
    var paragraph = document.createElement('p');
    paragraph.textContent = text;
    message.appendChild(paragraph);
    messages.appendChild(message);
    messages.scrollTop = messages.scrollHeight;
    return message;
  }

  function showTyping() {
    var typing = document.createElement('div');
    typing.className = 'chatbot-message is-bot chatbot-typing';
    typing.setAttribute('data-chatbot-typing', '');
    var paragraph = document.createElement('p');
    paragraph.textContent = 'Thinking…';
    typing.appendChild(paragraph);
    messages.appendChild(typing);
    messages.scrollTop = messages.scrollHeight;
    return typing;
  }

  function renderSuggestions(items) {
    if (!Array.isArray(items) || !items.length) {
      return;
    }
    suggestions.textContent = '';
    items.slice(0, 4).forEach(function (text) {
      if (typeof text !== 'string' || !text.trim()) {
        return;
      }
      var chip = document.createElement('button');
      chip.type = 'button';
      chip.className = 'chatbot-chip';
      chip.setAttribute('data-chatbot-suggestion', '');
      chip.textContent = text;
      suggestions.appendChild(chip);
    });
  }

  function setBusy(isBusy) {
    busy = isBusy;
    sendButton.disabled = isBusy;
    input.disabled = isBusy;
  }

  function sendMessage(text) {
    var message = text.trim();
    if (!message || busy) {
      return;
    }

    if (panel.hidden) {
      setOpen(true);
    }

    addMessage(message, 'user');
    input.value = '';
    setBusy(true);
    var typing = showTyping();

    fetch('chat_api.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'application/json'
      },
      body: JSON.stringify({
        message: message,
        csrf_token: config.csrfToken || '',
        context: context
      })
    })
      .then(function (response) {
        return response.json().catch(function () {
          return {};
        }).then(function (data) {
          if (!response.ok) {
            throw new Error(data.error || 'The travel assistant is temporarily unavailable.');
          }
          return data;
        });
      })
      .then(function (data) {
        typing.remove();
        addMessage(String(data.reply || 'Sorry, I could not answer that.'), 'bot');
        renderSuggestions(data.suggestions);
      })
      .catch(function (error) {
        typing.remove();
        addMessage(
          error && error.message
            ? error.message
            : 'The travel assistant is temporarily unavailable. Please try again.',
          'error'
        );
      })
      .finally(function () {
        setBusy(false);
        input.focus();
      });
  }

  toggle.addEventListener('click', function () {
    setOpen(panel.hidden);
  });

  closeButton.addEventListener('click', function () {
    setOpen(false);
  });

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    sendMessage(input.value);
  });

  suggestions.addEventListener('click', function (event) {
    var chip = event.target.closest('[data-chatbot-suggestion]');
    if (chip) {
      sendMessage(chip.textContent || '');
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) {
      setOpen(false);
    }
  });
})();
