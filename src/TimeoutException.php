<?php

declare(strict_types=1);

namespace CobreBase;

/** Erro interno do transporte: a chamada passou do tempo limite. Um `handler` de teste pode lançá-lo. */
final class TimeoutException extends \RuntimeException {}
