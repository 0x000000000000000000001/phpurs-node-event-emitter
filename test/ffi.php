<?php

// Run with: php test/ffi.php
$exports = require __DIR__ . '/../src/Node/EventEmitter.php';

$assertSame = static function ($expected, $actual, $message) {
    if ($expected !== $actual) {
        throw new \RuntimeException($message);
    }
};

$listener = static function () {};
$methodEmitter = new class {
    public $attached = [];

    public function on($event, $listener)
    {
        $this->attached[] = ['on', $event, $listener];
    }

    public function once($event, $listener)
    {
        $this->attached[] = ['once', $event, $listener];
    }
};
$exports['unsafePrependListener']($methodEmitter, 'data', $listener);
$exports['unsafePrependOnceListener']($methodEmitter, 'end', $listener);
$assertSame(
    [['on', 'data', $listener], ['once', 'end', $listener]],
    $methodEmitter->attached,
    'Prepend must fall back to on/once methods.',
);

$attached = [];
$propertyEmitter = (object) [
    'on' => static function ($event, $listener) use (&$attached) {
        $attached[] = ['on', $event, $listener];
    },
    'once' => static function ($event, $listener) use (&$attached) {
        $attached[] = ['once', $event, $listener];
    },
];
$exports['unsafePrependListener']($propertyEmitter, 'data', $listener);
$exports['unsafePrependOnceListener']($propertyEmitter, 'end', $listener);
$assertSame(
    [['on', 'data', $listener], ['once', 'end', $listener]],
    $attached,
    'Prepend must also support callable properties.',
);

$emitter = $exports['new']();
$events = [];
$record = static function ($name) use (&$events) {
    return static function ($value) use (&$events, $name) {
        $events[] = [$name, $value];
    };
};
$emitter->on('data', $record('persistent'));
$emitter->once('data', $record('once'));
$emitter->prependOnceListener('data', $record('first'));
$cancelled = $record('cancelled');
$emitter->once('data', $cancelled);
$emitter->off('data', $cancelled);
$emitter->emit('data', 1);
$emitter->emit('data', 2);
$assertSame(
    [['first', 1], ['persistent', 1], ['once', 1], ['persistent', 2]],
    $events,
    'Once listeners must retain order and support removal by the original callback.',
);
$assertSame([], $emitter->onceWrappers, 'Emitted and removed once wrappers must be released.');

echo "Event emitter FFI checks passed.\n";
