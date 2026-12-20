<?php

declare(strict_types=1);

return [
    'pool' => 'queue',
    'stream' => 'lightning-events',
    'group' => 'strike-storage',
    'consumer' => 'storage',
    'max_length' => 100000,
    'batch_size' => 100,
    'block_milliseconds' => 5000,
];
