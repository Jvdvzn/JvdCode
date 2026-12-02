<?php

/*
|--------------------------------------------------------------------------
| Smart AI Assistant
|--------------------------------------------------------------------------
|
| The assistant is channel-agnostic: it answers a message using the store's
| facts and live catalogue. Connection details are administrator settings in
| the `assistant_settings` table, never environment variables, so the API key
| stays encrypted in the database.
|
*/

return [

    'limits' => [
        // Hard ceiling on a generated answer, in characters.
        'max_reply_characters' => 700,
        // Prior messages handed to the model as conversation context.
        'history_messages' => 6,
        // HTTP timeouts (seconds) for the provider call.
        'timeout' => 25,
        'connect_timeout' => 10,
        'retries' => 2,
    ],

    // How many catalogue products are offered as grounding context.
    'product_context_size' => 8,

    /*
    | Public homepage widget. The admin toggles `public_enabled` in the
    | assistant settings; these are the safety limits around that widget.
    */
    'public' => [
        'message_max_length' => 1000,
        // Messages kept for the model and shown back to the visitor.
        'history_for_model' => 6,
        'history_for_client' => 30,
        // Conversations untouched for this many days are pruned daily.
        'retention_days' => 30,
        'rate_per_minute' => 8,
        'rate_per_day' => 120,
    ],

];
