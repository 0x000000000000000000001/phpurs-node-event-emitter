# phpurs-node-event-emitter

> PHPurs checkout: see the [PHP library development guide](https://github.com/0x000000000000000000001/phpurs/blob/main/docs/libraries.md) for the TAST toolchain, FFI conventions and validation commands. Run `./bin/test` from this package with the PHP toolchain prepared.

Bindings for the [`event-emitter`](https://nodejs.org/api/events.html#class-eventemitter) class.

## PHP implementation

`src/Node/EventEmitter.php` owns listener registration, one-shot wrappers, removal,
and dispatch. The FFI also accepts objects exposing compatible methods or callable
properties. Prepend operations fall back to `on` or `once` when the object has no
prepend method.

Run the direct PHP regression checks with `php test/ffi.php`. They cover those
fallbacks, listener ordering, one-shot dispatch, and removal by original callback.
