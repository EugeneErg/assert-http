<?php

declare(strict_types=1);

namespace EugeneErg\AssertHttp\Attributes;

use Attribute;

/**
 * A class a controller takes as it is, read from the request it gets and checked: the adapter of a framework puts
 * an object of it where a controller asks for one. The class stays free of any framework.
 *
 *     #[FromRequest]
 *     final readonly class ShowOrder { public function __construct(#[Path] public int $id) {} }
 *
 *     public function show(ShowOrder $order): Reply
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class FromRequest {}
