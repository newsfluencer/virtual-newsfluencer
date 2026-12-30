<?php

use App\Models\KnowledgeEntry;

it('accepts a word and its explanation', function () {
    $entry = new KnowledgeEntry([
        'word' => 'stembus',
        'explanation' => 'Een bus waarin je je stem doet.',
    ]);

    expect($entry->word)->toBe('stembus')
        ->and($entry->explanation)->toBe('Een bus waarin je je stem doet.');
});

it('ignores attributes that are not a word or explanation', function () {
    $entry = new KnowledgeEntry([
        'word' => 'stembus',
        'explanation' => 'Een bus waarin je je stem doet.',
        'id' => 99,
    ]);

    expect($entry->id)->toBeNull();
});
