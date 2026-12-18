<?php
 declare(strict_types=1); class ErreurSite extends RuntimeException { public function __construct(string $message, int $statut = 422) { parent::__construct($message, $statut); } } 