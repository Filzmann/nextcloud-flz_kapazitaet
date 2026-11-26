<?php

declare(strict_types=1);

namespace OCA\FlzKapazitaet\Privacy;

interface KapazitaetPrivacySource { /** @return list<array> */ public function forSubject(string $uid, int $limit): array; }
