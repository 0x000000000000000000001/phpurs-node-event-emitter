<?php

$exports = [];

$exports['new'] = function () {
    return new class {
        public $listeners = [];
        public $maxListeners = 10;
        public $onceWrappers = [];
        public function on($event, $callback)
        {
            $this->listeners[$event][] = $callback;
            return $this;
        }
        private function wrapOnceListener($event, $callback)
        {
            $wrapper = function (...$args) use ($event, $callback, &$wrapper) {
                $this->off($event, $wrapper);
                $callback(...$args);
            };
            $this->onceWrappers[spl_object_id($wrapper)] = $callback;
            return $wrapper;
        }
        public function once($event, $callback)
        {
            $this->on($event, $this->wrapOnceListener($event, $callback));
            return $this;
        }
        public function off($event, $callback)
        {
            if (isset($this->listeners[$event])) {
                $this->listeners[$event] = array_values(
                    array_filter($this->listeners[$event], function ($listener) use ($callback) {
                        if ($listener === $callback) {
                            if (
                                is_object($listener) &&
                                isset($this->onceWrappers[spl_object_id($listener)])
                            ) {
                                unset($this->onceWrappers[spl_object_id($listener)]);
                            }
                            return false;
                        }
                        $id = is_object($listener) ? spl_object_id($listener) : null;
                        if (
                            $id !== null &&
                            isset($this->onceWrappers[$id]) &&
                            $this->onceWrappers[$id] === $callback
                        ) {
                            unset($this->onceWrappers[$id]);
                            return false;
                        }
                        return true;
                    }),
                );
            }
            return $this;
        }
        public function emit($event, ...$args)
        {
            $called = false;
            foreach ($this->listeners[$event] ?? [] as $callback) {
                $callback(...$args);
                $called = true;
            }
            return $called;
        }
        public function eventNames()
        {
            return array_keys($this->listeners);
        }
        public function getMaxListeners()
        {
            return $this->maxListeners;
        }
        public function listenerCount($event)
        {
            return count($this->listeners[$event] ?? []);
        }
        public function setMaxListeners($n)
        {
            $this->maxListeners = $n;
            return $this;
        }
        public function prependListener($event, $callback)
        {
            if (!isset($this->listeners[$event])) {
                $this->listeners[$event] = [];
            }
            array_unshift($this->listeners[$event], $callback);
            return $this;
        }
        public function prependOnceListener($event, $callback)
        {
            $this->prependListener($event, $this->wrapOnceListener($event, $callback));
            return $this;
        }
    };
};

$exports['unsafeEmitFn'] = function ($emitter) {
    return function (...$args) use ($emitter) {
        if (method_exists($emitter, 'emit')) {
            return $emitter->emit(...$args);
        } elseif (isset($emitter->emit) && is_callable($emitter->emit)) {
            $method = $emitter->emit;
            return $method(...$args);
        }
        return false;
    };
};

$exports['eventNamesImpl'] = function ($emitter) {
    if (method_exists($emitter, 'eventNames')) {
        return $emitter->eventNames();
    }
    return [];
};

$exports['symbolOrStr'] = function ($left, $right, $symbol) {
    if (is_string($symbol) && strpos($symbol, 'Symbol(') === 0) {
        return $left($symbol);
    }
    return $right($symbol);
};

$exports['getMaxListenersImpl'] = function ($emitter) {
    if (method_exists($emitter, 'getMaxListeners')) {
        return $emitter->getMaxListeners();
    }
    return 10;
};

$exports['listenerCountImpl'] = function ($emitter, $eventName) {
    if (method_exists($emitter, 'listenerCount')) {
        return $emitter->listenerCount($eventName);
    }
    return 0;
};

$exports['unsafeOff'] = function ($emitter, $eventName, $callback) {
    if (method_exists($emitter, 'off')) {
        $emitter->off($eventName, $callback);
    } elseif (method_exists($emitter, 'removeListener')) {
        $emitter->removeListener($eventName, $callback);
    }
};

$attachListener = function ($emitter, $eventName, $callback) {
    if (method_exists($emitter, 'on')) {
        $emitter->on($eventName, $callback);
    } elseif (isset($emitter->on) && is_callable($emitter->on)) {
        $method = $emitter->on;
        $method($eventName, $callback);
    }
};

$attachOnceListener = function ($emitter, $eventName, $callback) {
    if (method_exists($emitter, 'once')) {
        $emitter->once($eventName, $callback);
    } elseif (isset($emitter->once) && is_callable($emitter->once)) {
        $method = $emitter->once;
        $method($eventName, $callback);
    }
};

$exports['unsafeOn'] = $attachListener;
$exports['unsafeOnce'] = $attachOnceListener;

$exports['unsafePrependListener'] = function ($emitter, $eventName, $callback) use (
    $attachListener,
) {
    if (method_exists($emitter, 'prependListener')) {
        $emitter->prependListener($eventName, $callback);
    } else {
        $attachListener($emitter, $eventName, $callback);
    }
};

$exports['unsafePrependOnceListener'] = function ($emitter, $eventName, $callback) use (
    $attachOnceListener,
) {
    if (method_exists($emitter, 'prependOnceListener')) {
        $emitter->prependOnceListener($eventName, $callback);
    } else {
        $attachOnceListener($emitter, $eventName, $callback);
    }
};

$exports['setMaxListenersImpl'] = function ($emitter, $max) {
    if (method_exists($emitter, 'setMaxListeners')) {
        $emitter->setMaxListeners($max);
    }
};

return $exports;
