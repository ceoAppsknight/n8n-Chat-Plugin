# N8N Chat Webhook (WordPress Plugin)

A lightweight WordPress chat widget that sends user messages to an n8n webhook and displays AI responses in real time.

## Features
- Floating chat button + modern chat window
- Fully customizable colors, sizes, text, and layout from WP Admin
- AJAX-based message sending to n8n webhook
- Session-based chat continuity in the browser
- Optional welcome message with delay

## Installation
1. Copy this plugin folder to `wp-content/plugins/n8n-chat`.
2. Activate **N8N Chat Webhook** from WordPress Admin.
3. Go to **Settings > N8N Chat**.
4. Add your n8n webhook URL and enable the widget.

## Quick Setup (n8n)
Configure your webhook workflow to accept:
- `action` (`sendMessage`)
- `sessionId` (string)
- `chatInput` (user message)

Return a JSON response with one of these keys:
- `message`
- `text`
- `response`
- `output`

## Notes
- The chat widget renders on the frontend when enabled.
- Uninstalling the plugin removes its saved options.

## License
GPL v3 or later
