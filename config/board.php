<?php

return [
    'demo' => env('BOARD_DEMO', false),
    'voting' => env('BOARD_VOTING', false),
    'scores' => env('BOARD_SCORES', false),
    'ranked' => env('BOARD_RANKED', false),
    'comment_downvotes' => env('BOARD_COMMENT_DOWNVOTES', false),
    'downvote_karma' => (int) env('BOARD_DOWNVOTE_KARMA', 100),
    'downvote_account_days' => (int) env('BOARD_DOWNVOTE_ACCOUNT_DAYS', 30),
    'rank_offset' => (float) env('BOARD_RANK_OFFSET', 2),
    'rank_gravity' => (float) env('BOARD_RANK_GRAVITY', 1.8),
];
